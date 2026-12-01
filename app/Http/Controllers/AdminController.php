<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

/** Panel administrator: kelola akun pedagang. Admin tidak membuka data keuangan pedagang. */
class AdminController extends Controller
{
    public function index()
    {
        return view('admin.index', [
            'stats' => [
                'users' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'admins' => User::where('role', 'admin')->count(),
                'new_month' => User::where('created_at', '>=', now()->startOfMonth())->count(),
                'sales' => DB::table('sales')->count(),
                'purchases' => DB::table('purchases')->count(),
                'products' => DB::table('products')->count(),
            ],
            'latest' => User::latest('id')->limit(5)->get(),
            'sqlite' => config('database.default') === 'sqlite',
        ]);
    }

    public function users(Request $request)
    {
        $q = User::orderBy('id');
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"));
        }
        $users = $q->paginate(15)->withQueryString();
        $ids = $users->pluck('id')->all();

        return view('admin.users', [
            'users' => $users,
            'businesses' => DB::table('business_profiles')->whereIn('user_id', $ids)->pluck('business_name', 'user_id'),
            'salesCount' => DB::table('sales')->whereIn('user_id', $ids)->selectRaw('user_id, count(*) as c')->groupBy('user_id')->pluck('c', 'user_id'),
        ]);
    }

    public function toggleActive(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak bisa menonaktifkan akun sendiri.']);
        }
        $user->is_active = ! $user->is_active;
        $user->save();

        return back()->with('success', $user->is_active ? "Akun {$user->name} diaktifkan." : "Akun {$user->name} dinonaktifkan.");
    }

    public function toggleRole(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak bisa mengubah peran akun sendiri.']);
        }
        $user->role = $user->isAdmin() ? 'user' : 'admin';
        $user->save();

        return back()->with('success', "Peran {$user->name} sekarang: " . ($user->isAdmin() ? 'administrator' : 'pedagang') . '.');
    }

    public function sendReset(User $user)
    {
        $status = Password::sendResetLink(['email' => $user->email]);
        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', "Tautan atur ulang kata sandi dikirim ke {$user->email}.");
        }
        return back()->withErrors(['user' => 'Tautan belum bisa dikirim (terlalu sering atau pengaturan email belum benar).']);
    }

    /** Unduh salinan seluruh database (hanya untuk SQLite). */
    public function backup()
    {
        $path = config('database.connections.sqlite.database');
        if (config('database.default') !== 'sqlite' || ! is_string($path) || $path === ':memory:' || ! is_file($path)) {
            return back()->withErrors(['backup' => 'Backup seluruh database lewat menu ini hanya untuk SQLite. Untuk MariaDB/MySQL gunakan mysqldump.']);
        }
        return response()->download($path, 'dagangku-database-' . now()->format('Ymd-His') . '.sqlite');
    }
}
