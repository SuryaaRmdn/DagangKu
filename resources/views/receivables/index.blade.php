@extends('layouts.app')
@section('title', 'Piutang')
@section('content')
<div class="page-head"><div><h1>Piutang usaha</h1><p>Tagihan dari penjualan yang belum dibayar lunas oleh pelanggan.</p></div>
    <div style="display:flex;gap:8px"><a class="btn" href="{{ route('sales.create') }}">Catat penjualan piutang</a><a class="btn ghost" target="_blank" href="{{ route('reports.export', ['type' => 'piutang', 'format' => 'pdf']) }}">PDF</a></div></div>
<div class="grid g3" style="margin-bottom:16px">
    <div class="stat"><div class="k">Total sisa piutang</div><div class="v">@rp($summary['outstanding'])</div><div class="h">{{ $summary['open_count'] }} transaksi belum lunas</div></div>
    <div class="stat"><div class="k">Lewat jatuh tempo</div><div class="v {{ $summary['overdue_count'] ? 'neg' : '' }}">@rp($summary['overdue_amount'])</div><div class="h">{{ $summary['overdue_count'] }} transaksi</div></div>
</div>
<form method="get" class="filters">
    <div class="f"><label for="q">Cari invoice atau pelanggan</label><input id="q" name="q" value="{{ request('q') }}"></div>
    <div class="f"><label for="status">Status</label><select id="status" name="status">
        @foreach (['belum' => 'Belum lunas', 'jatuh_tempo' => 'Lewat jatuh tempo', 'lunas' => 'Lunas', 'semua' => 'Semua'] as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="f s"><button class="btn">Terapkan</button></div>
</form>
<div class="card"><div class="tw"><table>
    <thead><tr><th>Invoice</th><th>Pelanggan</th><th>Tanggal</th><th>Jatuh tempo</th><th class="r">Total</th><th class="r">Sisa</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($sales as $s)
        <tr><td><a href="{{ route('receivables.show', $s) }}">{{ $s->invoice_no }}</a></td><td>{{ $s->customer->name ?? '-' }}</td><td>@tgl($s->date)</td><td>@tgl($s->due_date)</td>
            <td class="r">@rp($s->total)</td><td class="r">@rp($s->outstanding())</td>
            <td>@if ($s->outstanding() <= 0)<span class="badge ok">Lunas</span>@elseif ($s->isOverdue())<span class="badge bad">Jatuh tempo</span>@else<span class="badge warn">Belum lunas</span>@endif</td></tr>
    @empty
        <tr><td colspan="7" class="empty">Tidak ada piutang pada filter ini.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $sales->links() }}</div>
@endsection
