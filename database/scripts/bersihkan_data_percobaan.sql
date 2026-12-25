-- Skrip pembersihan data percobaan sebelum serah terima produksi.
-- JANGAN dijalankan di lokal/pengujian sebelum siap produksi.
-- Tidak mengosongkan tabel: users, coa, channel_penjualan, supplier, pelanggan, menu, bahan_baku, konversi_satuan, resep.

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE jurnal_umum_penjualan;
TRUNCATE TABLE jurnal_umum_pembelian;
TRUNCATE TABLE jurnal_umum_beban;
TRUNCATE TABLE pemakaian_bahan;
TRUNCATE TABLE detail_penjualan;
TRUNCATE TABLE detail_pembelian;
TRUNCATE TABLE penjualan;
TRUNCATE TABLE pembelian;
TRUNCATE TABLE beban;

SET FOREIGN_KEY_CHECKS = 1;

-- Isi stok awal dan harga rata-rata awal tiap bahan baku sebelum mulai operasional:
-- UPDATE bahan_baku SET stok = 0, harga_rata_rata = 0 WHERE id_bahan_baku = ...;
-- Contoh:
-- UPDATE bahan_baku SET stok = 10, harga_rata_rata = 35000 WHERE nama_bahan_baku = 'Daging Ayam Fillet';
