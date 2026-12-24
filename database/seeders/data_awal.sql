-- Data awal RemboKas (diambil dari rembokas_db.sql, 26 Nov 2026).
-- Urutan tabel mengikuti ketergantungan foreign key. Dijalankan oleh DatabaseSeeder.
-- Jam pada kolom TIMESTAMP dibaca sebagai UTC, sama seperti saat dump dibuat.

SET @zona_lama = @@session.time_zone;
SET time_zone = '+00:00';

INSERT INTO `users` (`id_user`, `username`, `name`, `email`, `password`, `role`, `status`, `gagal_login`, `terkunci_pada`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'owner', 'Budi Santoso (Owner)', 'owner@rembokas.com', '$2y$10$zbIaEKro0tm0Z5ftx4BDJOeHbeGBsWg8g1/eMkCirk9INYxycWefa', 'owner', 'Aktif', 0, NULL, NULL, '2026-11-20 08:20:36', '2026-11-26 02:12:40'),
(2, 'rina', 'Rina Andini (Kasir)', 'rina@rembokas.com', '$2y$10$zbIaEKro0tm0Z5ftx4BDJOeHbeGBsWg8g1/eMkCirk9INYxycWefa', 'kasir', 'Aktif', 0, NULL, NULL, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(20, 'asep_aja', 'asep stroberi', 'asepstroberi@gmail.com', '$2y$12$u.p7eohRSYMfq5ZiMdk/8uumQ24AnFtvMh598qcP8lrAcF0kKVgr2', 'kasir', 'Aktif', 0, NULL, NULL, '2026-11-26 02:19:43', '2026-11-26 02:22:42');

INSERT INTO `supplier` (`id_supplier`, `nama_supplier`, `no_hp`, `alamat`, `created_at`, `updated_at`) VALUES
(1, 'Toko Berkah Unggas', '081234567890', 'Pasar Induk Kramat Jati Kios A-12', '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(2, 'Grosir Sembako Jaya', '085678901234', 'Jl. Merdeka No. 45, Jakarta Barat', '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(3, 'Agen Sayur Segar Bu Lina', '087890123456', 'Sentra Sayur Mayur Blok B-03', '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(4, 'PT Maju Jaya Abadi', '081122334455', 'Jl. Gatot Subroto Kav. 123, Jakarta', '2026-11-20 09:56:09', '2026-11-20 09:56:09');

INSERT INTO `pelanggan` (`id_pelanggan`, `nama_pelanggan`, `no_hp`, `alamat`, `created_at`, `updated_at`) VALUES
(1, 'Pelanggan Umum', NULL, NULL, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(2, 'BCA Thamrin Corporate', '082198765432', 'Menara BCA Lt. 14', '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(3, 'Ibu Ratna Catering', '081345678901', 'Jl. Tebet Barat Raya No. 12', '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(4, 'Seo Joong Hwan', '081234567890', 'Jl. Sudirman No. 12, Jakarta Selatan', '2026-11-20 09:55:56', '2026-11-20 09:55:56');

INSERT INTO `bahan_baku` (`id_bahan_baku`, `nama_bahan_baku`, `satuan`, `stok`, `stok_minimum`, `harga_rata_rata`, `created_at`, `updated_at`) VALUES
(1, 'Daging Ayam Fillet', 'kg', 35.000, 10.000, 45000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(2, 'Cabai Rawit Merah', 'kg', 1.200, 3.000, 60000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(3, 'Minyak Goreng', 'liter', 25.000, 10.000, 18000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(4, 'Tepung Bumbu Crispy', 'kg', 20.000, 8.000, 22000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(5, 'Beras Premium', 'kg', 50.000, 15.000, 15000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(6, 'Bawang Putih', 'kg', 0.800, 2.000, 38000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(7, 'Gula Pasir', 'kg', 12.000, 5.000, 17500.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(8, 'Teh Celup Jumbo', 'pcs', 80.000, 30.000, 1200.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(9, 'Jeruk Peras Segar', 'kg', 8.000, 4.000, 20000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(10, 'Kemasan Box Rembo', 'pcs', 250.000, 100.000, 1500.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36');

INSERT INTO `menu` (`id_menu`, `nama_menu`, `kategori_menu`, `harga_jual`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Ayam Crispy Sambal Korek', 'Makanan', 22000.00, 'Tersedia', '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(2, 'Ayam Geprek Rembo', 'Makanan', 20000.00, 'Tersedia', '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(3, 'Nasi Putih Pulen', 'Tambahan', 5000.00, 'Tersedia', '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(4, 'Es Teh Manis Rembo', 'Minuman', 6000.00, 'Tersedia', '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(5, 'Es Jeruk Peras Segar', 'Minuman', 8000.00, 'Tersedia', '2026-11-20 08:20:36', '2026-11-20 08:20:36');

INSERT INTO `channel_penjualan` (`id_channel`, `nama_channel`, `status`, `persen_komisi`, `created_at`, `updated_at`) VALUES
(1, 'Di Tempat', 'Aktif', 0.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(2, 'GoFood', 'Aktif', 20.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(3, 'GrabFood', 'Aktif', 20.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(4, 'ShopeeFood', 'Aktif', 20.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36');

INSERT INTO `coa` (`kode_akun`, `nama_akun`, `kategori`, `saldo_normal`, `saldo_awal`, `aktif`, `created_at`, `updated_at`) VALUES
('1101', 'Kas', 'Aset', 'Debit', 15000000.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('1102', 'Bank & QRIS', 'Aset', 'Debit', 20000000.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('1103', 'Saldo Platform Online', 'Aset', 'Debit', 5000000.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('1301', 'Persediaan Bahan Baku', 'Aset', 'Debit', 10000000.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('1501', 'Peralatan', 'Aset', 'Debit', 25000000.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('2101', 'Utang Usaha', 'Kewajiban', 'Kredit', 0.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('3101', 'Modal Pemilik', 'Ekuitas', 'Kredit', 75000000.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('4101', 'Pendapatan Penjualan', 'Pendapatan', 'Kredit', 0.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('4102', 'Potongan Penjualan', 'Pendapatan', 'Debit', 0.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('5101', 'Harga Pokok Penjualan', 'Beban', 'Debit', 0.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('6101', 'Beban Komisi Platform', 'Beban', 'Debit', 0.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('6102', 'Beban Gaji', 'Beban', 'Debit', 0.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('6103', 'Beban Listrik & Air', 'Beban', 'Debit', 0.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('6104', 'Beban Gas', 'Beban', 'Debit', 0.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('6105', 'Beban Sewa', 'Beban', 'Debit', 0.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
('6199', 'Beban Lain-lain', 'Beban', 'Debit', 0.00, 1, '2026-11-20 08:20:36', '2026-11-20 08:20:36');

INSERT INTO `resep` (`id_resep`, `id_menu`, `id_bahan_baku`, `jumlah_pakai`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 0.200, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(2, 1, 4, 0.050, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(3, 1, 3, 0.050, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(4, 1, 2, 0.025, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(5, 1, 6, 0.010, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(6, 1, 10, 1.000, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(7, 2, 1, 0.200, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(8, 2, 4, 0.050, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(9, 2, 3, 0.050, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(10, 2, 2, 0.020, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(11, 2, 10, 1.000, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(12, 3, 5, 0.120, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(13, 4, 8, 1.000, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(14, 4, 7, 0.030, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(15, 5, 9, 0.150, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(16, 5, 7, 0.025, '2026-11-20 08:20:36', '2026-11-20 08:20:36');

INSERT INTO `pembelian` (`id_pembelian`, `no_nota`, `tanggal_pembelian`, `total_pembelian`, `id_supplier`, `id_user`, `status`, `created_at`, `updated_at`) VALUES
(1, 'INV-BU-20261110-01', '2026-11-10', 1200000.00, 1, 2, 'terverifikasi', '2026-11-20 08:20:36', '2026-11-20 08:20:36');

INSERT INTO `detail_pembelian` (`id_detail_pembelian`, `id_pembelian`, `id_bahan_baku`, `qty`, `harga_beli`, `subtotal`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 20.000, 45000.00, 900000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(2, 1, 2, 5.000, 60000.00, 300000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36');

INSERT INTO `penjualan` (`id_penjualan`, `no_nota`, `id_user`, `id_pelanggan`, `id_channel`, `tanggal_penjualan`, `metode_pembayaran`, `komisi`, `diskon`, `total_penjualan`, `no_pesanan_channel`, `bukti_path`, `ocr_teks`, `status`, `created_at`, `updated_at`) VALUES
(1, 'PJ-2611-001', 2, 1, 1, '2026-11-15 11:30:00', 'Tunai', 0.00, 0.00, 35000.00, NULL, NULL, '1 Ayam Crispy Sambal Korek\n1 Nasi Putih Pulen\n1 Es Jeruk Peras Segar', 'terverifikasi', '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(2, 'PJ-2611-002', 2, 1, 2, '2026-11-15 12:15:00', 'Saldo Platform', 17200.00, 0.00, 86000.00, 'GF-892182901', NULL, 'GoFood Order GF-892182901\n3x Ayam Crispy Sambal Korek\n2x Es Teh Manis Rembo\nTotal: 86.000', 'terverifikasi', '2026-11-20 08:20:36', '2026-11-20 08:20:36');

INSERT INTO `detail_penjualan` (`id_detail_penjualan`, `id_penjualan`, `id_menu`, `qty`, `harga_satuan`, `subtotal`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 22000.00, 22000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(2, 1, 3, 1, 5000.00, 5000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(3, 1, 5, 1, 8000.00, 8000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(4, 2, 1, 3, 24000.00, 72000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(5, 2, 4, 2, 7000.00, 14000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36');

INSERT INTO `pemakaian_bahan` (`id_pemakaian`, `id_penjualan`, `id_bahan_baku`, `jumlah_pakai`, `harga_pokok`, `subtotal`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 0.200, 45000.00, 9000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(2, 1, 4, 0.050, 22000.00, 1100.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(3, 1, 3, 0.050, 18000.00, 900.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(4, 1, 2, 0.025, 60000.00, 1500.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(5, 1, 10, 1.000, 1500.00, 1500.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(6, 1, 5, 0.120, 15000.00, 1800.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(7, 1, 9, 0.150, 20000.00, 3000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(8, 1, 7, 0.025, 17500.00, 437.50, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(9, 2, 1, 0.600, 45000.00, 27000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(10, 2, 10, 2.000, 1500.00, 3000.00, '2026-11-20 08:20:36', '2026-11-20 08:20:36');

INSERT INTO `beban` (`id_beban`, `id_user`, `tanggal_beban`, `kode_akun`, `nama_beban`, `total`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, '2026-11-18', '6103', 'Bayar Listrik & Air PLN/PAM November', 350000.00, 'terverifikasi', '2026-11-20 08:20:36', '2026-11-20 08:20:36'),
(2, 2, '2026-11-19', '6104', 'Beli Tabung Gas LPG 12kg (2 tabung)', 420000.00, 'terverifikasi', '2026-11-20 08:20:36', '2026-11-20 08:20:36');

INSERT INTO `jurnal_umum_pembelian` (`id`, `id_pembelian`, `kode_akun`, `debit`, `kredit`, `created_at`) VALUES
(1, 1, '1301', 1200000.00, 0.00, '2026-11-20 08:20:36'),
(2, 1, '1101', 0.00, 1200000.00, '2026-11-20 08:20:36');

INSERT INTO `jurnal_umum_penjualan` (`id`, `id_penjualan`, `kode_akun`, `debit`, `kredit`, `created_at`) VALUES
(1, 1, '1101', 35000.00, 0.00, '2026-11-20 08:20:36'),
(2, 1, '4101', 0.00, 35000.00, '2026-11-20 08:20:36'),
(3, 1, '5101', 19237.50, 0.00, '2026-11-20 08:20:36'),
(4, 1, '1301', 0.00, 19237.50, '2026-11-20 08:20:36'),
(5, 2, '1103', 68800.00, 0.00, '2026-11-20 08:20:36'),
(6, 2, '6101', 17200.00, 0.00, '2026-11-20 08:20:36'),
(7, 2, '4101', 0.00, 86000.00, '2026-11-20 08:20:36'),
(8, 2, '5101', 30000.00, 0.00, '2026-11-20 08:20:36'),
(9, 2, '1301', 0.00, 30000.00, '2026-11-20 08:20:36');

INSERT INTO `jurnal_umum_beban` (`id`, `id_beban`, `kode_akun`, `debit`, `kredit`, `created_at`) VALUES
(1, 1, '6103', 350000.00, 0.00, '2026-11-20 08:20:36'),
(2, 1, '1101', 0.00, 350000.00, '2026-11-20 08:20:36'),
(3, 2, '6104', 420000.00, 0.00, '2026-11-20 08:20:36'),
(4, 2, '1101', 0.00, 420000.00, '2026-11-20 08:20:36');

SET time_zone = @zona_lama;
