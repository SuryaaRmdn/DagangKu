@extends('layouts.app')
@section('title', 'Detail pembelian')
@section('content')
<div class="page-head"><div><h1>Pembelian {{ $purchase->reference_no ?: '#' . $purchase->id }}</h1>
    <p>@tgl($purchase->date) · {{ $purchase->supplier ?: 'Tanpa pemasok' }}
        <span class="badge {{ $purchase->status === 'completed' ? 'ok' : 'bad' }}">{{ $purchase->status === 'completed' ? 'Selesai' : 'Dibatalkan' }}</span></p></div>
    <a class="btn ghost" href="{{ route('purchases.index') }}">Kembali</a></div>
<div class="card"><div class="tw"><table>
    <thead><tr><th>Produk</th><th class="r">Jumlah</th><th class="r">Harga beli</th><th class="r">Diskon</th><th class="r">Subtotal</th></tr></thead>
    <tbody>@foreach ($purchase->items as $i)
        <tr><td>{{ $i->product->name }}</td><td class="r">@num($i->quantity) {{ $i->product->unit }}</td><td class="r">@rp($i->unit_cost)</td><td class="r">@rp($i->discount)</td><td class="r">@rp($i->subtotal)</td></tr>
    @endforeach</tbody>
    <tfoot><tr><td colspan="4" class="r">Total</td><td class="r">@rp($purchase->total)</td></tr></tfoot>
</table></div>
@if ($purchase->note)<p class="muted">Catatan: {{ $purchase->note }}</p>@endif
@if ($purchase->status === 'cancelled')
    <p class="muted">Dibatalkan {{ $purchase->cancelled_at?->format('d/m/Y H:i') }}. Alasan: {{ $purchase->cancel_reason ?: '-' }}</p>
@endif
</div>
@if ($purchase->status === 'completed')
<div class="card">
    <h3>Utang dan retur</h3>
    @if ($purchase->isCredit())<p class="muted small">Pembelian ini diutang. Sisa utang: <strong>@rp($purchase->outstanding())</strong>@if ($purchase->due_date) · jatuh tempo @tgl($purchase->due_date)@endif</p>@endif
    <p style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 0">
        @if ($purchase->isCredit())<a class="btn ghost sm" href="{{ route('payables.show', $purchase) }}">Lihat utang &amp; pembayaran</a>@endif
        <a class="btn ghost sm" href="{{ route('returns.create', ['type' => 'purchase', 'ref' => $purchase->id]) }}">Retur ke pemasok</a>
    </p>
</div>
<div class="card">
    <h3>Batalkan pembelian</h3>
    <p class="muted small">Stok akan dikurangi kembali. Pembatalan ditolak jika stok barang ini sudah terjual. Catatan tetap tersimpan sebagai riwayat.</p>
    <form method="post" action="{{ route('purchases.cancel', $purchase) }}" class="filters" data-confirm="Batalkan pembelian ini? Stok akan dikoreksi.">@csrf
        <div class="f"><label for="reason">Alasan</label><input id="reason" name="reason" maxlength="255"></div>
        <div class="f s"><button class="btn danger">Batalkan pembelian</button></div>
    </form>
</div>
@endif
@endsection
