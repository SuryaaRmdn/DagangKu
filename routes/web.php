<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DrawingController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PayableController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\CapitalController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.landing')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::get('/lupa-sandi', [PasswordResetController::class, 'showRequest'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-sandi/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-sandi', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil/akun', [ProfileController::class, 'updateAccount'])->name('profile.account');
    Route::put('/profil/usaha', [ProfileController::class, 'updateBusiness'])->name('profile.business');

    Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::resource('produk', ProductController::class)->parameters(['produk' => 'product'])->except('show')
        ->names('products');
    Route::get('/produk/{product}/stok', [ProductController::class, 'adjustForm'])->name('products.adjust.form');
    Route::post('/produk/{product}/stok', [ProductController::class, 'adjust'])->name('products.adjust');
    Route::get('/produk/{product}/riwayat-stok', [ProductController::class, 'movements'])->name('products.movements');

    Route::get('/modal', [CapitalController::class, 'index'])->name('capitals.index');
    Route::post('/modal', [CapitalController::class, 'store'])->name('capitals.store');
    Route::post('/modal/{capital}/batal', [CapitalController::class, 'cancel'])->name('capitals.cancel');

    Route::get('/pembelian', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/pembelian/baru', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('/pembelian', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/pembelian/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
    Route::post('/pembelian/{purchase}/batal', [PurchaseController::class, 'cancel'])->name('purchases.cancel');

    Route::get('/penjualan', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/penjualan/baru', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/penjualan', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/penjualan/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('/penjualan/{sale}/pdf', [SaleController::class, 'pdf'])->name('sales.pdf');
    Route::post('/penjualan/{sale}/batal', [SaleController::class, 'cancel'])->name('sales.cancel');

    Route::get('/pengeluaran', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/pengeluaran/baru', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/pengeluaran', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/pengeluaran/{expense}/ubah', [ExpenseController::class, 'edit'])->name('expenses.edit');
    Route::put('/pengeluaran/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::post('/pengeluaran/{expense}/batal', [ExpenseController::class, 'cancel'])->name('expenses.cancel');

    Route::get('/prive', [DrawingController::class, 'index'])->name('drawings.index');
    Route::post('/prive', [DrawingController::class, 'store'])->name('drawings.store');
    Route::post('/prive/{drawing}/batal', [DrawingController::class, 'cancel'])->name('drawings.cancel');

    Route::resource('pemasok', SupplierController::class)->parameters(['pemasok' => 'supplier'])->names('suppliers');
    Route::resource('pelanggan', CustomerController::class)->parameters(['pelanggan' => 'customer'])->names('customers');

    Route::get('/piutang', [ReceivableController::class, 'index'])->name('receivables.index');
    Route::get('/piutang/{sale}', [ReceivableController::class, 'show'])->name('receivables.show');
    Route::post('/piutang/{sale}/bayar', [ReceivableController::class, 'pay'])->name('receivables.pay');
    Route::post('/piutang/pembayaran/{payment}/batal', [ReceivableController::class, 'cancelPayment'])->name('receivables.cancel');

    Route::get('/utang', [PayableController::class, 'index'])->name('payables.index');
    Route::get('/utang/{purchase}', [PayableController::class, 'show'])->name('payables.show');
    Route::post('/utang/{purchase}/bayar', [PayableController::class, 'pay'])->name('payables.pay');
    Route::post('/utang/pembayaran/{payment}/batal', [PayableController::class, 'cancelPayment'])->name('payables.cancel');

    Route::get('/retur', [ReturnController::class, 'index'])->name('returns.index');
    Route::get('/retur/baru', [ReturnController::class, 'create'])->name('returns.create');
    Route::post('/retur', [ReturnController::class, 'store'])->name('returns.store');
    Route::get('/retur/{productReturn}', [ReturnController::class, 'show'])->name('returns.show');
    Route::post('/retur/{productReturn}/batal', [ReturnController::class, 'cancel'])->name('returns.cancel');

    Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
    Route::get('/backup/unduh', [BackupController::class, 'download'])->name('backup.download');
    Route::post('/backup/simpan', [BackupController::class, 'store'])->name('backup.store');
    Route::get('/backup/berkas/{file}', [BackupController::class, 'downloadStored'])->name('backup.file');
    Route::delete('/backup/berkas/{file}', [BackupController::class, 'destroyStored'])->name('backup.destroy');
    Route::post('/backup/pulihkan', [BackupController::class, 'restore'])->middleware('throttle:5,1')->name('backup.restore');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('/pengguna', [AdminController::class, 'users'])->name('users');
        Route::post('/pengguna/{user}/aktif', [AdminController::class, 'toggleActive'])->name('users.active');
        Route::post('/pengguna/{user}/peran', [AdminController::class, 'toggleRole'])->name('users.role');
        Route::post('/pengguna/{user}/reset', [AdminController::class, 'sendReset'])->name('users.reset');
        Route::get('/backup', [AdminController::class, 'backup'])->name('backup');
    });

    Route::view('/kalkulator', 'pages.calculators')->name('calculators');

    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/laporan/ekspor/{type}', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/riwayat', [HistoryController::class, 'index'])->name('history');

    Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings');
    Route::put('/pengaturan/stok', [SettingController::class, 'updateStock'])->name('settings.stock');
    Route::post('/pengaturan/kategori-pengeluaran', [SettingController::class, 'storeCategory'])->name('settings.categories.store');
    Route::delete('/pengaturan/kategori-pengeluaran/{category}', [SettingController::class, 'destroyCategory'])->name('settings.categories.destroy');
});
