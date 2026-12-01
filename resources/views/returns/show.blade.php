@extends('layouts.app')
@section('title', 'Detail retur')
@section('content')
<div class="page-head"><div><h1>Retur {{ $return->type === 'sale' ? 'penjualan' : 'pembelian' }} #{{ $return->id }}</h1>
    <p>@tgl($return->date) · <span class="badge {{ $return->status === 'completed' ? 'ok' : 'bad' }}">{{ $return->status === 'completed' ? 'Selesai' : 'Dibatalkan' }}</span></p></div>
    <a class="btn ghost" href="{{ route('returns.index') }}">Kembali</a></div>
<div class="grid g3" style="margin-bottom:16px">
    <div class="stat"><div class="k">Nilai retur</div><div class="v">@rp($return->total)</div></div>
    <div class="stat"><div class="k">Memotong {{ $return->type === 'sale' ? 'piutang' : 'utang' }}</div><div class="v">@rp($return->offset_amount)</div></div>
    <div class="stat"><div class="k">{{ $return->type === 'sale' ? 'Dikembalikan ke pelanggan' : 'Diterima dari pemasok' }}</div><div class="v">@rp($return->refund_amount)</div><div class="h">{{ ucfirst($return->refund_method) }}</div></div>
</div>
<div class="card">
    <p class="muted small">Transaksi asal:
        @if ($return->type === 'sale' && $return->sale)<a href="{{ route('sales.show', $return->sale) }}">{{ $return->sale->invoice_no }}</a>
        @elseif ($return->type === 'purchase' && $return->purchase)<a href="{{ route('purchases.show', $return->purchase) }}">Pembelian #{{ $return->purchase_id }}</a>@else - @endif
        @if ($return->reason) · Alasan: {{ \App\Models\ProductReturn::REASONS[$return->reason] ?? $return->reason }}@endif
        @if ($return->note) · {{ $return->note }}@endif</p>
    <div class="tw"><table>
        <thead><tr><th>Produk</th><th class="r">Jumlah</th><th class="r">Nilai/unit</th><th class="r">Subtotal</th></tr></thead>
        <tbody>@foreach ($return->items as $i)
            <tr><td>{{ $i->product->name ?? '-' }}</td><td class="r">@num($i->quantity) {{ $i->product->unit ?? '' }}</td><td class="r">@rp($i->unit_value)</td><td class="r">@rp($i->subtotal)</td></tr>
        @endforeach</tbody>
        <tfoot><tr><td colspan="3" class="r">Total</td><td class="r">@rp($return->total)</td></tr></tfoot>
    </table></div>
</div>
@if ($return->status === 'completed')
<div class="card">
    <h3>Batalkan retur</h3>
    <p class="muted small">Stok dikembalikan seperti sebelum retur. Pembatalan ditolak bila stok tidak mencukupi.</p>
    <form method="post" action="{{ route('returns.cancel', $return) }}" class="filters" data-confirm="Batalkan retur ini?">@csrf
        <div class="f"><label for="reason">Alasan</label><input id="reason" name="reason" maxlength="255"></div>
        <div class="f s"><button class="btn danger">Batalkan retur</button></div>
    </form>
</div>
@else
<p class="muted">Dibatalkan {{ $return->cancelled_at?->format('d/m/Y H:i') }}. Alasan: {{ $return->cancel_reason ?: '-' }}</p>
@endif
@endsection
