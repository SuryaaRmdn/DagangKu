@extends('layouts.app')
@section('title', 'Pemasok')
@section('content')
<div class="page-head"><div><h1>Pemasok</h1><p>Daftar pemasok barang dan utangnya.</p></div>
    <div style="display:flex;gap:8px"><a class="btn" href="{{ route('suppliers.create') }}">Tambah pemasok</a><a class="btn ghost" target="_blank" href="{{ route('reports.export', ['type' => 'pemasok', 'format' => 'pdf']) }}">PDF</a></div></div>
<form method="get" class="filters">
    <div class="f"><label for="q">Cari nama atau telepon</label><input id="q" name="q" value="{{ request('q') }}"></div>
    <div class="f s"><button class="btn">Cari</button></div>
</form>
<div class="card"><div class="tw"><table>
    <thead><tr><th>Nama</th><th>Telepon</th><th class="r">Sisa utang</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($suppliers as $sp)
        <tr><td><a href="{{ route('suppliers.show', $sp) }}"><strong>{{ $sp->name }}</strong></a></td><td>{{ $sp->phone ?: '-' }}</td>
            <td class="r">@rp($owed[$sp->id] ?? 0)</td>
            <td>@if ($sp->is_active)<span class="badge ok">Aktif</span>@else<span class="badge">Nonaktif</span>@endif</td>
            <td class="r"><a class="btn ghost sm" href="{{ route('suppliers.edit', $sp) }}">Ubah</a></td></tr>
    @empty
        <tr><td colspan="5" class="empty">Belum ada pemasok. <a href="{{ route('suppliers.create') }}">Tambah pemasok pertama</a>.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $suppliers->links() }}</div>
@endsection
