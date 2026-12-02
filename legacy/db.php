<?php
// C:\xampp\htdocs\rembokas\db.php
// Konfigurasi Database XAMPP MySQL untuk RemboKas

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'rembokas_db';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO("mysql:host={$dbHost};port={$dbPort}", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$dbName}`");

    // Buat 17 Tabel jika belum ada
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id_user BIGINT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('owner','kasir') NOT NULL DEFAULT 'kasir',
            remember_token VARCHAR(100) NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS supplier (
            id_supplier BIGINT AUTO_INCREMENT PRIMARY KEY,
            nama_supplier VARCHAR(100) NOT NULL UNIQUE,
            no_hp VARCHAR(15) NOT NULL,
            alamat TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS pelanggan (
            id_pelanggan BIGINT AUTO_INCREMENT PRIMARY KEY,
            nama_pelanggan VARCHAR(100) NOT NULL,
            no_hp VARCHAR(15) NULL,
            alamat TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_pelanggan_nama (nama_pelanggan)
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS bahan_baku (
            id_bahan_baku BIGINT AUTO_INCREMENT PRIMARY KEY,
            nama_bahan_baku VARCHAR(100) NOT NULL UNIQUE,
            satuan ENUM('kg','gram','liter','ml','pcs') NOT NULL,
            stok DECIMAL(12,3) NOT NULL DEFAULT 0,
            stok_minimum DECIMAL(12,3) NOT NULL DEFAULT 0,
            harga_rata_rata DECIMAL(15,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS menu (
            id_menu BIGINT AUTO_INCREMENT PRIMARY KEY,
            nama_menu VARCHAR(100) NOT NULL UNIQUE,
            kategori_menu ENUM('Makanan','Minuman','Tambahan') NOT NULL,
            harga_jual DECIMAL(15,2) NOT NULL,
            status ENUM('Tersedia','Habis') NOT NULL DEFAULT 'Tersedia',
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS resep (
            id_resep BIGINT AUTO_INCREMENT PRIMARY KEY,
            id_menu BIGINT NOT NULL,
            id_bahan_baku BIGINT NOT NULL,
            jumlah_pakai DECIMAL(12,3) NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_menu_bahan (id_menu, id_bahan_baku),
            FOREIGN KEY (id_menu) REFERENCES menu(id_menu) ON DELETE RESTRICT,
            FOREIGN KEY (id_bahan_baku) REFERENCES bahan_baku(id_bahan_baku) ON DELETE RESTRICT
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS channel_penjualan (
            id_channel BIGINT AUTO_INCREMENT PRIMARY KEY,
            nama_channel VARCHAR(50) NOT NULL UNIQUE,
            status ENUM('Aktif','NonAktif') NOT NULL DEFAULT 'Aktif',
            persen_komisi DECIMAL(5,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS coa (
            kode_akun CHAR(4) PRIMARY KEY,
            nama_akun VARCHAR(100) NOT NULL,
            kategori ENUM('Aset','Kewajiban','Ekuitas','Pendapatan','Beban') NOT NULL,
            saldo_normal ENUM('Debit','Kredit') NOT NULL,
            saldo_awal DECIMAL(15,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS pembelian (
            id_pembelian BIGINT AUTO_INCREMENT PRIMARY KEY,
            no_nota VARCHAR(50) NOT NULL,
            tanggal_pembelian DATE NOT NULL,
            total_pembelian DECIMAL(15,2) NOT NULL,
            id_supplier BIGINT NOT NULL,
            id_user BIGINT NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_supplier_nota (id_supplier, no_nota),
            INDEX idx_tgl_beli (tanggal_pembelian),
            FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier) ON DELETE RESTRICT,
            FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS detail_pembelian (
            id_detail_pembelian BIGINT AUTO_INCREMENT PRIMARY KEY,
            id_pembelian BIGINT NOT NULL,
            id_bahan_baku BIGINT NOT NULL,
            qty DECIMAL(12,3) NOT NULL,
            harga_beli DECIMAL(15,2) NOT NULL,
            subtotal DECIMAL(15,2) NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (id_pembelian) REFERENCES pembelian(id_pembelian) ON DELETE RESTRICT,
            FOREIGN KEY (id_bahan_baku) REFERENCES bahan_baku(id_bahan_baku) ON DELETE RESTRICT
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS penjualan (
            id_penjualan BIGINT AUTO_INCREMENT PRIMARY KEY,
            no_nota VARCHAR(20) NOT NULL UNIQUE,
            id_user BIGINT NOT NULL,
            id_pelanggan BIGINT NULL,
            id_channel BIGINT NOT NULL,
            tanggal_penjualan DATETIME NOT NULL,
            metode_pembayaran ENUM('Tunai','QRIS','Saldo Platform') NOT NULL,
            komisi DECIMAL(15,2) NOT NULL DEFAULT 0,
            diskon DECIMAL(15,2) NOT NULL DEFAULT 0,
            total_penjualan DECIMAL(15,2) NOT NULL,
            no_pesanan_channel VARCHAR(50) NULL,
            bukti_path VARCHAR(255) NULL,
            ocr_teks TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_channel_pesanan (id_channel, no_pesanan_channel),
            INDEX idx_tgl_jual (tanggal_penjualan),
            FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT,
            FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan) ON DELETE RESTRICT,
            FOREIGN KEY (id_channel) REFERENCES channel_penjualan(id_channel) ON DELETE RESTRICT
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS detail_penjualan (
            id_detail_penjualan BIGINT AUTO_INCREMENT PRIMARY KEY,
            id_penjualan BIGINT NOT NULL,
            id_menu BIGINT NOT NULL,
            qty INT UNSIGNED NOT NULL,
            harga_satuan DECIMAL(15,2) NOT NULL,
            subtotal DECIMAL(15,2) NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan) ON DELETE RESTRICT,
            FOREIGN KEY (id_menu) REFERENCES menu(id_menu) ON DELETE RESTRICT
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS pemakaian_bahan (
            id_pemakaian BIGINT AUTO_INCREMENT PRIMARY KEY,
            id_penjualan BIGINT NOT NULL,
            id_bahan_baku BIGINT NOT NULL,
            jumlah_pakai DECIMAL(12,3) NOT NULL,
            harga_pokok DECIMAL(15,2) NOT NULL,
            subtotal DECIMAL(15,2) NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan) ON DELETE RESTRICT,
            FOREIGN KEY (id_bahan_baku) REFERENCES bahan_baku(id_bahan_baku) ON DELETE RESTRICT
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS beban (
            id_beban BIGINT AUTO_INCREMENT PRIMARY KEY,
            id_user BIGINT NOT NULL,
            tanggal_beban DATE NOT NULL,
            nama_beban VARCHAR(150) NOT NULL,
            total DECIMAL(15,2) NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_tgl_beban (tanggal_beban),
            FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS jurnal_umum_pembelian (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            id_pembelian BIGINT NOT NULL,
            kode_akun CHAR(4) NOT NULL,
            debit DECIMAL(15,2) NOT NULL DEFAULT 0,
            kredit DECIMAL(15,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_pembelian) REFERENCES pembelian(id_pembelian) ON DELETE RESTRICT,
            FOREIGN KEY (kode_akun) REFERENCES coa(kode_akun) ON DELETE RESTRICT
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS jurnal_umum_penjualan (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            id_penjualan BIGINT NOT NULL,
            kode_akun CHAR(4) NOT NULL,
            debit DECIMAL(15,2) NOT NULL DEFAULT 0,
            kredit DECIMAL(15,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan) ON DELETE RESTRICT,
            FOREIGN KEY (kode_akun) REFERENCES coa(kode_akun) ON DELETE RESTRICT
        ) ENGINE=InnoDB;

        CREATE TABLE IF NOT EXISTS jurnal_umum_beban (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            id_beban BIGINT NOT NULL,
            kode_akun CHAR(4) NOT NULL,
            debit DECIMAL(15,2) NOT NULL DEFAULT 0,
            kredit DECIMAL(15,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_beban) REFERENCES beban(id_beban) ON DELETE RESTRICT,
            FOREIGN KEY (kode_akun) REFERENCES coa(kode_akun) ON DELETE RESTRICT
        ) ENGINE=InnoDB;
    ");

    // Periksa apakah seed awal sudah ada
    $userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($userCount == 0) {
        // 1. Seed Users (Owner & Kasir)
        $passHash = password_hash('password123', PASSWORD_BCRYPT);
        $pdo->exec("
            INSERT INTO users (username, name, email, password, role) VALUES 
            ('owner', 'Budi Santoso (Owner)', 'owner@rembokas.com', '{$passHash}', 'owner'),
            ('rina', 'Rina Andini (Kasir)', 'rina@rembokas.com', '{$passHash}', 'kasir');
        ");

        // 2. Seed COA Standar Bagian 6.1 PRD + Saldo Awal Seimbang
        $pdo->exec("
            INSERT INTO coa (kode_akun, nama_akun, kategori, saldo_normal, saldo_awal) VALUES
            ('1101', 'Kas', 'Aset', 'Debit', 15000000.00),
            ('1102', 'Bank & QRIS', 'Aset', 'Debit', 20000000.00),
            ('1103', 'Saldo Platform Online', 'Aset', 'Debit', 5000000.00),
            ('1301', 'Persediaan Bahan Baku', 'Aset', 'Debit', 10000000.00),
            ('1501', 'Peralatan', 'Aset', 'Debit', 25000000.00),
            ('2101', 'Utang Usaha', 'Kewajiban', 'Kredit', 0.00),
            ('3101', 'Modal Pemilik', 'Ekuitas', 'Kredit', 75000000.00),
            ('4101', 'Pendapatan Penjualan', 'Pendapatan', 'Kredit', 0.00),
            ('4102', 'Potongan Penjualan', 'Pendapatan', 'Debit', 0.00),
            ('5101', 'Harga Pokok Penjualan', 'Beban', 'Debit', 0.00),
            ('6101', 'Beban Komisi Platform', 'Beban', 'Debit', 0.00),
            ('6102', 'Beban Gaji', 'Beban', 'Debit', 0.00),
            ('6103', 'Beban Listrik & Air', 'Beban', 'Debit', 0.00),
            ('6104', 'Beban Gas', 'Beban', 'Debit', 0.00),
            ('6105', 'Beban Sewa', 'Beban', 'Debit', 0.00),
            ('6199', 'Beban Lain-lain', 'Beban', 'Debit', 0.00);
        ");

        // 3. Seed Channel Penjualan
        $pdo->exec("
            INSERT INTO channel_penjualan (nama_channel, status, persen_komisi) VALUES
            ('Di Tempat', 'Aktif', 0.00),
            ('GoFood', 'Aktif', 20.00),
            ('GrabFood', 'Aktif', 20.00),
            ('ShopeeFood', 'Aktif', 20.00);
        ");

        // 4. Seed Supplier
        $pdo->exec("
            INSERT INTO supplier (nama_supplier, no_hp, alamat) VALUES
            ('Toko Berkah Unggas', '081234567890', 'Pasar Induk Kramat Jati Kios A-12'),
            ('Grosir Sembako Jaya', '085678901234', 'Jl. Merdeka No. 45, Jakarta Barat'),
            ('Agen Sayur Segar Bu Lina', '087890123456', 'Sentra Sayur Mayur Blok B-03');
        ");

        // 5. Seed Pelanggan
        $pdo->exec("
            INSERT INTO pelanggan (nama_pelanggan, no_hp, alamat) VALUES
            ('Pelanggan Umum', NULL, NULL),
            ('BCA Thamrin Corporate', '082198765432', 'Menara BCA Lt. 14'),
            ('Ibu Ratna Catering', '081345678901', 'Jl. Tebet Barat Raya No. 12');
        ");

        // 6. Seed Bahan Baku
        $pdo->exec("
            INSERT INTO bahan_baku (nama_bahan_baku, satuan, stok, stok_minimum, harga_rata_rata) VALUES
            ('Daging Ayam Fillet', 'kg', 35.000, 10.000, 45000.00),
            ('Cabai Rawit Merah', 'kg', 1.200, 3.000, 60000.00),
            ('Minyak Goreng', 'liter', 25.000, 10.000, 18000.00),
            ('Tepung Bumbu Crispy', 'kg', 20.000, 8.000, 22000.00),
            ('Beras Premium', 'kg', 50.000, 15.000, 15000.00),
            ('Bawang Putih', 'kg', 0.800, 2.000, 38000.00),
            ('Gula Pasir', 'kg', 12.000, 5.000, 17500.00),
            ('Teh Celup Jumbo', 'pcs', 80.000, 30.000, 1200.00),
            ('Jeruk Peras Segar', 'kg', 8.000, 4.000, 20000.00),
            ('Kemasan Box Rembo', 'pcs', 250.000, 100.000, 1500.00);
        ");

        // 7. Seed Menu & Resep
        $pdo->exec("
            INSERT INTO menu (id_menu, nama_menu, kategori_menu, harga_jual, status) VALUES
            (1, 'Ayam Crispy Sambal Korek', 'Makanan', 22000.00, 'Tersedia'),
            (2, 'Ayam Geprek Rembo', 'Makanan', 20000.00, 'Tersedia'),
            (3, 'Nasi Putih Pulen', 'Tambahan', 5000.00, 'Tersedia'),
            (4, 'Es Teh Manis Rembo', 'Minuman', 6000.00, 'Tersedia'),
            (5, 'Es Jeruk Peras Segar', 'Minuman', 8000.00, 'Tersedia');

            INSERT INTO resep (id_menu, id_bahan_baku, jumlah_pakai) VALUES
            (1, 1, 0.200), (1, 4, 0.050), (1, 3, 0.050), (1, 2, 0.025), (1, 6, 0.010), (1, 10, 1.000),
            (2, 1, 0.200), (2, 4, 0.050), (2, 3, 0.050), (2, 2, 0.020), (2, 10, 1.000),
            (3, 5, 0.120),
            (4, 8, 1.000), (4, 7, 0.030),
            (5, 9, 0.150), (5, 7, 0.025);
        ");

        // 8. Seed Sampel Transaksi Awal
        // Pembelian
        $pdo->exec("
            INSERT INTO pembelian (id_pembelian, no_nota, tanggal_pembelian, total_pembelian, id_supplier, id_user) VALUES
            (1, 'INV-BU-20261110-01', '2026-11-10', 1200000.00, 1, 2);

            INSERT INTO detail_pembelian (id_pembelian, id_bahan_baku, qty, harga_beli, subtotal) VALUES
            (1, 1, 20.000, 45000.00, 900000.00),
            (1, 2, 5.000, 60000.00, 300000.00);

            INSERT INTO jurnal_umum_pembelian (id_pembelian, kode_akun, debit, kredit) VALUES
            (1, '1301', 1200000.00, 0.00),
            (1, '1101', 0.00, 1200000.00);
        ");

        // Penjualan Di Tempat
        $pdo->exec("
            INSERT INTO penjualan (id_penjualan, no_nota, id_user, id_pelanggan, id_channel, tanggal_penjualan, metode_pembayaran, komisi, diskon, total_penjualan, no_pesanan_channel, ocr_teks) VALUES
            (1, 'PJ-2611-001', 2, 1, 1, '2026-11-15 11:30:00', 'Tunai', 0.00, 0.00, 35000.00, NULL, '1 Ayam Crispy Sambal Korek\n1 Nasi Putih Pulen\n1 Es Jeruk Peras Segar');

            INSERT INTO detail_penjualan (id_penjualan, id_menu, qty, harga_satuan, subtotal) VALUES
            (1, 1, 1, 22000.00, 22000.00),
            (1, 3, 1, 5000.00, 5000.00),
            (1, 5, 1, 8000.00, 8000.00);

            INSERT INTO pemakaian_bahan (id_penjualan, id_bahan_baku, jumlah_pakai, harga_pokok, subtotal) VALUES
            (1, 1, 0.200, 45000.00, 9000.00),
            (1, 4, 0.050, 22000.00, 1100.00),
            (1, 3, 0.050, 18000.00, 900.00),
            (1, 2, 0.025, 60000.00, 1500.00),
            (1, 10, 1.000, 1500.00, 1500.00),
            (1, 5, 0.120, 15000.00, 1800.00),
            (1, 9, 0.150, 20000.00, 3000.00),
            (1, 7, 0.025, 17500.00, 437.50);

            INSERT INTO jurnal_umum_penjualan (id_penjualan, kode_akun, debit, kredit) VALUES
            (1, '1101', 35000.00, 0.00),
            (1, '4101', 0.00, 35000.00),
            (1, '5101', 19237.50, 0.00),
            (1, '1301', 0.00, 19237.50);
        ");

        // Penjualan Online GoFood
        $pdo->exec("
            INSERT INTO penjualan (id_penjualan, no_nota, id_user, id_pelanggan, id_channel, tanggal_penjualan, metode_pembayaran, komisi, diskon, total_penjualan, no_pesanan_channel, ocr_teks) VALUES
            (2, 'PJ-2611-002', 2, 1, 2, '2026-11-15 12:15:00', 'Saldo Platform', 17200.00, 0.00, 86000.00, 'GF-892182901', 'GoFood Order GF-892182901\n3x Ayam Crispy Sambal Korek\n2x Es Teh Manis Rembo\nTotal: 86.000');

            INSERT INTO detail_penjualan (id_penjualan, id_menu, qty, harga_satuan, subtotal) VALUES
            (2, 1, 3, 24000.00, 72000.00),
            (2, 4, 2, 7000.00, 14000.00);

            INSERT INTO pemakaian_bahan (id_penjualan, id_bahan_baku, jumlah_pakai, harga_pokok, subtotal) VALUES
            (2, 1, 0.600, 45000.00, 27000.00),
            (2, 10, 2.000, 1500.00, 3000.00);

            INSERT INTO jurnal_umum_penjualan (id_penjualan, kode_akun, debit, kredit) VALUES
            (2, '1103', 68800.00, 0.00),
            (2, '6101', 17200.00, 0.00),
            (2, '4101', 0.00, 86000.00),
            (2, '5101', 30000.00, 0.00),
            (2, '1301', 0.00, 30000.00);
        ");

        // Beban Operasional
        $pdo->exec("
            INSERT INTO beban (id_beban, id_user, tanggal_beban, nama_beban, total) VALUES
            (1, 2, '2026-11-18', 'Bayar Listrik & Air PLN/PAM November', 350000.00),
            (2, 2, '2026-11-19', 'Beli Tabung Gas LPG 12kg (2 tabung)', 420000.00);

            INSERT INTO jurnal_umum_beban (id_beban, kode_akun, debit, kredit) VALUES
            (1, '6103', 350000.00, 0.00),
            (1, '1101', 0.00, 350000.00),
            (2, '6104', 420000.00, 0.00),
            (2, '1101', 0.00, 420000.00);
        ");
    }
} catch (Exception $e) {
    die("Error Database RemboKas: " . $e->getMessage());
}
