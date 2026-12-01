@extends('layouts.app')
@section('title', 'Riwayat stok')
@section('content')
<div class="page-head"><div><h1>Riwayat stok</h1><p>{{ $product->name }} · stok sekarang @num($product->stock) {{ $product->unit }}</p></div><a class="btn ghost" href="{{ route('products.index') }}">Kembali</a></div>
<div class="card"><div class="tw"><table>
    <thead><tr><th>Waktu</th><th>Jenis</th><th class="r">Perubahan</th><th class="r">Stok setelahnya</th><th>Catatan</th></tr></thead>
    <tbody>
    @forelse ($movements as $m)
        <tr><td>{{ $m->created_at->format('d/m/Y H:i') }}</td><td>{{ \App\Models\StockMovement::LABELS[$m->reference_type] ?? $m->reference_type }}</td>
            <td class="r {{ $m->quantity_change >= 0 ? 'pos' : 'neg' }}">{{ $m->quantity_change > 0 ? '+' : '' }}@num($m->quantity_change)</td>
            <td class="r">@num($m->stock_after)</td><td>{{ $m->note }}</td></tr>
    @empty
        <tr><td colspan="5" class="empty">Belum ada perubahan stok.</td></tr>
    @endforelse
    </tbody>
</table></div>{{ $movements->links() }}</div>
@endsection
