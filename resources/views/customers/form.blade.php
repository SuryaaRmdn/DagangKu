@extends('layouts.app')
@section('title', $customer->exists ? 'Ubah pelanggan' : 'Tambah pelanggan')
@section('content')
<div class="page-head"><div><h1>{{ $customer->exists ? 'Ubah pelanggan' : 'Tambah pelanggan' }}</h1></div></div>
<div class="card">
    <form method="post" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">
        @csrf @if ($customer->exists) @method('PUT') @endif
        <div class="row">
            <div class="f"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', $customer->name) }}" required maxlength="150"></div>
            <div class="f"><label for="phone">Telepon</label><input id="phone" name="phone" value="{{ old('phone', $customer->phone) }}" maxlength="30"></div>
        </div>
        <div class="f"><label for="address">Alamat</label><textarea id="address" name="address" maxlength="500">{{ old('address', $customer->address) }}</textarea></div>
        <div class="f"><label for="note">Catatan</label><input id="note" name="note" value="{{ old('note', $customer->note) }}" maxlength="500"></div>
        <div class="f"><label style="font-weight:400"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->is_active))> Aktif (muncul di form penjualan)</label></div>
        <button class="btn">Simpan</button> <a class="btn ghost" href="{{ route('customers.index') }}">Batal</a>
    </form>
</div>
@if ($customer->exists)
<div class="card noprint"><h3>Hapus pelanggan</h3><p class="muted small">Hanya bisa bila belum pernah dipakai di penjualan.</p>
    <form method="post" action="{{ route('customers.destroy', $customer) }}" data-confirm="Hapus pelanggan ini?">@csrf @method('DELETE')<button class="btn ghost danger">Hapus</button></form></div>
@endif
@endsection
