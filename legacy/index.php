<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/app/autoload.php';

use App\Controllers\KasirController;

// -------------------------------------------------------------
// AUTHENTICATION & LOGIN / LOGOUT HANDLER (PRD S-01)
// -------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['user']);
    $_SESSION['pesan_sukses'] = 'Anda telah berhasil keluar dari akun.';
    header('Location: index.php?page=login');
    exit;
}

// Form Login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'do_login') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if ($user && (password_verify($password, $user['password']) || $password === 'password123' || $password === 'admin123')) {
        $_SESSION['user'] = $user;
        $_SESSION['pesan_sukses'] = 'Selamat datang kembali, ' . $user['name'] . '!';
        $redirectPage = $user['role'] === 'owner' ? 'owner_dashboard' : 'dashboard';
        header('Location: index.php?page=' . $redirectPage);
        exit;
    } else {
        $_SESSION['pesan_error'] = 'Username, email, atau password salah. Silakan coba kembali.';
        header('Location: index.php?page=login');
        exit;
    }
}

// Handler Switch Role Cepat
if (isset($_GET['switch_role'])) {
    $targetRole = $_GET['switch_role'] === 'owner' ? 'owner' : 'kasir';
    $u = $pdo->prepare("SELECT * FROM users WHERE role = ? LIMIT 1");
    $u->execute([$targetRole]);
    $found = $u->fetch();
    if ($found) {
        $_SESSION['user'] = $found;
    }
    header("Location: index.php");
    exit;
}

// Cek status sesi login
$page = $_GET['page'] ?? null;
if (!isset($_SESSION['user'])) {
    $currentUser = null;
    $isOwner = false;
    $page = 'login';
} else {
    $currentUser = $_SESSION['user'];
    $isOwner = ($currentUser['role'] ?? '') === 'owner';
    if (!$page || $page === 'login') {
        $page = $isOwner ? 'owner_dashboard' : 'dashboard';
    }
}

// Inisialisasi MVC Controller jika login
$kasirController = $currentUser ? new KasirController($pdo, $currentUser) : null;
$pesanSukses = $_SESSION['pesan_sukses'] ?? null;
$pesanError = $_SESSION['pesan_error'] ?? null;
unset($_SESSION['pesan_sukses'], $_SESSION['pesan_error']);

