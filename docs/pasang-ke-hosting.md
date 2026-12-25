# Panduan Pasang RemboKas ke Hosting Produksi

Dokumen ini berisi langkah-langkah pembaruan aplikasi **RemboKas** ke server hosting produksi serta cadangan SQL untuk 3 migrasi terbaru apabila `php artisan migrate` tidak dapat dijalankan di lingkungan hosting.

---

## 1. Langkah Pemasangan / Pembaruan di Hosting

1. **Cadangkan (Backup) Database dan File Aplikasi**
   - Ekspor database produksi saat ini (melalui phpMyAdmin / `mysqldump`) sebelum melakukan perubahan apa pun.
   - Simpan cadangan file `.env` dan folder `storage/` yang sedang berjalan.

2. **Tarik Pembaruan Kode dari GitHub (`main`)**
   ```bash
   git pull origin main
   ```
   *(Jika hosting baru pertama kali dipasang atau dependensi PHP berubah, jalankan `composer install --no-dev --optimize-autoloader`.)*

3. **Periksa Konfigurasi `.env` Produksi**
   - Pastikan nilai berikut pada file `.env` di server:
     ```env
     APP_ENV=production
     APP_DEBUG=false
     ```
   - Pastikan `APP_KEY` terisi key unik produksi (bukan key contoh). Jika baru memasang di server baru:
     ```bash
     php artisan key:generate --force
     ```

4. **Jalankan Migrasi Database**
   ```bash
   php artisan migrate --force
   ```
   *(Apabila hosting tidak menyediakan akses CLI / SSH atau `php artisan migrate` gagal dijalankan, gunakan **Skrip SQL Cadangan** pada Bagian 2 di bawah melalui phpMyAdmin.)*

5. **Bersihkan Cache View dan Route**
   ```bash
   php artisan view:clear
   php artisan route:clear
   php artisan config:clear
   php artisan cache:clear
   ```

6. **Ganti Password Akun Bawaan (Owner & Kasir)**
   - Segera masuk sebagai **Owner** dan **Kasir** bawaan dari data awal, lalu ubah password masing-masing akun demi keamanan produksi.

7. **Opsional: Bersihkan Data Percobaan Sebelum Serah Terima**
   - Jika database berisi data uji coba dan siap dipakai operasional nyata, jalankan skrip:
     `database/scripts/bersihkan_data_percobaan.sql`
   - **Peringatan:** Skrip ini mengosongkan tabel transaksi (`penjualan`, `pembelian`, `beban`, detail, pemakaian bahan, dan seluruh jurnal) tanpa menghapus master data (`users`, `coa`, `channel_penjualan`, `supplier`, `pelanggan`, `menu`, `bahan_baku`, `konversi_satuan`, `resep`).
   - Setelah membersihkan data percobaan, isi stok awal dan harga rata-rata awal pada tabel `bahan_baku` sebelum kasir mulai mencatat transaksi.

---

## 2. Skrip SQL Cadangan Migrasi (Fallback Jika `php artisan migrate` Tidak Bisa Jalan)

Jalankan blok SQL berikut secara berurutan pada database MySQL/MariaDB produksi melalui phpMyAdmin **hanya jika** `php artisan migrate --force` tidak dapat dijalankan.

### A. Migrasi `2026_12_18_000001_add_bom_konversi_dan_verifikasi_transaksi`

```sql
CREATE TABLE IF NOT EXISTS `konversi_satuan` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `bahan_baku_id` BIGINT UNSIGNED NOT NULL,
    `nama_satuan` VARCHAR(50) NOT NULL,
    `faktor` DECIMAL(14, 4) NOT NULL DEFAULT 1.0000,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `konversi_satuan_bahan_baku_id_index` (`bahan_baku_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `bahan_baku`
    ADD COLUMN `satuan_dasar` VARCHAR(30) NULL AFTER `satuan`,
    ADD COLUMN `harga_per_satuan_dasar` DECIMAL(14, 4) NOT NULL DEFAULT 0.0000 AFTER `harga_rata_rata`;

ALTER TABLE `resep`
    ADD COLUMN `konversi_satuan_id` BIGINT UNSIGNED NULL AFTER `id_bahan_baku`;

ALTER TABLE `detail_pembelian`
    ADD COLUMN `konversi_satuan_id` BIGINT UNSIGNED NULL AFTER `id_bahan_baku`;

