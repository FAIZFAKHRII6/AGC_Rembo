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

## Tahap 3 — Satuan Pembelian, Resep, dan Kunci Stok (Menunggu Uji Lokal)
- **Tanggal:** 25 Desember 2026
- **Status:** Kode & tes telah diterapkan ke GitHub `main` (menunggu eksekusi `php artisan migrate && php vendor/bin/phpunit` di lingkungan lokal).
- **File yang Diubah:**
  - `app/Models/BahanBaku.php`, `app/Models/Resep.php`, `app/Models/DetailPembelian.php`, `app/Models/Pembelian.php`
  - `app/Http/Controllers/BahanBakuController.php`, `PembelianController.php`, `MenuController.php`, `LaporanController.php`
  - `resources/views/master/bahan-form.blade.php`, `resources/views/master/menu-form.blade.php`
  - `resources/views/pembelian/create.blade.php`, `resources/views/pembelian/show.blade.php`, `resources/views/laporan/pembelian.blade.php`
  - `tests/Feature/AlurUtamaTest.php`
  - `docs/progres-perbaikan.md`
- **File Baru:**
  - `database/migrations/2026_12_25_000001_seed_konversi_satuan_dan_satuan_resep.php`
  - `tests/Feature/Tahap3KonversiStokTest.php`
- **Belum Selesai / Catatan:**
  - Menjalankan `php artisan migrate && php vendor/bin/phpunit` pada database lokal untuk memverifikasi migrasi `resep.jumlah_input`, backfill `konversi_satuan`, serta seluruh tes Tahap 1, Tahap 2, dan Tahap 3.

## Tahap 4 — Asal HPP dan Laporan Akuntansi (Menunggu Uji Lokal)
- **Tanggal:** 25 Desember 2026
- **Status:** Kode & tes telah diterapkan ke GitHub `main` (menunggu eksekusi `php artisan migrate && php vendor/bin/phpunit` di lingkungan lokal).

## Tahap 5 — Kenyamanan Pemakaian (Menunggu Uji Responsif)
- **Tanggal:** 25 Desember 2026
- **Status:** Perubahan UI responsif telah diterapkan ke GitHub `main` (menunggu uji tampilan responsif 390px / 1280px di browser lokal).
- **File yang Diubah:**
  - `resources/views/layouts/app.blade.php`
  - `resources/views/penjualan/online-tambah.blade.php`
  - `resources/views/penjualan/di-tempat-tambah.blade.php`
  - `resources/views/pembelian/create.blade.php`
  - `resources/views/beban/create.blade.php`
  - `docs/progres-perbaikan.md`
- **Belum Selesai / Catatan:**
  - Menguji tampilan responsif di viewport mobile (`390px`), laptop (`1024px`–`1280px`), tata letak 2 kolom OCR, target sentuh `44px`, dan pencegahan submit ganda pada form transaksi.

## Tahap 6 — Pemeriksaan Akhir (Menunggu Eksekusi Tes Lokal & Browser)
- **Tanggal:** 25 Desember 2026
- **Status:** Seluruh kode, tes otomatis, konfigurasi contoh aman, panduan deployment hosting, dan skrip pembersihan data percobaan telah diterapkan ke GitHub `main`. Menunggu eksekusi `php artisan migrate && php vendor/bin/phpunit` serta pemeriksaan tampilan browser di lingkungan lokal.

### Checklist Lampiran C (Kriteria Penerimaan — 15 Butir)

