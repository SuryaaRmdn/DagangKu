@extends('layouts.app')
@section('title', 'Kategori produk')
@section('content')
<div class="page-head"><div><h1>Kategori produk</h1><p>Kelompokkan produk agar mudah dicari.</p></div></div>
<div class="card">
    <form method="post" action="{{ route('categories.store') }}" class="filters">@csrf
        <div class="f"><label for="name">Nama kategori</label><input id="name" name="name" maxlength="80" required></div>
        <div class="f"><label for="description">Keterangan</label><input id="description" name="description" maxlength="255"></div>
        <div class="f s"><button class="btn">Tambah</button></div>
    </form>
</div>
<div class="card">
    <div class="tw"><table>
        <thead><tr><th>Nama</th><th>Keterangan</th><th class="r">Produk</th><th></th></tr></thead>
        <tbody>
        @forelse ($categories as $c)
            <tr>
                <form method="post" action="{{ route('categories.update', $c) }}" id="c{{ $c->id }}">@csrf @method('PUT')</form>
                <td><input form="c{{ $c->id }}" name="name" value="{{ $c->name }}" required></td>
                <td><input form="c{{ $c->id }}" name="description" value="{{ $c->description }}"></td>
                <td class="r">{{ $c->products_count }}</td>
                <td class="r" style="white-space:nowrap">
                    <button form="c{{ $c->id }}" class="btn ghost sm">Simpan</button>
                    <form method="post" action="{{ route('categories.destroy', $c) }}" data-confirm="Hapus kategori {{ $c->name }}? Produknya tetap ada." style="display:inline">@csrf @method('DELETE')<button class="btn ghost danger sm">Hapus</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="empty">Belum ada kategori.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
