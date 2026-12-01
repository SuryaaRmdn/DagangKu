@extends('layouts.app')
@section('title', 'Modal')
@section('content')
<div class="page-head"><div><h1>Modal usaha</h1><p>Setoran modal menambah dana usaha, tetapi bukan omzet dan bukan laba.</p></div></div>
<div class="grid g2" style="margin-bottom:16px">
    <div class="stat"><div class="k">Total modal yang pernah disetor</div><div class="v">@rp($totalAll)</div></div>
    <div class="stat"><div class="k">Setoran pada periode terpilih</div><div class="v">@rp($totalPeriod)</div></div>
</div>
<div class="card">
    <h2>Catat setoran modal</h2>
    <form method="post" action="{{ route('capitals.store') }}" style="margin-top:12px">@csrf
        <div class="row">
            <div class="f"><label for="date">Tanggal</label><input id="date" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required></div>
            <div class="f"><label for="type">Jenis</label><select id="type" name="type"><option value="awal" @selected(old('type') === 'awal')>Modal awal</option><option value="tambahan" @selected(old('type', 'tambahan') === 'tambahan')>Tambahan modal</option></select></div>
            <div class="f"><label for="amount">Nominal (Rp)</label><input id="amount" type="number" step="any" min="1" name="amount" value="{{ old('amount') }}" required></div>
            <div class="f"><label for="source">Sumber modal</label><input id="source" name="source" value="{{ old('source') }}" placeholder="mis. Tabungan pribadi"></div>
        </div>
        <div class="f"><label for="note">Keterangan</label><input id="note" name="note" value="{{ old('note') }}"></div>
        <button class="btn">Simpan modal</button>
    </form>
</div>
@include('partials.period')
<div class="card"><div class="tw"><table>
    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Sumber</th><th>Keterangan</th><th class="r">Nominal</th><th></th></tr></thead>
    <tbody>
    @forelse ($capitals as $c)
        <tr><td>@tgl($c->date)</td><td>{{ $c->type === 'awal' ? 'Modal awal' : 'Tambahan' }}</td><td>{{ $c->source ?: '-' }}</td><td>{{ $c->note ?: '-' }}</td>
            <td class="r">@rp($c->amount)</td>
            <td class="r">@if ($c->status === 'completed')
                <form method="post" action="{{ route('capitals.cancel', $c) }}" data-confirm="Batalkan catatan modal ini?">@csrf<button class="btn ghost danger sm">Batalkan</button></form>
            @else <span class="badge bad">Batal</span> @endif</td></tr>
    @empty
        <tr><td colspan="6" class="empty">Belum ada catatan modal pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $capitals->links() }}</div>
@endsection
