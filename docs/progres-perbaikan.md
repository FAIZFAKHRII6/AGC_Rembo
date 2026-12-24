# Progres Perbaikan RemboKas

## Tahap 1 — Perbaiki yang Rusak (Dalam Proses Pengujian Lokal)
- **Tanggal:** 24 Desember 2026
- **Status:** Kode & tes telah diterapkan ke GitHub `main` (menunggu eksekusi `php vendor/bin/phpunit` di lingkungan lokal karena edit dilakukan langsung di GitHub atas permintaan pengguna).
- **File yang Diubah:**
  - `app/Exceptions/TransaksiGagal.php`
  - `app/Models/Penjualan.php`, `app/Models/Pembelian.php`, `app/Models/Beban.php`
  - `routes/web.php`
  - `app/Http/Controllers/PenjualanController.php`, `PembelianController.php`, `BebanController.php`, `VerifikasiController.php`
  - `resources/views/penjualan/di-tempat.blade.php`, `online.blade.php`, `di-tempat-tambah.blade.php`, `online-tambah.blade.php`, `show.blade.php`
  - `resources/views/pembelian/index.blade.php`, `create.blade.php`, `show.blade.php`
  - `resources/views/beban/index.blade.php`, `create.blade.php`, `show.blade.php`
  - `resources/views/owner/verifikasi/index.blade.php`
  - `tests/Feature/LihatEditTest.php`
- **File Baru:**
  - `resources/views/components/label-status.blade.php`
  - `resources/views/owner/verifikasi/show.blade.php`
  - `tests/Feature/Tahap1PerbaikanTest.php`
  - `docs/progres-perbaikan.md`
- **Belum Selesai / Catatan:**
  - Menjalankan `php vendor/bin/phpunit` pada database lokal untuk memastikan seluruh tes Tahap 1 lolos.

## Tahap 2 — Stok dan Jurnal Diproses Saat Disetujui (Dalam Proses Pengujian Lokal)
- **Tanggal:** 24 Desember 2026
- **Status:** Kode & tes telah diterapkan ke GitHub `main` (menunggu eksekusi `php artisan migrate && php vendor/bin/phpunit` di lingkungan lokal).
- **File yang Diubah:**
  - `app/Models/Penjualan.php`, `app/Models/Pembelian.php`, `app/Models/Beban.php`, `app/Models/Laporan.php`
  - `app/Http/Controllers/VerifikasiController.php`, `LaporanController.php`, `DashboardController.php`, `BebanController.php`
  - `resources/views/beban/index.blade.php`, `resources/views/beban/show.blade.php`
  - `resources/views/owner/verifikasi/show.blade.php`, `resources/views/owner/dashboard.blade.php`
  - `database/seeders/data_awal.sql`
  - `docs/progres-perbaikan.md`
- **File Baru:**
  - `database/migrations/2026_12_24_000001_add_kode_akun_to_beban_table.php`
  - `tests/Feature/Tahap2VerifikasiTest.php`
- **Belum Selesai / Catatan:**
  - Menjalankan `php artisan migrate && php vendor/bin/phpunit` pada database lokal untuk memverifikasi migrasi `kode_akun` serta seluruh tes Tahap 1 & Tahap 2.
