@extends('layouts.app')
@section('title', 'Penyesuaian stok')
@section('content')
<div class="page-head"><div><h1>Penyesuaian stok</h1><p>{{ $product->name }} · stok sekarang <strong>@num($product->stock) {{ $product->unit }}</strong></p></div>
    <a class="btn ghost" href="{{ route('products.movements', $product) }}">Lihat riwayat stok</a></div>
<div class="card">
<form method="post" action="{{ route('products.adjust', $product) }}" data-confirm="Simpan penyesuaian stok ini?">
    @csrf
    <div class="row">
        <div class="f"><label for="mode">Cara penyesuaian</label>
            <select id="mode" name="mode"><option value="set" @selected(old('mode') === 'set')>Isi stok sebenarnya (hasil hitung fisik)</option><option value="change" @selected(old('mode') === 'change')>Tambah/kurangi jumlah</option></select></div>
        <div class="f"><label for="quantity">Jumlah</label><input id="quantity" type="number" step="any" name="quantity" value="{{ old('quantity') }}" required>
            <div class="hint">Cara "tambah/kurangi": isi angka negatif untuk mengurangi.</div></div>
        <div class="f"><label for="reason">Alasan</label>
            <select id="reason" name="reason">
                @foreach (['stok_opname' => 'Stok opname', 'rusak' => 'Barang rusak', 'hilang' => 'Barang hilang', 'kedaluwarsa' => 'Kedaluwarsa', 'koreksi' => 'Koreksi salah catat', 'lainnya' => 'Lainnya'] as $k => $v)
                    <option value="{{ $k }}" @selected(old('reason') === $k)>{{ $v }}</option>@endforeach
            </select></div>
    </div>
    <div class="f"><label for="note">Catatan</label><input id="note" name="note" maxlength="255" value="{{ old('note') }}"></div>
    <button class="btn">Simpan penyesuaian</button> <a class="btn ghost" href="{{ route('products.index') }}">Batal</a>
</form>
</div>
@endsection
