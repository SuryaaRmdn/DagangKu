@extends('layouts.app')
@section('title', $customer->name)
@section('content')
<div class="page-head"><div><h1>{{ $customer->name }}</h1><p>{{ $customer->phone ?: 'Tanpa telepon' }}@if ($customer->address) · {{ $customer->address }}@endif</p></div>
    <div style="display:flex;gap:8px"><a class="btn ghost" href="{{ route('customers.edit', $customer) }}">Ubah</a><a class="btn ghost" href="{{ route('customers.index') }}">Kembali</a></div></div>
<div class="grid g2" style="margin-bottom:16px">
    <div class="stat"><div class="k">Total belanja</div><div class="v">@rp($totalBought)</div></div>
    <div class="stat"><div class="k">Sisa piutang</div><div class="v {{ $owed > 0 ? 'neg' : '' }}">@rp($owed)</div></div>
</div>
<div class="card"><h2>Penjualan terakhir</h2><div class="tw"><table>
    <thead><tr><th>Invoice</th><th>Tanggal</th><th>Metode</th><th class="r">Total</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($sales as $s)
        <tr><td><a href="{{ route('sales.show', $s) }}">{{ $s->invoice_no }}</a></td><td>@tgl($s->date)</td><td>{{ $s->payment_method === 'piutang' ? 'Piutang' : ucfirst($s->payment_method) }}</td><td class="r">@rp($s->total)</td>
            <td><span class="badge {{ $s->status === 'completed' ? 'ok' : 'bad' }}">{{ $s->status === 'completed' ? 'Selesai' : 'Batal' }}</span></td></tr>
    @empty
        <tr><td colspan="5" class="empty">Belum ada penjualan untuk pelanggan ini.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
@endsection
