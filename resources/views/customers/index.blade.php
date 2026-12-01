@extends('layouts.app')
@section('title', 'Pelanggan')
@section('content')
<div class="page-head"><div><h1>Pelanggan</h1><p>Daftar pembeli langganan dan piutangnya.</p></div>
    <div style="display:flex;gap:8px"><a class="btn" href="{{ route('customers.create') }}">Tambah pelanggan</a><a class="btn ghost" target="_blank" href="{{ route('reports.export', ['type' => 'pelanggan', 'format' => 'pdf']) }}">PDF</a></div></div>
<form method="get" class="filters">
    <div class="f"><label for="q">Cari nama atau telepon</label><input id="q" name="q" value="{{ request('q') }}"></div>
    <div class="f s"><button class="btn">Cari</button></div>
</form>
<div class="card"><div class="tw"><table>
    <thead><tr><th>Nama</th><th>Telepon</th><th class="r">Sisa piutang</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($customers as $c)
        <tr><td><a href="{{ route('customers.show', $c) }}"><strong>{{ $c->name }}</strong></a></td><td>{{ $c->phone ?: '-' }}</td>
            <td class="r">@rp($owed[$c->id] ?? 0)</td>
            <td>@if ($c->is_active)<span class="badge ok">Aktif</span>@else<span class="badge">Nonaktif</span>@endif</td>
            <td class="r"><a class="btn ghost sm" href="{{ route('customers.edit', $c) }}">Ubah</a></td></tr>
    @empty
        <tr><td colspan="5" class="empty">Belum ada pelanggan. <a href="{{ route('customers.create') }}">Tambah pelanggan pertama</a>.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $customers->links() }}</div>
@endsection
