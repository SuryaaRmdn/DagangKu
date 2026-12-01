@extends('layouts.app')
@section('title', 'Catat penjualan')
@section('content')
<div class="page-head"><div><h1>Catat penjualan</h1><p>Hanya produk aktif dengan stok tersedia yang muncul. Total dihitung ulang oleh server.</p></div></div>
@if ($products->isEmpty())
    <div class="alert warn">Belum ada produk dengan stok. <a href="{{ route('products.index') }}">Cek produk</a> atau <a href="{{ route('purchases.create') }}">catat pembelian</a>.</div>
@endif
<form method="post" action="{{ route('sales.store') }}">@csrf
<div class="card">
    <div class="row">
        <div class="f"><label for="date">Tanggal</label><input id="date" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
        <div class="f"><label for="note">Catatan</label><input id="note" name="note" value="{{ old('note') }}"></div>
    </div>
</div>
<div class="card">
    <h2>Barang terjual</h2>
    <div class="items" id="items" data-mode="sale"></div>
    <p><button type="button" class="btn ghost sm" id="add-row">Tambah baris</button></p>
    <div class="row" style="margin-top:12px">
        <div class="f"><label for="discount">Diskon transaksi (Rp)</label><input id="discount" type="number" step="any" min="0" name="discount" value="{{ old('discount', 0) }}"></div>
        <div class="f"><label for="payment_method">Metode pembayaran</label>
            <select id="payment_method" name="payment_method">@foreach (['tunai' => 'Tunai', 'transfer' => 'Transfer', 'lainnya' => 'Lainnya', 'piutang' => 'Piutang (bayar nanti)'] as $k => $v)<option value="{{ $k }}" @selected(old('payment_method', 'tunai') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="f" id="cash-box"><label for="paid" id="paid-label">Uang diterima (Rp)</label><input id="paid" type="number" step="any" min="0" name="paid" value="{{ old('paid') }}"></div>
    </div>
    <div class="row" id="credit-box" style="display:none">
        <div class="f"><label for="customer_id">Pelanggan (wajib untuk piutang)</label>
            <select id="customer_id" name="customer_id"><option value="">Pilih pelanggan…</option>@foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
            <div class="hint">Belum ada? <a href="{{ route('customers.create') }}">Tambah pelanggan</a> dulu.</div></div>
        <div class="f"><label for="due_date">Jatuh tempo</label><input id="due_date" type="date" name="due_date" value="{{ old('due_date') }}"></div>
    </div>
    <div class="totals">
        <div><span>Subtotal</span><span id="subtotal">Rp0</span></div>
        <div class="gt"><span>Total tagihan</span><span id="grand">Rp0</span></div>
        <div><span id="change-label">Kembalian</span><strong id="change">Rp0</strong></div>
    </div>
</div>
<button class="btn">Simpan penjualan</button> <a class="btn ghost" href="{{ route('sales.index') }}">Batal</a>
</form>
<script>
window.PRODUCTS = @json($products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'unit' => $p->unit, 'price' => $p->selling_price, 'cost' => $p->average_cost, 'stock' => $p->stock])->values());
window.OLD_ITEMS = @json(old('items', []));
</script>
@endsection
