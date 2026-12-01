@extends('layouts.app')
@section('title', 'Riwayat')
@section('content')
<div class="page-head"><div><h1>Riwayat</h1><p>Jejak aktivitas penting dan perubahan stok. Transaksi yang dibatalkan tidak dihapus.</p></div></div>
<div class="chips">
    <a href="{{ route('history', ['tab' => 'aktivitas']) }}" @if ($tab === 'aktivitas') style="background:var(--blue);color:#fff" @endif>Aktivitas</a>
    <a href="{{ route('history', ['tab' => 'stok']) }}" @if ($tab === 'stok') style="background:var(--blue);color:#fff" @endif>Perubahan stok</a>
</div>
<div class="card"><div class="tw">
@if ($tab === 'aktivitas')
    <table><thead><tr><th>Waktu</th><th>Aksi</th><th>Keterangan</th></tr></thead><tbody>
    @forelse ($logs as $l)
        <tr><td style="white-space:nowrap">{{ $l->created_at->format('d/m/Y H:i') }}</td><td><span class="badge">{{ $l->action }}</span></td><td>{{ $l->description }}</td></tr>
    @empty
        <tr><td colspan="3" class="empty">Belum ada aktivitas tercatat.</td></tr>
    @endforelse</tbody></table>
    {{ $logs->links() }}
@else
    <table><thead><tr><th>Waktu</th><th>Produk</th><th>Jenis</th><th class="r">Perubahan</th><th class="r">Stok setelahnya</th><th>Catatan</th></tr></thead><tbody>
    @forelse ($movements as $m)
        <tr><td style="white-space:nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</td><td>{{ $m->product->name ?? '-' }}</td><td>{{ \App\Models\StockMovement::LABELS[$m->reference_type] ?? $m->reference_type }}</td>
            <td class="r {{ $m->quantity_change >= 0 ? 'pos' : 'neg' }}">{{ $m->quantity_change > 0 ? '+' : '' }}@num($m->quantity_change)</td><td class="r">@num($m->stock_after)</td><td>{{ $m->note }}</td></tr>
    @empty
        <tr><td colspan="6" class="empty">Belum ada perubahan stok.</td></tr>
    @endforelse</tbody></table>
    {{ $movements->links() }}
@endif
</div></div>
@endsection
