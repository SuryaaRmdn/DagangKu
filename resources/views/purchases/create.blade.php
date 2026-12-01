@extends('layouts.app')
@section('title', 'Catat pembelian')
@section('content')
<div class="page-head"><div><h1>Catat pembelian</h1><p>Stok bertambah setelah pembelian disimpan.</p></div></div>
@if ($products->isEmpty())
    <div class="alert warn">Belum ada produk aktif. <a href="{{ route('products.create') }}">Tambah produk</a> dulu.</div>
@endif
<form method="post" action="{{ route('purchases.store') }}">@csrf
<div class="card">
    <div class="row">
        <div class="f"><label for="date">Tanggal</label><input id="date" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
        <div class="f"><label for="supplier_id">Pemasok</label>
            <select id="supplier_id" name="supplier_id"><option value="">— tanpa pemasok terdaftar —</option>@foreach ($suppliers as $sp)<option value="{{ $sp->id }}" @selected(old('supplier_id') == $sp->id)>{{ $sp->name }}</option>@endforeach</select>
            <div class="hint"><a href="{{ route('suppliers.create') }}">Tambah pemasok</a></div></div>
        <div class="f"><label for="supplier">Nama pemasok (bila tidak terdaftar)</label><input id="supplier" name="supplier" value="{{ old('supplier') }}"></div>
        <div class="f"><label for="reference_no">Nomor referensi</label><input id="reference_no" name="reference_no" value="{{ old('reference_no') }}"></div>
    </div>
    <div class="row">
        <div class="f"><label for="payment_type">Pembayaran</label>
            <select id="payment_type" name="payment_type"><option value="tunai" @selected(old('payment_type', 'tunai') === 'tunai')>Tunai (lunas)</option><option value="utang" @selected(old('payment_type') === 'utang')>Utang (bayar nanti)</option></select></div>
        <div class="f" id="debt-paid" style="display:none"><label for="paid_amount">Uang muka (Rp)</label><input id="paid_amount" type="number" step="any" min="0" name="paid_amount" value="{{ old('paid_amount', 0) }}"></div>
        <div class="f" id="debt-due" style="display:none"><label for="due_date">Jatuh tempo</label><input id="due_date" type="date" name="due_date" value="{{ old('due_date') }}"></div>
    </div>
    <div class="f"><label for="note">Catatan</label><input id="note" name="note" value="{{ old('note') }}"></div>
</div>
<div class="card">
    <h2>Barang yang dibeli</h2>
    <div class="items" id="items" data-mode="purchase"></div>
    <p><button type="button" class="btn ghost sm" id="add-row">Tambah baris</button></p>
    <div class="totals"><div class="gt"><span>Total pembelian</span><span id="grand">Rp0</span></div></div>
</div>
<button class="btn">Simpan pembelian</button> <a class="btn ghost" href="{{ route('purchases.index') }}">Batal</a>
</form>
<script>
window.PRODUCTS = @json($products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'unit' => $p->unit, 'price' => $p->selling_price, 'cost' => $p->average_cost, 'stock' => $p->stock])->values());
window.OLD_ITEMS = @json(old('items', []));
</script>
@endsection
