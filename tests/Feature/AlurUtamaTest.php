<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\JurnalPenjualan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Uji alur utama terhadap database rembokas_db.
 * DatabaseTransactions me-rollback semua perubahan setelah tiap test.
 */
class AlurUtamaTest extends TestCase
{
    use DatabaseTransactions;

    private function kasir(): User
    {
        return User::where('role', 'kasir')->firstOrFail();
    }

    private function owner(): User
    {
        return User::where('role', 'owner')->firstOrFail();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Selamat datang kembali');
    }

    public function test_login_dengan_username_dan_password(): void
    {
        $this->post('/login', ['identifier' => 'rina', 'password' => 'password123'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($this->kasir());
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $this->from('/login')->post('/login', ['identifier' => 'rina', 'password' => 'salah'])
            ->assertRedirect('/login')->assertSessionHas('pesan_error');
        $this->assertGuest();
    }

    public function test_semua_halaman_kasir_tampil(): void
    {
        $this->actingAs($this->kasir());
        foreach (['/dashboard', '/penjualan/di-tempat', '/penjualan/di-tempat/tambah', '/penjualan/online', '/penjualan/online/tambah', '/pembelian',
                  '/pembelian/create', '/beban', '/beban/create', '/pelanggan', '/supplier', '/master/menu', '/master/menu/tambah', '/master/menu/1/ubah',
                  '/master/bahan', '/master/bahan/tambah', '/master/bahan/1/ubah'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_semua_halaman_owner_tampil(): void
    {
        $this->actingAs($this->owner());
        foreach (['/owner/dashboard', '/owner/coa', '/owner/laporan/jurnal',
                  '/owner/laporan/buku-besar', '/owner/laporan/laba-rugi'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_kasir_tidak_bisa_buka_laporan_owner(): void
    {
        $this->actingAs($this->kasir())->get('/owner/laporan/laba-rugi')->assertRedirect(route('home'));
    }

    public function test_penjualan_di_tempat_memotong_stok_dan_jurnal_seimbang(): void
    {
        $ayam = BahanBaku::where('nama_bahan_baku', 'Daging Ayam Fillet')->first();
        $ayam->update(['stok' => 50]);

        $this->actingAs($this->kasir())->post('/penjualan', [
            'tipe_channel' => 'di_tempat',
            'id_channel' => 1,
            'metode_pembayaran' => 'Tunai',
            'diskon' => 2000, // sudah tidak ada fitur diskon: nilai ini harus diabaikan
            'items' => [['id_menu' => 2, 'qty' => 2]], // Ayam Geprek Rembo 2 x 20.000
        ])->assertRedirect(route('penjualan.di-tempat'))->assertSessionHas('pesan_sukses');

        $p = Penjualan::latest('id_penjualan')->first();
        $this->actingAs(User::where('role', 'owner')->firstOrFail())->post("/owner/verifikasi/penjualan/{$p->id_penjualan}/setujui")->assertSessionHas('pesan_sukses');
        $this->assertEquals(40000, $p->total_penjualan);
        $this->assertEquals(0, $p->diskon);
        $this->assertEqualsWithDelta(49.6, $ayam->fresh()->stok, 0.0001);

        $jurnal = JurnalPenjualan::where('id_penjualan', $p->id_penjualan);
        $this->assertEqualsWithDelta((float) $jurnal->sum('debit'), (float) $jurnal->sum('kredit'), 0.001);
        $this->assertSame(0, (clone $jurnal)->where('kode_akun', '4102')->count()); // tidak ada jurnal potongan
        $this->assertEquals(40000, (clone $jurnal)->where('kode_akun', '4101')->sum('kredit'));
    }

    public function test_diskon_tidak_tampil_di_form_dan_laporan(): void
    {
        $this->actingAs($this->kasir())->get('/penjualan/di-tempat/tambah')->assertOk()
            ->assertDontSee('Diskon')->assertDontSee('name="diskon"', false)->assertSee('Total Pembayaran');
        $this->actingAs(User::where('role', 'owner')->firstOrFail())->get('/owner/laporan/penjualan')->assertOk()
            ->assertDontSee('Total Diskon')->assertDontSee('berdiskon')->assertSee('Total Penjualan');
    }

    public function test_penjualan_ditolak_jika_stok_kurang(): void
    {
        BahanBaku::where('nama_bahan_baku', 'Daging Ayam Fillet')->update(['stok' => 0.1]);
        $jumlahAwal = Penjualan::count();

        $this->actingAs($this->kasir())->from('/penjualan/di-tempat/tambah')->post('/penjualan', [
            'tipe_channel' => 'di_tempat', 'id_channel' => 1, 'metode_pembayaran' => 'Tunai',
            'items' => [['id_menu' => 2, 'qty' => 1]],
        ])->assertRedirect(route('penjualan.di-tempat'))->assertSessionHas('pesan_sukses');

        $this->assertSame($jumlahAwal + 1, Penjualan::count());
        $p = Penjualan::latest('id_penjualan')->firstOrFail();
        $this->assertSame('menunggu', $p->status);

        $this->actingAs($this->owner())
            ->post("/owner/verifikasi/penjualan/{$p->id_penjualan}/setujui")
            ->assertSessionHas('pesan_error');

        $this->assertSame('menunggu', $p->fresh()->status);
        $this->assertSame(0, JurnalPenjualan::where('id_penjualan', $p->id_penjualan)->count());
    }

    public function test_penjualan_online_mencatat_komisi(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);

        $this->actingAs($this->kasir())->post('/penjualan', [
            'tipe_channel' => 'online', 'id_channel' => 2, 'metode_pembayaran' => 'Saldo Platform',
            'no_pesanan_channel' => 'GF-UJI-' . uniqid(),
            'items' => [['id_menu' => 1, 'qty' => 2, 'harga_satuan' => 25000]],
        ])->assertSessionHas('pesan_sukses');

        $p = Penjualan::latest('id_penjualan')->first();
        $this->assertEquals(50000, $p->total_penjualan);
        $this->assertEquals(10000, $p->komisi); // 20% GoFood
    }

    public function test_pembelian_menambah_stok(): void
    {
        $bawang = BahanBaku::where('nama_bahan_baku', 'Bawang Putih')->first();
        $stokAwal = $bawang->stok;

        $this->actingAs($this->kasir())->post('/pembelian', [
            'id_supplier' => 1, 'no_nota' => 'UJI-' . uniqid(), 'tanggal_pembelian' => today()->toDateString(),
            'items' => [['id_bahan_baku' => $bawang->id_bahan_baku, 'qty' => 2, 'harga_beli' => 40000]],
        ])->assertRedirect(route('pembelian.index'));

        $beli = Pembelian::latest('id_pembelian')->firstOrFail();
        $this->actingAs(User::where('role', 'owner')->firstOrFail())->post("/owner/verifikasi/pembelian/{$beli->id_pembelian}/setujui")->assertSessionHas('pesan_sukses');

        $this->assertEqualsWithDelta($stokAwal + 2, $bawang->fresh()->stok, 0.0001);
    }

    public function test_crud_supplier(): void
    {
        $this->actingAs($this->kasir());
        $nama = 'Supplier Uji ' . uniqid();

        $this->post('/supplier', ['nama_supplier' => $nama, 'no_hp' => '0811'])->assertSessionHas('pesan_sukses');
        $id = \App\Models\Supplier::where('nama_supplier', $nama)->value('id_supplier');

        $this->put("/supplier/{$id}", ['nama_supplier' => $nama, 'no_hp' => '0822'])->assertSessionHas('pesan_sukses');
        $this->assertDatabaseHas('supplier', ['id_supplier' => $id, 'no_hp' => '0822']);
    }

    public function test_pemindai_ocr_hanya_di_penjualan_online(): void
    {
        $this->actingAs($this->kasir());

        $this->get('/penjualan/online/tambah')->assertOk()
            ->assertSee('Pindai Struk Pesanan Online (OCR)')
            ->assertSee('js/ocr-struk-online.js')
            ->assertSee('name="ocr_teks"', false);

        // Penjualan Di Tempat = input manual, tanpa pemindai nota
        $this->get('/penjualan/di-tempat/tambah')->assertOk()
            ->assertSee('Daftar Menu Pesanan')
            ->assertDontSee('ocr-struk-online.js')->assertDontSee('tesseract')
            ->assertDontSee('Unggah Foto Nota')->assertDontSee('ocr_teks');

        $this->assertFileExists(public_path('js/ocr-struk-online.js'));
    }

    public function test_crud_channel_penjualan(): void
    {
        $this->actingAs($this->kasir());
        $nama = 'Channel Uji ' . uniqid();

        $this->get('/channel')->assertOk()->assertSee('GoFood')->assertSee('Lihat')->assertSee('Edit')->assertDontSee('Bawaan sistem');
        $this->post('/channel', ['nama_channel' => $nama, 'status' => 'Aktif', 'persen_komisi' => 15])
            ->assertSessionHas('pesan_sukses');
        $id = \App\Models\ChannelPenjualan::where('nama_channel', $nama)->value('id_channel');

        $this->put("/channel/{$id}", ['nama_channel' => $nama, 'status' => 'NonAktif', 'persen_komisi' => 12.5])
            ->assertSessionHas('pesan_sukses');
        $this->get('/penjualan/online/tambah')->assertDontSee($nama); // NonAktif tidak tampil di form online

        $this->post('/channel', ['nama_channel' => $nama, 'status' => 'Aktif', 'persen_komisi' => 5])
            ->assertSessionHasErrors('nama_channel'); // nama ganda

        // Di Tempat (id 1) dikunci
        $this->put('/channel/1', ['nama_channel' => 'Ganti', 'status' => 'Aktif', 'persen_komisi' => 0])->assertSessionHas('pesan_error');
        $this->assertDatabaseHas('channel_penjualan', ['id_channel' => 1, 'nama_channel' => 'Di Tempat']);
    }

    public function test_teks_ocr_tersimpan_di_penjualan_online(): void
    {
        BahanBaku::query()->update(['stok' => 1000]);

        $this->actingAs($this->kasir())->post('/penjualan', [
            'tipe_channel' => 'online', 'id_channel' => 3, 'metode_pembayaran' => 'Saldo Platform',
            'no_pesanan_channel' => 'A-UJI' . uniqid(), 'ocr_teks' => "Grab\n1 Ayam Geprek Rembo 25.000",
            'items' => [['id_menu' => 2, 'qty' => 1, 'harga_satuan' => 25000]],
        ])->assertSessionHas('pesan_sukses');

        $this->assertStringContainsString('Ayam Geprek', Penjualan::latest('id_penjualan')->value('ocr_teks'));
    }

    public function test_riwayat_penjualan_dihapus_dan_halaman_beban_serta_di_tempat_berpola_riwayat_plus_form(): void
    {
        $this->actingAs($this->kasir());

        // Halaman Riwayat Penjualan tidak ada lagi, di menu maupun di rute
        $this->get('/penjualan')->assertStatus(405); // /penjualan hanya menerima POST (simpan nota), tanpa halaman
        $this->get('/dashboard')->assertDontSee('Riwayat Penjualan')->assertSee('Penjualan di tempat')->assertSee('Total Penjualan');

        // Penjualan Di Tempat: riwayat (hanya di tempat) + tombol ke halaman form, seperti Pembelian Bahan
        $this->get('/penjualan/di-tempat')->assertOk()
            ->assertSee('Riwayat Penjualan Di Tempat')->assertSee('+ Catat Penjualan Baru')
            ->assertSee('PJ-2611-001')->assertDontSee('PJ-2611-002') // PJ-2611-002 = GoFood
            ->assertDontSee('Daftar Menu Pesanan');
        $this->get('/penjualan/di-tempat/tambah')->assertOk()->assertSee('Daftar Menu Pesanan')->assertSee('+ Tambah Penjualan');

        $this->get('/penjualan/online')->assertOk()->assertSee('Riwayat Penjualan Online')
            ->assertSee('+ Catat Penjualan Baru')->assertSee('PJ-2611-002')->assertDontSee('Komisi Platform')->assertDontSee('Daftar Menu Pesanan')->assertDontSee('PJ-2611-001');

        // Pengeluaran Beban: riwayat + tombol ke form
        $this->get('/beban')->assertOk()->assertSee('Riwayat Pengeluaran Beban')->assertSee('+ Catat Beban Baru')
            ->assertSee('Bayar Listrik')->assertSee('Rina Andini')->assertDontSee('Simpan Beban');
        $this->get('/beban/create')->assertOk()->assertSee('Simpan Beban')->assertSee('Keterangan Beban');

        $this->post('/beban', ['tanggal_beban' => today()->toDateString(), 'kode_akun' => '6104', 'nama_beban' => 'Gas uji', 'total' => 100000])
            ->assertRedirect(route('beban.index'))->assertSessionHas('pesan_sukses');
        $this->get('/beban')->assertSee('Gas uji')->assertSee('Rp 100.000');
    }

    public function test_crud_menu_dan_resep(): void
    {
        $this->actingAs($this->kasir());
        $nama = 'Menu Uji ' . uniqid();
        $resep = [['id_bahan_baku' => 1, 'jumlah_pakai' => 0.2], ['id_bahan_baku' => 1, 'jumlah_pakai' => 0.1]];

        $this->post('/master/menu', ['nama_menu' => $nama, 'kategori_menu' => 'Makanan', 'harga_jual' => 15000,
            'status' => 'Tersedia', 'resep' => $resep])->assertSessionHas('pesan_sukses');
        $menu = \App\Models\Menu::where('nama_menu', $nama)->firstOrFail();
        $this->assertEqualsWithDelta(0.3, $menu->resep()->sum('jumlah_pakai'), 0.0001); // baris ganda digabung

        $this->put("/master/menu/{$menu->id_menu}", ['nama_menu' => $nama, 'kategori_menu' => 'Makanan',
            'harga_jual' => 16000, 'status' => 'Habis', 'resep' => [['id_bahan_baku' => 2, 'jumlah_pakai' => 0.05]]])
            ->assertSessionHas('pesan_sukses');
        $this->get('/master/menu')->assertOk()->assertSee($nama);
        $this->assertSame(1, $menu->resep()->count()); // resep lama diganti, bukan ditambah
    }

    public function test_menu_ganti_status_satu_klik_dan_menu_habis_tidak_dijual(): void
    {
        $this->actingAs($this->kasir());
        $menu = \App\Models\Menu::where('nama_menu', 'Es Teh Manis Rembo')->firstOrFail();

        // Diperiksa lewat <option> agar pesan sukses (yang memuat nama menu) tidak ikut terhitung
        $opsi = '>Es Teh Manis Rembo</option>';
        $this->get('/penjualan/di-tempat/tambah')->assertSee($opsi, false);
        $this->post("/master/menu/{$menu->id_menu}/status")->assertSessionHas('pesan_sukses');
        $this->assertSame('Habis', $menu->fresh()->status);
        $this->get('/penjualan/di-tempat/tambah')->assertDontSee($opsi, false);
        $this->get('/penjualan/online/tambah')->assertDontSee($opsi, false);

        $this->post("/master/menu/{$menu->id_menu}/status");
        $this->assertSame('Tersedia', $menu->fresh()->status);
    }

    public function test_daftar_menu_dan_bahan_punya_pencarian_filter_dan_peringatan(): void
    {
        $this->actingAs($this->kasir());

        $this->get('/master/menu?cari=geprek&kategori=Makanan')->assertSee('Ayam Geprek Rembo')->assertDontSee('Es Teh Manis Rembo');
        $habis = \App\Models\Menu::where('status', 'Habis')->first();
        $r = $this->get('/master/menu?status=Habis')->assertOk();
        $habis ? $r->assertSee($habis->nama_menu)->assertDontSee('Ayam Geprek Rembo') : $r->assertSee('Tidak ada menu yang cocok');
        $this->get('/master/menu')->assertSee('Daging Ayam Fillet 0,2 kg'); // komposisi resep tampil di daftar

        $nama = 'Menu Tanpa Resep ' . uniqid();
        $this->post('/master/menu', ['nama_menu' => $nama, 'kategori_menu' => 'Makanan', 'harga_jual' => 9000, 'status' => 'Tersedia']);
        $this->get('/master/menu')->assertSee('Resep belum diisi')->assertSee('belum punya resep');

        // Filter kondisi memakai data saat ini: bahan kritis tampil, bahan aman tidak
        $kritis = BahanBaku::all()->first(fn ($b) => $b->isKritis());
        $aman = BahanBaku::all()->first(fn ($b) => ! $b->isMenipis());
        if ($kritis && $aman) {
            $this->get('/master/bahan?kondisi=kritis')->assertSee($kritis->nama_bahan_baku)->assertDontSee($aman->nama_bahan_baku);
        }
        $this->get('/master/bahan?cari=beras')->assertSee('Beras Premium')->assertDontSee('Cabai Rawit Merah');
        $this->get('/master/bahan')->assertSee('2 resep'); // dipakai di berapa resep
    }

    public function test_menu_dan_bahan_berpola_daftar_plus_halaman_form_seperti_pembelian(): void
    {
        $this->actingAs($this->kasir());

        // Daftar: hanya tabel + tombol ke halaman form (tanpa form di halaman yang sama)
        $this->get('/master/menu')->assertOk()->assertSee('+ Tambah Menu Baru')->assertSee('/master/menu/tambah', false)
            ->assertSee('/master/menu/1/ubah', false)->assertDontSee('Komposisi Resep (Per Porsi)')->assertDontSee('name="nama_menu"', false);
        $this->get('/master/bahan')->assertOk()->assertSee('+ Tambah Bahan Baku Baru')->assertSee('/master/bahan/tambah', false)
            ->assertSee('/master/bahan/1/ubah', false)->assertDontSee('name="nama_bahan_baku"', false);

        // Form tambah (kosong) dan ubah (terisi data tersimpan, termasuk resep)
        $this->get('/master/menu/tambah')->assertOk()->assertSee('Simpan Menu')->assertSee('Komposisi Resep (Per Porsi)');
        $this->get('/master/menu/2/ubah')->assertOk()->assertSee('value="Ayam Geprek Rembo"', false)->assertSee('Simpan Perubahan')
            ->assertSee('jumlah\u0022:0.2', false); // resep tersimpan dimuat ke baris form (JSON ter-escape oleh @js)
        $this->get('/master/bahan/tambah')->assertOk()->assertSee('Simpan Bahan Baku');
        $this->get('/master/bahan/1/ubah')->assertOk()->assertSee('value="Daging Ayam Fillet"', false)->assertSee('Simpan Perubahan');

        // Validasi gagal → kembali ke form dengan isian (termasuk baris resep) tetap terisi
        $this->from('/master/menu/tambah')->post('/master/menu', ['nama_menu' => 'Menu Gagal', 'kategori_menu' => 'Makanan', 'harga_jual' => 'abc',
            'status' => 'Tersedia', 'resep' => [['id_bahan_baku' => 1, 'jumlah_pakai' => 0.4]]])
            ->assertRedirect('/master/menu/tambah')->assertSessionHasErrors('harga_jual');
        $this->get('/master/menu/tambah')->assertSee('value="Menu Gagal"', false)->assertSee('jumlah\u0022:0.4', false);
        $this->assertDatabaseMissing('menu', ['nama_menu' => 'Menu Gagal']);

        // Setelah simpan kembali ke daftar
        $this->post('/master/bahan', ['nama_bahan_baku' => 'Bahan Pola ' . uniqid(), 'satuan' => 'kg', 'stok' => 1, 'stok_minimum' => 1, 'harga_rata_rata' => 5000])
            ->assertRedirect(route('master.bahan'));
    }

    public function test_tidak_ada_aksi_hapus_data_master(): void
    {
        $kasir = $this->kasir();
        $this->actingAs($kasir);
        $jumlah = [
            'resep' => \App\Models\Resep::count(), 'menu' => \App\Models\Menu::count(), 'bahan' => BahanBaku::count(),
            'supplier' => \App\Models\Supplier::count(), 'pelanggan' => \App\Models\Pelanggan::count(), 'channel' => \App\Models\ChannelPenjualan::count(),
        ];

        foreach (['/supplier/1', '/pelanggan/1', '/channel/2', '/master/menu/1', '/master/bahan/1'] as $url) {
            $this->delete($url)->assertStatus(405);
        }

        $this->assertSame($jumlah, [
            'resep' => \App\Models\Resep::count(), 'menu' => \App\Models\Menu::count(), 'bahan' => BahanBaku::count(),
            'supplier' => \App\Models\Supplier::count(), 'pelanggan' => \App\Models\Pelanggan::count(), 'channel' => \App\Models\ChannelPenjualan::count(),
        ]);

        // Tombol Hapus tidak tampil di halaman master mana pun
        foreach (['/supplier', '/pelanggan', '/channel', '/master/menu', '/master/menu/tambah', '/master/menu/1/ubah',
                  '/master/bahan', '/master/bahan/tambah', '/master/bahan/1/ubah'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Hapus')->assertDontSee('DELETE', false);
        }
    }

    public function test_crud_bahan_baku(): void
    {
        $this->actingAs($this->kasir());
        $nama = 'Bahan Uji ' . uniqid();
        $data = ['nama_bahan_baku' => $nama, 'satuan' => 'kg', 'stok' => 5, 'stok_minimum' => 1, 'harga_rata_rata' => 10000];

        $this->post('/master/bahan', $data)->assertSessionHas('pesan_sukses');
        $id = BahanBaku::where('nama_bahan_baku', $nama)->value('id_bahan_baku');

        $namaBaru = $nama . ' Edit';
        $this->put("/master/bahan/{$id}", [
            'nama_bahan_baku' => $namaBaru,
            'stok_minimum' => 3,
            'stok' => 7,
            'harga_rata_rata' => 99999,
            'satuan' => 'gram',
        ])->assertSessionHas('pesan_sukses');

        $this->get('/master/bahan')->assertOk()->assertSee($namaBaru);
        $bahan = BahanBaku::findOrFail($id);
        $this->assertSame($namaBaru, $bahan->nama_bahan_baku);
        $this->assertEquals(3, $bahan->stok_minimum);
        $this->assertEquals(5, $bahan->stok);
        $this->assertEquals(10000, $bahan->harga_rata_rata);
        $this->assertSame('kg', $bahan->satuan);
    }

    public function test_dashboard_owner_menampilkan_ringkasan_periode(): void
    {
        $this->actingAs($this->owner());
        $lr = \App\Models\Laporan::labaRugi(now()->startOfMonth(), now()->endOfMonth());

        $this->get('/owner/dashboard')->assertOk()
            ->assertSee('Penjualan Harian')->assertSee('Penjualan per Channel')
            ->assertSee('Menu Terlaris')->assertSee('Stok Kritis')->assertSee('Transaksi Dibatalkan')
            ->assertSee('GoFood')->assertSee(rupiah($lr['pendapatanBersih']));

        // Bulan tanpa data: tidak error, tampil keadaan kosong
        $this->get('/owner/dashboard?bulan=2020-01')->assertOk()
            ->assertSee('Belum ada penjualan pada periode ini.');
        $this->get('/owner/dashboard?bulan=ngawur')->assertOk(); // input salah → bulan berjalan
    }

    public function test_laba_rugi_per_periode_cocok_dengan_data_seed(): void
    {
        // Seed: 2 nota pada 15 Nov 2026 (bruto 35.000 + 86.000), HPP 19.237,5 + 30.000, komisi 17.200, beban 770.000
        $lr = \App\Models\Laporan::labaRugi(\Carbon\Carbon::parse('2026-11-15'), \Carbon\Carbon::parse('2026-11-15'));
        $this->assertEquals(121000, $lr['pendapatanBersih']);
        $this->assertEquals(49237.5, $lr['hpp']);
        $this->assertEquals(17200, $lr['bebanOperasional']);

        $kosong = \App\Models\Laporan::labaRugi(\Carbon\Carbon::parse('2020-01-01'), \Carbon\Carbon::parse('2020-01-31'));
        $this->assertEquals(0, $kosong['labaBersih']);
    }
}