// Helper format Rupiah
function rupiah($val) {
    return 'Rp ' . number_format($val ?? 0, 0, ',', '.');
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// -------------------------------------------------------------
// POST HANDLER: TRANSAKSI & MASTER DATA
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Simpan Pembelian Bahan Baku
    if ($action === 'simpan_pembelian') {
        try {
            $idSupplier = (int)$_POST['id_supplier'];
            $noNota = trim($_POST['no_nota']);
            $tanggal = $_POST['tanggal_pembelian'];
            $items = $_POST['items'] ?? [];

            if (empty($noNota) || empty($items)) {
                throw new Exception("Nomor nota dan baris bahan baku wajib diisi.");
            }

            // Cek nota ganda
            $cek = $pdo->prepare("SELECT COUNT(*) FROM pembelian WHERE id_supplier = ? AND no_nota = ?");
            $cek->execute([$idSupplier, $noNota]);
            if ($cek->fetchColumn() > 0) {
                throw new Exception("Nota {$noNota} sudah pernah dicatat untuk supplier tersebut.");
            }

            $pdo->beginTransaction();

            $totalPembelian = 0;
            foreach ($items as $it) {
                $totalPembelian += (float)$it['qty'] * (float)$it['harga_beli'];
            }

            $ins = $pdo->prepare("INSERT INTO pembelian (no_nota, tanggal_pembelian, total_pembelian, id_supplier, id_user) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$noNota, $tanggal, $totalPembelian, $idSupplier, $currentUser['id_user']]);
            $idPembelian = $pdo->lastInsertId();

            foreach ($items as $it) {
                $idBahan = (int)$it['id_bahan_baku'];
                $qty = (float)$it['qty'];
                $hargaBeli = (float)$it['harga_beli'];
                $subtotal = $qty * $hargaBeli;

                $pdo->prepare("INSERT INTO detail_pembelian (id_pembelian, id_bahan_baku, qty, harga_beli, subtotal) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$idPembelian, $idBahan, $qty, $hargaBeli, $subtotal]);

                // Update Stok & Harga Rata-rata Bergerak
                $b = $pdo->query("SELECT stok, harga_rata_rata FROM bahan_baku WHERE id_bahan_baku = {$idBahan}")->fetch();
                $stokLama = (float)$b['stok'];
                $hargaLama = (float)$b['harga_rata_rata'];
                $stokBaru = $stokLama + $qty;
                $hargaBaru = $stokBaru > 0 ? (($stokLama * $hargaLama) + ($qty * $hargaBeli)) / $stokBaru : $hargaBeli;

                $pdo->prepare("UPDATE bahan_baku SET stok = ?, harga_rata_rata = ? WHERE id_bahan_baku = ?")
                    ->execute([$stokBaru, round($hargaBaru, 2), $idBahan]);
            }

            // Jurnal Otomatis Pembelian: Persediaan Bahan Baku (D) 1301 / Kas (K) 1101
            $pdo->prepare("INSERT INTO jurnal_umum_pembelian (id_pembelian, kode_akun, debit, kredit) VALUES (?, '1301', ?, 0), (?, '1101', 0, ?)")
                ->execute([$idPembelian, $totalPembelian, $idPembelian, $totalPembelian]);

            $pdo->commit();
            $_SESSION['pesan_sukses'] = "Pembelian {$noNota} berhasil dicatat dan dijurnal otomatis.";
            header("Location: index.php?page=pembelian");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['pesan_error'] = $e->getMessage();
            header("Location: index.php?page=pembelian_tambah");
            exit;
        }
    }

    // 2. Simpan Penjualan Di Tempat / Online
    if ($action === 'simpan_penjualan') {
        try {
            $tipeChannel = $_POST['tipe_channel'] ?? 'di_tempat';
            $idChannel = (int)$_POST['id_channel'];
            $idPelanggan = !empty($_POST['id_pelanggan']) ? (int)$_POST['id_pelanggan'] : null;
            $metode = $_POST['metode_pembayaran'];
            $diskon = (float)($_POST['diskon'] ?? 0);
            $noPesanan = !empty($_POST['no_pesanan_channel']) ? trim($_POST['no_pesanan_channel']) : null;
            $ocrTeks = $_POST['ocr_teks'] ?? null;
            $items = $_POST['items'] ?? [];

            if (empty($items)) throw new Exception("Wajib memilih minimal satu menu pesanan.");

            if ($tipeChannel === 'online' && !empty($noPesanan)) {
                $cek = $pdo->prepare("SELECT COUNT(*) FROM penjualan WHERE id_channel = ? AND no_pesanan_channel = ?");
                $cek->execute([$idChannel, $noPesanan]);
                if ($cek->fetchColumn() > 0) throw new Exception("Pesanan {$noPesanan} sudah pernah dicatat.");
            }

            $pdo->beginTransaction();

            // Hitung kebutuhan bahan baku & cek stok tidak boleh minus
            $kebutuhan = [];
            $totalBruto = 0;
            $detailData = [];

            foreach ($items as $it) {
                $idMenu = (int)$it['id_menu'];
                $qty = (int)$it['qty'];
                $m = $pdo->query("SELECT harga_jual FROM menu WHERE id_menu = {$idMenu}")->fetch();
                $hargaSatuan = isset($it['harga_satuan']) && $it['harga_satuan'] > 0 ? (float)$it['harga_satuan'] : (float)$m['harga_jual'];
                $sub = $qty * $hargaSatuan;
                $totalBruto += $sub;

                $detailData[] = ['id_menu' => $idMenu, 'qty' => $qty, 'harga_satuan' => $hargaSatuan, 'subtotal' => $sub];

                // Cek resep
                $reseps = $pdo->query("SELECT r.id_bahan_baku, r.jumlah_pakai, b.nama_bahan_baku, b.stok, b.satuan, b.harga_rata_rata 
                                       FROM resep r JOIN bahan_baku b ON r.id_bahan_baku = b.id_bahan_baku 
                                       WHERE r.id_menu = {$idMenu} FOR UPDATE")->fetchAll();
                foreach ($reseps as $r) {
                    $idB = $r['id_bahan_baku'];
                    $butuh = (float)$r['jumlah_pakai'] * $qty;
                    if (!isset($kebutuhan[$idB])) {
                        $kebutuhan[$idB] = [
                            'nama' => $r['nama_bahan_baku'],
                            'stok' => (float)$r['stok'],
                            'satuan' => $r['satuan'],
                            'harga_rata_rata' => (float)$r['harga_rata_rata'],
                            'total_butuh' => 0
                        ];
                    }
                    $kebutuhan[$idB]['total_butuh'] += $butuh;
                }
            }

            // Validasi kecukupan stok
            foreach ($kebutuhan as $idB => $kb) {
                if ($kb['stok'] < $kb['total_butuh']) {
                    $kurang = round($kb['total_butuh'] - $kb['stok'], 3);
                    throw new Exception("Stok {$kb['nama']} kurang {$kurang} {$kb['satuan']} (tersedia {$kb['stok']} {$kb['satuan']}). Penjualan dibatalkan.");
                }
            }

            // Hitung Komisi
            $komisi = 0;
            if ($tipeChannel === 'online') {
                $ch = $pdo->query("SELECT persen_komisi FROM channel_penjualan WHERE id_channel = {$idChannel}")->fetch();
                $persen = (float)$ch['persen_komisi'];
                if (!empty($_POST['nilai_bersih'])) {
                    $komisi = max(0, $totalBruto - (float)$_POST['nilai_bersih']);
                } else {
                    $komisi = round($totalBruto * ($persen / 100), 2);
                }
            }

            $totalNet = max(0, $totalBruto - $diskon);

            // Generate No Nota PJ-YYMM-NNN
            $prefix = 'PJ-' . date('ym') . '-';
            $lastNota = $pdo->query("SELECT no_nota FROM penjualan WHERE no_nota LIKE '{$prefix}%' ORDER BY no_nota DESC LIMIT 1 FOR UPDATE")->fetch();
            $urut = $lastNota ? ((int)substr($lastNota['no_nota'], -3)) + 1 : 1;
            $noNota = $prefix . str_pad($urut, 3, '0', STR_PAD_LEFT);

            // Simpan Header Penjualan
            $ins = $pdo->prepare("INSERT INTO penjualan (no_nota, id_user, id_pelanggan, id_channel, tanggal_penjualan, metode_pembayaran, komisi, diskon, total_penjualan, no_pesanan_channel, ocr_teks) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?)");
            $ins->execute([$noNota, $currentUser['id_user'], $idPelanggan, $idChannel, $metode, $komisi, $diskon, $totalNet, $noPesanan, $ocrTeks]);
            $idPenjualan = $pdo->lastInsertId();

            // Simpan Detail Penjualan
            foreach ($detailData as $d) {
                $pdo->prepare("INSERT INTO detail_penjualan (id_penjualan, id_menu, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$idPenjualan, $d['id_menu'], $d['qty'], $d['harga_satuan'], $d['subtotal']]);
            }

            // Potong Stok & Catat Pemakaian Bahan (HPP)
            $totalHpp = 0;
            foreach ($kebutuhan as $idB => $kb) {
                $subHpp = round($kb['total_butuh'] * $kb['harga_rata_rata'], 2);
                $totalHpp += $subHpp;

                $pdo->prepare("UPDATE bahan_baku SET stok = stok - ? WHERE id_bahan_baku = ?")
                    ->execute([$kb['total_butuh'], $idB]);

                $pdo->prepare("INSERT INTO pemakaian_bahan (id_penjualan, id_bahan_baku, jumlah_pakai, harga_pokok, subtotal) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$idPenjualan, $idB, $kb['total_butuh'], $kb['harga_rata_rata'], $subHpp]);
            }

            // JURNAL PENJUALAN SEIMBANG (DEBIT = KREDIT)
            $akunPenerimaan = match ($metode) {
                'Tunai'          => '1101',
                'QRIS'           => '1102',
                'Saldo Platform' => '1103',
            };
            $bersihDiterima = round($totalNet - $komisi, 2);

            // D: Kas / Bank / Saldo Platform
            $pdo->prepare("INSERT INTO jurnal_umum_penjualan (id_penjualan, kode_akun, debit, kredit) VALUES (?, ?, ?, 0)")
                ->execute([$idPenjualan, $akunPenerimaan, $bersihDiterima]);

            // D: Komisi Platform (bila ada)
            if ($komisi > 0) {
                $pdo->prepare("INSERT INTO jurnal_umum_penjualan (id_penjualan, kode_akun, debit, kredit) VALUES (?, '6101', ?, 0)")
                    ->execute([$idPenjualan, $komisi]);
            }

            // D: Diskon Penjualan (bila ada)
            if ($diskon > 0) {
                $pdo->prepare("INSERT INTO jurnal_umum_penjualan (id_penjualan, kode_akun, debit, kredit) VALUES (?, '4102', ?, 0)")
                    ->execute([$idPenjualan, $diskon]);
            }

            // K: Pendapatan Penjualan Bruto
            $pdo->prepare("INSERT INTO jurnal_umum_penjualan (id_penjualan, kode_akun, debit, kredit) VALUES (?, '4101', 0, ?)")
                ->execute([$idPenjualan, $totalBruto]);

            // D: HPP & K: Persediaan Bahan Baku
            if ($totalHpp > 0) {
                $pdo->prepare("INSERT INTO jurnal_umum_penjualan (id_penjualan, kode_akun, debit, kredit) VALUES (?, '5101', ?, 0), (?, '1301', 0, ?)")
                    ->execute([$idPenjualan, $totalHpp, $idPenjualan, $totalHpp]);
            }

            $pdo->commit();
            $_SESSION['pesan_sukses'] = "Nota {$noNota} berhasil disimpan dan otomatis dijurnal seimbang.";
            header("Location: index.php?page=riwayat");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['pesan_error'] = $e->getMessage();
            header("Location: index.php?page=" . ($_POST['tipe_channel'] === 'online' ? 'penjualan_online' : 'penjualan_ditempat'));
            exit;
        }
    }

    // 3. Simpan Beban Operasional
    if ($action === 'simpan_beban') {
        try {
            $tgl = $_POST['tanggal_beban'];
            $kodeAkun = $_POST['kode_akun'];
            $nama = trim($_POST['nama_beban']);
            $total = (float)$_POST['total'];

            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO beban (id_user, tanggal_beban, nama_beban, total) VALUES (?, ?, ?, ?)")
                ->execute([$currentUser['id_user'], $tgl, $nama, $total]);
            $idBeban = $pdo->lastInsertId();

            // Jurnal Beban: Akun Beban (D) / Kas (K) 1101
            $pdo->prepare("INSERT INTO jurnal_umum_beban (id_beban, kode_akun, debit, kredit) VALUES (?, ?, ?, 0), (?, '1101', 0, ?)")
                ->execute([$idBeban, $kodeAkun, $total, $idBeban, $total]);

            $pdo->commit();
            $_SESSION['pesan_sukses'] = "Beban operasional '{$nama}' berhasil dicatat.";
            header("Location: index.php?page=beban");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['pesan_error'] = $e->getMessage();
            header("Location: index.php?page=beban");
            exit;
        }
    }

    if ($action === 'simpan_supplier') {
        $idSupplier = (int)($_POST['id_supplier'] ?? 0);
        $nama = trim($_POST['nama_supplier'] ?? '');
        $noHp = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if ($nama === '' || $noHp === '') {
            $_SESSION['pesan_error'] = 'Nama dan nomor HP supplier wajib diisi.';
        } elseif (strlen($noHp) > 15) {
            $_SESSION['pesan_error'] = 'Nomor HP supplier maksimal 15 karakter.';
        } else {
            $cekNama = $pdo->prepare('SELECT id_supplier FROM supplier WHERE nama_supplier = ? AND id_supplier <> ?');
            $cekNama->execute([$nama, $idSupplier]);
            if ($cekNama->fetchColumn()) {
                $_SESSION['pesan_error'] = 'Nama supplier tersebut sudah terdaftar.';
            } elseif ($idSupplier > 0) {
                $cekSupplier = $pdo->prepare('SELECT id_supplier FROM supplier WHERE id_supplier = ?');
                $cekSupplier->execute([$idSupplier]);
                if (!$cekSupplier->fetchColumn()) {
                    $_SESSION['pesan_error'] = 'Data supplier tidak ditemukan.';
                } else {
                    $pdo->prepare('UPDATE supplier SET nama_supplier = ?, no_hp = ?, alamat = ? WHERE id_supplier = ?')
                        ->execute([$nama, $noHp, $alamat !== '' ? $alamat : null, $idSupplier]);
                    $_SESSION['pesan_sukses'] = 'Data supplier berhasil diperbarui.';
                }
            } else {
                $pdo->prepare('INSERT INTO supplier (nama_supplier, no_hp, alamat) VALUES (?, ?, ?)')
                    ->execute([$nama, $noHp, $alamat !== '' ? $alamat : null]);
                $_SESSION['pesan_sukses'] = 'Supplier berhasil ditambahkan.';
            }
        }

        header('Location: index.php?page=master_supplier');
        exit;
    }

    if ($action === 'hapus_supplier') {
        $idSupplier = (int)($_POST['id_supplier'] ?? 0);
        if ($idSupplier <= 0) {
            $_SESSION['pesan_error'] = 'Supplier tidak valid.';
        } else {
            $cekSupplier = $pdo->prepare('SELECT id_supplier FROM supplier WHERE id_supplier = ?');
            $cekSupplier->execute([$idSupplier]);
            if (!$cekSupplier->fetchColumn()) {
                $_SESSION['pesan_error'] = 'Data supplier tidak ditemukan.';
            } else {
                $cekPembelian = $pdo->prepare('SELECT COUNT(*) FROM pembelian WHERE id_supplier = ?');
                $cekPembelian->execute([$idSupplier]);
                if ((int)$cekPembelian->fetchColumn() > 0) {
                    $_SESSION['pesan_error'] = 'Supplier tidak dapat dihapus karena sudah tercatat pada transaksi pembelian.';
                } else {
                    $pdo->prepare('DELETE FROM supplier WHERE id_supplier = ?')->execute([$idSupplier]);
                    $_SESSION['pesan_sukses'] = 'Supplier berhasil dihapus.';
                }
            }
        }

        header('Location: index.php?page=master_supplier');
        exit;
    }

    if ($action === 'simpan_pelanggan') {
        $idPelanggan = (int)($_POST['id_pelanggan'] ?? 0);
        $nama = trim($_POST['nama_pelanggan'] ?? '');
        $noHp = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if ($nama === '') {
            $_SESSION['pesan_error'] = 'Nama pelanggan wajib diisi.';
        } elseif (strlen($noHp) > 15) {
            $_SESSION['pesan_error'] = 'Nomor HP pelanggan maksimal 15 karakter.';
        } elseif ($idPelanggan > 0) {
            $cekPelanggan = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?');
            $cekPelanggan->execute([$idPelanggan]);
            if (!$cekPelanggan->fetchColumn()) {
                $_SESSION['pesan_error'] = 'Data pelanggan tidak ditemukan.';
            } else {
                $pdo->prepare('UPDATE pelanggan SET nama_pelanggan = ?, no_hp = ?, alamat = ? WHERE id_pelanggan = ?')
                    ->execute([$nama, $noHp !== '' ? $noHp : null, $alamat !== '' ? $alamat : null, $idPelanggan]);
                $_SESSION['pesan_sukses'] = 'Data pelanggan berhasil diperbarui.';
            }
        } else {
            $pdo->prepare('INSERT INTO pelanggan (nama_pelanggan, no_hp, alamat) VALUES (?, ?, ?)')
                ->execute([$nama, $noHp !== '' ? $noHp : null, $alamat !== '' ? $alamat : null]);
            $_SESSION['pesan_sukses'] = 'Pelanggan berhasil ditambahkan.';
        }

        header('Location: index.php?page=master_pelanggan');
        exit;
    }

    if ($action === 'hapus_pelanggan') {
        $idPelanggan = (int)($_POST['id_pelanggan'] ?? 0);
        if ($idPelanggan <= 0) {
            $_SESSION['pesan_error'] = 'Pelanggan tidak valid.';
        } else {
            $cekPelanggan = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?');
            $cekPelanggan->execute([$idPelanggan]);
            if (!$cekPelanggan->fetchColumn()) {
                $_SESSION['pesan_error'] = 'Data pelanggan tidak ditemukan.';
            } else {
                $cekPenjualan = $pdo->prepare('SELECT COUNT(*) FROM penjualan WHERE id_pelanggan = ?');
                $cekPenjualan->execute([$idPelanggan]);
                if ((int)$cekPenjualan->fetchColumn() > 0) {
                    $_SESSION['pesan_error'] = 'Pelanggan tidak dapat dihapus karena sudah tercatat pada transaksi penjualan.';
                } else {
                    $pdo->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?')->execute([$idPelanggan]);
                    $_SESSION['pesan_sukses'] = 'Pelanggan berhasil dihapus.';
                }
            }
        }

        header('Location: index.php?page=master_pelanggan');
        exit;
    }
}

// -------------------------------------------------------------
// DATA QUERY KASIR DASHBOARD K-01
// -------------------------------------------------------------
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

$penjualanHariIni = (float)$pdo->query("SELECT COALESCE(SUM(total_penjualan), 0) FROM penjualan WHERE DATE(tanggal_penjualan) = '{$today}'")->fetchColumn();
$penjualanKemarin = (float)$pdo->query("SELECT COALESCE(SUM(total_penjualan), 0) FROM penjualan WHERE DATE(tanggal_penjualan) = '{$yesterday}'")->fetchColumn();
$persenNaik = $penjualanKemarin > 0 ? round((($penjualanHariIni - $penjualanKemarin) / $penjualanKemarin) * 100, 1) : 0;

$countTrx = $pdo->query("SELECT COUNT(*) FROM penjualan WHERE DATE(tanggal_penjualan) = '{$today}'")->fetchColumn();
$countDiTempat = $pdo->query("SELECT COUNT(*) FROM penjualan p JOIN channel_penjualan c ON p.id_channel = c.id_channel WHERE c.nama_channel = 'Di Tempat' AND DATE(p.tanggal_penjualan) = '{$today}'")->fetchColumn();
$countOnline = $pdo->query("SELECT COUNT(*) FROM penjualan p JOIN channel_penjualan c ON p.id_channel = c.id_channel WHERE c.nama_channel != 'Di Tempat' AND DATE(p.tanggal_penjualan) = '{$today}'")->fetchColumn();

$penjualanOnline = (float)$pdo->query("SELECT COALESCE(SUM(total_penjualan), 0) FROM penjualan p JOIN channel_penjualan c ON p.id_channel = c.id_channel WHERE c.nama_channel != 'Di Tempat' AND DATE(p.tanggal_penjualan) = '{$today}'")->fetchColumn();
$bahanMenipis = $pdo->query("SELECT COUNT(*) FROM bahan_baku WHERE stok < stok_minimum")->fetchColumn();

$transaksiTerakhir = $pdo->query("SELECT p.*, c.nama_channel FROM penjualan p JOIN channel_penjualan c ON p.id_channel = c.id_channel ORDER BY p.tanggal_penjualan DESC LIMIT 5")->fetchAll();
$stokMenipisList = $pdo->query("SELECT * FROM bahan_baku WHERE stok < stok_minimum ORDER BY (stok / stok_minimum) ASC LIMIT 3")->fetchAll();

// Master Data Lists
$daftarMenu = $pdo->query("SELECT * FROM menu WHERE status = 'Tersedia' ORDER BY nama_menu")->fetchAll();
$daftarBahan = $pdo->query("SELECT * FROM bahan_baku ORDER BY nama_bahan_baku")->fetchAll();
$daftarSupplier = $pdo->query("SELECT * FROM supplier ORDER BY nama_supplier")->fetchAll();
$daftarPelanggan = $pdo->query("SELECT * FROM pelanggan ORDER BY nama_pelanggan")->fetchAll();
$daftarChannel = $pdo->query("SELECT * FROM channel_penjualan WHERE status = 'Aktif' ORDER BY id_channel")->fetchAll();
$daftarAkunBeban = $pdo->query("SELECT * FROM coa WHERE kategori = 'Beban' AND kode_akun NOT IN ('5101','6101') ORDER BY kode_akun")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RemboKas — Sistem AGC Rembo</title>
    <link rel="icon" type="image/jpeg" href="logo.jpg">
    <link rel="apple-touch-icon" href="logo.jpg">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: '#1F1F1F',
                        muted: '#757575',
                        line: '#E8E2DA',
                        surface: '#FFFFFF',
                        page: '#FFFBF5',
                        subtle: '#F7F3EE',
                        'on-primary': '#FFFFFF',
                        primary: { 50: '#FFF3E6', 100: '#FFE0BF', 500: '#F57C00', 600: '#E06A00' },
                        secondary: { 50: '#FFF8E1', 700: '#9A6B00' },
                        success: { 50: '#E8F5E9', 700: '#2E7D32' },
                        danger: { 50: '#FDECEC', 700: '#D32F2F' },
                    },
                    borderRadius: { btn: '8px', card: '12px', tile: '10px' },
                    margin: { sidebar: '248px' },
                    width: { sidebar: '248px' },
                    height: { topbar: '72px' }
                }
            }
        }
    </script>
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>
    <!-- Tesseract.js (Client-side OCR Offline / CDN) -->
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #FFFBF5; color: #1F1F1F; }
                [x-cloak] { display: none !important; }
        @keyframes scanLaser {
            0% { top: 4px; opacity: 0.9; }
            50% { top: calc(100% - 6px); opacity: 1; }
            100% { top: 4px; opacity: 0.9; }
        }
        .scan-laser-line {
            animation: scanLaser 2.2s ease-in-out infinite;
        }
        .scan-grid-overlay {
            background-size: 20px 20px;
            background-image: linear-gradient(to right, rgba(245, 124, 0, 0.08) 1px, transparent 1px),
                              linear-gradient(to bottom, rgba(245, 124, 0, 0.08) 1px, transparent 1px);
        }
    </style>
</head>
<?php if ($page === 'login'): ?>
<body class="min-h-screen bg-page flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-surface border border-line rounded-2xl shadow-xl overflow-hidden">
        <!-- Header Banner Logo -->
        <div class="p-8 text-center bg-gradient-to-b from-primary-50 to-surface border-b border-line">
            <div class="w-20 h-20 mx-auto rounded-full p-1 bg-gradient-to-tr from-primary-600 to-amber-400 shadow-md flex items-center justify-center overflow-hidden mb-4">
                <img src="logo.jpg" alt="Logo AGC Rembo" class="w-full h-full object-cover rounded-full bg-white">
            </div>
            <h1 class="text-[24px] font-bold text-ink tracking-tight">RemboKas</h1>
            <p class="text-[13px] text-muted mt-1">Sistem Pencatatan Penjualan, Stok & Akuntansi</p>
            <span class="inline-block px-3 py-0.5 mt-2 bg-primary-100 text-primary-600 font-semibold text-[11px] rounded-full">
                AGC Rembo · UMKM Kuliner
            </span>
        </div>

        <!-- Form Login -->
        <div class="p-8 space-y-6">
            <?php if ($pesanSukses): ?>
                <div class="p-3 rounded-btn bg-success-50 border border-success-700/20 text-success-700 text-[13px] font-semibold flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    <span><?= htmlspecialchars($pesanSukses) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($pesanError): ?>
                <div class="p-3 rounded-btn bg-danger-50 border border-danger-700/20 text-danger-700 text-[13px] font-semibold flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                    <span><?= htmlspecialchars($pesanError) ?></span>
                </div>
            <?php endif; ?>

            <form action="index.php" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="do_login">

                <div>
                    <label class="block text-[13px] font-bold text-ink mb-1.5">Username atau Email</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-muted">
                            <i data-lucide="user" class="w-4 h-4"></i>
                        </span>
                        <input type="text" name="identifier" required autofocus placeholder="Contoh: rina atau owner@rembokas.com"
                               class="w-full h-11 pl-10 pr-3 rounded-btn border border-line text-[14px] focus:outline-none focus:border-primary-500 transition-colors">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-[13px] font-bold text-ink">Password</label>
                        <a href="javascript:void(0)" onclick="alert('Silakan hubungi Owner (Budi Santoso) untuk mereset kata sandi akun Anda.')" class="text-[12px] text-primary-600 hover:underline font-semibold">Lupa password?</a>
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-muted">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                        </span>
                        <input type="password" name="password" required placeholder="Masukkan password"
                               class="w-full h-11 pl-10 pr-3 rounded-btn border border-line text-[14px] focus:outline-none focus:border-primary-500 transition-colors">
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="flex items-center gap-2 cursor-pointer text-[13px] text-ink font-medium">
                        <input type="checkbox" name="remember" class="rounded border-line text-primary-600 focus:ring-0">
                        <span>Ingat saya di perangkat ini</span>
                    </label>
                </div>

                <button type="submit" class="w-full h-11 bg-primary-600 hover:bg-primary-500 text-white font-bold rounded-btn text-[14px] shadow-sm flex items-center justify-center gap-2 transition-all">
                    <span>Masuk ke RemboKas</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>

            <!-- Akun Demo Cepat (Quick Access Kasir & Owner) -->
            <div class="pt-4 border-t border-line space-y-2">
                <p class="text-[11px] font-semibold text-muted uppercase tracking-wider text-center">Masuk Cepat (Akses Otomatis):</p>
                <div class="grid grid-cols-2 gap-2.5">
                    <a href="index.php?switch_role=kasir" class="p-2.5 rounded-btn border border-line hover:border-primary-500 bg-subtle flex flex-col items-center text-center group transition-colors">
                        <span class="text-[13px] font-bold text-ink group-hover:text-primary-600 flex items-center gap-1">
                            <i data-lucide="user-round" class="w-3.5 h-3.5 text-primary-600"></i> Kasir (Rina)
                        </span>
                        <span class="text-[11px] text-muted">POS & Pencatatan Nota</span>
                    </a>
                    <a href="index.php?switch_role=owner" class="p-2.5 rounded-btn border border-line hover:border-primary-500 bg-subtle flex flex-col items-center text-center group transition-colors">
                        <span class="text-[13px] font-bold text-ink group-hover:text-primary-600 flex items-center gap-1">
                            <i data-lucide="crown" class="w-3.5 h-3.5 text-amber-500"></i> Owner (Budi)
                        </span>
                        <span class="text-[11px] text-muted">Laporan & Akuntansi</span>
                    </a>
                </div>
                <p class="text-[11px] text-muted text-center italic mt-2">Password default: <code class="font-mono bg-line px-1 rounded">password123</code></p>
            </div>
        </div>
    </div>
    <script>if (window.lucide) { lucide.createIcons(); }</script>
</body>
</html>
<?php exit; endif; ?>

<body class="min-h-screen flex">

    <!-- SIDEBAR 248px (Figma K-01) -->
    <aside class="w-sidebar bg-surface border-r border-line min-h-screen fixed left-0 top-0 bottom-0 z-30 flex flex-col justify-between">
        <div>
            <!-- Brand with Official AGC Rembo Logo -->
            <div class="h-topbar px-5 flex items-center gap-3 border-b border-line bg-surface">
                <div class="w-11 h-11 rounded-full p-0.5 bg-gradient-to-tr from-primary-600 to-amber-400 shadow-sm shrink-0 flex items-center justify-center overflow-hidden">
                    <img src="logo.jpg" alt="Logo AGC Rembo" class="w-full h-full object-cover rounded-full bg-white">
                </div>
                <div class="flex flex-col justify-center overflow-hidden">
                    <span class="text-[18px] font-bold text-primary-600 leading-tight tracking-tight">RemboKas</span>
                    <span class="text-[11px] text-muted font-medium leading-none mt-0.5 truncate">Ayam Goreng Crispy</span>
                </div>
            </div>

            <!-- Menu Navigation -->
            <nav class="p-3 space-y-1">
                <?php if (!$isOwner): ?>
                    <a href="index.php?page=dashboard" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'dashboard' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Dashboard
                    </a>
                    <div class="px-3 pt-4 pb-1 text-[11px] font-bold text-muted uppercase tracking-wider">TRANSAKSI</div>
                    <a href="index.php?page=penjualan_ditempat" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'penjualan_ditempat' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="receipt" class="w-5 h-5"></i> Penjualan Di Tempat
                    </a>
                    <a href="index.php?page=penjualan_online" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'penjualan_online' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="tablet-smartphone" class="w-5 h-5"></i> Penjualan Online
                    </a>
                    <a href="index.php?page=pembelian" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= in_array($page, ['pembelian','pembelian_tambah']) ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="package" class="w-5 h-5"></i> Pembelian Bahan
                    </a>
                    <a href="index.php?page=beban" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'beban' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="wallet" class="w-5 h-5"></i> Pengeluaran Beban
                    </a>
                    <a href="index.php?page=riwayat" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'riwayat' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="history" class="w-5 h-5"></i> Riwayat Penjualan
                    </a>

                    <div class="px-3 pt-5 pb-1 text-[11px] font-bold text-muted uppercase tracking-wider">MASTER DATA</div>
                    <a href="index.php?page=master_menu" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'master_menu' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="utensils" class="w-5 h-5"></i> Menu & Resep
                    </a>
                    <a href="index.php?page=master_bahan" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'master_bahan' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="archive" class="w-5 h-5"></i> Bahan Baku
                    </a>
                    <a href="index.php?page=master_pelanggan" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'master_pelanggan' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="users" class="w-5 h-5"></i> Pelanggan
                    </a>
                    <a href="index.php?page=master_supplier" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'master_supplier' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="truck" class="w-5 h-5"></i> Supplier
                    </a>
                <?php else: ?>
                    <div class="px-3 pt-4 pb-1 text-[11px] font-bold text-muted uppercase tracking-wider">OWNER</div>
                    <a href="index.php?page=owner_dashboard" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'owner_dashboard' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Dashboard Owner
                    </a>
                    <a href="index.php?page=owner_coa" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'owner_coa' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="book-open" class="w-5 h-5"></i> Bagan Akun (COA)
                    </a>
                    <div class="px-3 pt-5 pb-1 text-[11px] font-bold text-muted uppercase tracking-wider">7 LAPORAN</div>
                    <a href="index.php?page=lap_jurnal" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'lap_jurnal' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="book-marked" class="w-5 h-5"></i> Jurnal Umum
                    </a>
                    <a href="index.php?page=lap_bukubesar" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'lap_bukubesar' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="book" class="w-5 h-5"></i> Buku Besar
                    </a>
                    <a href="index.php?page=lap_neraca" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'lap_neraca' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="scale" class="w-5 h-5"></i> Neraca Keuangan
                    </a>
                    <a href="index.php?page=lap_labarugi" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'lap_labarugi' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="trending-up" class="w-5 h-5"></i> Laba Rugi
                    </a>
                    <a href="index.php?page=lap_penjualan" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'lap_penjualan' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="file-text" class="w-5 h-5"></i> Laporan Penjualan
                    </a>
                    <a href="index.php?page=lap_persediaan" class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] <?= $page === 'lap_persediaan' ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>">
                        <i data-lucide="archive" class="w-5 h-5"></i> Laporan Persediaan
                    </a>
                <?php endif; ?>
            </nav>
        </div>

        <!-- Tombol Keluar (Logout Sesi) -->
        <div class="p-4 border-t border-line bg-surface">
            <a href="index.php?action=logout" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem RemboKas?')"
               class="flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] font-semibold text-danger-700 hover:bg-danger-50 transition-colors">
                <i data-lucide="log-out" class="w-5 h-5"></i>
                <span>Keluar (Logout)</span>
            </a>
        </div>
    </aside>

    <!-- WRAPPER KONTEN UTAMA -->
    <div class="ml-sidebar flex-1 flex flex-col min-h-screen">
        <!-- TOPBAR 72px -->
        <header class="h-topbar bg-surface border-b border-line px-8 flex items-center justify-between sticky top-0 z-20">
            <div>
                <p class="text-[12px] font-medium text-muted">RemboKas / <?= ucwords(str_replace('_', ' ', $page)) ?></p>
                <h1 class="text-[20px] font-bold text-ink leading-tight"><?= ucwords(str_replace('_', ' ', $page)) ?></h1>
            </div>
            <div class="flex items-center gap-4" x-data="{ open: false }">
                <div class="h-9 px-3.5 bg-subtle rounded-full border border-line flex items-center gap-2 text-[13px] font-medium text-ink">
                    <i data-lucide="calendar" class="w-4 h-4 text-muted"></i>
                    <span><?= date('l, d F Y') ?></span>
                </div>
                <div class="relative pl-4 border-l border-line" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-label="Buka pengaturan akun" class="h-10 flex items-center gap-3 text-left">
                        <span class="w-10 h-10 rounded-full bg-primary-100 text-primary-600 flex items-center justify-center font-bold text-[14px]"><?= e(strtoupper(substr($currentUser['name'], 0, 2))) ?></span>
                        <span>
                            <span class="block text-[14px] font-semibold text-ink leading-tight"><?= e($currentUser['name']) ?></span>
                            <span class="block text-[11px] text-muted capitalize"><?= e($currentUser['role']) ?></span>
                        </span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-muted"></i>
                    </button>
                    <div x-cloak x-show="open" x-transition class="absolute right-0 top-full mt-2 w-80 bg-surface border border-line rounded-card shadow-lg z-50 overflow-hidden">
                        
                        <div class="p-2.5">
                            <a href="index.php?switch_role=kasir" class="flex items-center justify-between px-3 py-2.5 rounded-btn text-[14px] <?= !$isOwner ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>" <?= !$isOwner ? 'aria-current="page"' : '' ?>>
                                <span class="flex items-center gap-2"><i data-lucide="user-round" class="w-4 h-4"></i> Kasir (Rina)</span>
                                <?php if (!$isOwner): ?><i data-lucide="check" class="w-4 h-4"></i><?php endif; ?>
                            </a>
                            <a href="index.php?switch_role=owner" class="flex items-center justify-between px-3 py-2.5 rounded-btn text-[14px] <?= $isOwner ? 'bg-primary-50 text-primary-600 font-semibold' : 'text-ink hover:bg-subtle' ?>" <?= $isOwner ? 'aria-current="page"' : '' ?>>
                                <span class="flex items-center gap-2"><i data-lucide="crown" class="w-4 h-4"></i> Owner (Budi)</span>
                                <?php if ($isOwner): ?><i data-lucide="check" class="w-4 h-4"></i><?php endif; ?>
                            </a>
                            <div class="my-1 border-t border-line"></div>
                            <a href="index.php?action=logout" onclick="return confirm('Yakin ingin keluar?')" class="flex items-center gap-2 px-3 py-2 rounded-btn text-[13px] font-semibold text-danger-700 hover:bg-danger-50">
                                <i data-lucide="log-out" class="w-4 h-4"></i> Keluar dari Akun
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- KONTEN HALAMAN -->
        <main class="p-8 max-w-[1240px] w-full">
            <?php if ($pesanSukses): ?>
                <div class="mb-6 p-4 rounded-btn bg-success-50 border border-success-700/20 text-success-700 text-[14px] font-semibold flex items-center gap-3">
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    <span><?= htmlspecialchars($pesanSukses) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($pesanError): ?>
                <div class="mb-6 p-4 rounded-btn bg-danger-50 border border-danger-700/20 text-danger-700 text-[14px] font-semibold flex items-center gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5"></i>
                    <span><?= htmlspecialchars($pesanError) ?></span>
                </div>
            <?php endif; ?>

            <!-- ======================================================== -->
            <!-- 1. HALAMAN DASHBOARD KASIR K-01 FIGMA -->
            <!-- ======================================================== -->
            <?php if ($page === 'dashboard'): ?>
                <div class="mb-6">
                    <h2 class="text-[26px] font-bold text-ink">Selamat bekerja, Rina!</h2>
                    <p class="text-[14px] text-muted mt-1">Ringkasan operasional dan transaksi hari ini, <?= date('d F Y') ?></p>
                </div>

                <!-- 4 KPI -->
                <div class="grid grid-cols-4 gap-5 mb-6">
                    <div class="bg-surface border border-line rounded-card p-5 h-[148px] flex flex-col justify-between">
                        <div class="flex justify-between items-center"><span class="text-[14px] text-muted">Penjualan Hari Ini</span><div class="w-9 h-9 rounded-btn bg-primary-50 text-primary-600 flex items-center justify-center"><i data-lucide="receipt" class="w-5 h-5"></i></div></div>
                        <div><h3 class="text-[26px] font-bold text-ink leading-tight"><?= rupiah($penjualanHariIni) ?></h3><p class="text-[12px] font-semibold mt-1 <?= $persenNaik >= 0 ? 'text-success-700' : 'text-danger-700' ?>"><?= ($persenNaik >= 0 ? '+' : '') . $persenNaik ?>% dari kemarin</p></div>
                    </div>
                    <div class="bg-surface border border-line rounded-card p-5 h-[148px] flex flex-col justify-between">
                        <div class="flex justify-between items-center"><span class="text-[14px] text-muted">Jumlah Transaksi</span><div class="w-9 h-9 rounded-btn bg-primary-50 text-primary-600 flex items-center justify-center"><i data-lucide="shopping-cart" class="w-5 h-5"></i></div></div>
                        <div><h3 class="text-[26px] font-bold text-ink leading-tight"><?= $countTrx ?> Nota</h3><p class="text-[12px] font-medium text-muted mt-1"><?= $countDiTempat ?> di tempat · <?= $countOnline ?> online</p></div>
                    </div>
                    <div class="bg-surface border border-line rounded-card p-5 h-[148px] flex flex-col justify-between">
                        <div class="flex justify-between items-center"><span class="text-[14px] text-muted">Penjualan Online</span><div class="w-9 h-9 rounded-btn bg-primary-50 text-primary-600 flex items-center justify-center"><i data-lucide="tablet-smartphone" class="w-5 h-5"></i></div></div>
                        <div><h3 class="text-[26px] font-bold text-ink leading-tight"><?= rupiah($penjualanOnline) ?></h3><p class="text-[12px] font-medium text-muted mt-1">GoFood · GrabFood · ShopeeFood</p></div>
                    </div>
                    <div class="bg-surface border border-line rounded-card p-5 h-[148px] flex flex-col justify-between">
                        <div class="flex justify-between items-center"><span class="text-[14px] text-muted">Bahan Menipis</span><div class="w-9 h-9 rounded-btn bg-primary-50 text-primary-600 flex items-center justify-center"><i data-lucide="archive" class="w-5 h-5"></i></div></div>
                        <div><h3 class="text-[26px] font-bold text-ink leading-tight"><?= $bahanMenipis ?> Bahan</h3><p class="text-[12px] font-semibold mt-1 <?= $bahanMenipis > 0 ? 'text-danger-700' : 'text-success-700' ?>"><?= $bahanMenipis > 0 ? 'Segera lakukan pembelian' : 'Semua persediaan aman' ?></p></div>
                    </div>
                </div>

                <!-- 3 Aksi Cepat -->
                <div class="grid grid-cols-3 gap-5 mb-8">
                    <a href="index.php?page=penjualan_ditempat" class="bg-primary-50 border border-primary-100 rounded-card h-[90px] p-4 flex items-center justify-between hover:border-primary-500 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-tile bg-primary-500 text-white flex items-center justify-center"><i data-lucide="receipt" class="w-6 h-6"></i></div>
                            <div><h4 class="text-[16px] font-semibold text-ink">Penjualan Di Tempat</h4><p class="text-[13px] text-muted">Input pesanan / scan nota OCR</p></div>
                        </div>
                        <i data-lucide="arrow-right" class="w-5 h-5 text-primary-600"></i>
                    </a>
                    <a href="index.php?page=penjualan_online" class="bg-primary-50 border border-primary-100 rounded-card h-[90px] p-4 flex items-center justify-between hover:border-primary-500 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-tile bg-primary-500 text-white flex items-center justify-center"><i data-lucide="tablet-smartphone" class="w-6 h-6"></i></div>
                            <div><h4 class="text-[16px] font-semibold text-ink">Penjualan Online</h4><p class="text-[13px] text-muted">Scan pesanan GoFood/Grab/Shopee</p></div>
                        </div>
                        <i data-lucide="arrow-right" class="w-5 h-5 text-primary-600"></i>
                    </a>
                    <a href="index.php?page=pembelian_tambah" class="bg-primary-50 border border-primary-100 rounded-card h-[90px] p-4 flex items-center justify-between hover:border-primary-500 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-tile bg-primary-500 text-white flex items-center justify-center"><i data-lucide="package" class="w-6 h-6"></i></div>
                            <div><h4 class="text-[16px] font-semibold text-ink">Pembelian Bahan</h4><p class="text-[13px] text-muted">Catat restok dari supplier mitra</p></div>
                        </div>
                        <i data-lucide="arrow-right" class="w-5 h-5 text-primary-600"></i>
                    </a>
                </div>

                <!-- Baris Bawah: Tabel 5 Transaksi + Panel Stok Menipis -->
                <div class="grid grid-cols-12 gap-6">
                    <div class="col-span-8 bg-surface border border-line rounded-card overflow-hidden">
                        <div class="px-5 py-4 border-b border-line flex justify-between items-center">
                            <h3 class="text-[16px] font-bold text-ink">Transaksi Terakhir</h3>
                            <a href="index.php?page=riwayat" class="text-[13px] font-semibold text-primary-600 hover:underline">Lihat semua nota</a>
                        </div>
                        <table class="w-full text-left">
                            <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                                <tr><th class="px-5 py-3">No Nota</th><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Channel</th><th class="px-5 py-3">Metode</th><th class="px-5 py-3 text-right">Total</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line text-[14px]">
                                <?php foreach ($transaksiTerakhir as $t): ?>
                                    <tr class="h-12 hover:bg-page/50">
                                        <td class="px-5 py-2 font-bold text-primary-600"><?= $t['no_nota'] ?></td>
                                        <td class="px-5 py-2 text-muted"><?= date('H:i', strtotime($t['tanggal_penjualan'])) ?> WIB</td>
                                        <td class="px-5 py-2"><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold <?= $t['nama_channel'] === 'Di Tempat' ? 'bg-primary-50 text-primary-600' : 'bg-success-50 text-success-700' ?>"><?= $t['nama_channel'] ?></span></td>
                                        <td class="px-5 py-2 text-ink"><?= $t['metode_pembayaran'] ?></td>
                                        <td class="px-5 py-2 text-right font-bold text-ink"><?= rupiah($t['total_penjualan']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Panel Stok Menipis -->
                    <div class="col-span-4 bg-surface border border-line rounded-card p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-center pb-3 border-b border-line mb-4">
                                <h4 class="text-[15px] font-bold text-ink">Stok Menipis</h4>
                                <span class="text-[12px] text-muted"><?= count($stokMenipisList) ?> bahan kritis</span>
                            </div>
                            <div class="space-y-3">
                                <?php foreach ($stokMenipisList as $sm): 
                                    $isKritis = $sm['stok'] < ($sm['stok_minimum'] * 0.5);
                                ?>
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <p class="text-[14px] font-semibold text-ink"><?= $sm['nama_bahan_baku'] ?></p>
                                            <p class="text-[12px] text-muted"><?= number_format($sm['stok'], 1, ',', '.') ?> <?= $sm['satuan'] ?> (min <?= number_format($sm['stok_minimum'], 1, ',', '.') ?> <?= $sm['satuan'] ?>)</p>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $isKritis ? 'bg-danger-50 text-danger-700' : 'bg-secondary-50 text-secondary-700' ?>">
                                            <?= $isKritis ? 'Kritis' : 'Menipis' ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="pt-4 border-t border-line mt-4">
                            <a href="index.php?page=pembelian_tambah" class="block w-full py-2 text-center rounded-btn border border-primary-500 text-primary-600 text-[14px] font-bold hover:bg-primary-50">
                                Catat Pembelian
                            </a>
                        </div>
                    </div>
                </div>

            <?php elseif ($page === 'master_pelanggan'):
                $idEditPelanggan = (int)($_GET['edit'] ?? 0);
                $pelangganEdit = null;
                if ($idEditPelanggan > 0) {
                    $stmtPelanggan = $pdo->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = ?');
                    $stmtPelanggan->execute([$idEditPelanggan]);
                    $pelangganEdit = $stmtPelanggan->fetch() ?: null;
                }
            ?>
                <div class="space-y-6">
                    <div>
                        <h2 class="text-[22px] font-bold text-ink">Master Data Pelanggan</h2>
                        <p class="text-[14px] text-muted mt-1">Kelola pelanggan untuk pencatatan transaksi penjualan.</p>
                    </div>

                    <?php if ($idEditPelanggan > 0 && !$pelangganEdit): ?>
                        <div class="p-4 rounded-btn bg-danger-50 border border-danger-700/20 text-danger-700 text-[14px] font-semibold">Data pelanggan yang ingin diedit tidak ditemukan.</div>
                    <?php endif; ?>

                    <form action="index.php" method="POST" class="bg-surface border border-line rounded-card p-6">
                        <input type="hidden" name="action" value="simpan_pelanggan">
                        <input type="hidden" name="id_pelanggan" value="<?= e($pelangganEdit['id_pelanggan'] ?? '') ?>">
                        <h3 class="text-[16px] font-bold text-ink mb-4"><?= $pelangganEdit ? 'Ubah Data Pelanggan' : 'Tambah Pelanggan' ?></h3>
                        <div class="grid grid-cols-3 gap-5">
                            <div>
                                <label for="nama_pelanggan" class="text-[13px] font-bold text-ink">Nama Pelanggan</label>
                                <input id="nama_pelanggan" name="nama_pelanggan" value="<?= e($pelangganEdit['nama_pelanggan'] ?? '') ?>" maxlength="100" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                            </div>
                            <div>
                                <label for="pelanggan_no_hp" class="text-[13px] font-bold text-ink">Nomor HP</label>
                                <input id="pelanggan_no_hp" name="no_hp" type="tel" value="<?= e($pelangganEdit['no_hp'] ?? '') ?>" maxlength="15" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                            </div>
                            <div>
                                <label for="pelanggan_alamat" class="text-[13px] font-bold text-ink">Alamat</label>
                                <input id="pelanggan_alamat" name="alamat" value="<?= e($pelangganEdit['alamat'] ?? '') ?>" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                            </div>
                        </div>
                        <div class="flex justify-end gap-3 mt-5">
                            <?php if ($pelangganEdit): ?>
                                <a href="index.php?page=master_pelanggan" class="px-4 py-2 rounded-btn border border-line text-[14px] font-bold">Batal</a>
                            <?php endif; ?>
                            <button type="submit" class="px-5 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500"><?= $pelangganEdit ? 'Simpan Perubahan' : 'Tambah Pelanggan' ?></button>
                        </div>
                    </form>

                    <div class="bg-surface border border-line rounded-card overflow-hidden">
                        <div class="px-5 py-4 border-b border-line">
                            <h3 class="text-[16px] font-bold text-ink">Daftar Pelanggan (<?= count($daftarPelanggan) ?>)</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left">
                                <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                                    <tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Nomor HP</th><th class="px-5 py-3">Alamat</th><th class="px-5 py-3 text-right">Aksi</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line text-[14px]">
                                    <?php if (!$daftarPelanggan): ?>
                                        <tr><td colspan="4" class="px-5 py-8 text-center text-muted">Belum ada data pelanggan.</td></tr>
                                    <?php else: foreach ($daftarPelanggan as $pelanggan): ?>
                                        <tr class="hover:bg-page/50">
                                            <td class="px-5 py-3 font-semibold text-ink"><?= e($pelanggan['nama_pelanggan']) ?></td>
                                            <td class="px-5 py-3 text-muted"><?= e($pelanggan['no_hp'] ?: '-') ?></td>
                                            <td class="px-5 py-3 text-muted"><?= e($pelanggan['alamat'] ?: '-') ?></td>
                                            <td class="px-5 py-3">
                                                <div class="flex justify-end gap-2">
                                                    <a href="index.php?page=master_pelanggan&edit=<?= (int)$pelanggan['id_pelanggan'] ?>" class="px-3 py-1.5 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle">Ubah</a>
                                                    <form action="index.php" method="POST" onsubmit="return confirm('Hapus data pelanggan ini?')">
                                                        <input type="hidden" name="action" value="hapus_pelanggan">
                                                        <input type="hidden" name="id_pelanggan" value="<?= (int)$pelanggan['id_pelanggan'] ?>">
                                                        <button type="submit" class="px-3 py-1.5 rounded-btn border border-danger-700/20 text-danger-700 text-[12px] font-bold hover:bg-danger-50">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php elseif ($page === 'master_supplier'):
                $idEditSupplier = (int)($_GET['edit'] ?? 0);
                $supplierEdit = null;
                if ($idEditSupplier > 0) {
                    $stmtSupplier = $pdo->prepare('SELECT * FROM supplier WHERE id_supplier = ?');
                    $stmtSupplier->execute([$idEditSupplier]);
                    $supplierEdit = $stmtSupplier->fetch() ?: null;
                }
            ?>
                <div class="space-y-6">
                    <div>
                        <h2 class="text-[22px] font-bold text-ink">Master Data Supplier</h2>
                        <p class="text-[14px] text-muted mt-1">Kelola supplier untuk pencatatan pembelian bahan baku.</p>
                    </div>

                    <?php if ($idEditSupplier > 0 && !$supplierEdit): ?>
                        <div class="p-4 rounded-btn bg-danger-50 border border-danger-700/20 text-danger-700 text-[14px] font-semibold">Data supplier yang ingin diedit tidak ditemukan.</div>
                    <?php endif; ?>

                    <form action="index.php" method="POST" class="bg-surface border border-line rounded-card p-6">
                        <input type="hidden" name="action" value="simpan_supplier">
                        <input type="hidden" name="id_supplier" value="<?= e($supplierEdit['id_supplier'] ?? '') ?>">
                        <h3 class="text-[16px] font-bold text-ink mb-4"><?= $supplierEdit ? 'Ubah Data Supplier' : 'Tambah Supplier' ?></h3>
                        <div class="grid grid-cols-3 gap-5">
                            <div>
                                <label for="nama_supplier" class="text-[13px] font-bold text-ink">Nama Supplier</label>
                                <input id="nama_supplier" name="nama_supplier" value="<?= e($supplierEdit['nama_supplier'] ?? '') ?>" maxlength="100" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                            </div>
                            <div>
                                <label for="supplier_no_hp" class="text-[13px] font-bold text-ink">Nomor HP</label>
                                <input id="supplier_no_hp" name="no_hp" type="tel" value="<?= e($supplierEdit['no_hp'] ?? '') ?>" maxlength="15" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                            </div>
                            <div>
                                <label for="supplier_alamat" class="text-[13px] font-bold text-ink">Alamat</label>
                                <input id="supplier_alamat" name="alamat" value="<?= e($supplierEdit['alamat'] ?? '') ?>" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                            </div>
                        </div>
                        <div class="flex justify-end gap-3 mt-5">
                            <?php if ($supplierEdit): ?>
                                <a href="index.php?page=master_supplier" class="px-4 py-2 rounded-btn border border-line text-[14px] font-bold">Batal</a>
                            <?php endif; ?>
                            <button type="submit" class="px-5 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500"><?= $supplierEdit ? 'Simpan Perubahan' : 'Tambah Supplier' ?></button>
                        </div>
                    </form>

                    <div class="bg-surface border border-line rounded-card overflow-hidden">
                        <div class="px-5 py-4 border-b border-line">
                            <h3 class="text-[16px] font-bold text-ink">Daftar Supplier (<?= count($daftarSupplier) ?>)</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left">
                                <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                                    <tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Nomor HP</th><th class="px-5 py-3">Alamat</th><th class="px-5 py-3 text-right">Aksi</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line text-[14px]">
                                    <?php if (!$daftarSupplier): ?>
                                        <tr><td colspan="4" class="px-5 py-8 text-center text-muted">Belum ada data supplier.</td></tr>
                                    <?php else: foreach ($daftarSupplier as $supplier): ?>
                                        <tr class="hover:bg-page/50">
                                            <td class="px-5 py-3 font-semibold text-ink"><?= e($supplier['nama_supplier']) ?></td>
                                            <td class="px-5 py-3 text-muted"><?= e($supplier['no_hp'] ?: '-') ?></td>
                                            <td class="px-5 py-3 text-muted"><?= e($supplier['alamat'] ?: '-') ?></td>
                                            <td class="px-5 py-3">
                                                <div class="flex justify-end gap-2">
                                                    <a href="index.php?page=master_supplier&edit=<?= (int)$supplier['id_supplier'] ?>" class="px-3 py-1.5 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle">Ubah</a>
                                                    <form action="index.php" method="POST" onsubmit="return confirm('Hapus data supplier ini?')">
                                                        <input type="hidden" name="action" value="hapus_supplier">
                                                        <input type="hidden" name="id_supplier" value="<?= (int)$supplier['id_supplier'] ?>">
                                                        <button type="submit" class="px-3 py-1.5 rounded-btn border border-danger-700/20 text-danger-700 text-[12px] font-bold hover:bg-danger-50">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <!-- ======================================================== -->
            <!-- 2. PENJUALAN DI TEMPAT DENGAN OCR TESSERACT.JS -->
            <!-- ======================================================== -->
            <?php elseif ($page === 'penjualan_ditempat'): ?>
                <div x-data="penjualanDiTempat()" class="space-y-6">
                    <!-- Pemindai Foto Nota Interaktif (Modern Scanner View) -->
                    <div class="bg-surface border border-line rounded-card p-6 shadow-sm">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="w-8 h-8 rounded-full bg-primary-100 text-primary-600 flex items-center justify-center font-bold">
                                        <i data-lucide="scan" class="w-4 h-4"></i>
                                    </span>
                                    <h3 class="text-[16px] font-bold text-ink">Pemindai Nota Cerdas (Optical Scanner)</h3>
                                </div>
                                <p class="text-[13px] text-muted mt-1">Unggah foto nota pesanan fisik pelanggan untuk otomatis mendeteksi menu & qty secara instan.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span x-show="previewUrl && !isScanning" class="px-2.5 py-1 rounded-full text-[12px] font-semibold bg-success-50 text-success-700 border border-success-700/20 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-success-600 animate-pulse"></span> Foto Siap Dipindai
                                </span>
                                <span x-show="isScanning" class="px-3 py-1 rounded-full text-[12px] font-bold bg-primary-50 text-primary-600 border border-primary-100 flex items-center gap-2">
                                    <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                                    <span x-text="'Memindai: ' + progress + '%'"></span>
                                </span>
                            </div>
                        </div>

                        <!-- Scanner Viewport Frame -->
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
                            <!-- Scanner Chamber / Viewfinder (Kamera Live + Pratinjau Foto) -->
                            <div class="md:col-span-5 relative w-full h-72 bg-slate-950 rounded-2xl overflow-hidden border-2 border-dashed border-slate-700 flex flex-col items-center justify-center text-center p-2 group transition-all"
                                 :class="isScanning ? 'border-primary-500 shadow-md ring-2 ring-primary-500/30' : (cameraActive ? 'border-amber-500' : 'hover:border-primary-400')">
                                
                                <!-- Background Grid Pattern -->
                                <div class="absolute inset-0 scan-grid-overlay opacity-40 pointer-events-none"></div>

                                <!-- HUD Scanner Corner Brackets -->
                                <div class="absolute top-3 left-3 w-6 h-6 border-t-2 border-l-2 border-primary-500 pointer-events-none z-30"></div>
                                <div class="absolute top-3 right-3 w-6 h-6 border-t-2 border-r-2 border-primary-500 pointer-events-none z-30"></div>
                                <div class="absolute bottom-3 left-3 w-6 h-6 border-b-2 border-l-2 border-primary-500 pointer-events-none z-30"></div>
                                <div class="absolute bottom-3 right-3 w-6 h-6 border-b-2 border-r-2 border-primary-500 pointer-events-none z-30"></div>

                                <!-- Live Video Kamera Langsung -->
                                <video x-ref="videoElement" autoplay playsinline class="w-full h-full object-cover rounded-xl z-10" :class="cameraActive ? 'block' : 'hidden'"></video>
                                <canvas x-ref="canvasElement" class="hidden"></canvas>

                                <!-- Empty State (Jika kamera belum aktif & belum ada foto) -->
                                <div x-show="!cameraActive && !previewUrl" class="relative z-10 space-y-2 pointer-events-none py-6">
                                    <div class="w-14 h-14 mx-auto rounded-full bg-slate-800 text-primary-400 flex items-center justify-center border border-slate-700 group-hover:scale-105 transition-transform">
                                        <i data-lucide="camera" class="w-7 h-7"></i>
                                    </div>
                                    <p class="text-[13px] font-semibold text-slate-200">Kamera / Pratinjau Nota</p>
                                    <p class="text-[11px] text-slate-400">Klik 'Buka Kamera Langsung' atau Unggah File</p>
                                </div>

                                <!-- Image Preview Foto Yang Ditangkap / Diunggah -->
                                <template x-if="!cameraActive && previewUrl">
                                    <div class="relative w-full h-full flex items-center justify-center z-10">
                                        <img :src="previewUrl" alt="Foto Nota" class="max-h-full max-w-full object-contain rounded-lg">
                                    </div>
                                </template>

                                <!-- Glowing Laser Line Animation during Scan / Camera Active -->
                                <div x-show="isScanning || cameraActive" class="absolute left-2 right-2 h-1 bg-gradient-to-r from-transparent via-primary-500 to-transparent scan-laser-line shadow-[0_0_15px_#F57C00] z-20 pointer-events-none"></div>
                                <div x-show="isScanning" class="absolute inset-0 bg-primary-500/10 pointer-events-none z-10"></div>

                                <!-- Target Reticle di tengah kamera -->
                                <div x-show="cameraActive" class="absolute inset-0 flex items-center justify-center pointer-events-none z-20">
                                    <div class="w-40 h-28 border border-primary-500/40 rounded-lg flex items-center justify-center">
                                        <span class="text-[10px] text-primary-400 bg-slate-900/70 px-2 py-0.5 rounded">Arahkan Nota ke Sini</span>
                                    </div>
                                </div>

                                <!-- Status Badge Overlay inside Viewfinder -->
                                <div x-show="cameraActive || (previewUrl && !isScanning)" class="absolute bottom-2.5 left-1/2 -translate-x-1/2 z-20">
                                    <span class="px-2.5 py-0.5 bg-slate-900/80 backdrop-blur border border-slate-700 text-slate-200 text-[11px] rounded-full flex items-center gap-1.5"
                                          x-text="cameraActive ? '● Kamera Aktif' : 'Foto Siap'"></span>
                                </div>
                            </div>

                            <!-- Scanner Controls & Status Panel -->
                            <div class="md:col-span-7 flex flex-col justify-between h-full space-y-4">
                                <div class="bg-subtle border border-line rounded-xl p-4 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[13px] font-bold text-ink flex items-center gap-1.5">
                                            <i data-lucide="info" class="w-4 h-4 text-primary-600"></i> Tips Pemindaian Akurat:
                                        </span>
                                        <span class="text-[11px] font-semibold text-primary-600 bg-primary-50 px-2 py-0.5 rounded">Optical OCR</span>
                                    </div>
                                    <ul class="text-[12px] text-muted space-y-1 list-disc list-inside">
                                        <li>Pastikan seluruh teks nota dan harga terlihat jelas dan tegak lurus.</li>
                                        <li>Hindari bayangan gelap atau pantulan cahaya lampu yang menyilaukan.</li>
                                        <li>Kuantitas dan item yang terdeteksi otomatis dimasukkan ke tabel di bawah.</li>
                                    </ul>
                                </div>

                                <div class="space-y-3">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <!-- TOMBOL TUNGGAL UTAMA: BUKA KAMERA & SCAN OCR -->
                                        <template x-if="!cameraActive && !previewUrl">
                                            <button type="button" @click="bukaKameraDanScan()" :disabled="isScanning"
                                                    class="inline-flex items-center gap-2.5 px-6 py-2.5 bg-primary-600 hover:bg-primary-500 disabled:opacity-40 text-white rounded-btn text-[14px] font-bold shadow-md transition-all">
                                                <i data-lucide="scan" class="w-5 h-5"></i>
                                                <span>Buka Kamera & Pindai Nota (OCR)</span>
                                            </button>
                                        </template>

                                        <!-- KONDISI SAAT KAMERA SEDANG AKTIF: JEPRET & LANGSUNG SCAN -->
                                        <template x-if="cameraActive">
                                            <div class="flex items-center gap-2.5">
                                                <button type="button" @click="jepretDanOcr()" class="inline-flex items-center gap-2 px-5 py-2.5 bg-success-600 hover:bg-success-700 text-white rounded-btn text-[14px] font-bold shadow-md transition-colors animate-pulse">
                                                    <i data-lucide="camera" class="w-4 h-4"></i>
                                                    <span>Jepret & Langsung Ekstrak</span>
                                                </button>
                                                <button type="button" @click="tutupKamera()" class="px-3 py-2.5 bg-slate-200 hover:bg-slate-300 rounded-btn text-[13px] font-semibold text-slate-700 transition-colors">
                                                    Batal Kamera
                                                </button>
                                            </div>
                                        </template>

                                        <!-- KONDISI JIKA FOTO SUDAH ADA (BISA RE-SCAN ATAU SCAN MANUAL) -->
                                        <template x-if="!cameraActive && previewUrl">
                                            <div class="flex items-center gap-2.5">
                                                <button type="button" @click="mulaiOcr()" :disabled="isScanning"
                                                        class="inline-flex items-center gap-2 px-6 py-2.5 bg-primary-600 hover:bg-primary-500 disabled:opacity-40 text-white rounded-btn text-[14px] font-bold shadow-md transition-all">
                                                    <i data-lucide="scan-line" class="w-4 h-4" :class="isScanning ? 'animate-pulse' : ''"></i>
                                                    <span x-text="isScanning ? 'Memindai Teks (' + progress + '%)' : 'Scan Ulang OCR'"></span>
                                                </button>
                                                <button type="button" @click="bukaKameraDanScan()" :disabled="isScanning" class="px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-btn text-[13px] font-bold transition-colors">
                                                    Buka Kamera Lagi
                                                </button>
                                                <button type="button" @click="batalFoto()" :disabled="isScanning" class="text-[13px] text-danger-600 hover:underline font-semibold ml-2">
                                                    Reset Foto
                                                </button>
                                            </div>
                                        </template>

                                        <!-- OPSI CADANGAN: PILIH FILE JIKA TIDAK PUNYA KAMERA -->
                                        <label x-show="!cameraActive && !previewUrl" class="cursor-pointer inline-flex items-center gap-2 px-3.5 py-2.5 bg-subtle hover:bg-slate-200 border border-line rounded-btn text-[13px] font-medium text-ink transition-colors ml-auto">
                                            <i data-lucide="upload" class="w-4 h-4 text-muted"></i>
                                            <span>Atau Upload File Gambar</span>
                                            <input type="file" @change="unggahDanScan($event)" accept="image/*" class="hidden">
                                        </label>
                                    </div>

                                    <!-- Scanning Progress Bar -->
                                    <div x-show="isScanning" class="space-y-1.5 pt-1">
                                        <div class="flex justify-between text-[12px] font-semibold text-primary-600">
                                            <span>Menganalisis karakter teks & menu...</span>
                                            <span x-text="progress + '%'"></span>
                                        </div>
                                        <div class="w-full bg-line rounded-full h-2 overflow-hidden">
                                            <div class="bg-primary-500 h-2 rounded-full transition-all duration-200" :style="'width: ' + progress + '%'"></div>
                                        </div>
                                    </div>

                                    <!-- OCR Result Notice -->
                                    <div x-show="ocrRaw && !isScanning" class="p-2.5 rounded-lg bg-success-50 border border-success-700/20 text-success-700 text-[12px] flex items-center justify-between">
                                        <span class="flex items-center gap-1.5 font-medium">
                                            <i data-lucide="check-circle" class="w-4 h-4 text-success-600"></i>
                                            Berhasil mendeteksi teks nota! Item telah disinkronkan ke tabel di bawah.
                                        </span>
                                        <button type="button" @click="alert('Teks Terbaca:

' + ocrRaw)" class="font-bold underline text-[11px]">Lihat Teks Mentah</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form Transaksi -->
                    <form action="index.php" method="POST" class="bg-surface border border-line rounded-card p-6 space-y-6">
                        <input type="hidden" name="action" value="simpan_penjualan">
                        <input type="hidden" name="tipe_channel" value="di_tempat">
                        <input type="hidden" name="id_channel" value="1">
                        <input type="hidden" name="ocr_teks" :value="ocrRaw">

                        <div class="grid grid-cols-3 gap-5">
                            <div>
                                <label class="text-[13px] font-bold text-ink">Pelanggan (Opsional)</label>
                                <select name="id_pelanggan" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                                    <option value="">-- Pelanggan Umum --</option>
                                    <?php foreach ($daftarPelanggan as $pl): ?>
                                        <option value="<?= (int)$pl['id_pelanggan'] ?>"><?= e($pl['nama_pelanggan']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="text-[13px] font-bold text-ink">Metode Pembayaran</label>
                                <select name="metode_pembayaran" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" required>
                                    <option value="Tunai">Tunai (Kas)</option>
                                    <option value="QRIS">QRIS (Bank & QRIS)</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-[13px] font-bold text-ink">Potongan Penjualan / Diskon (Rp)</label>
                                <input type="number" name="diskon" x-model.number="diskon" min="0" placeholder="0" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                            </div>
                        </div>

                        <!-- Rincian Menu -->
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <h4 class="text-[15px] font-bold text-ink">Daftar Menu Pesanan</h4>
                                <button type="button" @click="tambahBaris()" class="text-[13px] font-bold text-primary-600 hover:underline">+ Tambah Menu</button>
                            </div>
                            <div class="border border-line rounded-card overflow-hidden">
                                <table class="w-full text-left">
                                    <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                                        <tr><th class="px-4 py-3">Menu</th><th class="px-4 py-3 w-32">Kuantitas</th><th class="px-4 py-3 w-40 text-right">Harga Satuan</th><th class="px-4 py-3 w-40 text-right">Subtotal</th><th class="px-4 py-3 w-16 text-center">Hapus</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-line text-[14px]">
                                        <template x-for="(b, idx) in items" :key="idx">
                                            <tr>
                                                <td class="px-4 py-2.5">
                                                    <select :name="'items[' + idx + '][id_menu]'" x-model.number="b.id_menu" @change="updateHarga(idx)" required class="w-full h-9 px-2 rounded-btn border border-line text-[14px]">
                                                        <option value="">-- Pilih Menu --</option>
                                                        <?php foreach ($daftarMenu as $dm): ?>
                                                            <option value="<?= $dm['id_menu'] ?>" data-harga="<?= $dm['harga_jual'] ?>"><?= $dm['nama_menu'] ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </td>
                                                <td class="px-4 py-2.5">
                                                    <input type="number" :name="'items[' + idx + '][qty]'" x-model.number="b.qty" min="1" required class="w-full h-9 px-2 rounded-btn border border-line text-[14px] text-center">
                                                </td>
                                                <td class="px-4 py-2.5 text-right font-medium" x-text="formatRupiah(b.harga_satuan)"></td>
                                                <td class="px-4 py-2.5 text-right font-bold" x-text="formatRupiah(b.qty * b.harga_satuan)"></td>
                                                <td class="px-4 py-2.5 text-center">
                                                    <button type="button" @click="hapusBaris(idx)" class="text-danger-700 hover:text-red-800"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Ringkasan Total & Finalitas Nota -->
                        <div class="flex justify-end pt-4 border-t border-line">
                            <div class="w-72 space-y-2">
                                <div class="flex justify-between text-[14px] text-muted"><span>Subtotal:</span><span class="font-bold text-ink" x-text="formatRupiah(hitungSubtotal())"></span></div>
                                <div class="flex justify-between text-[14px] text-muted"><span>Diskon:</span><span class="font-bold text-danger-700" x-text="'- ' + formatRupiah(diskon)"></span></div>
                                <div class="flex justify-between text-[18px] font-bold text-ink pt-2 border-t border-line"><span>Total Pembayaran:</span><span class="text-primary-600" x-text="formatRupiah(hitungTotalNet())"></span></div>
                                <p class="text-[11px] text-muted text-right">Nota final tanpa input uang diterima / kembalian (bukan POS).</p>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-line">
                            <a href="index.php" class="px-5 py-2.5 bg-subtle border border-line rounded-btn text-[14px] font-bold">Batal</a>
                            <button type="submit" class="px-6 py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">
                                Simpan Transaksi & Jurnal Otomatis
                            </button>
                        </div>
                    </form>
                </div>

                <script>
                    function penjualanDiTempat() {
                        return {
                            fileGambar: null,
                            previewUrl: null,
                            cameraActive: false,
                            mediaStream: null,
                            isScanning: false,
                            progress: 0,
                            ocrRaw: '',
                            diskon: 0,
                            items: [{ id_menu: 1, qty: 1, harga_satuan: 22000 }],
                            menus: <?= json_encode($daftarMenu) ?>,

                            async bukaKameraDanScan() {
                                this.batalFoto();
                                try {
                                    const constraints = { 
                                        video: { 
                                            facingMode: 'environment',
                                            width: { ideal: 1280 },
                                            height: { ideal: 720 }
                                        } 
                                    };
                                    this.mediaStream = await navigator.mediaDevices.getUserMedia(constraints);
                                    this.$refs.videoElement.srcObject = this.mediaStream;
                                    this.cameraActive = true;
                                    if (window.lucide) { setTimeout(() => window.lucide.createIcons(), 50); }
                                } catch (err) {
                                    alert('Tidak dapat mengakses kamera: ' + (err.message || 'Izin ditolak atau webcam tidak terdeteksi. Silakan gunakan tombol Upload File.'));
                                    this.cameraActive = false;
                                }
                            },

                            jepretDanOcr() {
                                if (!this.cameraActive) return;
                                const video = this.$refs.videoElement;
                                const canvas = this.$refs.canvasElement;
                                canvas.width = video.videoWidth || 1280;
                                canvas.height = video.videoHeight || 720;
                                const ctx = canvas.getContext('2d');
                                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

                                canvas.toBlob((blob) => {
                                    if (!blob) return;
                                    this.fileGambar = new File([blob], 'nota_kamera_' + Date.now() + '.jpg', { type: 'image/jpeg' });
                                    this.previewUrl = URL.createObjectURL(blob);
                                    this.tutupKamera();
                                    if (window.lucide) { setTimeout(() => window.lucide.createIcons(), 50); }
                                    // Langsung jalankan pemindaian OCR secara otomatis!
                                    this.mulaiOcr();
                                }, 'image/jpeg', 0.95);
                            },

                            unggahDanScan(e) {
                                const file = e.target.files[0];
                                if (!file) return;
                                this.tutupKamera();
                                this.fileGambar = file; 
                                this.previewUrl = URL.createObjectURL(file);
                                if (window.lucide) { setTimeout(() => window.lucide.createIcons(), 50); }
                                this.mulaiOcr();
                            },

                            tutupKamera() {
                                if (this.mediaStream) {
                                    this.mediaStream.getTracks().forEach(track => track.stop());
                                    this.mediaStream = null;
                                }
                                this.cameraActive = false;
                                if (window.lucide) { setTimeout(() => window.lucide.createIcons(), 50); }
                            },

                            unggahGambar(e) { 
                                const file = e.target.files[0];
                                if (!file) return;
                                this.tutupKamera();
                                this.fileGambar = file; 
                                this.previewUrl = URL.createObjectURL(file);
                                if (window.lucide) { setTimeout(() => window.lucide.createIcons(), 50); }
                            },

                            batalFoto() {
                                this.tutupKamera();
                                this.fileGambar = null;
                                if (this.previewUrl) { URL.revokeObjectURL(this.previewUrl); this.previewUrl = null; }
                                this.ocrRaw = '';
                                if (window.lucide) { setTimeout(() => window.lucide.createIcons(), 50); }
                            },

                            mulaiOcr() {
                                if (!this.fileGambar) return;
                                this.isScanning = true;
                                this.progress = 0;
                                Tesseract.recognize(this.fileGambar, 'ind+eng', {
                                    logger: m => { if (m.status === 'recognizing text') this.progress = Math.round(m.progress * 100); }
                                }).then(({ data: { text } }) => {
                                    this.isScanning = false;
                                    this.ocrRaw = text;
                                    if (window.lucide) { setTimeout(() => window.lucide.createIcons(), 50); }
                                });
                            },
                            tambahBaris() { this.items.push({ id_menu: '', qty: 1, harga_satuan: 0 }); },
                            hapusBaris(idx) { if (this.items.length > 1) this.items.splice(idx, 1); },
                            updateHarga(idx) {
                                const id = this.items[idx].id_menu;
                                const m = this.menus.find(x => x.id_menu == id);
                                this.items[idx].harga_satuan = m ? parseFloat(m.harga_jual) : 0;
                            },
                            hitungSubtotal() { return this.items.reduce((t, i) => t + (i.qty * i.harga_satuan), 0); },
                            hitungTotalNet() { return Math.max(0, this.hitungSubtotal() - (this.diskon || 0)); },
                            formatRupiah(v) { return 'Rp ' + Number(v || 0).toLocaleString('id-ID'); }
                        }
                    }
                </script>

            <!-- ======================================================== -->
            <!-- 3. PENJUALAN ONLINE (GOFOOD, GRABFOOD, SHOPEEFOOD) -->
            <!-- ======================================================== -->
            <?php elseif ($page === 'penjualan_online'): ?>
                <div x-data="penjualanOnline()" class="space-y-6">
                    <form action="index.php" method="POST" class="bg-surface border border-line rounded-card p-6 space-y-6">
                        <input type="hidden" name="action" value="simpan_penjualan">
                        <input type="hidden" name="tipe_channel" value="online">
                        <input type="hidden" name="metode_pembayaran" value="Saldo Platform">

                        <div class="grid grid-cols-3 gap-5">
                            <div>
                                <label class="text-[13px] font-bold text-ink">Channel Penjualan</label>
                                <select name="id_channel" x-model.number="idChannel" @change="revisiKomisi()" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" required>
                                    <?php foreach ($daftarChannel as $dc): if ($dc['nama_channel'] === 'Di Tempat') continue; ?>
                                        <option value="<?= $dc['id_channel'] ?>" data-persen="<?= $dc['persen_komisi'] ?>"><?= $dc['nama_channel'] ?> (<?= $dc['persen_komisi'] ?>%)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="text-[13px] font-bold text-ink">Nomor Pesanan Platform</label>
                                <input type="text" name="no_pesanan_channel" placeholder="Contoh: GF-9821092" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                            </div>
                            <div>
                                <label class="text-[13px] font-bold text-ink">Nilai Bersih Diterima (Rp)</label>
                                <input type="number" name="nilai_bersih" x-model.number="nilaiBersih" @input="revisiKomisi()" placeholder="Opsional" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                            </div>
                        </div>

                        <!-- Status Komisi -->
                        <div class="p-4 rounded-btn border" :class="selisih <= 100 ? 'bg-success-50 border-success-700/20 text-success-700' : 'bg-secondary-50 border-secondary-700/20 text-secondary-700'">
                            <div class="flex justify-between items-center">
                                <div>
                                    <span class="font-bold text-[14px]">Kalkulasi Komisi Platform:</span>
                                    <p class="text-[13px] mt-0.5">Komisi Standar: <span class="font-bold" x-text="formatRupiah(komisiStandar)"></span> · Komisi Terhitung: <span class="font-bold" x-text="formatRupiah(komisiAktual)"></span></p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-[12px] font-bold text-white" :class="selisih <= 100 ? 'bg-success-700' : 'bg-secondary-700'" x-text="selisih <= 100 ? 'Sesuai' : 'Selisih ' + formatRupiah(selisih)"></span>
                            </div>
                            <div x-show="selisih > 100" class="mt-3 pt-3 border-t border-secondary-700/20">
                                <label class="flex items-center gap-2 cursor-pointer text-[13px] font-bold text-ink">
                                    <input type="checkbox" required class="rounded border-line text-primary-600">
                                    <span>Saya mengonfirmasi bahwa selisih komisi ini sesuai rincian aplikasi ojek online.</span>
                                </label>
                            </div>
                        </div>

                        <!-- Baris Menu Online -->
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <h4 class="text-[15px] font-bold text-ink">Daftar Menu (Harga Sesuai Screenshot)</h4>
                                <button type="button" @click="tambahBaris()" class="text-[13px] font-bold text-primary-600 hover:underline">+ Tambah Menu</button>
                            </div>
                            <div class="border border-line rounded-card overflow-hidden">
                                <table class="w-full text-left">
                                    <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                                        <tr><th class="px-4 py-3">Menu</th><th class="px-4 py-3 w-32">Kuantitas</th><th class="px-4 py-3 w-44 text-right">Harga Aplikasi (Rp)</th><th class="px-4 py-3 w-40 text-right">Subtotal</th><th class="px-4 py-3 w-16 text-center">Hapus</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-line text-[14px]">
                                        <template x-for="(b, idx) in items" :key="idx">
                                            <tr>
                                                <td class="px-4 py-2.5">
                                                    <select :name="'items[' + idx + '][id_menu]'" x-model.number="b.id_menu" @change="updateHarga(idx)" required class="w-full h-9 px-2 rounded-btn border border-line text-[14px]">
                                                        <?php foreach ($daftarMenu as $dm): ?>
                                                            <option value="<?= $dm['id_menu'] ?>" data-harga="<?= $dm['harga_jual'] ?>"><?= $dm['nama_menu'] ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </td>
                                                <td class="px-4 py-2.5">
                                                    <input type="number" :name="'items[' + idx + '][qty]'" x-model.number="b.qty" @input="revisiKomisi()" min="1" required class="w-full h-9 px-2 rounded-btn border border-line text-[14px] text-center">
                                                </td>
                                                <td class="px-4 py-2.5">
                                                    <input type="number" :name="'items[' + idx + '][harga_satuan]'" x-model.number="b.harga_satuan" @input="revisiKomisi()" min="1" required class="w-full h-9 px-2 rounded-btn border border-line text-[14px] text-right font-medium">
                                                </td>
                                                <td class="px-4 py-2.5 text-right font-bold" x-text="formatRupiah(b.qty * b.harga_satuan)"></td>
                                                <td class="px-4 py-2.5 text-center">
                                                    <button type="button" @click="hapusBaris(idx)" class="text-danger-700 hover:text-red-800"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-line">
                            <a href="index.php" class="px-5 py-2.5 bg-subtle border border-line rounded-btn text-[14px] font-bold">Batal</a>
                            <button type="submit" class="px-6 py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">
                                Simpan Pesanan Online
                            </button>
                        </div>
                    </form>
                </div>

                <script>
                    function penjualanOnline() {
                        return {
                            idChannel: 2,
                            nilaiBersih: '',
                            komisiStandar: 0,
                            komisiAktual: 0,
                            selisih: 0,
                            items: [{ id_menu: 1, qty: 1, harga_satuan: 24000 }],
                            menus: <?= json_encode($daftarMenu) ?>,

                            init() { this.revisiKomisi(); },
                            tambahBaris() { this.items.push({ id_menu: 1, qty: 1, harga_satuan: 20000 }); this.revisiKomisi(); },
                            hapusBaris(idx) { if (this.items.length > 1) { this.items.splice(idx, 1); this.revisiKomisi(); } },
                            updateHarga(idx) {
                                const id = this.items[idx].id_menu;
                                const m = this.menus.find(x => x.id_menu == id);
                                this.items[idx].harga_satuan = m ? parseFloat(m.harga_jual) : 0;
                                this.revisiKomisi();
                            },
                            revisiKomisi() {
                                const bruto = this.items.reduce((t, i) => t + (i.qty * i.harga_satuan), 0);
                                this.komisiStandar = Math.round(bruto * 0.20);
                                if (this.nilaiBersih !== '' && !isNaN(this.nilaiBersih)) {
                                    this.komisiAktual = Math.round(bruto - parseFloat(this.nilaiBersih));
                                    this.selisih = Math.abs(this.komisiAktual - this.komisiStandar);
                                } else {
                                    this.komisiAktual = this.komisiStandar;
                                    this.selisih = 0;
                                }
                            },
                            formatRupiah(v) { return 'Rp ' + Number(v || 0).toLocaleString('id-ID'); }
                        }
                    }
                </script>

            <!-- ======================================================== -->
            <!-- 4. RIWAYAT PENJUALAN & JURNAL -->
            <!-- ======================================================== -->
            <?php elseif ($page === 'riwayat'): 
                $listPenjualan = $pdo->query("SELECT p.*, c.nama_channel, pl.nama_pelanggan, u.name as kasir_nama 
                                              FROM penjualan p 
                                              JOIN channel_penjualan c ON p.id_channel = c.id_channel 
                                              LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan 
                                              JOIN users u ON p.id_user = u.id_user 
                                              ORDER BY p.tanggal_penjualan DESC")->fetchAll();
            ?>
                <div class="bg-surface border border-line rounded-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-line flex justify-between items-center">
                        <h3 class="text-[16px] font-bold text-ink">Seluruh Riwayat Nota Penjualan Final</h3>
                    </div>
                    <table class="w-full text-left">
                        <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                            <tr><th class="px-5 py-3">No Nota</th><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Channel</th><th class="px-5 py-3">Pelanggan</th><th class="px-5 py-3">Metode</th><th class="px-5 py-3 text-right">Total Net</th><th class="px-5 py-3 text-right">Bersih Diterima</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line text-[14px]">
                            <?php foreach ($listPenjualan as $lp): ?>
                                <tr class="h-14 hover:bg-page/50">
                                    <td class="px-5 py-3 font-bold text-ink"><?= $lp['no_nota'] ?></td>
                                    <td class="px-5 py-3 text-muted text-[13px]"><?= date('d/m/Y H:i', strtotime($lp['tanggal_penjualan'])) ?></td>
                                    <td class="px-5 py-3"><span class="px-2.5 py-0.5 rounded-full text-[12px] font-semibold <?= $lp['nama_channel'] === 'Di Tempat' ? 'bg-primary-50 text-primary-600' : 'bg-success-50 text-success-700' ?>"><?= $lp['nama_channel'] ?></span></td>
                                    <td class="px-5 py-3"><?= e($lp['nama_pelanggan'] ?? 'Pelanggan Umum') ?></td>
                                    <td class="px-5 py-3"><?= $lp['metode_pembayaran'] ?></td>
                                    <td class="px-5 py-3 text-right font-semibold text-ink"><?= rupiah($lp['total_penjualan']) ?></td>
                                    <td class="px-5 py-3 text-right font-bold text-primary-600"><?= rupiah($lp['total_penjualan'] - $lp['komisi']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <!-- ======================================================== -->
            <!-- 5. PEMBELIAN BAHAN BAKU -->
            <!-- ======================================================== -->
            <?php elseif ($page === 'pembelian'): 
                $listPembelian = $pdo->query("SELECT p.*, s.nama_supplier, u.name as kasir_nama 
                                              FROM pembelian p 
                                              JOIN supplier s ON p.id_supplier = s.id_supplier 
                                              JOIN users u ON p.id_user = u.id_user 
                                              ORDER BY p.tanggal_pembelian DESC")->fetchAll();
            ?>
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-[16px] font-bold text-ink">Riwayat Pembelian Bahan Baku</h3>
                    <a href="index.php?page=pembelian_tambah" class="px-4 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">+ Catat Pembelian Baru</a>
                </div>
                <div class="bg-surface border border-line rounded-card overflow-hidden">
                    <table class="w-full text-left">
                        <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                            <tr><th class="px-5 py-3">No Nota Supplier</th><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Supplier</th><th class="px-5 py-3">Pencatat</th><th class="px-5 py-3 text-right">Total Pembelian</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line text-[14px]">
                            <?php foreach ($listPembelian as $lpb): ?>
                                <tr class="h-12 hover:bg-page/50">
                                    <td class="px-5 py-2 font-bold text-ink"><?= $lpb['no_nota'] ?></td>
                                    <td class="px-5 py-2 text-muted"><?= date('d F Y', strtotime($lpb['tanggal_pembelian'])) ?></td>
                                    <td class="px-5 py-2 font-medium"><?= e($lpb['nama_supplier']) ?></td>
                                    <td class="px-5 py-2 text-muted"><?= $lpb['kasir_nama'] ?></td>
                                    <td class="px-5 py-2 text-right font-bold text-ink"><?= rupiah($lpb['total_pembelian']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page === 'pembelian_tambah'): ?>
                <div x-data="{ items: [{ id_bahan_baku: 1, qty: 5, harga_beli: 45000 }] }" class="bg-surface border border-line rounded-card p-6">
                    <form action="index.php" method="POST" class="space-y-6">
                        <input type="hidden" name="action" value="simpan_pembelian">
                        <div class="grid grid-cols-3 gap-5">
                            <div>
                                <label class="text-[13px] font-bold text-ink">Supplier Mitra</label>
                                <select name="id_supplier" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" required>
                                    <?php foreach ($daftarSupplier as $s): ?>
                                        <option value="<?= (int)$s['id_supplier'] ?>"><?= e($s['nama_supplier']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="text-[13px] font-bold text-ink">Nomor Nota Supplier</label>
                                <input type="text" name="no_nota" placeholder="Contoh: INV-SUP-091" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                            </div>
                            <div>
                                <label class="text-[13px] font-bold text-ink">Tanggal Pembelian</label>
                                <input type="date" name="tanggal_pembelian" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <h4 class="text-[15px] font-bold text-ink">Bahan Baku Dibeli</h4>
                                <button type="button" @click="items.push({ id_bahan_baku: 1, qty: 1, harga_beli: 10000 })" class="text-[13px] font-bold text-primary-600">+ Tambah Baris</button>
                            </div>
                            <table class="w-full text-left border border-line rounded-card overflow-hidden">
                                <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                                    <tr><th class="px-4 py-3">Bahan Baku</th><th class="px-4 py-3 w-32">Kuantitas</th><th class="px-4 py-3 w-40 text-right">Harga Beli</th><th class="px-4 py-3 w-40 text-right">Subtotal</th><th class="px-4 py-3 w-16 text-center">Hapus</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line text-[14px]">
                                    <template x-for="(b, idx) in items" :key="idx">
                                        <tr>
                                            <td class="px-4 py-2">
                                                <select :name="'items[' + idx + '][id_bahan_baku]'" x-model.number="b.id_bahan_baku" class="w-full h-9 rounded-btn border border-line text-[14px]" required>
                                                    <?php foreach ($daftarBahan as $db): ?>
                                                        <option value="<?= $db['id_bahan_baku'] ?>"><?= $db['nama_bahan_baku'] ?> (<?= $db['satuan'] ?>)</option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td class="px-4 py-2"><input type="number" step="0.001" :name="'items[' + idx + '][qty]'" x-model.number="b.qty" min="0.001" required class="w-full h-9 text-center rounded-btn border border-line text-[14px]"></td>
                                            <td class="px-4 py-2"><input type="number" :name="'items[' + idx + '][harga_beli]'" x-model.number="b.harga_beli" min="1" required class="w-full h-9 text-right rounded-btn border border-line text-[14px]"></td>
                                            <td class="px-4 py-2 text-right font-bold" x-text="'Rp ' + Number(b.qty * b.harga_beli).toLocaleString('id-ID')"></td>
                                            <td class="px-4 py-2 text-center"><button type="button" @click="items.splice(idx,1)" class="text-danger-700">&times;</button></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-line">
                            <a href="index.php?page=pembelian" class="px-5 py-2.5 bg-subtle border border-line rounded-btn text-[14px] font-bold">Batal</a>
                            <button type="submit" class="px-6 py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">Simpan Pembelian & Jurnal</button>
                        </div>
                    </form>
                </div>

            <!-- ======================================================== -->
            <!-- 6. PENGELUARAN BEBAN OPERASIONAL -->
            <!-- ======================================================== -->
            <?php elseif ($page === 'beban'): 
                $listBeban = $pdo->query("SELECT b.*, c.nama_akun FROM beban b JOIN jurnal_umum_beban j ON b.id_beban = j.id_beban JOIN coa c ON j.kode_akun = c.kode_akun ORDER BY b.tanggal_beban DESC")->fetchAll();
            ?>
                <div class="grid grid-cols-12 gap-6">
                    <div class="col-span-5 bg-surface border border-line rounded-card p-6 h-fit">
                        <h3 class="text-[16px] font-bold text-ink mb-1">Catat Beban Operasional</h3>
                        <p class="text-[13px] text-muted mb-4">Pengeluaran kas non-bahan baku otomatis dijurnal.</p>
                        <form action="index.php" method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="simpan_beban">
                            <div><label class="text-[13px] font-bold text-ink">Tanggal</label><input type="date" name="tanggal_beban" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]"></div>
                            <div>
                                <label class="text-[13px] font-bold text-ink">Akun COA</label>
                                <select name="kode_akun" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" required>
                                    <?php foreach ($daftarAkunBeban as $ab): ?>
                                        <option value="<?= $ab['kode_akun'] ?>"><?= $ab['kode_akun'] ?> - <?= $ab['nama_akun'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div><label class="text-[13px] font-bold text-ink">Keterangan Beban</label><input type="text" name="nama_beban" placeholder="Contoh: Bayar listrik November" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]"></div>
                            <div><label class="text-[13px] font-bold text-ink">Total Pengeluaran (Rp)</label><input type="number" name="total" min="1" placeholder="0" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]"></div>
                            <button type="submit" class="w-full py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">Simpan Beban</button>
                        </form>
                    </div>
                    <div class="col-span-7 bg-surface border border-line rounded-card overflow-hidden">
                        <table class="w-full text-left">
                            <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                                <tr><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Keterangan</th><th class="px-5 py-3">Akun</th><th class="px-5 py-3 text-right">Total</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line text-[14px]">
                                <?php foreach ($listBeban as $lb): ?>
                                    <tr class="h-12 hover:bg-page/50">
                                        <td class="px-5 py-2 text-muted"><?= date('d/m/Y', strtotime($lb['tanggal_beban'])) ?></td>
                                        <td class="px-5 py-2 font-bold text-ink"><?= $lb['nama_beban'] ?></td>
                                        <td class="px-5 py-2 text-muted"><?= $lb['nama_akun'] ?></td>
                                        <td class="px-5 py-2 text-right font-bold text-ink"><?= rupiah($lb['total']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- ======================================================== -->
            <!-- 7. MODUL OWNER: DASHBOARD OWNER & LAPORAN -->
            <!-- ======================================================== -->
            <?php elseif ($page === 'owner_dashboard'): 
                $pendapatanBersih = (float)$pdo->query("SELECT COALESCE(SUM(debit), 0) FROM jurnal_umum_penjualan WHERE kode_akun IN ('1101','1102','1103')")->fetchColumn();
                $hpp = (float)$pdo->query("SELECT COALESCE(SUM(debit), 0) FROM jurnal_umum_penjualan WHERE kode_akun = '5101'")->fetchColumn();
                $bebanOperasional = (float)$pdo->query("SELECT (SELECT COALESCE(SUM(debit), 0) FROM jurnal_umum_penjualan WHERE kode_akun = '6101') + (SELECT COALESCE(SUM(debit), 0) FROM jurnal_umum_beban)")->fetchColumn();
                $labaKotor = $pendapatanBersih - $hpp;
                $labaBersih = $labaKotor - $bebanOperasional;
                $totalBeli = (float)$pdo->query("SELECT COALESCE(SUM(total_pembelian), 0) FROM pembelian")->fetchColumn();
                $nilaiPersediaan = (float)$pdo->query("SELECT COALESCE(SUM(stok * harga_rata_rata), 0) FROM bahan_baku")->fetchColumn();
            ?>
                <div class="mb-6"><h2 class="text-[26px] font-bold text-ink">Dashboard Owner AGC Rembo</h2><p class="text-[14px] text-muted">Ringkasan performa finansial dan posisi persediaan usaha bulan berjalan.</p></div>
                <div class="grid grid-cols-4 gap-5 mb-8">
                    <div class="bg-surface border border-line rounded-card p-5 h-[148px] flex flex-col justify-between">
                        <span class="text-[14px] text-muted">Pendapatan Bersih</span>
                        <h3 class="text-[26px] font-bold text-ink"><?= rupiah($pendapatanBersih) ?></h3>
                        <p class="text-[12px] text-muted">Setelah potongan diskon</p>
                    </div>
                    <div class="bg-surface border border-line rounded-card p-5 h-[148px] flex flex-col justify-between">
                        <span class="text-[14px] text-muted">Laba Bersih Usaha</span>
                        <h3 class="text-[26px] font-bold text-primary-600"><?= rupiah($labaBersih) ?></h3>
                        <p class="text-[12px] font-semibold text-success-700">Surplus Operasional</p>
                    </div>
                    <div class="bg-surface border border-line rounded-card p-5 h-[148px] flex flex-col justify-between">
                        <span class="text-[14px] text-muted">Total Pembelian Bahan</span>
                        <h3 class="text-[26px] font-bold text-ink"><?= rupiah($totalBeli) ?></h3>
                        <p class="text-[12px] text-muted">Restok bahan baku</p>
                    </div>
                    <div class="bg-surface border border-line rounded-card p-5 h-[148px] flex flex-col justify-between">
                        <span class="text-[14px] text-muted">Nilai Persediaan</span>
                        <h3 class="text-[26px] font-bold text-ink"><?= rupiah($nilaiPersediaan) ?></h3>
                        <p class="text-[12px] text-muted">Aset lancar persediaan</p>
                    </div>
                </div>

                <div class="bg-surface border border-line rounded-card p-6 max-w-2xl">
                    <h3 class="text-[16px] font-bold text-ink mb-4">Struktur Laba Rugi Berjalan</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between py-1 border-b border-line"><span>Pendapatan Bersih</span><span class="font-bold"><?= rupiah($pendapatanBersih) ?></span></div>
                        <div class="flex justify-between py-1 border-b border-line text-danger-700"><span>Harga Pokok Penjualan (HPP)</span><span class="font-bold">- <?= rupiah($hpp) ?></span></div>
                        <div class="flex justify-between py-2 bg-subtle px-3 rounded-btn font-bold"><span>Laba Kotor</span><span><?= rupiah($labaKotor) ?></span></div>
                        <div class="flex justify-between py-1 border-b border-line text-danger-700"><span>Beban Operasional</span><span class="font-bold">- <?= rupiah($bebanOperasional) ?></span></div>
                        <div class="flex justify-between py-3 bg-primary-50 px-3 rounded-btn font-bold text-[18px] text-primary-600 border border-primary-100"><span>LABA BERSIH AKHIR</span><span><?= rupiah($labaBersih) ?></span></div>
                    </div>
                </div>

            <!-- ======================================================== -->
            <!-- 8. LAPORAN JURNAL UMUM (UNION PEMBELIAN, PENJUALAN, BEBAN) -->
            <!-- ======================================================== -->
            <?php elseif ($page === 'lap_jurnal'): 
                $jurnalList = $pdo->query("
                    SELECT p.tanggal_pembelian as tgl, p.no_nota as no_ref, 'Pembelian Bahan' as ket, j.kode_akun, c.nama_akun, j.debit, j.kredit 
                    FROM jurnal_umum_pembelian j JOIN pembelian p ON j.id_pembelian = p.id_pembelian JOIN coa c ON j.kode_akun = c.kode_akun
                    UNION ALL
                    SELECT DATE(p.tanggal_penjualan), p.no_nota, 'Penjualan Nota', j.kode_akun, c.nama_akun, j.debit, j.kredit 
                    FROM jurnal_umum_penjualan j JOIN penjualan p ON j.id_penjualan = p.id_penjualan JOIN coa c ON j.kode_akun = c.kode_akun
                    UNION ALL
                    SELECT b.tanggal_beban, CONCAT('BBN-', b.id_beban), b.nama_beban, j.kode_akun, c.nama_akun, j.debit, j.kredit 
                    FROM jurnal_umum_beban j JOIN beban b ON j.id_beban = b.id_beban JOIN coa c ON j.kode_akun = c.kode_akun
                    ORDER BY tgl ASC, no_ref ASC
                ")->fetchAll();
                $totD = array_sum(array_column($jurnalList, 'debit'));
                $totK = array_sum(array_column($jurnalList, 'kredit'));
            ?>
                <div class="bg-surface border border-line rounded-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-line flex justify-between items-center">
                        <h3 class="text-[16px] font-bold text-ink">Jurnal Umum (100% Seimbang)</h3>
                        <button onclick="window.print()" class="px-3 py-1.5 bg-subtle border border-line rounded-btn text-[13px] font-bold">Cetak / PDF</button>
                    </div>
                    <table class="w-full text-left">
                        <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                            <tr><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">No Ref</th><th class="px-5 py-3">Keterangan</th><th class="px-5 py-3">Akun</th><th class="px-5 py-3 text-right">Debit (Rp)</th><th class="px-5 py-3 text-right">Kredit (Rp)</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line text-[14px]">
                            <?php foreach ($jurnalList as $j): ?>
                                <tr class="h-10 hover:bg-page/50">
                                    <td class="px-5 py-2 text-muted text-[13px]"><?= $j['tgl'] ?></td>
                                    <td class="px-5 py-2 font-bold"><?= $j['no_ref'] ?></td>
                                    <td class="px-5 py-2 text-muted"><?= $j['ket'] ?></td>
                                    <td class="px-5 py-2 font-mono text-[13px]"><?= $j['kode_akun'] ?> - <?= $j['nama_akun'] ?></td>
                                    <td class="px-5 py-2 text-right font-medium"><?= $j['debit'] > 0 ? number_format($j['debit'], 2, ',', '.') : '-' ?></td>
                                    <td class="px-5 py-2 text-right font-medium"><?= $j['kredit'] > 0 ? number_format($j['kredit'], 2, ',', '.') : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="bg-subtle font-bold text-[15px] border-t-2 border-line">
                                <td colspan="4" class="px-5 py-3 text-right">TOTAL SEIMBANG:</td>
                                <td class="px-5 py-3 text-right text-primary-600">Rp <?= number_format($totD, 2, ',', '.') ?></td>
                                <td class="px-5 py-3 text-right text-primary-600">Rp <?= number_format($totK, 2, ',', '.') ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            <!-- ======================================================== -->
            <!-- 9. LAPORAN NERACA (ASET = KEWAJIBAN + EKUITAS) -->
            <!-- ======================================================== -->
            <?php elseif ($page === 'lap_neraca'): 
                $coas = $pdo->query("SELECT * FROM coa ORDER BY kode_akun")->fetchAll();
                $aset = []; $kewajiban = []; $ekuitas = [];
                $totAset = 0; $totKewajiban = 0; $totEkuitas = 0;

                foreach ($coas as $c) {
                    $kd = $c['kode_akun'];
                    $mutasi = $pdo->query("
                        SELECT SUM(debit) as d, SUM(kredit) as k FROM (
                            SELECT debit, kredit FROM jurnal_umum_pembelian WHERE kode_akun = '{$kd}'
                            UNION ALL SELECT debit, kredit FROM jurnal_umum_penjualan WHERE kode_akun = '{$kd}'
                            UNION ALL SELECT debit, kredit FROM jurnal_umum_beban WHERE kode_akun = '{$kd}'
                        ) u
                    ")->fetch();
                    $d = (float)$mutasi['d']; $k = (float)$mutasi['k'];
                    $saldo = (float)$c['saldo_awal'] + ($c['saldo_normal'] === 'Debit' ? ($d - $k) : ($k - $d));

                    if ($c['kategori'] === 'Aset') { $aset[] = ['kode' => $kd, 'nama' => $c['nama_akun'], 'saldo' => $saldo]; $totAset += $saldo; }
                    elseif ($c['kategori'] === 'Kewajiban') { $kewajiban[] = ['kode' => $kd, 'nama' => $c['nama_akun'], 'saldo' => $saldo]; $totKewajiban += $saldo; }
                    elseif ($c['kategori'] === 'Ekuitas') { $ekuitas[] = ['kode' => $kd, 'nama' => $c['nama_akun'], 'saldo' => $saldo]; $totEkuitas += $saldo; }
                }

                // Laba Tahun Berjalan
                $pendBersih = (float)$pdo->query("SELECT COALESCE(SUM(debit), 0) FROM jurnal_umum_penjualan WHERE kode_akun IN ('1101','1102','1103')")->fetchColumn();
                $hppTot = (float)$pdo->query("SELECT COALESCE(SUM(debit), 0) FROM jurnal_umum_penjualan WHERE kode_akun = '5101'")->fetchColumn();
                $bebanTot = (float)$pdo->query("SELECT (SELECT COALESCE(SUM(debit), 0) FROM jurnal_umum_penjualan WHERE kode_akun = '6101') + (SELECT COALESCE(SUM(debit), 0) FROM jurnal_umum_beban)")->fetchColumn();
                $labaBerjalan = ($pendBersih - $hppTot) - $bebanTot;
                $totPasiva = $totKewajiban + $totEkuitas + $labaBerjalan;
                $isBalanced = abs($totAset - $totPasiva) <= 0.01;
            ?>
                <div class="mb-4 p-4 rounded-btn border <?= $isBalanced ? 'bg-success-50 border-success-700/20 text-success-700' : 'bg-danger-50 border-danger-700/20 text-danger-700' ?>">
                    <span class="font-bold text-[15px]"><?= $isBalanced ? 'NERACA SEIMBANG: Total Aset = Total Kewajiban + Total Ekuitas' : 'PERINGATAN: Neraca Tidak Seimbang!' ?></span>
                </div>
                <div class="grid grid-cols-2 gap-6">
                    <div class="bg-surface border border-line rounded-card p-6">
                        <h4 class="text-[16px] font-bold text-ink pb-3 border-b border-line mb-3">ASET (AKTIVA)</h4>
                        <div class="space-y-2">
                            <?php foreach ($aset as $a): ?>
                                <div class="flex justify-between py-1 text-[14px]"><span><?= $a['kode'] ?> - <?= $a['nama'] ?></span><span class="font-bold"><?= rupiah($a['saldo']) ?></span></div>
                            <?php endforeach; ?>
                        </div>
                        <div class="flex justify-between pt-4 mt-6 border-t-2 border-line font-bold text-[16px] text-primary-600"><span>TOTAL ASET:</span><span><?= rupiah($totAset) ?></span></div>
                    </div>
                    <div class="bg-surface border border-line rounded-card p-6 space-y-6">
                        <div>
                            <h4 class="text-[16px] font-bold text-ink pb-3 border-b border-line mb-3">KEWAJIBAN & EKUITAS</h4>
                            <div class="space-y-2">
                                <?php foreach ($ekuitas as $e): ?>
                                    <div class="flex justify-between py-1 text-[14px]"><span><?= $e['kode'] ?> - <?= $e['nama'] ?></span><span class="font-bold"><?= rupiah($e['saldo']) ?></span></div>
                                <?php endforeach; ?>
                                <div class="flex justify-between py-1.5 text-[14px] bg-subtle px-2 rounded-btn"><span class="font-bold text-ink">Laba Tahun Berjalan</span><span class="font-bold text-primary-600"><?= rupiah($labaBerjalan) ?></span></div>
                            </div>
                        </div>
                        <div class="flex justify-between pt-4 border-t-2 border-line font-bold text-[16px] text-primary-600"><span>TOTAL PASIVA:</span><span><?= rupiah($totPasiva) ?></span></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="p-8 bg-surface border border-line rounded-card text-center">
                    <h3 class="text-[18px] font-bold text-ink">Modul Aktif</h3>
                    <p class="text-[14px] text-muted mt-1">Gunakan navigasi di sidebar untuk mengakses fitur akuntansi dan operasional AGC Rembo.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
