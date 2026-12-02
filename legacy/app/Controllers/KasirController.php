<?php
// app/Controllers/KasirController.php
namespace App\Controllers;

use Exception;

class KasirController extends Controller {

    public function dashboard() {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        $penjualanHariIni = (float)$this->pdo->query("SELECT COALESCE(SUM(total_penjualan), 0) FROM penjualan WHERE DATE(tanggal_penjualan) = '{$today}'")->fetchColumn();
        $penjualanKemarin = (float)$this->pdo->query("SELECT COALESCE(SUM(total_penjualan), 0) FROM penjualan WHERE DATE(tanggal_penjualan) = '{$yesterday}'")->fetchColumn();
        $persenNaik = $penjualanKemarin > 0 ? round((($penjualanHariIni - $penjualanKemarin) / $penjualanKemarin) * 100, 1) : 0;

        $countTrx = $this->pdo->query("SELECT COUNT(*) FROM penjualan WHERE DATE(tanggal_penjualan) = '{$today}'")->fetchColumn();
        $countDiTempat = $this->pdo->query("SELECT COUNT(*) FROM penjualan p JOIN channel_penjualan c ON p.id_channel = c.id_channel WHERE c.nama_channel = 'Di Tempat' AND DATE(p.tanggal_penjualan) = '{$today}'")->fetchColumn();
        $countOnline = $this->pdo->query("SELECT COUNT(*) FROM penjualan p JOIN channel_penjualan c ON p.id_channel = c.id_channel WHERE c.nama_channel != 'Di Tempat' AND DATE(p.tanggal_penjualan) = '{$today}'")->fetchColumn();

        $penjualanOnline = (float)$this->pdo->query("SELECT COALESCE(SUM(total_penjualan), 0) FROM penjualan p JOIN channel_penjualan c ON p.id_channel = c.id_channel WHERE c.nama_channel != 'Di Tempat' AND DATE(p.tanggal_penjualan) = '{$today}'")->fetchColumn();
        $bahanMenipis = $this->pdo->query("SELECT COUNT(*) FROM bahan_baku WHERE stok < stok_minimum")->fetchColumn();

        $transaksiTerakhir = $this->pdo->query("SELECT p.*, c.nama_channel FROM penjualan p JOIN channel_penjualan c ON p.id_channel = c.id_channel ORDER BY p.tanggal_penjualan DESC LIMIT 5")->fetchAll();
        $stokMenipisList = $this->pdo->query("SELECT * FROM bahan_baku WHERE stok < stok_minimum ORDER BY (stok / stok_minimum) ASC LIMIT 3")->fetchAll();

        return [
            'penjualanHariIni' => $penjualanHariIni,
            'penjualanKemarin' => $penjualanKemarin,
            'persenNaik' => $persenNaik,
            'countTrx' => $countTrx,
            'countDiTempat' => $countDiTempat,
            'countOnline' => $countOnline,
            'penjualanOnline' => $penjualanOnline,
            'bahanMenipis' => $bahanMenipis,
            'transaksiTerakhir' => $transaksiTerakhir,
            'stokMenipisList' => $stokMenipisList,
        ];
    }

