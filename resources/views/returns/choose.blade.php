@extends('layouts.app')
@section('title', 'Pilih transaksi retur')
@section('content')
<div class="page-head"><div><h1>Catat retur</h1><p>Pilih transaksi asal barang yang diretur.</p></div><a class="btn ghost" href="{{ route('returns.index') }}">Kembali</a></div>
<div class="grid g2">
    <div class="card" style="margin:0"><h2>Retur penjualan (dari pelanggan)</h2><div class="tw"><table><tbody>
        @forelse ($sales as $s)
            <tr><td><a href="{{ route('returns.create', ['type' => 'sale', 'ref' => $s->id]) }}">{{ $s->invoice_no }}</a><div class="small muted">@tgl($s->date) · {{ $s->customer->name ?? '-' }}</div></td><td class="r">@rp($s->total)</td></tr>
        @empty
            <tr><td class="empty">Belum ada penjualan.</td></tr>
        @endforelse
    </tbody></table></div></div>
    <div class="card" style="margin:0"><h2>Retur pembelian (ke pemasok)</h2><div class="tw"><table><tbody>
        @forelse ($purchases as $p)
            <tr><td><a href="{{ route('returns.create', ['type' => 'purchase', 'ref' => $p->id]) }}">{{ $p->reference_no ?: 'Pembelian #' . $p->id }}</a><div class="small muted">@tgl($p->date) · {{ $p->supplier ?: '-' }}</div></td><td class="r">@rp($p->total)</td></tr>
        @empty
            <tr><td class="empty">Belum ada pembelian.</td></tr>
        @endforelse
    </tbody></table></div></div>
</div>
<p class="muted small">Tidak ketemu? Buka transaksinya di menu Penjualan atau Pembelian lalu klik tombol retur.</p>
@endsection
