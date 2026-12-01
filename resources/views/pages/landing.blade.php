<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DagangKu · Catatan keuangan untuk pedagang</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"><script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<nav class="land-nav">
    <div class="brand" style="color:var(--navy);padding:0"><i>D</i> DagangKu</div>
    <div style="display:flex;gap:8px">
        @auth
            <a class="btn" href="{{ route('dashboard') }}">Buka dashboard</a>
        @else
            <a class="btn ghost" href="{{ route('login') }}">Masuk</a><a class="btn" href="{{ route('register') }}">Daftar</a>
        @endauth
    </div>
</nav>
<section class="hero">
    <div>
        <h1>Tahu untung atau rugi usaha Anda hari ini, bukan bulan depan.</h1>
        <p>DagangKu mencatat modal, stok, pembelian, penjualan, dan biaya harian. Laba dihitung dengan benar: stok yang belum terjual tidak dianggap biaya.</p>
        <p><a class="btn" href="{{ route('register') }}">Mulai mencatat</a></p>
    </div>
    <div class="ledger" aria-label="Contoh perhitungan">
        <div class="eq">
            Omzet bersih &nbsp; Rp700.000<br>
            HPP barang terjual &nbsp; −Rp400.000<br>
            Laba kotor &nbsp; Rp300.000<br>
            Biaya operasional &nbsp; −Rp150.000
        </div>
        <div><div class="k">Laba bersih</div><div class="big">Rp150.000</div><div class="k">Margin 21,43%</div></div>
    </div>
</section>
<section class="feat">
    <div class="grid g3">
        <div class="card"><h3>Stok selalu cocok</h3><p class="muted">Beli menambah stok, jual mengurangi. Batal transaksi mengembalikan stok dan tercatat di riwayat.</p></div>
        <div class="card"><h3>HPP otomatis</h3><p class="muted">Biaya per barang dihitung rata-rata tertimbang, jadi harga beli yang berubah tidak merusak laporan lama.</p></div>
        <div class="card"><h3>Data Anda terpisah</h3><p class="muted">Setiap pedagang punya akun sendiri. Pedagang lain tidak bisa melihat atau mengubah catatan Anda.</p></div>
        <div class="card"><h3>Modal bukan omzet</h3><p class="muted">Setoran modal dicatat terpisah dari penjualan, sehingga laba tidak terlihat lebih besar dari kenyataan.</p></div>
        <div class="card"><h3>Kalkulator dagang</h3><p class="muted">Harga jual, diskon, margin, kembalian, dan titik impas siap pakai tanpa rumus manual.</p></div>
        <div class="card"><h3>Nyaman di ponsel</h3><p class="muted">Tampilan menyesuaikan layar, dengan mode gelap untuk dipakai malam hari.</p></div>
    </div>
</section>
</body>
</html>
