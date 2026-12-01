@extends('layouts.app')
@section('title', 'Dashboard admin')
@section('content')
<div class="page-head"><div><h1>Dashboard administrator</h1><p>Ringkasan seluruh akun pedagang. Isi keuangan masing-masing pedagang tidak ditampilkan di sini.</p></div>
    <div style="display:flex;gap:8px"><a class="btn" href="{{ route('admin.users') }}">Kelola pengguna</a>@if ($sqlite)<a class="btn ghost" href="{{ route('admin.backup') }}">Unduh database (SQLite)</a>@endif</div></div>
<div class="grid g4">
    <div class="stat"><div class="k">Total akun</div><div class="v">{{ $stats['users'] }}</div></div>
    <div class="stat"><div class="k">Akun aktif</div><div class="v">{{ $stats['active'] }}</div></div>
    <div class="stat"><div class="k">Administrator</div><div class="v">{{ $stats['admins'] }}</div></div>
    <div class="stat"><div class="k">Akun baru bulan ini</div><div class="v">{{ $stats['new_month'] }}</div></div>
    <div class="stat"><div class="k">Total transaksi penjualan</div><div class="v">{{ $stats['sales'] }}</div></div>
    <div class="stat"><div class="k">Total transaksi pembelian</div><div class="v">{{ $stats['purchases'] }}</div></div>
    <div class="stat"><div class="k">Total produk</div><div class="v">{{ $stats['products'] }}</div></div>
</div>
<div class="card" style="margin-top:16px"><h2>Pendaftar terbaru</h2><div class="tw"><table>
    <tbody>@foreach ($latest as $u)<tr><td>{{ $u->name }}<div class="small muted">{{ $u->email }}</div></td><td>@tgl($u->created_at)</td><td>{{ $u->isAdmin() ? 'Administrator' : 'Pedagang' }}</td></tr>@endforeach</tbody>
</table></div></div>
@endsection
