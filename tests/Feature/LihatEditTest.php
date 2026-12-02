<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Beban;
use App\Models\Coa;
use App\Models\JurnalBeban;
use App\Models\JurnalPembelian;
use App\Models\JurnalPenjualan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Aksi Lihat dan Edit pada transaksi dan data master. */
class LihatEditTest extends TestCase
{
    use DatabaseTransactions;

    private function kasir(): User
    {
        return User::where('role', 'kasir')->firstOrFail();
    }

    private function seimbang(string $modelJurnal, string $kolom, int $id): void
    {
        $q = $modelJurnal::where($kolom, $id);
        $this->assertGreaterThan(0, (clone $q)->count());
        $this->assertEqualsWithDelta((float) (clone $q)->sum('debit'), (float) (clone $q)->sum('kredit'), 0.001);
    }

    public function test_edit_penjualan_di_tempat_menghitung_ulang_stok_dan_jurnal(): void
    {
        $ayam = BahanBaku::where('nama_bahan_baku', 'Daging Ayam Fillet')->firstOrFail();
        $ayam->update(['stok' => 50]);
        $this->actingAs($this->kasir());

        $this->post('/penjualan', [
            'tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai',
            'items' => [['id_menu' => 2, 'qty' => 2]],
        ])->assertSessionHas('pesan_sukses');
        $p = Penjualan::latest('id_penjualan')->firstOrFail();
        $nota = $p->no_nota;
        $this->assertEqualsWithDelta(49.6, $ayam->fresh()->stok, 0.0001);

        $this->get("/penjualan/{$p->id_penjualan}")->assertOk()->assertSee($nota)->assertSee('Jurnal Otomatis')->assertSee('Pemakaian Bahan Baku');
        $this->get("/penjualan/{$p->id_penjualan}/ubah")->assertOk()->assertSee('Simpan Perubahan')->assertSee('name="_method"', false);

        // 2 → 5 porsi, ganti metode ke QRIS
        $this->put("/penjualan/{$p->id_penjualan}", [
            'id_channel' => 1, 'metode_pembayaran' => 'QRIS',
            'items' => [['id_menu' => 2, 'qty' => 5, 'harga_satuan' => 20000]],
        ])->assertRedirect(route('penjualan.show', $p))->assertSessionHas('pesan_sukses');

        $p->refresh();
        $this->assertSame($nota, $p->no_nota);
        $this->assertEquals(100000, $p->total_penjualan);
        $this->assertSame('QRIS', $p->metode_pembayaran);
        $this->assertSame(1, $p->detail()->count());
        $this->assertEqualsWithDelta(49.0, $ayam->fresh()->stok, 0.0001); // 50 - 5 x 0,2
        $this->seimbang(JurnalPenjualan::class, 'id_penjualan', $p->id_penjualan);
        $this->assertEquals(100000, JurnalPenjualan::where('id_penjualan', $p->id_penjualan)->where('kode_akun', '4101')->sum('kredit'));
        $this->assertSame(1, JurnalPenjualan::where('id_penjualan', $p->id_penjualan)->where('kode_akun', Coa::BANK_QRIS)->count());
    }

    public function test_edit_penjualan_gagal_bila_stok_tidak_cukup_dan_data_lama_utuh(): void
    {
        $ayam = BahanBaku::where('nama_bahan_baku', 'Daging Ayam Fillet')->firstOrFail();
        $ayam->update(['stok' => 1]);
        $this->actingAs($this->kasir());

        $this->post('/penjualan', ['tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai', 'items' => [['id_menu' => 2, 'qty' => 2]]]);
        $p = Penjualan::latest('id_penjualan')->firstOrFail();
        $stokSetelah = $ayam->fresh()->stok;

        $this->from("/penjualan/{$p->id_penjualan}/ubah")->put("/penjualan/{$p->id_penjualan}", [
            'id_channel' => 1, 'metode_pembayaran' => 'Tunai', 'items' => [['id_menu' => 2, 'qty' => 500, 'harga_satuan' => 20000]],
        ])->assertSessionHas('pesan_error');

        $this->assertEquals(40000, $p->fresh()->total_penjualan);
        $this->assertSame(1, $p->detail()->count());
        $this->assertEqualsWithDelta($stokSetelah, $ayam->fresh()->stok, 0.0001);
        $this->seimbang(JurnalPenjualan::class, 'id_penjualan', $p->id_penjualan);
    }

