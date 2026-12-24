<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Beban;
use App\Models\Pelanggan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Pengujian Tahap 1: halaman detail tanpa 500, form old(), verifikasi Owner, dan status Kasir. */
class Tahap1PerbaikanTest extends TestCase
{
    use DatabaseTransactions;

    private function kasir(): User
    {
        return User::where('role', 'kasir')->firstOrFail();
    }

    private function owner(): User
    {
        return User::where('role', 'owner')->where('status', 'Aktif')->firstOrFail();
    }

    public function test_detail_penjualan_pembelian_dan_beban_tampil_tanpa_error_500_dan_pesan_simpan_sesuai(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);
        $this->actingAs($this->kasir());

        $rPenjualan = $this->post('/penjualan', [
            'tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai',
            'items' => [['id_menu' => 2, 'qty' => 1]],
        ]);
        $penjualan = Penjualan::latest('id_penjualan')->firstOrFail();
        $rPenjualan->assertSessionHas('pesan_sukses', "Nota {$penjualan->no_nota} tersimpan. Menunggu verifikasi Owner.");

        $notaSup = 'INV-T1-' . uniqid();
        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $rPembelian = $this->post('/pembelian', [
            'id_supplier' => 1, 'no_nota' => $notaSup, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 1, 'harga_beli' => 25000]],
        ]);
        $rPembelian->assertSessionHas('pesan_sukses', "Nota {$notaSup} tersimpan. Menunggu verifikasi Owner.");
        $pembelian = Pembelian::where('no_nota', $notaSup)->firstOrFail();

        $rBeban = $this->post('/beban', [
            'tanggal_beban' => today()->toDateString(), 'kode_akun' => '6103',
            'nama_beban' => 'Air Galon Tahap 1', 'total' => 35000,
        ]);
        $rBeban->assertSessionHas('pesan_sukses', "Beban 'Air Galon Tahap 1' tersimpan. Menunggu verifikasi Owner.");
        $beban = Beban::where('nama_beban', 'Air Galon Tahap 1')->latest('id_beban')->firstOrFail();

        $this->get("/penjualan/{$penjualan->id_penjualan}")->assertOk()->assertSee($penjualan->no_nota)->assertSee('Menunggu');
        $this->get("/pembelian/{$pembelian->id_pembelian}")->assertOk()->assertSee($pembelian->no_nota)->assertSee('Menunggu');
        $this->get("/beban/{$beban->id_beban}")->assertOk()->assertSee('Air Galon Tahap 1')->assertSee('Menunggu');
    }

    public function test_isian_form_tetap_ada_saat_gagal_simpan_dan_pesan_nomor_pesanan_ganda_sesuai(): void
    {
        $this->actingAs($this->kasir());

        BahanBaku::where('nama_bahan_baku', 'Daging Ayam Fillet')->update(['stok' => 0.05]);
        $pelanggan = Pelanggan::first();

        $this->from('/penjualan/di-tempat/tambah')->post('/penjualan', [
            'tipe_channel' => 'di_tempat', 'id_channel' => 1, 'id_pelanggan' => $pelanggan?->id_pelanggan,
            'metode_pembayaran' => 'QRIS',
            'items' => [['id_menu' => 2, 'qty' => 4, 'harga_satuan' => 20000]],
        ])->assertRedirect('/penjualan/di-tempat/tambah')->assertSessionHas('pesan_error');

        $htmlDiTempat = $this->get('/penjualan/di-tempat/tambah')->assertOk()->getContent();
        $this->assertStringContainsString('<option value="QRIS" selected>', $htmlDiTempat);
        $this->assertStringContainsString('"qty":4', $htmlDiTempat);

        BahanBaku::query()->update(['stok' => 1000]);
        $noGanda = 'GF-123-' . substr(uniqid(), -4);
        $this->post('/penjualan', [
            'tipe_channel' => 'online', 'id_channel' => 2, 'metode_pembayaran' => 'Saldo Platform',
            'no_pesanan_channel' => $noGanda,
            'items' => [['id_menu' => 1, 'qty' => 1, 'harga_satuan' => 25000]],
        ])->assertSessionHas('pesan_sukses');
        $notaPertama = Penjualan::where('no_pesanan_channel', $noGanda)->firstOrFail();

        $pesanHarapan = "Pesanan {$noGanda} sudah pernah dicatat di nota {$notaPertama->no_nota}. Periksa kembali nomor pada struk.";

        $this->from('/penjualan/online/tambah')->post('/penjualan', [
            'tipe_channel' => 'online', 'id_channel' => 2, 'metode_pembayaran' => 'Saldo Platform',
            'no_pesanan_channel' => $noGanda, 'nilai_bersih' => '58000', 'ocr_teks' => 'GoFood Struk Uji Old Input',
            'items' => [['id_menu' => 1, 'qty' => 2, 'harga_satuan' => 25000], ['id_menu' => 2, 'qty' => 1, 'harga_satuan' => 22000]],
        ])->assertRedirect('/penjualan/online/tambah')->assertSessionHasErrors(['no_pesanan_channel' => $pesanHarapan]);

        $htmlOnline = $this->get('/penjualan/online/tambah')->assertOk()
            ->assertSee($pesanHarapan)->assertSee('GoFood Struk Uji Old Input')->getContent();
        $this->assertStringContainsString('value="' . $noGanda . '"', $htmlOnline);
        $this->assertStringContainsString('value="58000"', $htmlOnline);
        $this->assertStringContainsString('"qty":2', $htmlOnline);

        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $notaBeli = 'INV-DUP-' . substr(uniqid(), -5);
        $this->post('/pembelian', [
            'id_supplier' => 1, 'no_nota' => $notaBeli, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 1, 'harga_beli' => 20000]],
        ])->assertSessionHas('pesan_sukses');

        $this->from('/pembelian/create')->post('/pembelian', [
            'id_supplier' => 1, 'no_nota' => $notaBeli, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 7, 'harga_beli' => 33000]],
        ])->assertRedirect('/pembelian/create')->assertSessionHas('pesan_error');

        $htmlBeli = $this->get('/pembelian/create')->assertOk()->getContent();
        $this->assertStringContainsString('value="' . $notaBeli . '"', $htmlBeli);
        $this->assertStringContainsString('"qty":7', $htmlBeli);
    }

    public function test_halaman_verifikasi_owner_dan_detail_semua_jenis_serta_status_kasir(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);
        $this->actingAs($this->kasir());

        $this->post('/penjualan', ['tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai', 'items' => [['id_menu' => 2, 'qty' => 2]]]);
        $penjualan = Penjualan::latest('id_penjualan')->firstOrFail();

        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $notaSup = 'INV-VER-' . uniqid();
        $this->post('/pembelian', [
            'id_supplier' => 1, 'no_nota' => $notaSup, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 2, 'harga_beli' => 15000]],
        ]);
        $pembelian = Pembelian::where('no_nota', $notaSup)->firstOrFail();

        $this->post('/beban', ['tanggal_beban' => today()->toDateString(), 'kode_akun' => '6104', 'nama_beban' => 'Gas Verifikasi Uji', 'total' => 75000]);
        $beban = Beban::where('nama_beban', 'Gas Verifikasi Uji')->latest('id_beban')->firstOrFail();

        $this->actingAs($this->owner());
        $this->get('/owner/verifikasi')->assertOk()
            ->assertSee('Gas Verifikasi Uji')->assertSee('Rp 75.000')
            ->assertSee('bg-secondary-50 text-secondary-700', false)->assertDontSee('bg-warning-50', false)
            ->assertSee("/owner/verifikasi/penjualan/{$penjualan->id_penjualan}", false)
            ->assertSee("/owner/verifikasi/pembelian/{$pembelian->id_pembelian}", false)
            ->assertSee("/owner/verifikasi/beban/{$beban->id_beban}", false);

        $this->get("/owner/verifikasi/penjualan/{$penjualan->id_penjualan}")->assertOk()->assertSee($penjualan->no_nota)->assertSee('Setujui Transaksi')->assertSee('Tolak Transaksi');
        $this->get("/owner/verifikasi/pembelian/{$pembelian->id_pembelian}")->assertOk()->assertSee($pembelian->no_nota)->assertSee('Setujui Transaksi');
        $this->get("/owner/verifikasi/beban/{$beban->id_beban}")->assertOk()->assertSee('Gas Verifikasi Uji')->assertSee('Rp 75.000')->assertSee('Setujui Transaksi');

        $this->from('/owner/verifikasi')->post("/owner/verifikasi/beban/{$beban->id_beban}/setujui")
            ->assertRedirect('/owner/verifikasi')->assertSessionHas('pesan_sukses');

        $this->get('/owner/verifikasi?status=terverifikasi')->assertOk()
            ->assertSee('Gas Verifikasi Uji')->assertSee("/owner/verifikasi/beban/{$beban->id_beban}", false);

        $alasan = 'Qty di struk seharusnya 1 porsi';
        $this->from("/owner/verifikasi/penjualan/{$penjualan->id_penjualan}")
            ->post("/owner/verifikasi/penjualan/{$penjualan->id_penjualan}/tolak", ['alasan_ditolak' => $alasan])
            ->assertSessionHas('pesan_sukses');

        $this->actingAs($this->kasir());
        $this->get('/penjualan/di-tempat?status=ditolak')->assertOk()->assertSee($penjualan->no_nota)->assertSee('Ditolak');
        $this->get('/penjualan/di-tempat?status=terverifikasi')->assertOk()->assertDontSee($penjualan->no_nota);
        $this->get("/penjualan/{$penjualan->id_penjualan}")->assertOk()->assertSee('Ditolak')->assertSee($alasan);
        $this->get('/beban?status=terverifikasi')->assertOk()->assertSee('Gas Verifikasi Uji')->assertSee('Terverifikasi');
        $this->get('/pembelian?status=menunggu')->assertOk()->assertSee($notaSup)->assertSee('Menunggu');
    }
}
