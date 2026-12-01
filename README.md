# DagangKu v2 — Smart Business Financial Management

Aplikasi pencatatan keuangan usaha multi-pedagang (Laravel · SQLite/MariaDB · Blade · CSS · JavaScript).

## Fitur baru di v2

| # | Fitur | Lokasi |
|---|---|---|
| 1 | Reset kata sandi lewat email | `/lupa-sandi` (tautan di halaman Masuk) |
| 2 | Peran administrator | menu Administrator (`/admin`) |
| 3 | Ekspor PDF native (tanpa pustaka) | tombol PDF di Laporan, Penjualan, Pembelian, dst. |
| 4 | Pencatatan prive | menu Prive |
| 5 | Manajemen pemasok | menu Pemasok |
| 6 | Manajemen pelanggan | menu Pelanggan |
| 7 | Retur barang (penjualan & pembelian) | menu Retur barang |
| 8 | Piutang usaha | metode "Piutang" di Penjualan + menu Piutang |
| 9 | Utang usaha | pilihan "Utang" di Pembelian + menu Utang |
| 10 | Backup & restore mandiri | menu Backup & restore |

Perbaikan error: lihat `CATATAN-PERBAIKAN.md`.

## Cara pasang (update dari project yang sudah berjalan)

1. Ekstrak zip ini **ke dalam folder project** (folder yang berisi file `artisan`), timpa file yang sama.
   Zip ini tidak berisi `vendor`, `.env`, dan database, jadi data Anda aman.
2. Di folder project, jalankan:

```bash
php artisan migrate          # membuat tabel baru + kolom peran admin
php artisan optimize:clear   # bersihkan cache lama
php artisan storage:link     # bila belum pernah
php artisan serve
```

3. Edit `.env` (disarankan): `APP_NAME=DagangKu`, `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`.
4. Akun **paling awal** otomatis menjadi administrator. Untuk menjadikan akun lain admin:
   `php artisan dagangku:admin email@contoh.com`

## Pemasangan baru dari nol

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite        # bila memakai SQLite
php artisan migrate
php artisan db:seed                    # opsional, data demo: demo@dagangku.test / password123
php artisan storage:link
php artisan serve
```

Untuk MariaDB: set `DB_CONNECTION=mariadb` (atau `mysql`), `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` di `.env`.

## Email reset kata sandi

Bawaan `MAIL_MAILER=log`: email **tidak dikirim sungguhan**, isinya ditulis ke `storage/logs/laravel.log`
(cari tautan `/reset-sandi/...`). Untuk email sungguhan isi SMTP di `.env`, contoh Gmail:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=akun@gmail.com
MAIL_PASSWORD=sandi-aplikasi-16-karakter
MAIL_SCHEME=null
MAIL_FROM_ADDRESS=akun@gmail.com
```

Lalu `php artisan config:clear`.

## Tes

`php artisan test`
