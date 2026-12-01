<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa kata sandi · DagangKu</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"><script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<div class="auth">
    <div class="card">
        <div class="brand" style="color:var(--navy);padding-left:0"><i>D</i> DagangKu</div>
        <h1>Lupa kata sandi</h1>
        <p class="muted">Masukkan email akun Anda. Kami kirim tautan untuk membuat kata sandi baru.</p>
        @include('partials.flash')
        <form method="post" action="{{ route('password.email') }}">
            @csrf
            <div class="f"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
            <button class="btn" style="width:100%;justify-content:center">Kirim tautan reset</button>
        </form>
        <p class="small muted" style="margin-bottom:0"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
    </div>
</div>
</body>
</html>
