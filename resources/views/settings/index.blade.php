@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
<div class="page-head"><div><h1>Pengaturan</h1><p>Atur kebiasaan pencatatan usaha Anda.</p></div></div>

<div class="card">
    <h2>Batas stok minimum default</h2>
    <p class="muted small">Dipakai sebagai nilai awal saat menambah produk baru. Produk yang stoknya sama atau di bawah batas akan muncul di peringatan stok.</p>
    <form method="post" action="{{ route('settings.stock') }}" class="filters">
        @csrf @method('PUT')
        <div class="f"><label for="default_min_stock">Stok minimum</label><input id="default_min_stock" type="number" step="any" min="0" name="default_min_stock" value="{{ old('default_min_stock', $business->default_min_stock + 0) }}" required></div>
        <div class="f s"><button class="btn">Simpan</button></div>
    </form>
</div>

<div class="card">
    <h2>Kategori pengeluaran</h2>
    <form method="post" action="{{ route('settings.categories.store') }}" class="filters" style="margin-top:10px">
        @csrf
        <div class="f"><label for="cat">Kategori baru</label><input id="cat" name="name" maxlength="80" placeholder="mis. Parkir" required></div>
        <div class="f s"><button class="btn">Tambah</button></div>
    </form>
    <div class="tw"><table>
        <tbody>
        @foreach ($categories as $c)
            <tr><td>{{ $c->name }}</td><td class="r">
                <form method="post" action="{{ route('settings.categories.destroy', $c) }}" data-confirm="Hapus kategori {{ $c->name }}?" style="display:inline">
                    @csrf @method('DELETE')<button class="btn ghost danger sm">Hapus</button></form></td></tr>
        @endforeach
        </tbody>
    </table></div>
</div>

<div class="card">
    <h2>Tampilan</h2>
    <p class="muted small">Pilih tema terang atau gelap. Pilihan tersimpan di perangkat ini.</p>
    <button class="btn ghost" type="button" data-theme-toggle>Ganti tema</button>
</div>
@endsection
