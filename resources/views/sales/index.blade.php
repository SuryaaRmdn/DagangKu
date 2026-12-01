@extends('layouts.app')
@section('title', 'Penjualan')
@section('content')
<div class="page-head"><div><h1>Penjualan</h1><p>Riwayat transaksi penjualan.</p></div>
    <div style="display:flex;gap:8px"><a class="btn" href="{{ route('sales.create') }}">Catat penjualan</a><a class="btn ghost" href="{{ route('reports.export', ['type' => 'penjualan', 'from' => $from, 'to' => $to]) }}">Ekspor CSV</a><a class="btn ghost" target="_blank" href="{{ route('reports.export', ['type' => 'penjualan', 'from' => $from, 'to' => $to, 'format' => 'pdf']) }}">PDF</a></div></div>
<form method="get" class="filters">
    <div class="f"><label for="from">Dari tanggal</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
    <div class="f"><label for="to">Sampai tanggal</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
    <div class="f"><label for="q">Nomor invoice</label><input id="q" name="q" value="{{ request('q') }}"></div>
    <div class="f"><label for="status">Status</label><select id="status" name="status"><option value="">Semua</option><option value="completed" @selected(request('status') === 'completed')>Selesai</option><option value="cancelled" @selected(request('status') === 'cancelled')>Batal</option></select></div>
    <div class="f s"><button class="btn">Terapkan</button></div>
</form>
<div class="card"><div class="tw"><table>
    <thead><tr><th>Invoice</th><th>Tanggal</th><th>Pelanggan</th><th>Metode</th><th class="r">Item</th><th class="r">Total</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($sales as $s)
        <tr><td><a href="{{ route('sales.show', $s) }}">{{ $s->invoice_no }}</a></td><td>@tgl($s->date)</td><td>{{ $s->customer->name ?? '-' }}</td><td>{{ $s->payment_method === 'piutang' ? 'Piutang' : ucfirst($s->payment_method) }}</td>
            <td class="r">{{ $s->items_count }}</td><td class="r">@rp($s->total)</td>
            <td><span class="badge {{ $s->status === 'completed' ? 'ok' : 'bad' }}">{{ $s->status === 'completed' ? 'Selesai' : 'Batal' }}</span></td></tr>
    @empty
        <tr><td colspan="7" class="empty">Belum ada penjualan pada periode ini. <a href="{{ route('sales.create') }}">Catat penjualan</a>.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $sales->links() }}</div>
@endsection
