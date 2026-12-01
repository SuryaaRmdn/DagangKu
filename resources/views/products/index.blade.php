@extends('layouts.app')
@section('title', 'Produk')
@section('content')
<div class="page-head">
    <div><h1>Produk & stok</h1><p>Daftar barang dagangan, harga, dan sisa stok.</p></div>
    <div style="display:flex;gap:8px"><a class="btn" href="{{ route('products.create') }}">Tambah produk</a><a class="btn ghost" href="{{ route('categories.index') }}">Kategori</a></div>
</div>
<form method="get" class="filters">
    <div class="f"><label for="q">Cari nama atau kode</label><input id="q" name="q" value="{{ request('q') }}" placeholder="Ketik nama atau SKU"></div>
    <div class="f"><label for="category">Kategori</label>
        <select id="category" name="category"><option value="">Semua</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="f"><label for="stock">Status stok</label>
        <select id="stock" name="stock"><option value="">Semua</option>
            @foreach (['aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis'] as $k => $v)<option value="{{ $k }}" @selected(request('stock') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="f s"><button class="btn">Terapkan</button></div>
</form>
<div class="card">
    <div class="tw"><table>
        <thead><tr><th>Produk</th><th>Kategori</th><th class="r">Biaya rata-rata</th><th class="r">Harga jual</th><th class="r">Stok</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($products as $p)
            <tr>
                <td><strong>{{ $p->name }}</strong>@if ($p->sku)<div class="small muted">{{ $p->sku }}</div>@endif
                    @unless ($p->is_active)<span class="badge">Nonaktif</span>@endunless</td>
                <td>{{ $p->category->name ?? '-' }}</td>
                <td class="r">@rp($p->average_cost)</td>
                <td class="r">@rp($p->selling_price)</td>
                <td class="r">@num($p->stock) {{ $p->unit }}</td>
                <td><span class="badge {{ ['aman' => 'ok', 'menipis' => 'warn', 'habis' => 'bad'][$p->stock_status] }}">{{ ucfirst($p->stock_status) }}</span></td>
                <td class="r" style="white-space:nowrap">
                    <a class="btn ghost sm" href="{{ route('products.adjust.form', $p) }}">Stok</a>
                    <a class="btn ghost sm" href="{{ route('products.edit', $p) }}">Ubah</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">Belum ada produk. <a href="{{ route('products.create') }}">Tambah produk pertama</a>.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $products->links() }}
</div>
@endsection
