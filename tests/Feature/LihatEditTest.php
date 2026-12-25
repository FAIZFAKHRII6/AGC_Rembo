<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Beban;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Aksi Lihat pada transaksi (tanpa Edit) serta Lihat & Edit pada data master. */
class LihatEditTest extends TestCase
{
    use DatabaseTransactions;

    private function kasir(): User
    {
        return User::where('role', 'kasir')->firstOrFail();
    }

    public function test_url_edit_dan_update_transaksi_menghasilkan_404(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);
        $this->actingAs($this->kasir());

        $this->post('/penjualan', [
            'tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai',
            'items' => [['id_menu' => 2, 'qty' => 1]],
        ])->assertSessionHas('pesan_sukses');
        $penjualan = Penjualan::latest('id_penjualan')->firstOrFail();

        $notaSup = 'UJI-404-' . uniqid();
        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $this->post('/pembelian', [
            'id_supplier' => 1, 'no_nota' => $notaSup, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 1, 'harga_beli' => 20000]],
        ])->assertSessionHas('pesan_sukses');
        $pembelian = Pembelian::where('no_nota', $notaSup)->firstOrFail();

        $this->post('/beban', [
            'tanggal_beban' => today()->toDateString(), 'kode_akun' => '6103',
            'nama_beban' => 'Listrik 404', 'total' => 50000,
        ])->assertSessionHas('pesan_sukses');
        $beban = Beban::where('nama_beban', 'Listrik 404')->latest('id_beban')->firstOrFail();

        $this->get("/penjualan/{$penjualan->id_penjualan}")->assertOk()->assertDontSee('>Edit<', false);
        $this->get("/pembelian/{$pembelian->id_pembelian}")->assertOk()->assertDontSee('>Edit<', false);
        $this->get("/beban/{$beban->id_beban}")->assertOk()->assertDontSee('>Edit<', false);

        $this->get("/penjualan/{$penjualan->id_penjualan}/ubah")->assertNotFound();
        $this->get("/penjualan/{$penjualan->id_penjualan}/edit")->assertNotFound();
        $this->put("/penjualan/{$penjualan->id_penjualan}", [])->assertStatus(405);

        $this->get("/pembelian/{$pembelian->id_pembelian}/edit")->assertNotFound();
        $this->get("/pembelian/{$pembelian->id_pembelian}/ubah")->assertNotFound();
        $this->put("/pembelian/{$pembelian->id_pembelian}", [])->assertStatus(405);

        $this->get("/beban/{$beban->id_beban}/edit")->assertNotFound();
        $this->get("/beban/{$beban->id_beban}/ubah")->assertNotFound();
        $this->put("/beban/{$beban->id_beban}", [])->assertStatus(405);
    }

    public function test_aksi_lihat_tampil_di_transaksi_dan_lihat_serta_edit_di_master(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);
        $this->actingAs($this->kasir());
        $this->post('/penjualan', ['tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai', 'items' => [['id_menu' => 2, 'qty' => 1]]]);
        $this->post('/penjualan', ['tipe_channel' => 'online', 'id_channel' => 2, 'metode_pembayaran' => 'Saldo Platform', 'no_pesanan_channel' => 'GF-LH-' . uniqid(), 'items' => [['id_menu' => 1, 'qty' => 1, 'harga_satuan' => 25000]]]);
        $this->post('/beban', ['tanggal_beban' => today()->toDateString(), 'kode_akun' => '6103', 'nama_beban' => 'Beban lihat', 'total' => 1000]);

        foreach (['/penjualan/di-tempat', '/penjualan/online', '/pembelian', '/beban'] as $url) {
            $this->get($url)->assertOk()->assertSee('Lihat')->assertDontSee('>Edit<', false)->assertDontSee('>Ubah<', false);
        }

        foreach (['/master/menu', '/master/bahan', '/pelanggan', '/supplier', '/channel'] as $url) {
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
        $penjualan = Penjualan::latest('id_penjualan')->firstOrFail();
        $this->actingAs(User::where('role', 'owner')->firstOrFail())
            ->post("/owner/verifikasi/penjualan/{$penjualan->id_penjualan}/setujui")
            ->assertSessionHas('pesan_sukses');
        $this->actingAs($this->kasir());

        $r = $this->get('/dashboard')->assertOk()->assertSee('Total Penjualan')->assertSee('Pembelian Bahan Baku')->assertSee('Pengeluaran Beban');

        $dari = today()->startOfMonth()->startOfDay();
        $total = (float) Penjualan::where('status', 'terverifikasi')->whereBetween('tanggal_penjualan', [$dari, now()->endOfDay()])->sum('total_penjualan');
        $r->assertSee(rupiah($total));
        $this->assertSame(Penjualan::where('status', 'terverifikasi')->whereBetween('tanggal_penjualan', [$dari, now()->endOfDay()])->count(), $r->viewData('countTrx'));
        $this->assertEquals($total, $r->viewData('totalPenjualan'));
        $this->assertSame(min(5, Penjualan::count()), $r->viewData('transaksiTerakhir')->count());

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
        $this->post('/beban', ['tanggal_beban' => today()->toDateString(), 'kode_akun' => '6103', 'nama_beban' => 'Uang koma', 'total' => '12.500,75'])->assertSessionHasNoErrors();
        $this->assertEquals(12500.75, Beban::where('nama_beban', 'Uang koma')->firstOrFail()->total);
        $this->post('/beban', ['tanggal_beban' => today()->toDateString(), 'kode_akun' => '6103', 'nama_beban' => 'Uang titik', 'total' => '12500.75'])->assertSessionHasNoErrors();
        $this->assertEquals(12500.75, Beban::where('nama_beban', 'Uang titik')->firstOrFail()->total);

        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $this->post('/pembelian', ['id_supplier' => 1, 'no_nota' => 'UJI-KOMA-' . uniqid(), 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 2, 'harga_beli' => '40.000,5']]])->assertSessionHasNoErrors();
        $this->assertEquals(80001, Pembelian::latest('id_pembelian')->firstOrFail()->total_pembelian);

        $this->get('/beban/create')->assertSee('data-uang', false)->assertSee('js/uang.js', false);
        $this->get('/pembelian/create')->assertSee('data-uang', false);
        $this->get('/master/menu/tambah')->assertSee('data-uang', false);
        $this->get('/master/bahan/tambah')->assertSee('data-uang', false);
        $this->get('/penjualan/online/tambah')->assertSee('data-uang', false);
    }
}
