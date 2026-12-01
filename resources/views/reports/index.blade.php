@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
<div class="page-head"><div><h1>Laporan</h1><p>Periode {{ \App\Support\Fmt::date($from) }} – {{ \App\Support\Fmt::date($to) }}. Hanya transaksi berstatus selesai yang dihitung.</p></div>
    <div style="display:flex;gap:8px" class="noprint">
        <a class="btn" target="_blank" href="{{ route('reports.pdf', ['from' => $from, 'to' => $to]) }}">Unduh PDF</a>
        <button class="btn ghost" onclick="window.print()">Cetak</button>
        @foreach (['penjualan', 'pembelian', 'pengeluaran', 'prive', 'piutang', 'utang', 'retur'] as $t)
            <a class="btn ghost" href="{{ route('reports.export', ['type' => $t, 'from' => $from, 'to' => $to]) }}">CSV {{ $t }}</a>
        @endforeach
    </div></div>
@include('partials.period')

<div class="grid g4" style="margin-bottom:16px">
    <div class="stat"><div class="k">Sisa piutang</div><div class="v">@rp($ar['outstanding'])</div><div class="h">{{ $ar['overdue_count'] }} lewat jatuh tempo</div></div>
    <div class="stat"><div class="k">Sisa utang</div><div class="v">@rp($ap['outstanding'])</div><div class="h">{{ $ap['overdue_count'] }} lewat jatuh tempo</div></div>
</div>
<div class="grid g2">
    <div class="card" style="margin:0">
        <h2>Laporan laba rugi sederhana</h2>
        <div class="tw"><table>
            <tbody>
                <tr><td>Omzet bersih (setelah diskon dan retur)</td><td class="r">@rp($s['omzet'])</td></tr>
                @if ($s['returns'] > 0)<tr><td class="small muted">termasuk potongan retur penjualan</td><td class="r small muted">−@rp($s['returns'])</td></tr>@endif
                <tr><td>HPP barang terjual</td><td class="r">−@rp($s['hpp'])</td></tr>
                <tr><td><strong>Laba kotor</strong></td><td class="r"><strong>@rp($s['gross'])</strong></td></tr>
                <tr><td>Biaya operasional</td><td class="r">−@rp($s['opex'])</td></tr>
            </tbody>
            <tfoot><tr><td>{{ $s['net'] >= 0 ? 'Laba bersih' : 'Rugi' }}</td><td class="r {{ $s['net'] >= 0 ? 'pos' : 'neg' }}">@rp($s['net'] >= 0 ? $s['net'] : $s['loss'])</td></tr>
                <tr><td class="small muted" style="font-weight:400">Margin laba bersih</td><td class="r small muted" style="font-weight:400">{{ \App\Support\Fmt::pct($s['margin']) }}</td></tr></tfoot>
        </table></div>
        <p class="small muted">Setoran modal, pembelian stok, dan prive tidak dihitung sebagai omzet atau biaya. Stok yang belum terjual tetap menjadi persediaan.</p>
    </div>
    <div class="card" style="margin:0">
        <h2>Ringkasan arus kas tercatat</h2>
        <div class="tw"><table>
            <tbody>
                <tr><td>Setoran modal</td><td class="r">@rp($cash['capital'])</td></tr>
                <tr><td>Penjualan tunai dan uang muka</td><td class="r">@rp($cash['sales'])</td></tr>
                <tr><td>Pembayaran piutang diterima</td><td class="r">@rp($cash['receivable_paid'])</td></tr>
                <tr><td>Pengembalian dari pemasok</td><td class="r">@rp($cash['purchase_refunds'])</td></tr>
                <tr><td><strong>Total kas masuk</strong></td><td class="r"><strong>@rp($cash['in'])</strong></td></tr>
                <tr><td>Pembelian tunai dan uang muka</td><td class="r">−@rp($cash['purchases'])</td></tr>
                <tr><td>Pembayaran utang</td><td class="r">−@rp($cash['payable_paid'])</td></tr>
                <tr><td>Pengeluaran operasional</td><td class="r">−@rp($cash['expenses'])</td></tr>
                <tr><td>Retur penjualan dikembalikan</td><td class="r">−@rp($cash['sale_refunds'])</td></tr>
                <tr><td>Prive (pengambilan pemilik)</td><td class="r">−@rp($cash['drawings'])</td></tr>
            </tbody>
            <tfoot><tr><td>Kas bersih periode</td><td class="r {{ $cash['net'] >= 0 ? 'pos' : 'neg' }}">@rp($cash['net'])</td></tr></tfoot>
        </table></div>
        <p class="small muted">Arus kas berbeda dari laba: pembelian stok mengurangi kas tetapi belum menjadi beban.</p>
    </div>
</div>

<div class="card" style="margin-top:16px">
    <h2>Grafik harian</h2>
    <div class="legend"><span><i style="background:var(--blue)"></i>Omzet</span><span><i style="background:var(--amber)"></i>Pengeluaran operasional</span><span><i style="background:var(--green)"></i>Laba bersih</span></div>
    <div class="chart" data-chart='@json($chart)'></div>
</div>

<div class="grid g2" style="margin-top:16px">
    <div class="card" style="margin:0">
        <h2>Produk terlaris</h2>
        <div class="tw"><table>
            <thead><tr><th>Produk</th><th class="r">Terjual</th><th class="r">Nilai</th></tr></thead>
            <tbody>
            @forelse ($top as $t)
                <tr><td>{{ $t->name }}</td><td class="r">@num($t->qty) {{ $t->unit }}</td><td class="r">@rp($t->value)</td></tr>
            @empty
                <tr><td colspan="3" class="empty">Belum ada penjualan.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="small muted">Nilai dihitung setelah diskon item, sebelum diskon transaksi.</p>
    </div>
    <div class="card" style="margin:0">
        <h2>Pengeluaran per kategori</h2>
        <div class="tw"><table>
            <tbody>
            @forelse ($expenseByCategory as $e)
                <tr><td>{{ $e->name }}</td><td class="r">@rp($e->total)</td></tr>
            @empty
                <tr><td class="empty">Belum ada pengeluaran.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</div>

<div class="card" style="margin-top:16px">
    <h2>Stok saat ini</h2>
    <p class="muted small">Nilai persediaan: <strong>@rp($stock['value'])</strong> · {{ $stock['low']->count() }} produk menipis atau habis</p>
    <div class="tw"><table>
        <thead><tr><th>Produk</th><th class="r">Stok</th><th class="r">Biaya rata-rata</th><th class="r">Nilai</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($stock['products'] as $p)
            <tr><td>{{ $p->name }}</td><td class="r">@num($p->stock) {{ $p->unit }}</td><td class="r">@rp($p->average_cost)</td><td class="r">@rp($p->stock_value)</td>
                <td><span class="badge {{ ['aman' => 'ok', 'menipis' => 'warn', 'habis' => 'bad'][$p->stock_status] }}">{{ ucfirst($p->stock_status) }}</span></td></tr>
        @empty
            <tr><td colspan="5" class="empty">Belum ada produk.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
