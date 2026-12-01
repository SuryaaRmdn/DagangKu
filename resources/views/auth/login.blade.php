<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · DagangKu</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"><script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<div class="auth">
    <div class="card">
        <div class="brand" style="color:var(--navy);padding-left:0"><i>D</i> DagangKu</div>
        <h1>Masuk ke akun</h1>
        <p class="muted">Lanjutkan mencatat usaha Anda.</p>
        @include('partials.flash')
        <form method="post" action="{{ route('login') }}">
            @csrf
            <div class="f"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
            <div class="f"><label for="password">Kata sandi</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
            <div class="f"><label style="font-weight:400"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label></div>
            <button class="btn" style="width:100%;justify-content:center">Masuk</button>
        </form>
        <p class="small" style="margin-bottom:6px"><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
        <p class="small muted" style="margin-bottom:0">Belum punya akun? <a href="{{ route('register') }}">Daftar gratis</a></p>
    </div>
</div>
</body>
</html>
