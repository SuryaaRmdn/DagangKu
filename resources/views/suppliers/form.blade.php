@extends('layouts.app')
@section('title', $supplier->exists ? 'Ubah pemasok' : 'Tambah pemasok')
@section('content')
<div class="page-head"><div><h1>{{ $supplier->exists ? 'Ubah pemasok' : 'Tambah pemasok' }}</h1></div></div>
<div class="card">
    <form method="post" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}">
        @csrf @if ($supplier->exists) @method('PUT') @endif
        <div class="row">
            <div class="f"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', $supplier->name) }}" required maxlength="150"></div>
            <div class="f"><label for="phone">Telepon</label><input id="phone" name="phone" value="{{ old('phone', $supplier->phone) }}" maxlength="30"></div>
        </div>
        <div class="f"><label for="address">Alamat</label><textarea id="address" name="address" maxlength="500">{{ old('address', $supplier->address) }}</textarea></div>
        <div class="f"><label for="note">Catatan</label><input id="note" name="note" value="{{ old('note', $supplier->note) }}" maxlength="500"></div>
        <div class="f"><label style="font-weight:400"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->is_active))> Aktif (muncul di form pembelian)</label></div>
        <button class="btn">Simpan</button> <a class="btn ghost" href="{{ route('suppliers.index') }}">Batal</a>
    </form>
</div>
@if ($supplier->exists)
<div class="card noprint"><h3>Hapus pemasok</h3><p class="muted small">Hanya bisa bila belum pernah dipakai di pembelian.</p>
    <form method="post" action="{{ route('suppliers.destroy', $supplier) }}" data-confirm="Hapus pemasok ini?">@csrf @method('DELETE')<button class="btn ghost danger">Hapus</button></form></div>
@endif
@endsection