    public function simpanPembelian() {
        try {
            $idSupplier = (int)$_POST['id_supplier'];
            $noNota = trim($_POST['no_nota']);
            $tanggal = $_POST['tanggal_pembelian'];
            $items = $_POST['items'] ?? [];

            if (empty($noNota) || empty($items)) {
                throw new Exception("Nomor nota dan baris bahan baku wajib diisi.");
            }

            $cek = $this->pdo->prepare("SELECT COUNT(*) FROM pembelian WHERE id_supplier = ? AND no_nota = ?");
            $cek->execute([$idSupplier, $noNota]);
            if ($cek->fetchColumn() > 0) {
                throw new Exception("Nota {$noNota} sudah pernah dicatat untuk supplier tersebut.");
            }

            $this->pdo->beginTransaction();

            $totalPembelian = 0;
            foreach ($items as $it) {
                $totalPembelian += (float)$it['qty'] * (float)$it['harga_beli'];
            }

            $ins = $this->pdo->prepare("INSERT INTO pembelian (no_nota, tanggal_pembelian, total_pembelian, id_supplier, id_user) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$noNota, $tanggal, $totalPembelian, $idSupplier, $this->currentUser['id_user']]);
            $idPembelian = $this->pdo->lastInsertId();

            foreach ($items as $it) {
                $idBahan = (int)$it['id_bahan_baku'];
                $qty = (float)$it['qty'];
                $hargaBeli = (float)$it['harga_beli'];
                $subtotal = $qty * $hargaBeli;

                $this->pdo->prepare("INSERT INTO detail_pembelian (id_pembelian, id_bahan_baku, qty, harga_beli, subtotal) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$idPembelian, $idBahan, $qty, $hargaBeli, $subtotal]);

                $this->pdo->prepare("UPDATE bahan_baku SET stok = stok + ?, harga_beli_terakhir = ? WHERE id_bahan_baku = ?")
                    ->execute([$qty, $hargaBeli, $idBahan]);

                $stokNow = (float)$this->pdo->query("SELECT stok FROM bahan_baku WHERE id_bahan_baku = {$idBahan}")->fetchColumn();
                $this->pdo->prepare("INSERT INTO mutasi_stok (id_bahan_baku, tanggal, tipe_mutasi, jumlah_masuk, jumlah_keluar, saldo_akhir, referensi) VALUES (?, NOW(), 'Pembelian', ?, 0, ?, ?)")
                    ->execute([$idBahan, $qty, $stokNow, 'PB-' . $noNota]);
            }

            // Jurnal Otomatis Pembelian: Persediaan (D) vs Kas (K)
            $insJurnal = $this->pdo->prepare("INSERT INTO jurnal (tanggal, no_bukti, keterangan, tipe_transaksi) VALUES (?, ?, ?, 'pembelian')");
            $insJurnal->execute([$tanggal, 'PB-' . $noNota, 'Pembelian bahan baku nota ' . $noNota]);
            $idJurnal = $this->pdo->lastInsertId();

            $this->pdo->prepare("INSERT INTO detail_jurnal (id_jurnal, kode_akun, debit, kredit) VALUES (?, '1104', ?, 0)")->execute([$idJurnal, $totalPembelian]);
            $this->pdo->prepare("INSERT INTO detail_jurnal (id_jurnal, kode_akun, debit, kredit) VALUES (?, '1101', 0, ?)")->execute([$idJurnal, $totalPembelian]);

            $this->pdo->commit();
            $this->redirect('index.php?page=pembelian', 'Pembelian nota ' . $noNota . ' berhasil disimpan dan persediaan diperbarui.');
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            $this->redirect('index.php?page=pembelian_tambah', null, $e->getMessage());
        }
    }

    public function simpanBeban() {
        try {
            $namaBeban = trim($_POST['nama_beban']);
            $tanggal = $_POST['tanggal_beban'];
            $kodeAkun = $_POST['kode_akun'];
            $total = (float)$_POST['total_beban'];

            if ($namaBeban === '' || $total <= 0) {
                throw new Exception("Nama beban dan total nominal beban wajib valid.");
            }

            $this->pdo->beginTransaction();
            $ins = $this->pdo->prepare("INSERT INTO beban (tanggal_beban, nama_beban, total_beban, kode_akun, id_user) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$tanggal, $namaBeban, $total, $kodeAkun, $this->currentUser['id_user']]);
            $idBeban = $this->pdo->lastInsertId();

            $noBukti = 'BB-' . date('ym', strtotime($tanggal)) . '-' . str_pad($idBeban, 3, '0', STR_PAD_LEFT);
            $insJurnal = $this->pdo->prepare("INSERT INTO jurnal (tanggal, no_bukti, keterangan, tipe_transaksi) VALUES (?, ?, ?, 'beban')");
            $insJurnal->execute([$tanggal, $noBukti, $namaBeban]);
            $idJurnal = $this->pdo->lastInsertId();

            $this->pdo->prepare("INSERT INTO detail_jurnal (id_jurnal, kode_akun, debit, kredit) VALUES (?, ?, ?, 0)")->execute([$idJurnal, $kodeAkun, $total]);
            $this->pdo->prepare("INSERT INTO detail_jurnal (id_jurnal, kode_akun, debit, kredit) VALUES (?, '1101', 0, ?)")->execute([$idJurnal, $total]);

            $this->pdo->commit();
            $this->redirect('index.php?page=beban', 'Beban operasional "' . $namaBeban . '" berhasil dicatat.');
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            $this->redirect('index.php?page=beban', null, $e->getMessage());
        }
    }
}