    public function test_edit_penjualan_online_menghitung_ulang_komisi_tanpa_bentrok_nomor_pesanan(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);
        $this->actingAs($this->kasir());
        $pesanan = 'GF-EDIT-' . uniqid();

        $this->post('/penjualan', [
            'tipe_channel' => 'online', 'id_channel' => 2, 'metode_pembayaran' => 'Saldo Platform', 'no_pesanan_channel' => $pesanan,
            'items' => [['id_menu' => 1, 'qty' => 2, 'harga_satuan' => 25000]],
        ]);
        $p = Penjualan::latest('id_penjualan')->firstOrFail();
        $this->assertEquals(10000, $p->komisi);

        $this->get("/penjualan/{$p->id_penjualan}")->assertOk()->assertSee($pesanan);
        $this->get("/penjualan/{$p->id_penjualan}/ubah")->assertOk()->assertSee($pesanan)->assertDontSee('Pindai Struk Pesanan Online');

        // Nomor pesanan sama (nota sendiri) tidak dianggap duplikat; qty 2 → 4
        $this->put("/penjualan/{$p->id_penjualan}", [
            'tipe_channel' => 'online', 'id_channel' => 2, 'metode_pembayaran' => 'Saldo Platform', 'no_pesanan_channel' => $pesanan,
            'items' => [['id_menu' => 1, 'qty' => 4, 'harga_satuan' => 25000]],
        ])->assertSessionHas('pesan_sukses');