| No | Kriteria Penerimaan | Status | Bukti Implementasi & Tes |
|---:|---|---|---|
| 1 | Penjualan Di Tempat & Online dapat dicatat, dilihat (`show`), ditangani rollback atomik saat gagal (`TransaksiGagal`) | Siap di Kode (Menunggu phpunit & cek browser lokal) | `app/Exceptions/TransaksiGagal.php`, `PenjualanController.php`, `resources/views/penjualan/*`, `tests/Feature/Tahap1PerbaikanTest.php` |
| 2 | Pembelian bahan baku & pengeluaran beban (termasuk kolom `kode_akun` beban) berjalan normal & dapat dilihat detailnya | Siap di Kode (Menunggu phpunit & cek browser lokal) | `PembelianController.php`, `BebanController.php`, `2026_12_24_000001_add_kode_akun_to_beban_table.php`, `tests/Feature/Tahap1PerbaikanTest.php` |
| 3 | Komponen `label-status` dan halaman detail verifikasi Owner tampil tanpa error | Siap di Kode (Menunggu phpunit & cek browser lokal) | `resources/views/components/label-status.blade.php`, `resources/views/owner/verifikasi/show.blade.php`, `tests/Feature/OwnerTest.php` |
| 4 | Input Penjualan, Pembelian, dan Beban hanya menyimpan nota berstatus `menunggu` tanpa mengubah stok maupun jurnal | Siap di Kode (Menunggu phpunit & cek browser lokal) | `Penjualan::catat`, `Pembelian::catat`, `Beban::catat`, `tests/Feature/Tahap2VerifikasiTest.php` |
| 5 | Persetujuan Owner (`setujui`) memproses `posting()` dalam `DB::transaction` + `lockForUpdate()` secara idempoten | Siap di Kode (Menunggu phpunit & cek browser lokal) | `VerifikasiController::setujui`, `posting()`, `tests/Feature/Tahap2VerifikasiTest.php` |
| 6 | Penolakan Owner (`tolak`) menyimpan alasan, membatalkan efek nota lama berjurnal, dan dashboard menampilkan 5 nota ditolak terbaru | Siap di Kode (Menunggu phpunit & cek browser lokal) | `VerifikasiController::tolak`, `DashboardController.php`, `owner/dashboard.blade.php`, `tests/Feature/Tahap2VerifikasiTest.php` |
| 7 | Dashboard dan seluruh laporan hanya menghitung transaksi berstatus `terverifikasi` | Siap di Kode (Menunggu phpunit & cek browser lokal) | `app/Models/Laporan.php`, `LaporanController.php`, `DashboardController.php`, `tests/Feature/Tahap2VerifikasiTest.php` |
| 8 | Pembelian mendukung satuan konversi (`konversi_satuan_id`) dan kuantitas desimal (`min:0.001`) dengan konversi stok & harga rata-rata akurat | Siap di Kode (Menunggu phpunit & cek browser lokal) | `Pembelian.php`, `PembelianController.php`, `pembelian/create.blade.php`, `tests/Feature/Tahap3KonversiStokTest.php` |
| 9 | Resep menu mendukung input satuan konversi (`jumlah_input` & `konversi_satuan_id`), menghitung HPP akurat, dan memulihkan input saat edit | Siap di Kode (Menunggu phpunit & cek browser lokal) | `2026_12_25_000001_seed_konversi_satuan_dan_satuan_resep.php`, `MenuController.php`, `menu-form.blade.php`, `tests/Feature/Tahap3KonversiStokTest.php` |
| 10 | Stok, harga rata-rata, dan satuan bahan baku terkunci pada Edit Bahan Baku (termasuk request `PUT` langsung) | Siap di Kode (Menunggu phpunit & cek browser lokal) | `BahanBakuController::update`, `bahan-form.blade.php`, `AlurUtamaTest.php`, `tests/Feature/Tahap3KonversiStokTest.php` |
| 11 | Jurnal Umum penjualan menampilkan `Lihat rincian HPP` (3 desimal kuantitas, total sama dengan debit `5101`) dan terbuka saat cetak | Siap di Kode (Menunggu phpunit & cek browser lokal) | `resources/views/laporan/jurnal.blade.php`, `tests/Feature/Tahap4AkuntansiTest.php` |
| 12 | Buku Besar menampilkan akun lawan penjualan yang tepat (`5101 <-> 1301`, `1101/1102/1103/6101 -> 4101`) | Siap di Kode (Menunggu phpunit & cek browser lokal) | `LaporanController::bukuBesar`, `tests/Feature/Tahap4AkuntansiTest.php` |
| 13 | COA mendukung `Saldo Awal` hanya untuk `Aset/Kewajiban/Ekuitas`, memengaruhi Buku Besar, dan menampilkan total debit/kredit + peringatan tidak seimbang | Siap di Kode (Menunggu phpunit & cek browser lokal) | `CoaController.php`, `owner/coa/form.blade.php`, `owner/coa/index.blade.php`, `tests/Feature/Tahap4AkuntansiTest.php` |
| 14 | Tampilan responsif tanpa overflow horizontal pada `390px` (sidebar drawer, tabel `overflow-x-auto`, target sentuh `44px`) & layout OCR 2 kolom di `1280px+` | Siap di Kode (Menunggu phpunit & cek browser lokal) | `layouts/app.blade.php`, `online-tambah.blade.php`, `di-tempat-tambah.blade.php`, `pembelian/create.blade.php`, `beban/create.blade.php` |
| 15 | Perlindungan submit ganda pada form transaksi serta kesiapan keamanan & deployment produksi (`.env.example`, panduan hosting, skrip bersih transaksi) | Siap di Kode (Menunggu phpunit & cek browser lokal) | `.env.example`, `docs/pasang-ke-hosting.md`, `database/scripts/bersihkan_data_percobaan.sql` |

### File Tahap 6 & Catatan Pemeliharaan
- **`.env.example`:** `APP_KEY=` dikosongkan dan `APP_DEBUG=false` agar tidak ada kunci contoh atau mode debug aktif di template produksi.
- **`docs/pasang-ke-hosting.md`:** Panduan langkah demi langkah pemasangan ke hosting beserta cadangan SQL lengkap untuk migrasi `2026_12_18_000001`, `2026_12_24_000001`, dan `2026_12_25_000001`.
- **`database/scripts/bersihkan_data_percobaan.sql`:** Skrip `TRUNCATE` tabel transaksi & jurnal tanpa menghapus master data; hanya dijalankan sebelum serah terima produksi.
- **Rekomendasi Pembersihan Folder `legacy/`:** Folder `legacy/` di root repositori masih ada dan tidak digunakan oleh aplikasi Laravel saat ini. Disarankan untuk memeriksa isi `legacy/` dan menghapusnya setelah mendapat konfirmasi dari pengguna.
