@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-head">
    <div><h1>Dashboard</h1><p>Ringkasan usaha periode {{ \App\Support\Fmt::date($from) }} – {{ \App\Support\Fmt::date($to) }}</p></div>
    <div style="display:flex;gap:8px"><a class="btn" href="{{ route('sales.create') }}">Catat penjualan</a><a class="btn ghost" href="{{ route('purchases.create') }}">Catat pembelian</a></div>
</div>
@include('partials.period')

<div class="ledger">
    <div class="eq">
        Omzet bersih &nbsp; @rp($s['omzet'])<br>
        HPP barang terjual &nbsp; −@rp($s['hpp'])<br>
        Biaya operasional &nbsp; −@rp($s['opex'])
    </div>
    <div>
        <div class="k">{{ $s['net'] >= 0 ? 'Laba bersih' : 'Rugi' }}
            <span class="tag {{ $s['net'] >= 0 ? 'up' : 'down' }}">{{ $s['net'] >= 0 ? 'Untung' : 'Rugi' }}</span></div>
        <div class="big">@rp($s['net'] >= 0 ? $s['net'] : $s['loss'])</div>
        <div class="k">Margin laba bersih {{ \App\Support\Fmt::pct($s['margin']) }}</div>
    </div>
</div>

<div class="grid g4" style="margin-top:14px">
    <div class="stat"><div class="k">Omzet hari ini</div><div class="v">@rp($omzetToday)</div></div>
    <div class="stat"><div class="k">Laba kotor</div><div class="v">@rp($s['gross'])</div><div class="h">Omzet − HPP</div></div>
    <div class="stat"><div class="k">Pengeluaran operasional</div><div class="v">@rp($s['opex'])</div></div>
    <div class="stat"><div class="k">HPP (estimasi)</div><div class="v">@rp($s['hpp'])</div><div class="h">Rata-rata tertimbang</div></div>
    <div class="stat"><div class="k">Transaksi penjualan</div><div class="v">{{ $s['sales_count'] }}</div></div>
    <div class="stat"><div class="k">Transaksi pembelian</div><div class="v">{{ $s['purchase_count'] }}</div></div>
    <div class="stat"><div class="k">Produk aktif</div><div class="v">{{ $productCount }}</div></div>
    <div class="stat"><div class="k">Piutang belum tertagih</div><div class="v">@rp($ar['outstanding'])</div><div class="h"><a href="{{ route('receivables.index') }}">{{ $ar['overdue_count'] }} lewat jatuh tempo</a></div></div>
    <div class="stat"><div class="k">Utang ke pemasok</div><div class="v">@rp($ap['outstanding'])</div><div class="h"><a href="{{ route('payables.index') }}">{{ $ap['overdue_count'] }} lewat jatuh tempo</a></div></div>
    <div class="stat"><div class="k">Stok perlu perhatian</div><div class="v {{ $low->count() ? 'neg' : '' }}">{{ $low->count() }}</div></div>
</div>

<div class="card" style="margin-top:16px">
    <h2>Omzet, pengeluaran, dan laba per tanggal</h2>
    <div class="legend"><span><i style="background:var(--blue)"></i>Omzet</span><span><i style="background:var(--amber)"></i>Pengeluaran operasional</span><span><i style="background:var(--green)"></i>Laba bersih</span></div>
    <div class="chart" data-chart='@json($chart)'></div>
</div>

<div class="grid g2" style="margin-top:16px">
    <div class="card" style="margin:0">
        <h2>Transaksi terbaru</h2>
        @forelse ($recent as $t)
            <div style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid var(--line)">
                <div><a href="{{ $t['url'] }}">{{ $t['label'] }}</a><div class="small muted">{{ $t['type'] }} · @tgl($t['date'])
                    @if ($t['status'] !== 'completed') <span class="badge bad">Batal</span> @endif</div></div>
                <div class="money {{ $t['sign'] === '+' ? 'pos' : '' }}">{{ $t['sign'] }}@rp($t['amount'])</div>
            </div>
        @empty
            <div class="empty">Belum ada transaksi. Mulai dengan <a href="{{ route('sales.create') }}">mencatat penjualan</a>.</div>
        @endforelse
    </div>
    <div class="card" style="margin:0">
        <h2>Peringatan stok</h2>
        @forelse ($low->take(8) as $p)
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line)">
                <a href="{{ route('products.adjust.form', $p) }}">{{ $p->name }}</a>
                <span><span class="badge {{ $p->stock_status === 'habis' ? 'bad' : 'warn' }}">{{ ucfirst($p->stock_status) }}</span> @num($p->stock) {{ $p->unit }}</span>
            </div>
        @empty
            <div class="empty">Semua stok masih aman.</div>
        @endforelse
    </div>
</div>
@endsection
