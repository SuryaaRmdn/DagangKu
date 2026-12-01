@extends('layouts.app')
@section('title', $supplier->name)
@section('content')
<div class="page-head"><div><h1>{{ $supplier->name }}</h1><p>{{ $supplier->phone ?: 'Tanpa telepon' }}@if ($supplier->address) · {{ $supplier->address }}@endif</p></div>
    <div style="display:flex;gap:8px"><a class="btn ghost" href="{{ route('suppliers.edit', $supplier) }}">Ubah</a><a class="btn ghost" href="{{ route('suppliers.index') }}">Kembali</a></div></div>
<div class="grid g2" style="margin-bottom:16px">
    <div class="stat"><div class="k">Total pembelian</div><div class="v">@rp($totalBought)</div></div>
    <div class="stat"><div class="k">Sisa utang</div><div class="v {{ $owed > 0 ? 'neg' : '' }}">@rp($owed)</div></div>
</div>
<div class="card"><h2>Pembelian terakhir</h2><div class="tw"><table>
    <thead><tr><th>Referensi</th><th>Tanggal</th><th>Metode</th><th class="r">Total</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($purchases as $p)
        <tr><td><a href="{{ route('purchases.show', $p) }}">{{ $p->reference_no ?: '#' . $p->id }}</a></td><td>@tgl($p->date)</td><td>{{ $p->payment_type === 'utang' ? 'Utang' : 'Tunai' }}</td><td class="r">@rp($p->total)</td>
            <td><span class="badge {{ $p->status === 'completed' ? 'ok' : 'bad' }}">{{ $p->status === 'completed' ? 'Selesai' : 'Batal' }}</span></td></tr>
    @empty
        <tr><td colspan="5" class="empty">Belum ada pembelian untuk pemasok ini.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
@endsection
