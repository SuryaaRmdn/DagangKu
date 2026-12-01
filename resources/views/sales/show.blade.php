@extends('layouts.app')
@section('title', 'Bukti transaksi')
@section('content')
<div class="page-head noprint"><div><h1>{{ $sale->invoice_no }}</h1>
    <p><span class="badge {{ $sale->status === 'completed' ? 'ok' : 'bad' }}">{{ $sale->status === 'completed' ? 'Selesai' : 'Dibatalkan' }}</span></p></div>
    <div style="display:flex;gap:8px"><button class="btn" onclick="window.print()">Cetak bukti</button><a class="btn ghost" href="{{ route('sales.pdf', $sale) }}" target="_blank">PDF</a><a class="btn ghost" href="{{ route('sales.index') }}">Kembali</a></div></div>
<div class="card">
<div class="receipt">
    <div style="text-align:center"><strong>{{ $business->business_name }}</strong><br>
        @if ($business->address)<span class="small">{{ $business->address }}</span><br>@endif
        @if ($business->phone)<span class="small">{{ $business->phone }}</span>@endif</div>
    <hr>
    <div class="ln"><span>No.</span><span>{{ $sale->invoice_no }}</span></div>
    <div class="ln"><span>Tanggal</span><span>@tgl($sale->date)</span></div>
    @if ($sale->customer)<div class="ln"><span>Pelanggan</span><span>{{ $sale->customer->name }}</span></div>@endif
    <hr>
    @foreach ($sale->items as $i)
        <div>{{ $i->product->name }}</div>
        <div class="ln"><span>{{ \App\Support\Fmt::num($i->quantity) }} × @rp($i->unit_price)@if ($i->discount > 0) (−@rp($i->discount))@endif</span><span>@rp($i->subtotal)</span></div>
    @endforeach
    <hr>
    <div class="ln"><span>Subtotal</span><span>@rp($sale->subtotal)</span></div>
    @if ($sale->discount > 0)<div class="ln"><span>Diskon</span><span>−@rp($sale->discount)</span></div>@endif
    <div class="ln"><strong>Total</strong><strong>@rp($sale->total)</strong></div>
    @if ($sale->isCredit())
        <div class="ln"><span>Uang muka</span><span>@rp($sale->paid)</span></div>
        <div class="ln"><strong>Sisa piutang</strong><strong>@rp($sale->outstanding())</strong></div>
        @if ($sale->due_date)<div class="ln"><span>Jatuh tempo</span><span>@tgl($sale->due_date)</span></div>@endif
    @else
        <div class="ln"><span>Bayar ({{ $sale->payment_method }})</span><span>@rp($sale->paid)</span></div>
        <div class="ln"><span>Kembalian</span><span>@rp($sale->change_amount)</span></div>
    @endif
    <hr>
    <div style="text-align:center">Terima kasih</div>
    @if ($sale->status === 'cancelled')<div style="text-align:center;margin-top:8px"><strong>— DIBATALKAN —</strong></div>@endif
</div>
</div>
@if ($sale->status === 'completed')
<div class="card noprint">
    <h3>Piutang dan retur</h3>
    <p style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 0">
        @if ($sale->isCredit())<a class="btn ghost sm" href="{{ route('receivables.show', $sale) }}">Lihat piutang &amp; pembayaran</a>@endif
        <a class="btn ghost sm" href="{{ route('returns.create', ['type' => 'sale', 'ref' => $sale->id]) }}">Retur barang</a>
    </p>
</div>
<div class="card noprint">
    <h3>Batalkan transaksi</h3>
    <p class="muted small">Stok barang dikembalikan dan transaksi ditandai batal. Datanya tidak dihapus dan masuk jejak audit.</p>
    <form method="post" action="{{ route('sales.cancel', $sale) }}" class="filters" data-confirm="Batalkan penjualan ini? Stok akan dikembalikan.">@csrf
        <div class="f"><label for="reason">Alasan</label><input id="reason" name="reason" maxlength="255"></div>
        <div class="f s"><button class="btn danger">Batalkan penjualan</button></div>
    </form>
</div>
@else
<p class="muted noprint">Dibatalkan {{ $sale->cancelled_at?->format('d/m/Y H:i') }}. Alasan: {{ $sale->cancel_reason ?: '-' }}</p>
@endif
@endsection
