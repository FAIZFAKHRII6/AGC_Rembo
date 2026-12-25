<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Coa;
use App\Models\DetailPenjualan;
use App\Models\JurnalPenjualan;
use App\Models\Menu;
use App\Models\PemakaianBahan;
use App\Models\Penjualan;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Pengujian Tahap 4: rincian HPP di jurnal umum, akun lawan buku besar penjualan, dan saldo awal COA. */
class Tahap4AkuntansiTest extends TestCase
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

    public function test_rincian_hpp_jurnal_sama_dengan_debit_5101(): void
    {
        $bahan = BahanBaku::create([
            'nama_bahan_baku' => 'Ayam HPP T4 ' . uniqid(),
            'satuan' => 'kg',
            'stok' => 10,
            'stok_minimum' => 1,
            'harga_rata_rata' => 35000,
        ]);

        $menu = Menu::create([
            'nama_menu' => 'Menu HPP T4 ' . uniqid(),
            'harga_jual' => 25000,
            'status' => 'Tersedia',
        ]);

        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan_baku' => $bahan->id_bahan_baku,
            'jumlah_pakai' => 0.25,
            'jumlah_input' => 250,
        ]);

        $nota = Penjualan::create([
            'no_nota' => 'PJ-HPP-' . substr(uniqid(), -5),
            'id_user' => $this->kasir()->id_user,
            'id_channel' => 1,
            'tanggal_penjualan' => now(),
            'metode_pembayaran' => 'Tunai',
            'komisi' => 0,
            'diskon' => 0,
            'total_penjualan' => 50000,
            'status' => 'menunggu',
        ]);

        DetailPenjualan::create([
            'id_penjualan' => $nota->id_penjualan,
            'id_menu' => $menu->id_menu,
            'qty' => 2,
            'harga_satuan' => 25000,
            'subtotal' => 50000,
        ]);

        $this->actingAs($this->owner())
            ->post("/owner/verifikasi/penjualan/{$nota->id_penjualan}/setujui")
            ->assertSessionHas('pesan_sukses');

        $totalPemakaian = (float) PemakaianBahan::where('id_penjualan', $nota->id_penjualan)->sum('subtotal');
        $debit5101 = (float) JurnalPenjualan::where('id_penjualan', $nota->id_penjualan)
            ->where('kode_akun', Coa::HPP)
            ->value('debit');

        $this->assertGreaterThan(0, $debit5101);
        $this->assertEqualsWithDelta($debit5101, $totalPemakaian, 0.01);

        $tgl = today()->toDateString();
        $res = $this->get('/owner/laporan/jurnal?dari=' . $tgl . '&sampai=' . $tgl . '&cari=' . urlencode($nota->no_nota));
        $res->assertOk()->assertDontSee('Lihat rincian HPP');

        $this->get("/owner/verifikasi/penjualan/{$nota->id_penjualan}")
            ->assertOk()
            ->assertSee('Pemakaian Bahan Baku (HPP)')
            ->assertSee($bahan->nama_bahan_baku)
            ->assertSee('0,500');
    }

    public function test_buku_besar_akun_lawan_penjualan_sesuai_aturan(): void
    {
        $tgl = '2026-12-25';
        $kasirId = $this->kasir()->id_user;

        $notaTunai = Penjualan::create([
            'no_nota' => 'PJ-BB1-' . substr(uniqid(), -4),
            'id_user' => $kasirId,
            'id_channel' => 1,
            'tanggal_penjualan' => $tgl . ' 10:00:00',
            'metode_pembayaran' => 'Tunai',
            'komisi' => 0,
            'diskon' => 0,
            'total_penjualan' => 50000,
            'status' => 'terverifikasi',
        ]);
        JurnalPenjualan::create(['id_penjualan' => $notaTunai->id_penjualan, 'kode_akun' => Coa::KAS, 'debit' => 50000, 'kredit' => 0]);
        JurnalPenjualan::create(['id_penjualan' => $notaTunai->id_penjualan, 'kode_akun' => Coa::PENDAPATAN, 'debit' => 0, 'kredit' => 50000]);
        JurnalPenjualan::create(['id_penjualan' => $notaTunai->id_penjualan, 'kode_akun' => Coa::HPP, 'debit' => 15000, 'kredit' => 0]);
        JurnalPenjualan::create(['id_penjualan' => $notaTunai->id_penjualan, 'kode_akun' => Coa::PERSEDIAAN, 'debit' => 0, 'kredit' => 15000]);

        $notaQris = Penjualan::create([
            'no_nota' => 'PJ-BB2-' . substr(uniqid(), -4),
            'id_user' => $kasirId,
            'id_channel' => 1,
            'tanggal_penjualan' => $tgl . ' 11:00:00',
            'metode_pembayaran' => 'QRIS',
            'komisi' => 0,
            'diskon' => 0,
            'total_penjualan' => 30000,
            'status' => 'terverifikasi',
        ]);
        JurnalPenjualan::create(['id_penjualan' => $notaQris->id_penjualan, 'kode_akun' => Coa::BANK_QRIS, 'debit' => 30000, 'kredit' => 0]);
        JurnalPenjualan::create(['id_penjualan' => $notaQris->id_penjualan, 'kode_akun' => Coa::PENDAPATAN, 'debit' => 0, 'kredit' => 30000]);

        $notaPlatform = Penjualan::create([
            'no_nota' => 'PJ-BB3-' . substr(uniqid(), -4),
            'id_user' => $kasirId,
            'id_channel' => 1,
            'tanggal_penjualan' => $tgl . ' 12:00:00',
            'metode_pembayaran' => 'Saldo Platform',
            'komisi' => 5000,
            'diskon' => 0,
            'total_penjualan' => 25000,
            'status' => 'terverifikasi',
        ]);
        JurnalPenjualan::create(['id_penjualan' => $notaPlatform->id_penjualan, 'kode_akun' => Coa::SALDO_PLATFORM, 'debit' => 20000, 'kredit' => 0]);
        JurnalPenjualan::create(['id_penjualan' => $notaPlatform->id_penjualan, 'kode_akun' => Coa::KOMISI_PLATFORM, 'debit' => 5000, 'kredit' => 0]);
        JurnalPenjualan::create(['id_penjualan' => $notaPlatform->id_penjualan, 'kode_akun' => Coa::PENDAPATAN, 'debit' => 0, 'kredit' => 25000]);

        $nama1301 = Coa::where('kode_akun', Coa::PERSEDIAAN)->value('nama_akun');
        $nama4101 = Coa::where('kode_akun', Coa::PENDAPATAN)->value('nama_akun');

        $this->actingAs($this->owner());

        $res5101 = $this->get('/owner/laporan/buku-besar?akun=' . Coa::HPP . "&dari={$tgl}&sampai={$tgl}")->assertOk();
        $this->assertSame($nama1301, $res5101->viewData('buku')->first()->baris->firstWhere('no_ref', $notaTunai->no_nota)->lawan_akun);
        $res5101->assertSee($nama1301);

        $res1101 = $this->get('/owner/laporan/buku-besar?akun=' . Coa::KAS . "&dari={$tgl}&sampai={$tgl}")->assertOk();
        $this->assertSame($nama4101, $res1101->viewData('buku')->first()->baris->firstWhere('no_ref', $notaTunai->no_nota)->lawan_akun);

        $res1102 = $this->get('/owner/laporan/buku-besar?akun=' . Coa::BANK_QRIS . "&dari={$tgl}&sampai={$tgl}")->assertOk();
        $this->assertSame($nama4101, $res1102->viewData('buku')->first()->baris->firstWhere('no_ref', $notaQris->no_nota)->lawan_akun);

        $res1103 = $this->get('/owner/laporan/buku-besar?akun=' . Coa::SALDO_PLATFORM . "&dari={$tgl}&sampai={$tgl}")->assertOk();
        $this->assertSame($nama4101, $res1103->viewData('buku')->first()->baris->firstWhere('no_ref', $notaPlatform->no_nota)->lawan_akun);

        $res6101 = $this->get('/owner/laporan/buku-besar?akun=' . Coa::KOMISI_PLATFORM . "&dari={$tgl}&sampai={$tgl}")->assertOk();
        $this->assertSame($nama4101, $res6101->viewData('buku')->first()->baris->firstWhere('no_ref', $notaPlatform->no_nota)->lawan_akun);
    }

    public function test_saldo_awal_coa_mempengaruhi_saldo_buku_besar(): void
    {
        $this->actingAs($this->owner());

        $this->post('/owner/coa', [
            'kode_akun' => '1999',
            'nama_akun' => 'Kas Cadangan Test T4',
            'kategori' => 'Aset',
            'saldo_awal' => 100000,
        ])->assertRedirect(route('coa.index'));

        $this->put('/owner/coa/1999', [
            'nama_akun' => 'Kas Cadangan Test T4 Updated',
            'saldo_awal' => 500000,
        ])->assertRedirect(route('coa.index'));

        $this->assertEqualsWithDelta(500000.0, (float) Coa::findOrFail('1999')->saldo_awal, 0.01);

        // Akun Pendapatan dan Beban tidak menyimpan saldo awal (tetap 0)
        $this->put('/owner/coa/' . Coa::PENDAPATAN, [
            'nama_akun' => Coa::findOrFail(Coa::PENDAPATAN)->nama_akun,
            'saldo_awal' => 999999,
        ])->assertRedirect(route('coa.index'));
        $this->assertEqualsWithDelta(0.0, (float) Coa::findOrFail(Coa::PENDAPATAN)->saldo_awal, 0.01);

        $this->put('/owner/coa/' . Coa::HPP, [
            'nama_akun' => Coa::findOrFail(Coa::HPP)->nama_akun,
            'saldo_awal' => 888888,
        ])->assertRedirect(route('coa.index'));
        $this->assertEqualsWithDelta(0.0, (float) Coa::findOrFail(Coa::HPP)->saldo_awal, 0.01);

        $tgl = today()->toDateString();
        $res = $this->get("/owner/laporan/buku-besar?akun=1999&dari={$tgl}&sampai={$tgl}")->assertOk();
        $entri = $res->viewData('buku')->first();

        $this->assertEqualsWithDelta(500000.0, (float) $entri->saldoAwal, 0.01);
        $this->assertEqualsWithDelta(500000.0, (float) $entri->saldoAkhir, 0.01);
        $res->assertSee('500.000');
    }
}
