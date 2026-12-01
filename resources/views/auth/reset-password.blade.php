<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kata sandi baru · DagangKu</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"><script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<div class="auth">
    <div class="card">
        <div class="brand" style="color:var(--navy);padding-left:0"><i>D</i> DagangKu</div>
        <h1>Buat kata sandi baru</h1>
        @include('partials.flash')
        <form method="post" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="f"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username"></div>
            <div class="f"><label for="password">Kata sandi baru</label><input id="password" type="password" name="password" required autocomplete="new-password"><div class="hint">Minimal 8 karakter, mengandung huruf dan angka.</div></div>
            <div class="f"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
            <button class="btn" style="width:100%;justify-content:center">Simpan kata sandi</button>
        </form>
    </div>
</div>
</body>
</html>
