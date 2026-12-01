@extends('layouts.app')
@section('title', 'Kelola pengguna')
@section('content')
<div class="page-head"><div><h1>Kelola pengguna</h1><p>Aktifkan, nonaktifkan, ubah peran, atau kirim tautan reset kata sandi.</p></div><a class="btn ghost" href="{{ route('admin.index') }}">Kembali</a></div>
<form method="get" class="filters">
    <div class="f"><label for="q">Cari nama atau email</label><input id="q" name="q" value="{{ request('q') }}"></div>
    <div class="f s"><button class="btn">Cari</button></div>
</form>
<div class="card"><div class="tw"><table>
    <thead><tr><th>Pengguna</th><th>Usaha</th><th class="r">Penjualan</th><th>Peran</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach ($users as $u)
        <tr><td><strong>{{ $u->name }}</strong><div class="small muted">{{ $u->email }}</div></td>
            <td>{{ $businesses[$u->id] ?? '-' }}</td><td class="r">{{ $salesCount[$u->id] ?? 0 }}</td>
            <td>{{ $u->isAdmin() ? 'Administrator' : 'Pedagang' }}</td>
            <td>@if ($u->is_active)<span class="badge ok">Aktif</span>@else<span class="badge bad">Nonaktif</span>@endif</td>
            <td class="r" style="white-space:nowrap">
                @if ($u->id !== auth()->id())
                    <form method="post" action="{{ route('admin.users.active', $u) }}" style="display:inline" data-confirm="Ubah status akun ini?">@csrf<button class="btn ghost sm">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                    <form method="post" action="{{ route('admin.users.role', $u) }}" style="display:inline" data-confirm="Ubah peran akun ini?">@csrf<button class="btn ghost sm">{{ $u->isAdmin() ? 'Jadikan pedagang' : 'Jadikan admin' }}</button></form>
                @else <span class="small muted">Akun Anda</span>@endif
                <form method="post" action="{{ route('admin.users.reset', $u) }}" style="display:inline">@csrf<button class="btn ghost sm">Kirim reset sandi</button></form>
            </td></tr>
    @endforeach
    </tbody>
</table></div>{{ $users->links() }}</div>
@endsection
