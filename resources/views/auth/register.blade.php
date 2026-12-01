<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar · DagangKu</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"><script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<div class="auth">
    <div class="card">
        <div class="brand" style="color:var(--navy);padding-left:0"><i>D</i> DagangKu</div>
        <h1>Buat akun pedagang</h1>
        <p class="muted">Setiap akun punya ruang data sendiri, tidak tercampur dengan pedagang lain.</p>
        @include('partials.flash')
        <form method="post" action="{{ route('register') }}">
            @csrf
            <div class="f"><label for="name">Nama Anda</label><input id="name" name="name" value="{{ old('name') }}" required autofocus></div>
            <div class="f"><label for="business_name">Nama usaha</label><input id="business_name" name="business_name" value="{{ old('business_name') }}" placeholder="Boleh diisi nanti"></div>
            <div class="f"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"></div>
            <div class="f"><label for="password">Kata sandi</label><input id="password" type="password" name="password" required autocomplete="new-password"><div class="hint">Minimal 8 karakter, mengandung huruf dan angka.</div></div>
            <div class="f"><label for="password_confirmation">Ulangi kata sandi</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
            <button class="btn" style="width:100%;justify-content:center">Daftar</button>
        </form>
        <p class="small muted" style="margin-bottom:0">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    </div>
</div>
</body>
</html>
