@extends('layouts.app')
@section('title', 'Kalkulator')
@section('content')
<div class="page-head"><div><h1>Kalkulator keuangan</h1><p>Hitung cepat tanpa menyimpan data. Hasil langsung berubah saat Anda mengetik.</p></div></div>
<div class="tabs" role="tablist">
    @foreach (['modal' => 'Modal', 'biaya' => 'Pengeluaran', 'harga' => 'Harga jual', 'diskon' => 'Diskon', 'laba' => 'Laba/rugi', 'margin' => 'Margin', 'kembalian' => 'Kembalian', 'impas' => 'Titik impas'] as $k => $v)
        <button type="button" data-tab="{{ $k }}" class="{{ $loop->first ? 'on' : '' }}">{{ $v }}</button>
    @endforeach
</div>

<div class="card">
<form class="calc on" data-calc="modal">
    <h2>Kalkulator modal</h2><p class="muted small">Bandingkan modal yang disetor dengan kebutuhan dana.</p>
    <div class="row">
        <div class="f"><label>Modal awal (Rp)</label><input type="number" name="awal" min="0" step="any" value="0"></div>
        <div class="f"><label>Tambahan modal (Rp)</label><input type="number" name="tambahan" min="0" step="any" value="0"></div>
        <div class="f"><label>Sewa/tempat (Rp)</label><input type="number" name="sewa" min="0" step="any" value="0"></div>
        <div class="f"><label>Peralatan (Rp)</label><input type="number" name="alat" min="0" step="any" value="0"></div>
        <div class="f"><label>Stok barang awal (Rp)</label><input type="number" name="stok" min="0" step="any" value="0"></div>
        <div class="f"><label>Biaya lain (Rp)</label><input type="number" name="lain" min="0" step="any" value="0"></div>
    </div><div class="result"></div>
</form>

<form class="calc" data-calc="biaya">
    <h2>Kalkulator pengeluaran</h2><p class="muted small">Tulis satu biaya per baris: nama lalu nominal. Biaya dengan nama sama dijumlahkan.</p>
    <div class="f"><label>Daftar biaya</label><textarea name="daftar" rows="6" placeholder="Listrik 150000&#10;Transportasi 40000&#10;Transportasi 35000"></textarea></div>
    <div class="result"></div>
</form>

<form class="calc" data-calc="harga">
    <h2>Kalkulator harga jual</h2><p class="muted small">Margin dihitung dari harga jual, markup dihitung dari biaya.</p>
    <div class="row">
        <div class="f"><label>HPP per unit (Rp)</label><input type="number" name="hpp" min="0" step="any" value="0"></div>
        <div class="f"><label>Biaya terkait per unit (Rp)</label><input type="number" name="biaya" min="0" step="any" value="0"></div>
        <div class="f"><label>Dasar target</label><select name="mode"><option value="margin">Margin (%)</option><option value="markup">Markup (%)</option></select></div>
        <div class="f"><label>Target (%)</label><input type="number" name="persen" min="0" step="any" value="20"></div>
    </div><div class="result"></div>
</form>

<form class="calc" data-calc="diskon">
    <h2>Kalkulator diskon</h2><p class="muted small">Isi persen atau potongan rupiah. Jika potongan diisi, potongan yang dipakai.</p>
    <div class="row">
        <div class="f"><label>Harga awal (Rp)</label><input type="number" name="harga" min="0" step="any" value="0"></div>
        <div class="f"><label>Diskon (%)</label><input type="number" name="persen" min="0" max="100" step="any" value="0"></div>
        <div class="f"><label>Potongan (Rp)</label><input type="number" name="potongan" min="0" step="any" value="0"></div>
    </div><div class="result"></div>
</form>

<form class="calc" data-calc="laba">
    <h2>Kalkulator laba/rugi</h2>
    <div class="row">
        <div class="f"><label>Omzet bersih (Rp)</label><input type="number" name="omzet" min="0" step="any" value="700000"></div>
        <div class="f"><label>HPP (Rp)</label><input type="number" name="hpp" min="0" step="any" value="400000"></div>
        <div class="f"><label>Biaya operasional (Rp)</label><input type="number" name="opex" min="0" step="any" value="150000"></div>
    </div><div class="result"></div>
</form>

<form class="calc" data-calc="margin">
    <h2>Kalkulator margin</h2>
    <div class="row">
        <div class="f"><label>Laba (Rp)</label><input type="number" name="laba" step="any" value="150000"></div>
        <div class="f"><label>Omzet (Rp)</label><input type="number" name="omzet" min="0" step="any" value="700000"></div>
    </div><div class="result"></div>
</form>

<form class="calc" data-calc="kembalian">
    <h2>Kalkulator kembalian</h2>
    <div class="row">
        <div class="f"><label>Total tagihan (Rp)</label><input type="number" name="tagihan" min="0" step="any" value="0"></div>
        <div class="f"><label>Uang diterima (Rp)</label><input type="number" name="diterima" min="0" step="any" value="0"></div>
    </div><div class="result"></div>
</form>

<form class="calc" data-calc="impas">
    <h2>Kalkulator titik impas</h2><p class="muted small">Berapa unit yang harus terjual agar biaya tetap tertutup.</p>
    <div class="row">
        <div class="f"><label>Biaya tetap per periode (Rp)</label><input type="number" name="tetap" min="0" step="any" value="0"></div>
        <div class="f"><label>Harga jual per unit (Rp)</label><input type="number" name="harga" min="0" step="any" value="0"></div>
        <div class="f"><label>Biaya variabel per unit (Rp)</label><input type="number" name="variabel" min="0" step="any" value="0"></div>
    </div><div class="result"></div>
</form>
</div>

<div class="card">
    <h3>Istilah singkat</h3>
    <dl class="glossary" style="margin-top:10px">
        <dt>Omzet</dt><dd>Total uang dari penjualan sebelum dikurangi apa pun.</dd>
        <dt>HPP</dt><dd>Harga pokok penjualan: modal barang yang sudah terjual.</dd>
        <dt>Laba kotor</dt><dd>Omzet dikurangi HPP.</dd>
        <dt>Laba bersih</dt><dd>Laba kotor dikurangi biaya operasional.</dd>
        <dt>Margin</dt><dd>Laba dibagi omzet, dalam persen.</dd>
        <dt>Markup</dt><dd>Kenaikan harga jual di atas biaya, dalam persen dari biaya.</dd>
    </dl>
</div>
@endsection
