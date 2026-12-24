<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Beban;
use App\Models\DetailPenjualan;
use App\Models\JurnalBeban;
use App\Models\JurnalPembelian;
use App\Models\JurnalPenjualan;
use App\Models\Laporan;
use App\Models\PemakaianBahan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Pengujian Tahap 2: stok & jurnal diproses saat disetujui, idempoten, validasi stok, dan data lama. */
class Tahap2VerifikasiTest extends TestCase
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

    public function test_simpan_transaksi_tidak_mengubah_stok_harga_jurnal_dashboard_atau_laporan(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);

        $ayamSebelum = (float) BahanBaku::findOrFail(1)->stok;
        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $bawangStokSebelum = (float) $bawang->stok;
        $bawangHargaSebelum = (float) $bawang->harga_rata_rata;

        $jmlJurnalJual = JurnalPenjualan::count();
        $jmlJurnalBeli = JurnalPembelian::count();
        $jmlJurnalBeban = JurnalBeban::count();
        $jmlPemakaian = PemakaianBahan::count();
        $lrSebelum = Laporan::labaRugi();

        $this->actingAs($this->kasir());
        $dashKasirSebelum = $this->get('/dashboard')->assertOk();
        $totalJualKasirSebelum = $dashKasirSebelum->viewData('totalPenjualan');
        $totalBeliKasirSebelum = $dashKasirSebelum->viewData('totalPembelian');
        $totalBebanKasirSebelum = $dashKasirSebelum->viewData('totalBeban');

        $this->actingAs($this->owner());
        $dashOwnerSebelum = $this->get('/owner/dashboard')->assertOk();
        $pendapatanOwnerSebelum = $dashOwnerSebelum->viewData('ringkasan')['pendapatanBersih'];
        $beliOwnerSebelum = $dashOwnerSebelum->viewData('totalBeli');

        $this->actingAs($this->kasir());
        $this->post('/penjualan', [
            'tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai',
            'items' => [['id_menu' => 2, 'qty' => 2]],
        ])->assertSessionHas('pesan_sukses');
        $penjualan = Penjualan::latest('id_penjualan')->firstOrFail();

        $notaBeli = 'INV-T2-WAIT-' . uniqid();
        $this->post('/pembelian', [
            'id_supplier' => 1, 'no_nota' => $notaBeli, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 5, 'harga_beli' => 50000]],
        ])->assertSessionHas('pesan_sukses');
        $pembelian = Pembelian::where('no_nota', $notaBeli)->firstOrFail();

        $this->post('/beban', [
            'tanggal_beban' => today()->toDateString(), 'kode_akun' => '6103',
            'nama_beban' => 'Beban Menunggu T2', 'total' => 125000,
        ])->assertSessionHas('pesan_sukses');
        $beban = Beban::where('nama_beban', 'Beban Menunggu T2')->latest('id_beban')->firstOrFail();

        $this->assertSame('menunggu', $penjualan->status);
        $this->assertSame('menunggu', $pembelian->status);
        $this->assertSame('menunggu', $beban->status);

        $this->assertEquals($ayamSebelum, (float) BahanBaku::findOrFail(1)->stok);
        $this->assertEquals($bawangStokSebelum, (float) $bawang->fresh()->stok);
        $this->assertEquals($bawangHargaSebelum, (float) $bawang->fresh()->harga_rata_rata);

        $this->assertSame($jmlJurnalJual, JurnalPenjualan::count());
        $this->assertSame($jmlJurnalBeli, JurnalPembelian::count());
        $this->assertSame($jmlJurnalBeban, JurnalBeban::count());
        $this->assertSame($jmlPemakaian, PemakaianBahan::count());
        $this->assertEquals($lrSebelum, Laporan::labaRugi());

        $dashKasirSesudah = $this->get('/dashboard')->assertOk();
        $this->assertEquals($totalJualKasirSebelum, $dashKasirSesudah->viewData('totalPenjualan'));
        $this->assertEquals($totalBeliKasirSebelum, $dashKasirSesudah->viewData('totalPembelian'));
        $this->assertEquals($totalBebanKasirSebelum, $dashKasirSesudah->viewData('totalBeban'));

        $this->actingAs($this->owner());
        $dashOwnerSesudah = $this->get('/owner/dashboard')->assertOk();
        $this->assertEquals($pendapatanOwnerSebelum, $dashOwnerSesudah->viewData('ringkasan')['pendapatanBersih']);
        $this->assertEquals($beliOwnerSebelum, $dashOwnerSesudah->viewData('totalBeli'));
    }

    public function test_setujui_mengubah_stok_tepat_satu_kali_dan_jurnal_seimbang_dan_idempoten(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);
        $ayamAwal = (float) BahanBaku::findOrFail(1)->stok;
        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $bawangAwal = (float) $bawang->stok;

        $this->actingAs($this->kasir());
        $this->post('/penjualan', [
            'tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai',
            'items' => [['id_menu' => 2, 'qty' => 2]],
        ])->assertSessionHas('pesan_sukses');
        $penjualan = Penjualan::latest('id_penjualan')->firstOrFail();

        $notaBeli = 'INV-T2-OK-' . uniqid();
        $this->post('/pembelian', [
            'id_supplier' => 1, 'no_nota' => $notaBeli, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 4, 'harga_beli' => 60000]],
        ])->assertSessionHas('pesan_sukses');
        $pembelian = Pembelian::where('no_nota', $notaBeli)->firstOrFail();

        $this->post('/beban', [
            'tanggal_beban' => today()->toDateString(), 'kode_akun' => '6104',
            'nama_beban' => 'Gas Disetujui T2', 'total' => 90000,
        ])->assertSessionHas('pesan_sukses');
        $beban = Beban::where('nama_beban', 'Gas Disetujui T2')->latest('id_beban')->firstOrFail();

        $this->actingAs($this->owner());

        // Setujui Penjualan (2x untuk uji idempoten)
        $this->post("/owner/verifikasi/penjualan/{$penjualan->id_penjualan}/setujui")->assertSessionHas('pesan_sukses');
        $penjualan->refresh();
        $this->assertSame('terverifikasi', $penjualan->status);
        $this->assertSame($this->owner()->id_user, $penjualan->diverifikasi_oleh);
        $this->assertNotNull($penjualan->diverifikasi_pada);

        $ayamSetelahApprove = (float) BahanBaku::findOrFail(1)->stok;
        $this->assertEqualsWithDelta($ayamAwal - 0.4, $ayamSetelahApprove, 0.001);
        $jurnalJualCount = JurnalPenjualan::where('id_penjualan', $penjualan->id_penjualan)->count();
        $pemakaianCount = PemakaianBahan::where('id_penjualan', $penjualan->id_penjualan)->count();
        $this->assertGreaterThan(0, $jurnalJualCount);
        $this->assertGreaterThan(0, $pemakaianCount);
        $this->assertEqualsWithDelta(
            (float) JurnalPenjualan::where('id_penjualan', $penjualan->id_penjualan)->sum('debit'),
            (float) JurnalPenjualan::where('id_penjualan', $penjualan->id_penjualan)->sum('kredit'),
            0.01
        );

        $this->post("/owner/verifikasi/penjualan/{$penjualan->id_penjualan}/setujui");
        $this->assertEqualsWithDelta($ayamSetelahApprove, (float) BahanBaku::findOrFail(1)->stok, 0.001);
        $this->assertSame($jurnalJualCount, JurnalPenjualan::where('id_penjualan', $penjualan->id_penjualan)->count());
        $this->assertSame($pemakaianCount, PemakaianBahan::where('id_penjualan', $penjualan->id_penjualan)->count());

        // Setujui Pembelian (2x untuk uji idempoten)
        $this->post("/owner/verifikasi/pembelian/{$pembelian->id_pembelian}/setujui")->assertSessionHas('pesan_sukses');
        $pembelian->refresh();
        $this->assertSame('terverifikasi', $pembelian->status);
        $bawangSetelahApprove = (float) $bawang->fresh()->stok;
        $this->assertEqualsWithDelta($bawangAwal + 4, $bawangSetelahApprove, 0.001);
        $jurnalBeliCount = JurnalPembelian::where('id_pembelian', $pembelian->id_pembelian)->count();
        $this->assertSame(2, $jurnalBeliCount);
        $this->assertEquals(240000.0, (float) JurnalPembelian::where('id_pembelian', $pembelian->id_pembelian)->sum('debit'));
        $this->assertEquals(240000.0, (float) JurnalPembelian::where('id_pembelian', $pembelian->id_pembelian)->sum('kredit'));

        $this->post("/owner/verifikasi/pembelian/{$pembelian->id_pembelian}/setujui");
        $this->assertEqualsWithDelta($bawangSetelahApprove, (float) $bawang->fresh()->stok, 0.001);
        $this->assertSame($jurnalBeliCount, JurnalPembelian::where('id_pembelian', $pembelian->id_pembelian)->count());

        // Setujui Beban (2x untuk uji idempoten)
        $this->post("/owner/verifikasi/beban/{$beban->id_beban}/setujui")->assertSessionHas('pesan_sukses');
        $beban->refresh();
        $this->assertSame('terverifikasi', $beban->status);
        $jurnalBebanCount = JurnalBeban::where('id_beban', $beban->id_beban)->count();
        $this->assertSame(2, $jurnalBebanCount);
        $this->assertEquals(90000.0, (float) JurnalBeban::where('id_beban', $beban->id_beban)->sum('debit'));
        $this->assertEquals(90000.0, (float) JurnalBeban::where('id_beban', $beban->id_beban)->sum('kredit'));
        $this->assertSame('6104', $beban->jurnalDebit?->kode_akun);

        $this->post("/owner/verifikasi/beban/{$beban->id_beban}/setujui");
        $this->assertSame($jurnalBebanCount, JurnalBeban::where('id_beban', $beban->id_beban)->count());
    }

    public function test_setujui_penjualan_gagal_bila_salah_satu_bahan_kurang_dan_stok_tidak_berubah(): void
    {
        // Menu 4 (Es Teh Manis Rembo) butuh Teh Celup Jumbo (id 8: 1/porsi) dan Gula Pasir (id 7: 0.03/porsi).
        $teh = BahanBaku::findOrFail(8);
        $gula = BahanBaku::findOrFail(7);
        $teh->update(['stok' => 10]);
        $gula->update(['stok' => 0.01]);

        $this->actingAs($this->kasir());
        $this->post('/penjualan', [
            'tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai',
            'items' => [['id_menu' => 4, 'qty' => 2]],
        ])->assertSessionHas('pesan_sukses');
        $penjualan = Penjualan::latest('id_penjualan')->firstOrFail();

        $this->actingAs($this->owner());
        $resp = $this->post("/owner/verifikasi/penjualan/{$penjualan->id_penjualan}/setujui");
        $resp->assertSessionHas('pesan_error');
        $this->assertStringContainsString($gula->nama_bahan_baku, (string) session('pesan_error'));

        $this->assertSame('menunggu', $penjualan->fresh()->status);
        $this->assertEqualsWithDelta(10.0, (float) $teh->fresh()->stok, 0.001);
        $this->assertEqualsWithDelta(0.01, (float) $gula->fresh()->stok, 0.001);
        $this->assertSame(0, PemakaianBahan::where('id_penjualan', $penjualan->id_penjualan)->count());
        $this->assertSame(0, JurnalPenjualan::where('id_penjualan', $penjualan->id_penjualan)->count());
    }

    public function test_tolak_wajib_alasan_dan_tidak_mengubah_stok_atau_jurnal(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);
        $ayamAwal = (float) BahanBaku::findOrFail(1)->stok;
        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $bawangAwal = (float) $bawang->stok;

        $this->actingAs($this->kasir());
        $this->post('/penjualan', [
            'tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai',
            'items' => [['id_menu' => 2, 'qty' => 1]],
        ])->assertSessionHas('pesan_sukses');
        $penjualan = Penjualan::latest('id_penjualan')->firstOrFail();

        $notaBeli = 'INV-T2-TOLAK-' . uniqid();
        $this->post('/pembelian', [
            'id_supplier' => 1, 'no_nota' => $notaBeli, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 3, 'harga_beli' => 30000]],
        ])->assertSessionHas('pesan_sukses');
        $pembelian = Pembelian::where('no_nota', $notaBeli)->firstOrFail();

        $this->post('/beban', [
            'tanggal_beban' => today()->toDateString(), 'kode_akun' => '6103',
            'nama_beban' => 'Listrik Ditolak T2', 'total' => 50000,
        ])->assertSessionHas('pesan_sukses');
        $beban = Beban::where('nama_beban', 'Listrik Ditolak T2')->latest('id_beban')->firstOrFail();

        $jmlJurnalJual = JurnalPenjualan::count();
        $jmlJurnalBeli = JurnalPembelian::count();
        $jmlJurnalBeban = JurnalBeban::count();
        $jmlPemakaian = PemakaianBahan::count();

        $this->actingAs($this->owner());
        $this->post("/owner/verifikasi/penjualan/{$penjualan->id_penjualan}/tolak", ['alasan_ditolak' => ''])
            ->assertSessionHasErrors('alasan_ditolak');
        $this->assertSame('menunggu', $penjualan->fresh()->status);

        $this->post("/owner/verifikasi/penjualan/{$penjualan->id_penjualan}/tolak", ['alasan_ditolak' => 'Nominal salah'])
            ->assertSessionHas('pesan_sukses');
        $this->post("/owner/verifikasi/pembelian/{$pembelian->id_pembelian}/tolak", ['alasan_ditolak' => 'Nota buram'])
            ->assertSessionHas('pesan_sukses');
        $this->post("/owner/verifikasi/beban/{$beban->id_beban}/tolak", ['alasan_ditolak' => 'Salah akun'])
            ->assertSessionHas('pesan_sukses');

        $this->assertSame('ditolak', $penjualan->fresh()->status);
        $this->assertSame('Nominal salah', $penjualan->fresh()->alasan_ditolak);
        $this->assertSame('ditolak', $pembelian->fresh()->status);
        $this->assertSame('ditolak', $beban->fresh()->status);

        $this->assertEquals($ayamAwal, (float) BahanBaku::findOrFail(1)->stok);
        $this->assertEquals($bawangAwal, (float) $bawang->fresh()->stok);
        $this->assertSame($jmlJurnalJual, JurnalPenjualan::count());
        $this->assertSame($jmlJurnalBeli, JurnalPembelian::count());
        $this->assertSame($jmlJurnalBeban, JurnalBeban::count());
        $this->assertSame($jmlPemakaian, PemakaianBahan::count());
    }

    public function test_nota_lama_sudah_berjurnal_tidak_diposting_dua_kali_dan_stok_kembali_saat_ditolak(): void
    {
        $ayam = BahanBaku::findOrFail(1);
        $ayam->update(['stok' => 100]);

        // Simulasi nota lama berstatus menunggu yang sudah terlanjur punya pemakaian & jurnal
        $notaSetujui = Penjualan::create([
            'no_nota' => 'PJ-OLD-OK-' . substr(uniqid(), -4),
            'id_user' => $this->kasir()->id_user,
            'id_channel' => 1,
            'tanggal_penjualan' => now(),
            'metode_pembayaran' => 'Tunai',
            'total_penjualan' => 20000,
            'status' => 'menunggu',
        ]);
        DetailPenjualan::create([
            'id_penjualan' => $notaSetujui->id_penjualan,
            'id_menu' => 2,
            'qty' => 1,
            'harga_satuan' => 20000,
            'subtotal' => 20000,
        ]);
        PemakaianBahan::create([
            'id_penjualan' => $notaSetujui->id_penjualan,
            'id_bahan_baku' => $ayam->id_bahan_baku,
            'jumlah_pakai' => 0.2,
            'harga_pokok' => 45000,
            'subtotal' => 9000,
        ]);
        JurnalPenjualan::create(['id_penjualan' => $notaSetujui->id_penjualan, 'kode_akun' => '1101', 'debit' => 20000, 'kredit' => 0]);
        JurnalPenjualan::create(['id_penjualan' => $notaSetujui->id_penjualan, 'kode_akun' => '4101', 'debit' => 0, 'kredit' => 20000]);

        $this->actingAs($this->owner());
        $this->post("/owner/verifikasi/penjualan/{$notaSetujui->id_penjualan}/setujui")->assertSessionHas('pesan_sukses');

        $this->assertSame('terverifikasi', $notaSetujui->fresh()->status);
        $this->assertEqualsWithDelta(100.0, (float) $ayam->fresh()->stok, 0.001);
        $this->assertSame(1, PemakaianBahan::where('id_penjualan', $notaSetujui->id_penjualan)->count());
        $this->assertSame(2, JurnalPenjualan::where('id_penjualan', $notaSetujui->id_penjualan)->count());

        // Simulasi nota lama berstatus menunggu yang sudah berjurnal lalu ditolak -> stok kembali, jurnal & pemakaian terhapus, detail tetap ada
        $notaTolak = Penjualan::create([
            'no_nota' => 'PJ-OLD-NO-' . substr(uniqid(), -4),
            'id_user' => $this->kasir()->id_user,
            'id_channel' => 1,
            'tanggal_penjualan' => now(),
            'metode_pembayaran' => 'Tunai',
            'total_penjualan' => 20000,
            'status' => 'menunggu',
        ]);
        DetailPenjualan::create([
            'id_penjualan' => $notaTolak->id_penjualan,
            'id_menu' => 2,
            'qty' => 1,
            'harga_satuan' => 20000,
            'subtotal' => 20000,
        ]);
        PemakaianBahan::create([
            'id_penjualan' => $notaTolak->id_penjualan,
            'id_bahan_baku' => $ayam->id_bahan_baku,
            'jumlah_pakai' => 0.5,
            'harga_pokok' => 45000,
            'subtotal' => 22500,
        ]);
        JurnalPenjualan::create(['id_penjualan' => $notaTolak->id_penjualan, 'kode_akun' => '1101', 'debit' => 20000, 'kredit' => 0]);
        JurnalPenjualan::create(['id_penjualan' => $notaTolak->id_penjualan, 'kode_akun' => '4101', 'debit' => 0, 'kredit' => 20000]);

        $this->post("/owner/verifikasi/penjualan/{$notaTolak->id_penjualan}/tolak", ['alasan_ditolak' => 'Nota lama ganda'])
            ->assertSessionHas('pesan_sukses');

        $this->assertSame('ditolak', $notaTolak->fresh()->status);
        $this->assertEqualsWithDelta(100.5, (float) $ayam->fresh()->stok, 0.001);
        $this->assertSame(0, PemakaianBahan::where('id_penjualan', $notaTolak->id_penjualan)->count());
        $this->assertSame(0, JurnalPenjualan::where('id_penjualan', $notaTolak->id_penjualan)->count());
        $this->assertSame(1, DetailPenjualan::where('id_penjualan', $notaTolak->id_penjualan)->count());
    }
}
