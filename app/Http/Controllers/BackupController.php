<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class BackupController extends Controller
{
    private function dir(): string
    {
        return 'backups/user-' . auth()->id();
    }

    private function stored(): array
    {
        $disk = Storage::disk('local');
        $files = [];
        foreach ($disk->files($this->dir()) as $path) {
            if (str_ends_with($path, '.json')) {
                $files[] = ['name' => basename($path), 'size' => $disk->size($path), 'time' => $disk->lastModified($path)];
            }
        }
        usort($files, fn ($a, $b) => $b['time'] <=> $a['time']);
        return $files;
    }

    private function safeName(?string $name): ?string
    {
        return is_string($name) && preg_match('/^[A-Za-z0-9._-]+\.json$/', $name) ? $name : null;
    }

    public function index(Request $request)
    {
        return view('backup.index', ['counts' => BackupService::counts($request->user()), 'files' => $this->stored()]);
    }

    public function download(Request $request)
    {
        $json = json_encode(BackupService::export($request->user()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        $name = 'dagangku-backup-' . now()->format('Ymd-His') . '.json';

        return response()->streamDownload(function () use ($json) {
            echo $json;
        }, $name, ['Content-Type' => 'application/json']);
    }

    /** Simpan salinan di server (folder storage/app). */
    public function store(Request $request)
    {
        $json = json_encode(BackupService::export($request->user()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        Storage::disk('local')->put($this->dir() . '/backup-' . now()->format('Ymd-His') . '.json', $json);

        return back()->with('success', 'Salinan backup disimpan di server.');
    }

    public function downloadStored(string $file)
    {
        $name = $this->safeName($file);
        abort_unless($name && Storage::disk('local')->exists($this->dir() . '/' . $name), 404);
        return Storage::disk('local')->download($this->dir() . '/' . $name);
    }

    public function destroyStored(string $file)
    {
        $name = $this->safeName($file);
        abort_unless($name, 404);
        Storage::disk('local')->delete($this->dir() . '/' . $name);
        return back()->with('success', 'Salinan dihapus.');
    }

    public function restore(Request $request)
    {
        $request->validate([
            'backup_file' => ['nullable', 'file', 'max:20480'],
            'stored' => ['nullable', 'string', 'max:120'],
            'current_password' => ['required', 'current_password'],
            'confirm' => ['required', 'in:PULIHKAN'],
        ], [
            'confirm.in' => 'Ketik PULIHKAN (huruf besar) untuk konfirmasi.',
            'current_password.current_password' => 'Kata sandi salah.',
        ]);

        $disk = Storage::disk('local');
        if ($request->hasFile('backup_file')) {
            $raw = (string) file_get_contents($request->file('backup_file')->getRealPath());
        } else {
            $name = $this->safeName($request->input('stored'));
            if (! $name || ! $disk->exists($this->dir() . '/' . $name)) {
                return back()->withErrors(['backup_file' => 'Pilih berkas backup atau salinan di server.']);
            }
            $raw = (string) $disk->get($this->dir() . '/' . $name);
        }

        $payload = json_decode($raw, true);
        try {
            BackupService::validate($payload);
        } catch (RuntimeException $e) {
            return back()->withErrors(['backup_file' => $e->getMessage()]);
        }

        // Salinan pengaman otomatis sebelum data ditimpa.
        $disk->put($this->dir() . '/sebelum-restore-' . now()->format('Ymd-His') . '.json',
            json_encode(BackupService::export($request->user()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            BackupService::restore($request->user(), $payload);
        } catch (RuntimeException $e) {
            return back()->withErrors(['backup_file' => 'Restore dibatalkan, data lama aman: ' . $e->getMessage()]);
        }
        AuditLog::record('backup.restored', 'backup', null, 'Data dipulihkan dari backup');

        return redirect()->route('backup.index')->with('success', 'Data berhasil dipulihkan dari backup.');
    }
}
