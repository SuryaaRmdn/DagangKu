@extends('layouts.app')
@section('title', 'Backup & restore')
@section('content')
<div class="page-head"><div><h1>Backup &amp; restore</h1><p>Simpan salinan seluruh data usaha Anda, dan pulihkan bila perlu. Backup hanya berisi data akun Anda sendiri.</p></div></div>
<div class="card">
    <h2>Isi data saat ini</h2>
    <p class="muted">{{ $counts['products'] }} produk · {{ $counts['sales'] }} penjualan · {{ $counts['purchases'] }} pembelian · {{ $counts['expenses'] }} pengeluaran · {{ $counts['customers'] }} pelanggan · {{ $counts['suppliers'] }} pemasok</p>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn" href="{{ route('backup.download') }}">Unduh backup (.json)</a>
        <form method="post" action="{{ route('backup.store') }}">@csrf<button class="btn ghost">Simpan salinan di server</button></form>
    </div>
    <p class="hint">Foto profil, logo, dan bukti pengeluaran tidak ikut dalam backup (hanya data angka dan catatan).</p>
</div>
<div class="card">
    <h2>Salinan di server</h2>
    <div class="tw"><table>
        <thead><tr><th>Nama berkas</th><th>Waktu</th><th class="r">Ukuran</th><th></th></tr></thead>
        <tbody>
        @forelse ($files as $f)
            <tr><td>{{ $f['name'] }}</td><td>{{ \Carbon\Carbon::createFromTimestamp($f['time'])->format('d/m/Y H:i') }}</td><td class="r">{{ number_format($f['size'] / 1024, 1, ',', '.') }} KB</td>
                <td class="r" style="white-space:nowrap">
                    <a class="btn ghost sm" href="{{ route('backup.file', $f['name']) }}">Unduh</a>
                    <form method="post" action="{{ route('backup.destroy', $f['name']) }}" data-confirm="Hapus salinan ini?" style="display:inline">@csrf @method('DELETE')<button class="btn ghost danger sm">Hapus</button></form>
                </td></tr>
        @empty
            <tr><td colspan="4" class="empty">Belum ada salinan di server.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="card">
    <h2>Pulihkan data (restore)</h2>
    <div class="alert warn">Peringatan: restore <strong>menimpa seluruh data usaha Anda</strong> dengan isi backup. Sebelum menimpa, sistem otomatis menyimpan salinan pengaman di server.</div>
    <form method="post" action="{{ route('backup.restore') }}" enctype="multipart/form-data">@csrf
        <div class="row">
            <div class="f"><label for="backup_file">Berkas backup (.json)</label><input id="backup_file" type="file" name="backup_file" accept=".json,application/json"></div>
            <div class="f"><label for="stored">atau pilih salinan di server</label>
                <select id="stored" name="stored"><option value="">—</option>@foreach ($files as $f)<option value="{{ $f['name'] }}">{{ $f['name'] }}</option>@endforeach</select></div>
        </div>
        <div class="row">
            <div class="f"><label for="current_password">Kata sandi Anda</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="f"><label for="confirm">Ketik PULIHKAN untuk konfirmasi</label><input id="confirm" name="confirm" required autocomplete="off"></div>
        </div>
        <button class="btn danger" onclick="return confirm('Yakin menimpa semua data dengan backup ini?')">Pulihkan data</button>
    </form>
</div>
@endsection