        $p->refresh();
        $this->assertEquals(100000, $p->total_penjualan);
        $this->assertEquals(20000, $p->komisi);
        $this->seimbang(JurnalPenjualan::class, 'id_penjualan', $p->id_penjualan);
    }

    public function test_edit_pembelian_menarik_stok_lama_dan_menambah_stok_baru(): void
    {
        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $stokAwal = $bawang->stok;
        $this->actingAs($this->kasir());
        $notaSup = 'UJI-EDIT-' . uniqid();

        $this->post('/pembelian', [
            'id_supplier' => 1, 'no_nota' => $notaSup, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 2, 'harga_beli' => 40000]],
        ]);
        $b = Pembelian::where('no_nota', $notaSup)->firstOrFail();
        $this->assertEqualsWithDelta($stokAwal + 2, $bawang->fresh()->stok, 0.0001);

        $this->get("/pembelian/{$b->id_pembelian}")->assertOk()->assertSee($notaSup)->assertSee('Jurnal Otomatis');
        $this->get("/pembelian/{$b->id_pembelian}/edit")->assertOk()->assertSee($notaSup)->assertSee('Simpan Perubahan');

        $this->put("/pembelian/{$b->id_pembelian}", [
            'id_supplier' => 1, 'no_nota' => $notaSup, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 5, 'harga_beli' => 30000]],
        ])->assertRedirect(route('pembelian.show', $b))->assertSessionHas('pesan_sukses');

        $b->refresh();
        $this->assertEquals(150000, $b->total_pembelian);
        $this->assertSame(1, $b->detail()->count());
        $this->assertEqualsWithDelta($stokAwal + 5, $bawang->fresh()->stok, 0.0001);
        $this->seimbang(JurnalPembelian::class, 'id_pembelian', $b->id_pembelian);
        $this->assertEquals(150000, JurnalPembelian::where('id_pembelian', $b->id_pembelian)->where('kode_akun', Coa::PERSEDIAAN)->sum('debit'));
    }

    public function test_edit_pembelian_ditolak_bila_stok_sudah_terpakai(): void
    {
        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $bawang->update(['stok' => 0]);
        $this->actingAs($this->kasir());
        $notaSup = 'UJI-PAKAI-' . uniqid();

        $this->post('/pembelian', ['id_supplier' => 1, 'no_nota' => $notaSup, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 2, 'harga_beli' => 40000]]]);
        $b = Pembelian::where('no_nota', $notaSup)->firstOrFail();
        $bawang->refresh()->update(['stok' => 1]); // sebagian sudah terpakai

        $this->put("/pembelian/{$b->id_pembelian}", ['id_supplier' => 1, 'no_nota' => $notaSup, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 3, 'harga_beli' => 40000]]])->assertSessionHas('pesan_error');

        $this->assertEquals(80000, $b->fresh()->total_pembelian);
        $this->assertEqualsWithDelta(1.0, $bawang->fresh()->stok, 0.0001);
    }

    public function test_edit_beban_menghitung_ulang_jurnal(): void
    {
        $this->actingAs($this->kasir());
        $this->post('/beban', ['tanggal_beban' => today()->toDateString(), 'kode_akun' => '6103', 'nama_beban' => 'Listrik uji', 'total' => 100000]);
        $b = Beban::where('nama_beban', 'Listrik uji')->latest('id_beban')->firstOrFail();

        $this->get("/beban/{$b->id_beban}")->assertOk()->assertSee('Listrik uji')->assertSee('Jurnal Otomatis');
        $this->get("/beban/{$b->id_beban}/edit")->assertOk()->assertSee('Simpan Perubahan');

        $this->put("/beban/{$b->id_beban}", ['tanggal_beban' => today()->toDateString(), 'kode_akun' => '6104', 'nama_beban' => 'Gas uji', 'total' => 250000])
            ->assertRedirect(route('beban.show', $b))->assertSessionHas('pesan_sukses');

        $b->refresh();
        $this->assertSame('Gas uji', $b->nama_beban);
        $this->assertEquals(250000, $b->total);
        $this->assertSame(2, JurnalBeban::where('id_beban', $b->id_beban)->count());
        $this->assertEquals(250000, JurnalBeban::where('id_beban', $b->id_beban)->where('kode_akun', '6104')->sum('debit'));
        $this->assertSame(0, JurnalBeban::where('id_beban', $b->id_beban)->where('kode_akun', '6103')->count());
        $this->seimbang(JurnalBeban::class, 'id_beban', $b->id_beban);
    }

    public function test_aksi_lihat_dan_edit_tampil_di_daftar_dan_halaman_master(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);
        $this->actingAs($this->kasir());
        $this->post('/penjualan', ['tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai', 'items' => [['id_menu' => 2, 'qty' => 1]]]);
        $this->post('/penjualan', ['tipe_channel' => 'online', 'id_channel' => 2, 'metode_pembayaran' => 'Saldo Platform', 'no_pesanan_channel' => 'GF-LH-' . uniqid(), 'items' => [['id_menu' => 1, 'qty' => 1, 'harga_satuan' => 25000]]]);
        $this->post('/beban', ['tanggal_beban' => today()->toDateString(), 'kode_akun' => '6103', 'nama_beban' => 'Beban lihat', 'total' => 1000]);

        foreach (['/penjualan/di-tempat', '/penjualan/online', '/pembelian', '/beban', '/master/menu', '/master/bahan', '/pelanggan', '/supplier', '/channel'] as $url) {
            $this->get($url)->assertOk()->assertSee('Lihat')->assertSee('Edit')->assertDontSee('>Ubah<', false);
        }

        $menu = \App\Models\Menu::firstOrFail();
        $this->get("/master/menu/{$menu->id_menu}")->assertOk()->assertSee($menu->nama_menu)->assertSee('Resep (Bahan per Porsi)');
        $bahan = BahanBaku::firstOrFail();
        $this->get("/master/bahan/{$bahan->id_bahan_baku}")->assertOk()->assertSee($bahan->nama_bahan_baku)->assertSee('Dipakai di Menu');

        $pelanggan = \App\Models\Pelanggan::first();
        if ($pelanggan) {
            $this->get('/pelanggan?lihat=' . $pelanggan->id_pelanggan)->assertOk()->assertSee('Detail Pelanggan')->assertSee('Jumlah Transaksi');
        }
        $this->get('/supplier?lihat=1')->assertOk()->assertSee('Detail Supplier')->assertSee('Total Pembelian');
        $this->get('/channel?lihat=2')->assertOk()->assertSee('Detail Channel')->assertSee('Total Komisi');
        $this->get('/channel?lihat=1')->assertOk()->assertSee('Detail Channel');
    }

    public function test_halaman_transaksi_tidak_bisa_dibuka_tanpa_login_atau_oleh_owner(): void
    {
        $this->get('/penjualan/1')->assertRedirect('/login');
        $this->actingAs(User::where('role', 'owner')->firstOrFail())->get('/penjualan/1')->assertRedirect(route('home'));
    }

    public function test_dashboard_kasir_mengikuti_data_transaksi_tersimpan(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);
        $this->actingAs($this->kasir());
        $this->post('/penjualan', ['tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai', 'items' => [['id_menu' => 2, 'qty' => 3]]]);

        $r = $this->get('/dashboard')->assertOk()->assertSee('Total Penjualan')->assertSee('Pembelian Bahan Baku')->assertSee('Pengeluaran Beban');

        // Angka dashboard (bulan ini) = jumlah transaksi tersimpan pada periode yang sama
        $dari = today()->startOfMonth()->startOfDay();
        $total = (float) Penjualan::whereBetween('tanggal_penjualan', [$dari, now()->endOfDay()])->sum('total_penjualan');
        $r->assertSee(rupiah($total));
        $this->assertSame(Penjualan::whereBetween('tanggal_penjualan', [$dari, now()->endOfDay()])->count(), $r->viewData('countTrx'));
        $this->assertEquals($total, $r->viewData('totalPenjualan'));
        $this->assertEquals(Penjualan::count() > 0 ? 5 : 0, $r->viewData('transaksiTerakhir')->count() === 5 ? 5 : $r->viewData('transaksiTerakhir')->count());

        foreach (['hari-ini', 'minggu-ini', 'bulan-ini'] as $p) {
            $this->get("/dashboard?periode={$p}")->assertOk();
        }
        $this->get('/dashboard?periode=custom&dari=2026-11-01&sampai=2026-11-19')->assertOk()->assertSee('1 – 19 Nov 2026');
    }

    public function test_isian_uang_boleh_pakai_koma_atau_titik(): void
    {
        foreach (['1500,5' => 1500.5, '1500.5' => 1500.5, '1.500,50' => 1500.5, '1.500.000' => 1500000, '1.500.000,25' => 1500000.25, 'Rp 25000' => 25000, '40000' => 40000] as $masuk => $hasil) {
            $this->assertEquals($hasil, (float) \App\Http\Middleware\NormalisasiUang::angka((string) $masuk), "Masukan {$masuk}");
        }

        $this->actingAs($this->kasir());
        // Beban: total dengan koma desimal
        $this->post('/beban', ['tanggal_beban' => today()->toDateString(), 'kode_akun' => '6103', 'nama_beban' => 'Uang koma', 'total' => '12.500,75'])->assertSessionHasNoErrors();
        $this->assertEquals(12500.75, Beban::where('nama_beban', 'Uang koma')->firstOrFail()->total);
        $this->post('/beban', ['tanggal_beban' => today()->toDateString(), 'kode_akun' => '6103', 'nama_beban' => 'Uang titik', 'total' => '12500.75'])->assertSessionHasNoErrors();
        $this->assertEquals(12500.75, Beban::where('nama_beban', 'Uang titik')->firstOrFail()->total);

        // Pembelian (nested items.*.harga_beli) dan harga jual menu
        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $this->post('/pembelian', ['id_supplier' => 1, 'no_nota' => 'UJI-KOMA-' . uniqid(), 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 2, 'harga_beli' => '40.000,5']]])->assertSessionHasNoErrors();
        $this->assertEquals(80001, Pembelian::latest('id_pembelian')->firstOrFail()->total_pembelian);

        // Form memakai input teks desimal + skrip pemformat
        $this->get('/beban/create')->assertSee('data-uang', false)->assertSee('js/uang.js', false);
        $this->get('/pembelian/create')->assertSee('data-uang', false);
        $this->get('/master/menu/tambah')->assertSee('data-uang', false);
        $this->get('/master/bahan/tambah')->assertSee('data-uang', false);
        $this->get('/penjualan/online/tambah')->assertSee('data-uang', false);
    }
}
