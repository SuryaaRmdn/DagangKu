<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'DagangKu') · DagangKu</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('head')
</head>
<body>
@php
    $nav = [
        ['dashboard', 'Dashboard', 'dashboard', null],
        ['sales.index', 'Penjualan', 'sales.*', 'Transaksi'],
        ['purchases.index', 'Pembelian', 'purchases.*', null],
        ['returns.index', 'Retur barang', 'returns.*', null],
        ['receivables.index', 'Piutang', 'receivables.*', null],
        ['payables.index', 'Utang', 'payables.*', null],
        ['expenses.index', 'Pengeluaran', 'expenses.*', null],
        ['capitals.index', 'Modal', 'capitals.*', null],
        ['drawings.index', 'Prive', 'drawings.*', null],
        ['products.index', 'Produk & stok', 'products.*', 'Master data'],
        ['categories.index', 'Kategori produk', 'categories.*', null],
        ['customers.index', 'Pelanggan', 'customers.*', null],
        ['suppliers.index', 'Pemasok', 'suppliers.*', null],
        ['reports.index', 'Laporan', 'reports.*', 'Analisis'],
        ['calculators', 'Kalkulator', 'calculators', null],
        ['history', 'Riwayat', 'history', null],
        ['settings', 'Pengaturan', 'settings*', 'Akun'],
        ['backup.index', 'Backup & restore', 'backup.*', null],
        ['profile.edit', 'Profil', 'profile.*', null],
    ];
    if (auth()->user()->isAdmin()) {
        $nav[] = ['admin.index', 'Dashboard admin', 'admin.index', 'Administrator'];
        $nav[] = ['admin.users', 'Kelola pengguna', 'admin.users*', null];
    }
    $user = auth()->user();
@endphp
<div class="app">
    <aside class="side" id="side">
        <div class="brand"><i>D</i> DagangKu</div>
        @foreach ($nav as [$route, $label, $pattern, $group])
            @if ($group)<div class="grp">{{ $group }}</div>@endif
            <a class="nav {{ request()->routeIs($pattern) ? 'on' : '' }}" href="{{ route($route) }}">{{ $label }}</a>
        @endforeach
    </aside>
    <div class="main">
        <header class="top">
            <div style="display:flex;align-items:center;gap:10px">
                <button class="btn ghost sm burger" type="button" aria-label="Buka menu">Menu</button>
                <strong>{{ $user->business->business_name ?? 'DagangKu' }}</strong>
            </div>
            <div class="who">
                <button class="btn ghost sm" type="button" data-theme-toggle>Tema</button>
                <div class="avatar">
                    @if ($user->photo)<img src="{{ asset('storage/' . $user->photo) }}" alt="">@else{{ strtoupper(mb_substr($user->name, 0, 1)) }}@endif
                </div>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn ghost sm">Keluar</button></form>
            </div>
        </header>
        <main class="content">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
