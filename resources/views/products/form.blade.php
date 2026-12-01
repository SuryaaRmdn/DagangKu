@extends('layouts.app')
@section('title', $product->exists ? 'Ubah produk' : 'Tambah produk')
@section('content')
<div class="page-head"><div><h1>{{ $product->exists ? 'Ubah produk' : 'Tambah produk' }}</h1></div></div>
<div class="card">
<form method="post" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}">
    @csrf @if ($product->exists) @method('PUT') @endif
    <div class="row">
        <div class="f"><label for="name">Nama produk</label><input id="name" name="name" value="{{ old('name', $product->name) }}" required></div>
        <div class="f"><label for="sku">Kode/SKU (opsional)</label><input id="sku" name="sku" value="{{ old('sku', $product->sku) }}"></div>
        <div class="f"><label for="category_id">Kategori</label>
            <select id="category_id" name="category_id"><option value="">Tanpa kategori</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="f"><label for="unit">Satuan</label><input id="unit" name="unit" value="{{ old('unit', $product->unit) }}" placeholder="pcs, kg, pak" required></div>
        <div class="f"><label for="selling_price">Harga jual (Rp)</label><input id="selling_price" type="number" step="any" min="0" name="selling_price" value="{{ old('selling_price', $product->selling_price + 0) }}" required></div>
        <div class="f"><label for="min_stock">Batas stok minimum</label><input id="min_stock" type="number" step="any" min="0" name="min_stock" value="{{ old('min_stock', $product->min_stock + 0) }}" required></div>
        @if (! $product->exists || $product->stock <= 0)
            <div class="f"><label for="average_cost">Harga beli/modal per satuan (Rp)</label><input id="average_cost" type="number" step="any" min="0" name="average_cost" value="{{ old('average_cost', $product->average_cost + 0) }}" required>
                <div class="hint">Menjadi biaya awal untuk menghitung HPP. Setelah ada pembelian, biaya dihitung rata-rata otomatis.</div></div>
        @else
            <div class="f"><label>Biaya rata-rata saat ini</label><input value="@rp($product->average_cost)" disabled><div class="hint">Diperbarui otomatis oleh pembelian.</div></div>
        @endif
        @unless ($product->exists)
            <div class="f"><label for="stock">Stok awal</label><input id="stock" type="number" step="any" min="0" name="stock" value="{{ old('stock', 0) }}" required></div>
        @else
            <div class="f"><label>Stok saat ini</label><input value="@num($product->stock) {{ $product->unit }}" disabled><div class="hint">Ubah lewat <a href="{{ route('products.adjust.form', $product) }}">penyesuaian stok</a> agar tercatat.</div></div>
        @endunless
    </div>
    <div class="f"><label style="font-weight:400"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Produk aktif (bisa dijual dan dibeli)</label></div>
    <button class="btn">Simpan produk</button> <a class="btn ghost" href="{{ route('products.index') }}">Batal</a>
</form>
</div>
@if ($product->exists)
<div class="card">
    <h3>Hapus produk</h3><p class="muted small">Hanya bisa dihapus jika belum pernah dipakai di transaksi. Selain itu, nonaktifkan saja.</p>
    <form method="post" action="{{ route('products.destroy', $product) }}" data-confirm="Hapus produk {{ $product->name }}?">@csrf @method('DELETE')<button class="btn ghost danger">Hapus produk</button></form>
</div>
@endif
@endsection
