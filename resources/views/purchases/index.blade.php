@extends('layouts.app')
@section('title', 'Pembelian')
@section('content')
<div class="page-head"><div><h1>Pembelian stok</h1><p>Pembelian menambah stok dan memperbarui biaya rata-rata, bukan langsung menjadi biaya.</p></div>
    <div style="display:flex;gap:8px"><a class="btn" href="{{ route('purchases.create') }}">Catat pembelian</a><a class="btn ghost" href="{{ route('reports.export', ['type' => 'pembelian', 'from' => $from, 'to' => $to]) }}">Ekspor CSV</a><a class="btn ghost" target="_blank" href="{{ route('reports.export', ['type' => 'pembelian', 'from' => $from, 'to' => $to, 'format' => 'pdf']) }}">PDF</a></div></div>
@include('partials.period')
<div class="card"><div class="tw"><table>
    <thead><tr><th>Tanggal</th><th>Pemasok</th><th>Referensi</th><th class="r">Item</th><th class="r">Total</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($purchases as $p)
        <tr><td><a href="{{ route('purchases.show', $p) }}">@tgl($p->date)</a></td><td>{{ $p->supplier ?: '-' }}@if ($p->payment_type === 'utang') <span class="badge warn">Utang</span>@endif</td><td>{{ $p->reference_no ?: '-' }}</td>
            <td class="r">{{ $p->items_count }}</td><td class="r">@rp($p->total)</td>
            <td><span class="badge {{ $p->status === 'completed' ? 'ok' : 'bad' }}">{{ $p->status === 'completed' ? 'Selesai' : 'Batal' }}</span></td></tr>
    @empty
        <tr><td colspan="6" class="empty">Belum ada pembelian pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $purchases->links() }}</div>
@endsection
