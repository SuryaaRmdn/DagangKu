@extends('layouts.app')
@section('title', 'Retur barang')
@section('content')
<div class="page-head"><div><h1>Retur barang</h1><p>Barang dikembalikan pelanggan, atau dikembalikan ke pemasok. Stok dan keuangan ikut menyesuaikan.</p></div>
    <div style="display:flex;gap:8px"><a class="btn" href="{{ route('returns.create') }}">Catat retur</a><a class="btn ghost" target="_blank" href="{{ route('reports.export', ['type' => 'retur', 'from' => $from, 'to' => $to, 'format' => 'pdf']) }}">PDF</a></div></div>
<form method="get" class="filters">
    <div class="f"><label for="from">Dari tanggal</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
    <div class="f"><label for="to">Sampai tanggal</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
    <div class="f"><label for="type">Jenis</label><select id="type" name="type"><option value="">Semua</option><option value="sale" @selected(request('type') === 'sale')>Retur penjualan</option><option value="purchase" @selected(request('type') === 'purchase')>Retur pembelian</option></select></div>
    <div class="f s"><button class="btn">Terapkan</button></div>
</form>
<div class="card"><div class="tw"><table>
    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Transaksi asal</th><th class="r">Nilai</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($returns as $r)
        <tr><td><a href="{{ route('returns.show', $r) }}">@tgl($r->date)</a></td><td>{{ $r->type === 'sale' ? 'Retur penjualan' : 'Retur pembelian' }}</td>
            <td>{{ $r->type === 'sale' ? ($r->sale->invoice_no ?? '-') : 'Pembelian #' . $r->purchase_id }}</td><td class="r">@rp($r->total)</td>
            <td><span class="badge {{ $r->status === 'completed' ? 'ok' : 'bad' }}">{{ $r->status === 'completed' ? 'Selesai' : 'Batal' }}</span></td></tr>
    @empty
        <tr><td colspan="5" class="empty">Belum ada retur pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $returns->links() }}</div>
@endsection
