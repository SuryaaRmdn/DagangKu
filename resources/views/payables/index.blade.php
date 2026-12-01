@extends('layouts.app')
@section('title', 'Utang')
@section('content')
<div class="page-head"><div><h1>Utang usaha</h1><p>Pembelian kredit yang belum Anda bayar lunas ke pemasok.</p></div>
    <div style="display:flex;gap:8px"><a class="btn" href="{{ route('purchases.create') }}">Catat pembelian utang</a><a class="btn ghost" target="_blank" href="{{ route('reports.export', ['type' => 'utang', 'format' => 'pdf']) }}">PDF</a></div></div>
<div class="grid g3" style="margin-bottom:16px">
    <div class="stat"><div class="k">Total sisa utang</div><div class="v">@rp($summary['outstanding'])</div><div class="h">{{ $summary['open_count'] }} transaksi belum lunas</div></div>
    <div class="stat"><div class="k">Lewat jatuh tempo</div><div class="v {{ $summary['overdue_count'] ? 'neg' : '' }}">@rp($summary['overdue_amount'])</div><div class="h">{{ $summary['overdue_count'] }} transaksi</div></div>
</div>
<form method="get" class="filters">
    <div class="f"><label for="q">Cari referensi atau pemasok</label><input id="q" name="q" value="{{ request('q') }}"></div>
    <div class="f"><label for="status">Status</label><select id="status" name="status">
        @foreach (['belum' => 'Belum lunas', 'jatuh_tempo' => 'Lewat jatuh tempo', 'lunas' => 'Lunas', 'semua' => 'Semua'] as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="f s"><button class="btn">Terapkan</button></div>
</form>
<div class="card"><div class="tw"><table>
    <thead><tr><th>Referensi</th><th>Pemasok</th><th>Tanggal</th><th>Jatuh tempo</th><th class="r">Total</th><th class="r">Sisa</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($purchases as $p)
        <tr><td><a href="{{ route('payables.show', $p) }}">{{ $p->reference_no ?: '#' . $p->id }}</a></td><td>{{ $p->supplier ?: '-' }}</td><td>@tgl($p->date)</td><td>@tgl($p->due_date)</td>
            <td class="r">@rp($p->total)</td><td class="r">@rp($p->outstanding())</td>
            <td>@if ($p->outstanding() <= 0)<span class="badge ok">Lunas</span>@elseif ($p->isOverdue())<span class="badge bad">Jatuh tempo</span>@else<span class="badge warn">Belum lunas</span>@endif</td></tr>
    @empty
        <tr><td colspan="7" class="empty">Tidak ada utang pada filter ini.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $purchases->links() }}</div>
@endsection
