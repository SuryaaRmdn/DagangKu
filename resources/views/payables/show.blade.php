@extends('layouts.app')
@section('title', 'Utang ' . ($purchase->reference_no ?: '#' . $purchase->id))
@section('content')
<div class="page-head"><div><h1>Utang {{ ($purchase->reference_no ?: '#' . $purchase->id) }}</h1><p>{{ $purchase->supplier ?: 'Tanpa pemasok' }} · @tgl($purchase->date)
    @if ($outstanding <= 0)<span class="badge ok">Lunas</span>@elseif ($purchase->isOverdue())<span class="badge bad">Lewat jatuh tempo</span>@endif</p></div>
    <div style="display:flex;gap:8px"><a class="btn ghost" href="{{ route('purchases.show', $purchase) }}">Lihat pembelian</a><a class="btn ghost" href="{{ route('payables.index') }}">Kembali</a></div></div>
<div class="grid g4" style="margin-bottom:16px">
    <div class="stat"><div class="k">Total pembelian</div><div class="v">@rp($purchase->total)</div></div>
    <div class="stat"><div class="k">Uang muka</div><div class="v">@rp($purchase->paid_amount)</div></div>
    <div class="stat"><div class="k">Pembayaran + potongan retur</div><div class="v">@rp($paid + $offset)</div></div>
    <div class="stat"><div class="k">Sisa utang</div><div class="v {{ $outstanding > 0 ? 'neg' : 'pos' }}">@rp($outstanding)</div><div class="h">Jatuh tempo: @tgl($purchase->due_date)</div></div>
</div>
@if ($outstanding > 0)
<div class="card">
    <h2>Catat pembayaran</h2>
    <form method="post" action="{{ route('payables.pay', $purchase) }}" style="margin-top:12px">@csrf
        <div class="row">
            <div class="f"><label for="date">Tanggal</label><input id="date" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
            <div class="f"><label for="amount">Nominal (Rp)</label><input id="amount" type="number" step="any" min="1" max="{{ $outstanding }}" name="amount" value="{{ old('amount', $outstanding) }}" required></div>
            <div class="f"><label for="payment_method">Metode</label><select id="payment_method" name="payment_method">@foreach (['tunai' => 'Tunai', 'transfer' => 'Transfer', 'lainnya' => 'Lainnya'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div class="f"><label for="note">Catatan</label><input id="note" name="note" maxlength="255"></div>
        </div>
        <button class="btn">Simpan pembayaran</button>
    </form>
</div>
@endif
<div class="card"><h2>Riwayat pembayaran</h2><div class="tw"><table>
    <thead><tr><th>Tanggal</th><th>Metode</th><th>Catatan</th><th class="r">Nominal</th><th></th></tr></thead>
    <tbody>
    @forelse ($payments as $p)
        <tr><td>@tgl($p->date)</td><td>{{ ucfirst($p->payment_method) }}</td><td>{{ $p->note ?: '-' }}</td><td class="r">@rp($p->amount)</td>
            <td class="r">@if ($p->status === 'completed')
                <form method="post" action="{{ route('payables.cancel', $p) }}" data-confirm="Batalkan pembayaran ini?">@csrf<button class="btn ghost danger sm">Batalkan</button></form>
            @else<span class="badge bad">Batal</span>@endif</td></tr>
    @empty
        <tr><td colspan="5" class="empty">Belum ada pembayaran selain uang muka.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
@endsection
