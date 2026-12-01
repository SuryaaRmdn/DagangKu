@extends('layouts.app')
@section('title', 'Prive')
@section('content')
<div class="page-head"><div><h1>Prive</h1><p>Uang usaha yang diambil pemilik untuk keperluan pribadi. Prive mengurangi kas, tetapi bukan biaya dan tidak mengurangi laba.</p></div>
    <a class="btn ghost" target="_blank" href="{{ route('reports.export', ['type' => 'prive', 'from' => $from, 'to' => $to, 'format' => 'pdf']) }}">PDF</a></div>
<div class="grid g2" style="margin-bottom:16px">
    <div class="stat"><div class="k">Total prive sepanjang waktu</div><div class="v">@rp($totalAll)</div></div>
    <div class="stat"><div class="k">Prive pada periode terpilih</div><div class="v">@rp($totalPeriod)</div></div>
</div>
<div class="card">
    <h2>Catat prive</h2>
    <form method="post" action="{{ route('drawings.store') }}" style="margin-top:12px">@csrf
        <div class="row">
            <div class="f"><label for="date">Tanggal</label><input id="date" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
            <div class="f"><label for="amount">Nominal (Rp)</label><input id="amount" type="number" step="any" min="1" name="amount" value="{{ old('amount') }}" required></div>
            <div class="f"><label for="payment_method">Metode</label><select id="payment_method" name="payment_method">@foreach (['tunai' => 'Tunai', 'transfer' => 'Transfer', 'lainnya' => 'Lainnya'] as $k => $v)<option value="{{ $k }}" @selected(old('payment_method') === $k)>{{ $v }}</option>@endforeach</select></div>
        </div>
        <div class="f"><label for="note">Keterangan</label><input id="note" name="note" value="{{ old('note') }}" placeholder="mis. Kebutuhan rumah tangga"></div>
        <button class="btn">Simpan prive</button>
    </form>
</div>
@include('partials.period')
<div class="card"><div class="tw"><table>
    <thead><tr><th>Tanggal</th><th>Metode</th><th>Keterangan</th><th class="r">Nominal</th><th></th></tr></thead>
    <tbody>
    @forelse ($drawings as $d)
        <tr><td>@tgl($d->date)</td><td>{{ ucfirst($d->payment_method) }}</td><td>{{ $d->note ?: '-' }}</td><td class="r">@rp($d->amount)</td>
            <td class="r">@if ($d->status === 'completed')
                <form method="post" action="{{ route('drawings.cancel', $d) }}" data-confirm="Batalkan catatan prive ini?">@csrf<button class="btn ghost danger sm">Batalkan</button></form>
            @else<span class="badge bad">Batal</span>@endif</td></tr>
    @empty
        <tr><td colspan="5" class="empty">Belum ada prive pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $drawings->links() }}</div>
@endsection
