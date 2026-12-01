@extends('layouts.app')
@section('title', 'Pengeluaran')
@section('content')
<div class="page-head"><div><h1>Pengeluaran operasional</h1><p>Biaya seperti listrik, sewa, dan upah. Pembelian stok dicatat di menu Pembelian.</p></div>
    <div style="display:flex;gap:8px"><a class="btn" href="{{ route('expenses.create') }}">Catat pengeluaran</a><a class="btn ghost" href="{{ route('reports.export', ['type' => 'pengeluaran', 'from' => $from, 'to' => $to]) }}">Ekspor CSV</a></div></div>
<form method="get" class="filters">
    <div class="f"><label for="from">Dari tanggal</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
    <div class="f"><label for="to">Sampai tanggal</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
    <div class="f"><label for="category">Kategori</label><select id="category" name="category"><option value="">Semua</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="f s"><button class="btn">Terapkan</button></div>
</form>
<div class="stat" style="margin-bottom:14px"><div class="k">Total pengeluaran (tidak termasuk yang batal)</div><div class="v">@rp($total)</div></div>
<div class="card"><div class="tw"><table>
    <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Metode</th><th class="r">Nominal</th><th></th></tr></thead>
    <tbody>
    @forelse ($expenses as $e)
        <tr><td>@tgl($e->date)</td><td>{{ $e->category->name ?? '-' }}</td>
            <td>{{ $e->note ?: '-' }} @if ($e->receipt_path)<a class="small" target="_blank" href="{{ asset('storage/' . $e->receipt_path) }}">bukti</a>@endif</td>
            <td>{{ ucfirst($e->payment_method) }}</td><td class="r">@rp($e->amount)</td>
            <td class="r" style="white-space:nowrap">
                @if ($e->status === 'completed')
                    <a class="btn ghost sm" href="{{ route('expenses.edit', $e) }}">Ubah</a>
                    <form method="post" action="{{ route('expenses.cancel', $e) }}" data-confirm="Batalkan catatan pengeluaran ini?" style="display:inline">@csrf<button class="btn ghost danger sm">Batalkan</button></form>
                @else<span class="badge bad">Batal</span>@endif
            </td></tr>
    @empty
        <tr><td colspan="6" class="empty">Belum ada pengeluaran pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $expenses->links() }}</div>
@endsection
