<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\Pembelian;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Pengujian Tahap 3: satuan pembelian, satuan resep, qty desimal, dan kunci stok/harga/satuan. */
class Tahap3KonversiStokTest extends TestCase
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

    public function test_pembelian_3_kg_beras_satuan_gram_menambah_stok_3000_dan_harga_30_per_gram(): void
    {
        $this->actingAs($this->kasir());
        $nama = 'Beras Gram T3 ' . uniqid();

        $this->post('/master/bahan', [
            'nama_bahan_baku' => $nama,
            'satuan' => 'gram',
            'stok' => 0,
            'stok_minimum' => 100,
            'harga_rata_rata' => 0,
        ])->assertSessionHas('pesan_sukses');

        $bahan = BahanBaku::where('nama_bahan_baku', $nama)->firstOrFail();
        $kg = $bahan->konversiSatuan()->where('nama_satuan', 'kg')->firstOrFail();
        $this->assertEqualsWithDelta(1000, (float) $kg->faktor, 0.0001);

        $noNota = 'INV-T3-BG-' . uniqid();
        $this->post('/pembelian', [
            'id_supplier' => 1,
            'no_nota' => $noNota,
            'tanggal_pembelian' => today()->toDateString(),
            'items' => [[
                'id_bahan_baku' => $bahan->id_bahan_baku,
                'konversi_satuan_id' => $kg->id,
                'qty' => 3,
                'harga_beli' => 30000,
            ]],
        ])->assertRedirect(route('pembelian.index'))->assertSessionHas('pesan_sukses');

        $pembelian = Pembelian::where('no_nota', $noNota)->firstOrFail();
        $this->assertEqualsWithDelta(90000, (float) $pembelian->total_pembelian, 0.01);
        $this->assertEqualsWithDelta(0, (float) $bahan->fresh()->stok, 0.0001);

        $this->actingAs($this->owner())
            ->post("/owner/verifikasi/pembelian/{$pembelian->id_pembelian}/setujui")
            ->assertSessionHas('pesan_sukses');

        $bahan->refresh();
        $this->assertEqualsWithDelta(3000, (float) $bahan->stok, 0.001);
        $this->assertEqualsWithDelta(30, (float) $bahan->harga_rata_rata, 0.001);
    }

    public function test_resep_200_gram_ayam_satuan_kg_menghitung_biaya_7000_dan_jumlah_pakai_0_2(): void
    {
        $this->actingAs($this->kasir());
        $namaBahan = 'Ayam Kg T3 ' . uniqid();

        $this->post('/master/bahan', [
            'nama_bahan_baku' => $namaBahan,
            'satuan' => 'kg',
            'stok' => 10,
            'stok_minimum' => 1,
            'harga_rata_rata' => 35000,
        ])->assertSessionHas('pesan_sukses');

        $ayam = BahanBaku::where('nama_bahan_baku', $namaBahan)->firstOrFail();
        $gram = $ayam->konversiSatuan()->where('nama_satuan', 'gram')->firstOrFail();
        $this->assertEqualsWithDelta(0.001, (float) $gram->faktor, 0.000001);

        $namaMenu = 'Menu Ayam T3 ' . uniqid();
        $this->post('/master/menu', [
            'nama_menu' => $namaMenu,
            'kategori_menu' => 'Makanan',
            'harga_jual' => 20000,
            'status' => 'Tersedia',
            'resep' => [[
                'id_bahan_baku' => $ayam->id_bahan_baku,
                'konversi_satuan_id' => $gram->id,
                'jumlah_pakai' => 200,
            ]],
        ])->assertSessionHas('pesan_sukses');

        $menu = Menu::where('nama_menu', $namaMenu)->firstOrFail();
        $resep = $menu->resep()->with('bahanBaku')->firstOrFail();
        $this->assertEqualsWithDelta(0.2, (float) $resep->jumlah_pakai, 0.0001);
        $this->assertEqualsWithDelta(200, (float) $resep->jumlah_input, 0.0001);
        $this->assertSame($gram->id, $resep->konversi_satuan_id);

        $biaya = $menu->resep()->with('bahanBaku')->get()->sum(
            fn ($r) => (float) $r->jumlah_pakai * (float) $r->bahanBaku->harga_rata_rata
        );
        $this->assertEqualsWithDelta(7000, $biaya, 0.01);
    }

    public function test_pembelian_desimal_1_5_kg_dapat_disimpan(): void
    {
        $this->actingAs($this->kasir());
        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->firstOrFail();
        $noNota = 'INV-T3-DEC-' . uniqid();

        $this->post('/pembelian', [
            'id_supplier' => 1,
            'no_nota' => $noNota,
            'tanggal_pembelian' => today()->toDateString(),
            'items' => [[
                'id_bahan_baku' => $bawang->id_bahan_baku,
                'qty' => 1.5,
                'harga_beli' => 40000,
            ]],
        ])->assertRedirect(route('pembelian.index'))->assertSessionHas('pesan_sukses');

        $pembelian = Pembelian::where('no_nota', $noNota)->firstOrFail();
        $this->assertEqualsWithDelta(60000, (float) $pembelian->total_pembelian, 0.01);
        $this->assertEqualsWithDelta(1.5, (float) $pembelian->detail()->firstOrFail()->qty, 0.001);
    }

    public function test_put_bahan_baku_mengabaikan_perubahan_stok_harga_dan_satuan(): void
    {
        $this->actingAs($this->kasir());
        $nama = 'Bahan Kunci T3 ' . uniqid();

        $this->post('/master/bahan', [
            'nama_bahan_baku' => $nama,
            'satuan' => 'kg',
            'stok' => 12.5,
            'stok_minimum' => 2,
            'harga_rata_rata' => 24000,
        ])->assertSessionHas('pesan_sukses');

        $bahan = BahanBaku::where('nama_bahan_baku', $nama)->firstOrFail();
        $namaBaru = $nama . ' Diubah';

        $this->put("/master/bahan/{$bahan->id_bahan_baku}", [
            'nama_bahan_baku' => $namaBaru,
            'stok_minimum' => 4,
            'stok' => 999,
            'harga_rata_rata' => 123456,
            'satuan' => 'gram',
        ])->assertSessionHas('pesan_sukses');

        $bahan->refresh();
        $this->assertSame($namaBaru, $bahan->nama_bahan_baku);
        $this->assertEqualsWithDelta(4, (float) $bahan->stok_minimum, 0.0001);
        $this->assertEqualsWithDelta(12.5, (float) $bahan->stok, 0.0001);
        $this->assertEqualsWithDelta(24000, (float) $bahan->harga_rata_rata, 0.01);
        $this->assertSame('kg', $bahan->satuan);
    }
}
