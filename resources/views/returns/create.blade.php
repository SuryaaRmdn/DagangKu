@extends('layouts.app')
@section('title', 'Form retur')
@section('content')
@php($isSale = $type === 'sale')
<div class="page-head"><div><h1>{{ $isSale ? 'Retur penjualan ' . $source->invoice_no : 'Retur pembelian ' . ($source->reference_no ?: '#' . $source->id) }}</h1>
    <p>Isi jumlah yang diretur. Kosongkan atau isi 0 untuk barang yang tidak diretur.</p></div><a class="btn ghost" href="{{ route('returns.create') }}">Ganti transaksi</a></div>
@if ($isSale && $source->isCredit())<div class="alert warn">Penjualan ini piutang. Nilai retur dipotongkan lebih dulu ke sisa piutang ({{ \App\Support\Fmt::rp($source->outstanding()) }}).</div>@endif
@if (! $isSale && $source->isCredit())<div class="alert warn">Pembelian ini diutang. Nilai retur dipotongkan lebih dulu ke sisa utang ({{ \App\Support\Fmt::rp($source->outstanding()) }}).</div>@endif
<form method="post" action="{{ route('returns.store') }}">@csrf
<input type="hidden" name="type" value="{{ $type }}">
<input type="hidden" name="{{ $isSale ? 'sale_id' : 'purchase_id' }}" value="{{ $source->id }}">
<div class="card">
    <div class="row">
        <div class="f"><label for="date">Tanggal retur</label><input id="date" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
        <div class="f"><label for="reason">Alasan</label><select id="reason" name="reason"><option value="">—</option>@foreach (\App\Models\ProductReturn::REASONS as $k => $v)<option value="{{ $k }}" @selected(old('reason') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="f"><label for="refund_method">{{ $isSale ? 'Uang dikembalikan lewat' : 'Uang dari pemasok lewat' }}</label><select id="refund_method" name="refund_method">@foreach (['tunai' => 'Tunai', 'transfer' => 'Transfer', 'lainnya' => 'Lainnya'] as $k => $v)<option value="{{ $k }}" @selected(old('refund_method') === $k)>{{ $v }}</option>@endforeach</select></div>
    </div>
    <div class="f"><label for="note">Catatan</label><input id="note" name="note" value="{{ old('note') }}" maxlength="500"></div>
</div>
<div class="card"><h2>Barang</h2><div class="tw"><table>
    <thead><tr><th>Produk</th><th class="r">Dibeli/dijual</th><th class="r">Bisa diretur</th><th class="r" style="width:150px">Jumlah retur</th></tr></thead>
    <tbody>
    @foreach ($lines as $n => $l)
        <tr>
            <td>{{ $l['item']->product->name ?? '-' }}
                <input type="hidden" name="items[{{ $n }}][{{ $isSale ? 'sale_item_id' : 'purchase_item_id' }}]" value="{{ $l['item']->id }}"></td>
            <td class="r">@num($l['item']->quantity) {{ $l['item']->product->unit ?? '' }}</td>
            <td class="r">@num($l['left'])</td>
            <td class="r"><input type="number" step="any" min="0" max="{{ $l['left'] }}" name="items[{{ $n }}][quantity]" value="{{ old('items.' . $n . '.quantity', 0) }}" @disabled($l['left'] <= 0)></td>
        </tr>
    @endforeach
    </tbody>
</table></div></div>
<button class="btn">Simpan retur</button> <a class="btn ghost" href="{{ route('returns.index') }}">Batal</a>
</form>
@endsection
