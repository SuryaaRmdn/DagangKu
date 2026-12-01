@extends('layouts.app')
@section('title', 'Profil')
@section('content')
<div class="page-head"><div><h1>Profil</h1><p>Data akun dan profil usaha Anda.</p></div></div>

<div class="card">
    <h2>Profil usaha</h2>
    <form method="post" action="{{ route('profile.business') }}" enctype="multipart/form-data" style="margin-top:12px">
        @csrf @method('PUT')
        <div class="row">
            <div class="f"><label for="business_name">Nama usaha</label><input id="business_name" name="business_name" value="{{ old('business_name', $business->business_name) }}" required></div>
            <div class="f"><label for="owner_name">Nama pemilik</label><input id="owner_name" name="owner_name" value="{{ old('owner_name', $business->owner_name) }}"></div>
            <div class="f"><label for="type">Jenis usaha</label><input id="type" name="type" value="{{ old('type', $business->type) }}" placeholder="mis. Warung sembako"></div>
            <div class="f"><label for="phone">Nomor telepon</label><input id="phone" name="phone" value="{{ old('phone', $business->phone) }}"></div>
            <div class="f"><label for="started_at">Tanggal mulai usaha</label><input id="started_at" type="date" name="started_at" value="{{ old('started_at', optional($business->started_at)->toDateString()) }}"></div>
            <div class="f"><label>Mata uang</label><input value="Rupiah (IDR)" disabled></div>
        </div>
        <div class="f"><label for="address">Alamat</label><textarea id="address" name="address">{{ old('address', $business->address) }}</textarea></div>
        <div class="f"><label for="description">Deskripsi usaha</label><textarea id="description" name="description">{{ old('description', $business->description) }}</textarea></div>
        <div class="f"><label for="notes">Catatan usaha</label><textarea id="notes" name="notes">{{ old('notes', $business->notes) }}</textarea></div>
        <div class="f"><label for="logo">Logo usaha (opsional)</label>
            @if ($business->logo)<img src="{{ asset('storage/' . $business->logo) }}" alt="Logo" style="height:56px;display:block;margin-bottom:6px">@endif
            <input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp"><div class="hint">JPG, PNG, atau WEBP, maksimal 2 MB.</div></div>
        <button class="btn">Simpan profil usaha</button>
    </form>
</div>

<div class="card">
    <h2>Akun</h2>
    <form method="post" action="{{ route('profile.account') }}" enctype="multipart/form-data" style="margin-top:12px">
        @csrf @method('PUT')
        <div class="row">
            <div class="f"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
            <div class="f"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
        </div>
        <div class="f"><label for="photo">Foto profil (opsional)</label><input id="photo" type="file" name="photo" accept="image/png,image/jpeg,image/webp"></div>
        <h3 style="margin:18px 0 8px">Ganti kata sandi</h3>
        <div class="row">
            <div class="f"><label for="current_password">Kata sandi saat ini</label><input id="current_password" type="password" name="current_password" autocomplete="current-password"></div>
            <div class="f"><label for="password">Kata sandi baru</label><input id="password" type="password" name="password" autocomplete="new-password"></div>
            <div class="f"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password"></div>
        </div>
        <div class="hint" style="margin-bottom:12px">Kosongkan bagian kata sandi bila tidak ingin mengubahnya.</div>
        <button class="btn">Simpan akun</button>
    </form>
</div>
@endsection
