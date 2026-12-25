<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\ChannelPenjualan;
use App\Models\Menu;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Perbaikan dari hasil tes hosting 25 Desember 2026. */
class PerbaikanHasilTesTest extends TestCase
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

    private function bahanGram(): BahanBaku
    {
        $nama = 'Beras Tes ' . uniqid();
        $this->actingAs($this->kasir())->post('/master/bahan', [
            'nama_bahan_baku' => $nama, 'satuan' => 'gram', 'stok' => 5000,
            'stok_minimum' => 100, 'harga_rata_rata' => 30,
        ])->assertSessionHas('pesan_sukses');

        return BahanBaku::where('nama_bahan_baku', $nama)->firstOrFail();
    }

    private function pembelian3Kg(BahanBaku $bahan): Pembelian
    {
        $noNota = 'INV-HT-' . uniqid();
        $this->actingAs($this->kasir())->post('/pembelian', [
            'id_supplier' => 1, 'no_nota' => $noNota, 'tanggal_pembelian' => today()->toDateString(),
            'items' => [[
                'id_bahan_baku' => $bahan->id_bahan_baku,
                'konversi_satuan_id' => $bahan->konversiSatuan()->where('nama_satuan', 'kg')->firstOrFail()->id,
                'qty' => 3, 'harga_beli' => 30000,
            ]],
        ])->assertSessionHas('pesan_sukses');

        return Pembelian::where('no_nota', $noNota)->firstOrFail();
    }

    private function penjualan(BahanBaku $bahan, array $ubah = []): Penjualan
    {
        $menu = Menu::create(['nama_menu' => 'Menu Tes ' . uniqid(), 'harga_jual' => 20000, 'status' => 'Tersedia']);
        Resep::create(['id_menu' => $menu->id_menu, 'id_bahan_baku' => $bahan->id_bahan_baku, 'jumlah_pakai' => 100, 'jumlah_input' => 100]);

        $this->actingAs($this->kasir())->post('/penjualan', array_merge([
            'tipe_channel' => 'di_tempat',
            'id_channel' => ChannelPenjualan::where('nama_channel', 'Di Tempat')->value('id_channel'),
            'metode_pembayaran' => 'Tunai',
            'items' => [['id_menu' => $menu->id_menu, 'qty' => 1, 'harga_satuan' => 20000]],
        ], $ubah))->assertSessionHas('pesan_sukses');

        return Penjualan::latest('id_penjualan')->firstOrFail();
    }

    public function test_detail_verifikasi_tetap_terbuka_setelah_pembelian_dan_penjualan_disetujui(): void
    {
        $bahan = $this->bahanGram();
        $daftar = [
            "/owner/verifikasi/pembelian/{$this->pembelian3Kg($bahan)->id_pembelian}",
            "/owner/verifikasi/penjualan/{$this->penjualan($bahan)->id_penjualan}",
        ];

        $this->actingAs($this->owner());
        foreach ($daftar as $url) {
            $this->get($url)->assertOk();
            $this->from($url)->followingRedirects()->post($url . '/setujui')
                ->assertOk()->assertSee('Transaksi berhasil diverifikasi.')->assertSee('Persediaan Bahan Baku');
        }
    }

    public function test_satuan_pembelian_tampil_sesuai_yang_dipilih(): void
    {
        $bahan = $this->bahanGram();
        $pembelian = $this->pembelian3Kg($bahan);

        $this->actingAs($this->kasir())->get("/master/bahan/{$bahan->id_bahan_baku}")
            ->assertOk()->assertSee('3,000 kg')->assertDontSee('3,000 gram');
        $this->actingAs($this->owner())->get("/owner/verifikasi/pembelian/{$pembelian->id_pembelian}")
            ->assertOk()->assertSee('3,000 kg')->assertDontSee('3,000 gram');
    }

    public function test_akun_lawan_persediaan_dan_pendapatan_untuk_penjualan(): void
    {
        $bahan = $this->bahanGram();
        $tunai = $this->penjualan($bahan);
        $online = $this->penjualan($bahan, [
            'tipe_channel' => 'online',
            'id_channel' => ChannelPenjualan::where('nama_channel', 'GoFood')->value('id_channel'),
            'metode_pembayaran' => 'Saldo Platform',
            'no_pesanan_channel' => 'GF-' . uniqid(),
        ]);

        $this->actingAs($this->owner());
        foreach ([$tunai, $online] as $nota) {
            $this->post("/owner/verifikasi/penjualan/{$nota->id_penjualan}/setujui")->assertSessionHas('pesan_sukses');
        }

        $lawan = fn (string $akun, Penjualan $nota) => $this->get("/owner/laporan/buku-besar?akun={$akun}")->assertOk()
            ->viewData('buku')->first()->baris->firstWhere('no_ref', $nota->no_nota)->lawan_akun;

        $this->assertSame('Harga Pokok Penjualan', $lawan('1301', $tunai));
        $this->assertSame('Harga Pokok Penjualan', $lawan('1301', $online));
        $this->assertSame('Kas', $lawan('4101', $tunai));
        $this->assertEqualsCanonicalizing(
            ['Saldo Platform Online', 'Beban Komisi Platform'],
            explode(', ', $lawan('4101', $online))
        );
    }

    public function test_baris_pertama_form_transaksi_kosong(): void
    {
        $this->actingAs($this->kasir());

        $this->get('/pembelian/create')->assertOk()
            ->assertSee('-- Pilih Bahan --')->assertDontSee('bahanAwalId');
        $this->get('/penjualan/di-tempat/tambah')->assertOk()
            ->assertSee('[barisBaru()]', false)->assertDontSee('const awal = menus[0]', false);
        $this->get('/penjualan/online/tambah')->assertOk()
            ->assertSee('-- Pilih Menu --')->assertDontSee('menuAwal');
    }
}