ALTER TABLE `pembelian`
    ADD COLUMN `status` VARCHAR(20) NOT NULL DEFAULT 'menunggu',
    ADD COLUMN `diverifikasi_oleh` BIGINT UNSIGNED NULL,
    ADD COLUMN `diverifikasi_pada` TIMESTAMP NULL DEFAULT NULL,
    ADD COLUMN `alasan_ditolak` TEXT NULL;

ALTER TABLE `penjualan`
    ADD COLUMN `status` VARCHAR(20) NOT NULL DEFAULT 'menunggu',
    ADD COLUMN `diverifikasi_oleh` BIGINT UNSIGNED NULL,
    ADD COLUMN `diverifikasi_pada` TIMESTAMP NULL DEFAULT NULL,
    ADD COLUMN `alasan_ditolak` TEXT NULL;

ALTER TABLE `beban`
    ADD COLUMN `status` VARCHAR(20) NOT NULL DEFAULT 'menunggu',
    ADD COLUMN `diverifikasi_oleh` BIGINT UNSIGNED NULL,
    ADD COLUMN `diverifikasi_pada` TIMESTAMP NULL DEFAULT NULL,
    ADD COLUMN `alasan_ditolak` TEXT NULL;
```

### B. Migrasi `2026_12_24_000001_add_kode_akun_to_beban_table`

```sql
ALTER TABLE `beban`
    ADD COLUMN `kode_akun` CHAR(4) NULL AFTER `tanggal_beban`;

UPDATE `beban` b
INNER JOIN `jurnal_umum_beban` j
    ON j.`id_beban` = b.`id_beban`
   AND j.`debit` > 0
SET b.`kode_akun` = j.`kode_akun`
WHERE b.`kode_akun` IS NULL;
```

### C. Migrasi `2026_12_25_000001_seed_konversi_satuan_dan_satuan_resep`

```sql
ALTER TABLE `resep`
    ADD COLUMN `jumlah_input` DECIMAL(14, 4) NULL AFTER `jumlah_pakai`;

-- Backfill konversi satuan bawaan (kg <-> gram, liter <-> ml) jika belum ada
INSERT INTO `konversi_satuan` (`bahan_baku_id`, `nama_satuan`, `faktor`, `created_at`, `updated_at`)
SELECT
    b.`id_bahan_baku`,
    CASE LOWER(TRIM(b.`satuan`))
        WHEN 'kg' THEN 'gram'
        WHEN 'liter' THEN 'ml'
        WHEN 'gram' THEN 'kg'
        WHEN 'ml' THEN 'liter'
    END AS `nama_satuan`,
    CASE LOWER(TRIM(b.`satuan`))
        WHEN 'kg' THEN 0.0010
        WHEN 'liter' THEN 0.0010
        WHEN 'gram' THEN 1000.0000
        WHEN 'ml' THEN 1000.0000
    END AS `faktor`,
    NOW(),
    NOW()
FROM `bahan_baku` b
WHERE LOWER(TRIM(b.`satuan`)) IN ('kg', 'liter', 'gram', 'ml')
  AND NOT EXISTS (
      SELECT 1
      FROM `konversi_satuan` k
      WHERE k.`bahan_baku_id` = b.`id_bahan_baku`
        AND k.`nama_satuan` = CASE LOWER(TRIM(b.`satuan`))
            WHEN 'kg' THEN 'gram'
            WHEN 'liter' THEN 'ml'
            WHEN 'gram' THEN 'kg'
            WHEN 'ml' THEN 'liter'
        END
  );
```

### D. Catatan Tabel `migrations` (Opsional)

Jika menjalankan SQL di atas secara manual dan ingin mencatatnya di tabel `migrations` agar `php artisan migrate` di masa depan tidak mengulang migrasi yang sama, periksa isi tabel `migrations` lalu tambahkan nama berkas migrasi di atas dengan `batch` berikutnya:

```sql
INSERT INTO `migrations` (`migration`, `batch`) VALUES
('2026_12_18_000001_add_bom_konversi_dan_verifikasi_transaksi', 99),
('2026_12_24_000001_add_kode_akun_to_beban_table', 99),
('2026_12_25_000001_seed_konversi_satuan_dan_satuan_resep', 99);
```
