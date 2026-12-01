# Catatan perbaikan error (v2)

1. **`sales/create.blade.php` rusak** — baris `window.PRODUCTS = ...` kehilangan semua tanda `$`
   sehingga halaman Catat penjualan error "syntax error, unexpected token ->". Dikembalikan ke kode yang benar.
2. **Transaksi tanggal terakhir tidak muncul (SQLite)** — tanggal tersimpan sebagai `2026-11-30 00:00:00`,
   sedangkan filter memakai `whereBetween` dengan `2026-11-30`, sehingga transaksi *hari ini* hilang dari
   dashboard, laporan, daftar, dan ekspor. Kini memakai `whereDate` (`betweenDates`).
3. **Grafik harian selalu kosong (SQLite)** — pengelompokan per tanggal tidak cocok dengan format tanggal.
   Kini memakai `DATE(kolom)`.
4. **Tampilan halaman (pagination) rusak** — pagination Tailwind tanpa Tailwind membuat ikon panah raksasa.
   Diganti ke tampilan yang cocok dengan `app.css`.
5. **Zona waktu & bahasa** — bawaan UTC/`en`, sehingga "hari ini" bisa salah tanggal dan pesan validasi berbahasa Inggris.
   Kini `Asia/Jakarta` dan `id`.
6. Tes `test_profit_follows_spec_example...` yang gagal pada SQLite karena bug nomor 2 ikut terperbaiki.
