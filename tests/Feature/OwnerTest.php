<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Coa;
use App\Models\Laporan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Halaman Owner sesuai desain Figma "3 · Owner". Berjalan di dalam transaksi database yang di-rollback. */
class OwnerTest extends TestCase
{
    use DatabaseTransactions;

    private const SEED = ['periode' => 'custom', 'dari' => '2026-11-15', 'sampai' => '2026-11-15'];

    private function owner(): User
    {
        return User::where('role', 'owner')->where('status', 'Aktif')->firstOrFail();
    }

    private function buatUser(string $role = 'kasir', array $lebih = []): User
    {
        return User::create($lebih + [
            'name' => 'Uji ' . uniqid(), 'username' => 'uji_' . uniqid(), 'email' => uniqid() . '@uji.test',
            'password' => Hash::make('rahasia123'), 'role' => $role,
        ]);
    }

    public function test_semua_halaman_owner_tampil(): void
    {
        $this->actingAs($this->owner());

        foreach ([
            '/owner/dashboard', '/owner/laporan/penjualan', '/owner/laporan/penjualan?tab=transaksi', '/owner/laporan/penjualan?tab=channel',
            '/owner/laporan/pembelian', '/owner/laporan/persediaan', '/owner/laporan/persediaan/1',
            '/owner/laporan/jurnal','/owner/laporan/buku-besar?akun=1301',
            '/owner/laporan/laba-rugi', '/owner/laporan/laba-rugi?tab=hpp',
            '/owner/coa', '/owner/coa/create', '/owner/coa/1101/edit', '/owner/pengguna', '/owner/pengguna?tambah=1',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_sidebar_owner_sesuai_desain(): void
    {
        $this->actingAs($this->owner())->get('/owner/dashboard')
            ->assertSeeInOrder(['Laporan Operasional', 'Laporan Penjualan', 'Laporan Pembelian', 'Persediaan Bahan Baku',
                'Akuntansi', 'Chart of Accounts', 'Jurnal Umum', 'Buku Besar', 'Laporan Keuangan', 'Laba Rugi', 'Pengaturan', 'Pengguna']);
    }

    public function test_kasir_tidak_bisa_membuka_halaman_owner(): void
    {
        $kasir = User::where('role', 'kasir')->firstOrFail();
        foreach (['/owner/laporan/penjualan', '/owner/laporan/pembelian', '/owner/coa', '/owner/pengguna'] as $url) {
            $this->actingAs($kasir)->get($url)->assertRedirect(route('home'));
        }
    }

    public function test_laporan_penjualan_menjumlahkan_data_seed(): void
    {
        $this->actingAs($this->owner());

        $this->get('/owner/laporan/penjualan?' . http_build_query(self::SEED))->assertOk()
            ->assertSee('Rp 121.000')          // 35.000 + 86.000
            ->assertSee('Rp 17.200')           // komisi GoFood
            ->assertSee('Ayam Crispy Sambal Korek');
        $this->get('/owner/laporan/penjualan?' . http_build_query(self::SEED + ['tab' => 'transaksi', 'metode' => 'Tunai']))
            ->assertSee('PJ-2611-001')->assertDontSee('PJ-2611-002');
        $this->get('/owner/laporan/penjualan?' . http_build_query(self::SEED + ['tab' => 'channel']))
            ->assertSee('GoFood')->assertSee('Di Tempat');
        $this->get('/owner/laporan/penjualan?periode=custom&dari=2020-01-01&sampai=2020-01-31')
            ->assertSee('Belum ada penjualan pada periode ini.');
    }

    public function test_filter_periode_berbentuk_dropdown_dan_periodenya_benar(): void
    {
        $this->actingAs($this->owner());

        $r = $this->get('/owner/laporan/penjualan')->assertOk()
            ->assertSee('<select id="periode" name="periode"', false)
            ->assertSeeInOrder(['>Hari ini</option>', '>Minggu ini</option>', '>Bulan ini</option>', '>Custom</option>'], false);
        $this->assertStringNotContainsString("pilih('hari-ini'", $r->getContent()); // tombol lama sudah tidak ada

        foreach (['hari-ini' => [today(), today()], 'minggu-ini' => [today()->startOfWeek(), today()], 'bulan-ini' => [today()->startOfMonth(), today()]] as $kode => [$dari, $sampai]) {
            $p = $this->get("/owner/laporan/penjualan?periode={$kode}")->assertOk()->viewData('periode');
            $this->assertSame($kode, $p->kode);
            $this->assertTrue($p->dari->isSameDay($dari) && $p->sampai->isSameDay($sampai), "Rentang {$kode} salah");
            $this->get("/owner/laporan/penjualan?periode={$kode}")->assertSee("<option value=\"{$kode}\" selected>", false);
        }

        $c = $this->get('/owner/laporan/penjualan?periode=custom&dari=2026-11-05&sampai=2026-11-12')->assertOk()
            ->assertSee('<option value="custom" selected>', false)->assertSee('value="2026-11-05"', false)->assertSee('value="2026-11-12"', false)
            ->viewData('periode');
        $this->assertSame('5 – 12 Nov 2026', $c->label());

        // Tanggal custom terbalik / rusak → kembali ke Bulan ini
        $this->assertSame('bulan-ini', $this->get('/owner/laporan/penjualan?periode=custom&dari=2026-11-12&sampai=2026-11-05')->viewData('periode')->kode);

        // Dropdown yang sama dipakai semua laporan Owner
        foreach (['pembelian', 'jurnal', 'buku-besar', 'laba-rugi'] as $laporan) {
            $this->get("/owner/laporan/{$laporan}")->assertOk()->assertSee('<select id="periode" name="periode"', false);
        }
    }

    public function test_laporan_pembelian_dan_pratinjau_nota(): void
    {
        $this->actingAs($this->owner())
            ->get('/owner/laporan/pembelian?periode=custom&dari=2026-11-10&sampai=2026-11-10&buka=1')
            ->assertOk()->assertSee('INV-BU-20261110-01')->assertSee('Rp 1.200.000')->assertSee('Foto nota asli')
            ->assertSee('Daging Ayam Fillet')->assertSee('Cabai Rawit Merah') // rincian bahan nota itu
            ->assertDontSee('Tepung Bumbu Crispy');                            // bukan bahan di nota itu
    }

    public function test_persediaan_dan_kartu_stok_konsisten_dengan_stok_saat_ini(): void
    {
        $this->actingAs($this->owner());
        $this->get('/owner/laporan/persediaan')->assertOk()->assertSee('Nilai Persediaan')->assertSee('Stok Kritis')->assertSee('Cabai Rawit Merah');

        foreach (BahanBaku::all() as $b) {
            $r = $this->get("/owner/laporan/persediaan/{$b->id_bahan_baku}?periode=custom&dari=2020-01-01&sampai=" . today()->toDateString())->assertOk();
            $baris = $r->viewData('baris');
            $akhir = $baris->isEmpty() ? $r->viewData('saldoAwal') : $baris->last()->saldo;
            $this->assertEqualsWithDelta($b->stok, $akhir, 0.001, "Saldo akhir kartu stok {$b->nama_bahan_baku}");
        }
    }

    public function test_jurnal_umum_debit_di_atas_kredit_dan_seimbang(): void
    {
        $baris = Laporan::jurnalUmum();
        $this->assertNotEmpty($baris);

        foreach ($baris->groupBy(fn ($r) => $r->sumber . $r->no_ref) as $ref => $grup) {
            $lihatKredit = false;
            foreach ($grup as $r) {
                if ($r->kredit > 0) {
                    $lihatKredit = true;
                } else {
                    $this->assertFalse($lihatKredit, "Baris debit muncul setelah kredit pada {$ref}");
                }
            }
            $this->assertEqualsWithDelta($grup->sum('debit'), $grup->sum('kredit'), 0.001, "Jurnal {$ref} tidak seimbang");
        }

        $this->actingAs($this->owner())->get('/owner/laporan/jurnal?' . http_build_query(self::SEED))
            ->assertSee('Penjualan GoFood')->assertSee('Balance')->assertDontSee('PJ-2611-002'); // nomor invoice tidak ditampilkan
        // Saringan ?cari= (dari tautan laporan lain) tetap menyaring berdasarkan nomor bukti
        $this->get('/owner/laporan/jurnal?' . http_build_query(self::SEED + ['cari' => 'PJ-2611-001']))
            ->assertSee('Penjualan tunai di tempat')->assertDontSee('Penjualan GoFood');
    }

    public function test_format_jurnal_umum_standar_empat_kolom_kronologis(): void
    {
        $this->actingAs($this->owner());
        $r = $this->get('/owner/laporan/jurnal?periode=custom&dari=2026-11-10&sampai=2026-11-19')->assertOk()
            ->assertSee('AGC REMBO')->assertSee('Periode 10 – 19 Nov 2026')
            ->assertSeeInOrder(['>Tanggal<', '>Keterangan<', '>Debit (Rp)<', '>Kredit (Rp)<'], false)
            ->assertDontSee('>Kode<', false)->assertDontSee('>No. Bukti<', false)
            ->assertDontSee('Semua Sumber')->assertDontSee('name="sumber"', false); // filter sumber sudah dihapus

        // Kronologis: pembelian 10 Nov → penjualan 15 Nov → beban 18 & 19 Nov
        $r->assertSeeInOrder(['10 November', '(Pembelian bahan', '15 November', '(Penjualan tunai di tempat)', '(Penjualan GoFood)',
            '18 November', '(Bayar Listrik', '19 November', '(Beli Tabung']);

        // Nomor invoice/bukti tidak tampil di tabel jurnal
        foreach (['INV-BU-20261110-01', 'PJ-2611-001', 'PJ-2611-002', 'BBN-1', 'BBN-2'] as $nomor) {
            $r->assertDontSee($nomor);
        }

        // Tanggal digabung per transaksi (rowspan = baris akun + 1 baris uraian) dan uraian tampil di bawahnya
        $r->assertSee('rowspan="3"', false)->assertSee('(Pembelian bahan – Toko Berkah Unggas)')->assertSee('(Penjualan GoFood)');

        // Di dalam satu transaksi: akun debit lebih dulu dari kredit (Persediaan sebelum Kas)
        $r->assertSeeInOrder(['Persediaan Bahan Baku', 'Kas', '(Pembelian bahan']);
    }

    public function test_buku_besar_saldo_berjalan_sama_dengan_saldo_akun(): void
    {
        $r = $this->actingAs($this->owner())->get('/owner/laporan/buku-besar?akun=1101&periode=custom&dari=2020-01-01&sampai=' . today()->toDateString())->assertOk();

        $m = Laporan::mutasiPerAkun()->get('1101');
        $kas = Coa::findOrFail('1101');
        $b = $r->viewData('buku');
        $this->assertCount(1, $b); // akun dipilih → hanya satu bagian
        $this->assertEqualsWithDelta($kas->hitungSaldo((float) $m->d, (float) $m->k), $b->first()->saldoAkhir, 0.001);
        $this->assertEquals($kas->saldo_awal, $b->first()->saldoAwal);
    }

    public function test_header_laporan_seragam_dan_judul_buku_besar_satu_sel(): void
    {
        $this->actingAs($this->owner());

        // Header Laba Rugi memakai warna oranye solid yang sama dengan header tabel Jurnal Umum
        foreach (['jurnal', 'laba-rugi'] as $laporan) {
            $this->get("/owner/laporan/{$laporan}")->assertOk()->assertSee('bg-primary-600 text-white', false);
        }

        // Buku Besar & Jurnal Umum: judul tiga baris berada dalam SATU sel digabung (colspan), bukan tiga baris bergaris
        foreach (['buku-besar' => ['5', 'Buku Besar'], 'jurnal' => ['4', 'Jurnal Umum']] as $laporan => [$kolom, $judul]) {
            $html = $this->get("/owner/laporan/{$laporan}")->assertOk()->getContent();
            $thead = substr($html, strpos($html, '<thead>'), strpos($html, '</thead>') - strpos($html, '<thead>'));
            $this->assertSame(1, substr_count($thead, "colspan=\"{$kolom}\""), "{$laporan}: judul harus satu sel digabung");
            $this->assertSame(1, preg_match('/<th colspan="' . $kolom . '".*?AGC REMBO.*?' . $judul . '.*?Periode.*?<\/th>/s', $thead), "{$laporan}: judul tiga baris dalam satu sel");
            if ($laporan === 'buku-besar') {
                $this->assertSame(1, substr_count($thead, '<tr'));
            }
        }
    }

    public function test_format_buku_besar_per_akun_semua_akun_dalam_satu_halaman(): void
    {
        $this->actingAs($this->owner());
        $r = $this->get('/owner/laporan/buku-besar?periode=custom&dari=2026-11-01&sampai=2026-11-19')->assertOk()
            ->assertSee('AGC REMBO')->assertSee('Buku Besar')->assertSee('Periode 1 – 19 Nov 2026')
            ->assertSee('Akun 1101')->assertSee('Akun 4101')->assertSee('Akun 5101')->assertSee('Akun 6103')
            ->assertSeeInOrder(['>Tanggal<', '>Keterangan<', '>Debit<', '>Kredit<', '>Saldo<'], false)
            ->assertSee('Saldo awal')->assertSee('01/11/2026')->assertSee('15/11/2026')
            ->assertSee('Penjualan tunai di tempat')->assertSee('Penjualan GoFood');

        // Akun berurutan menurut kode
        $r->assertSeeInOrder(['Akun 1101', 'Akun 1103', 'Akun 1301', 'Akun 4101', 'Akun 5101', 'Akun 6101', 'Akun 6103', 'Akun 6104']);

        // Setiap bagian: saldo akhir = saldo awal + mutasi menurut saldo normal, dan sama dengan saldo COA
        $buku = $r->viewData('buku');
        $neraca = Laporan::mutasiPerAkun(null, Carbon::parse('2026-11-19'));
        foreach ($buku as $b) {
            $s = $neraca->get($b->akun->kode_akun);
            $this->assertEqualsWithDelta($b->akun->hitungSaldo((float) ($s->d ?? 0), (float) ($s->k ?? 0)), $b->saldoAkhir, 0.001, "Saldo akhir {$b->akun->kode_akun}");
            $selisih = $b->akun->saldo_normal === 'Debit' ? $b->totalDebit - $b->totalKredit : $b->totalKredit - $b->totalDebit;
            $this->assertEqualsWithDelta($b->saldoAwal + $selisih, $b->saldoAkhir, 0.001);
        }

        // Akun tanpa saldo awal & mutasi disembunyikan di tampilan semua akun, tapi bisa dipilih manual
        $this->assertGreaterThan(0, $r->viewData('disembunyikan'));
        $tersembunyi = Coa::whereNotIn('kode_akun', $buku->pluck('akun.kode_akun'))->firstOrFail();
        $this->get('/owner/laporan/buku-besar?akun=' . $tersembunyi->kode_akun . '&periode=custom&dari=2026-11-01&sampai=2026-11-19')
            ->assertSee('Akun ' . $tersembunyi->kode_akun)->assertSee($tersembunyi->nama_akun);
    }

    public function test_halaman_neraca_sudah_dihapus_dan_jurnal_tetap_seimbang(): void
    {
        $this->actingAs($this->owner())->get('/owner/laporan/neraca')->assertNotFound();
        $this->get('/owner/dashboard')->assertDontSee('Neraca');

        // Integritas akuntansi: total debit = total kredit seluruh jurnal pada banyak tanggal
        foreach (['2026-11-01', '2026-11-10', '2026-11-15', '2026-11-19', today()->toDateString()] as $tgl) {
            $m = Laporan::mutasiPerAkun(null, Carbon::parse($tgl));
            $this->assertEqualsWithDelta((float) $m->sum('d'), (float) $m->sum('k'), 0.01, "Jurnal per {$tgl} tidak seimbang");
        }
    }

    public function test_laba_rugi_rinci_dan_analisis_hpp(): void
    {
        $lr = Laporan::labaRugiRinci(Carbon::parse('2026-11-15'), Carbon::parse('2026-11-15'));
        $this->assertEquals(121000, $lr['pendapatanBersih']);
        $this->assertEquals(71762.5, $lr['labaKotor']);
        $this->assertEquals('6101', $lr['beban'][0]['kode']);
        $this->assertEquals(54562.5, $lr['labaBersih']);

        $this->actingAs($this->owner())->get('/owner/laporan/laba-rugi?' . http_build_query(self::SEED))
            ->assertSeeInOrder(['AGC REMBO', 'Laporan Laba Rugi', 'Periode 15 Nov 2026', 'Pendapatan', 'Pendapatan Penjualan', 'Total Pendapatan',
                'Beban', 'Harga Pokok Penjualan', 'Beban Komisi Platform', 'Total Beban', 'Laba Bersih'])
            ->assertSee('Rp 121.000')     // pendapatan (35.000 + 86.000)
            ->assertSee('Rp 66.438')      // total beban = HPP 49.237,50 + komisi 17.200
            ->assertSee('Rp 54.563')      // laba bersih 54.562,50
            ->assertDontSee('Pajak')->assertDontSee('LABA BERSIH')->assertSee('Beban Operasional Terbesar');

        // Total Beban di dokumen = HPP + beban operasional
        $lr2 = Laporan::labaRugiRinci(Carbon::parse('2026-11-15'), Carbon::parse('2026-11-15'));
        $this->assertEqualsWithDelta(66437.5, $lr2['hpp'] + $lr2['bebanOperasional'], 0.001);
        $this->assertEqualsWithDelta($lr2['pendapatanBersih'] - ($lr2['hpp'] + $lr2['bebanOperasional']), $lr2['labaBersih'], 0.001);

        // Periode rugi: label berubah menjadi Rugi Bersih
        $this->get('/owner/laporan/laba-rugi?periode=custom&dari=2026-11-18&sampai=2026-11-19')->assertSee('Rugi Bersih')->assertDontSee('Laba Bersih');
        $this->get('/owner/laporan/laba-rugi?tab=hpp&' . http_build_query(self::SEED))
            ->assertSee('HPP / Porsi')->assertSee('Ayam Geprek Rembo');
    }

    public function test_crud_chart_of_accounts(): void
    {
        $this->actingAs($this->owner());
        $kode = '6' . random_int(500, 999);

        $this->post('/owner/coa', ['kode_akun' => $kode, 'nama_akun' => 'Beban Uji', 'kategori' => 'Beban', 'saldo_normal' => 'Debit'])
            ->assertRedirect(route('coa.index'));
        $this->assertDatabaseHas('coa', ['kode_akun' => $kode, 'aktif' => 1]);

        $this->post('/owner/coa', ['kode_akun' => $kode, 'nama_akun' => 'Ganda', 'kategori' => 'Beban', 'saldo_normal' => 'Debit'])->assertSessionHasErrors('kode_akun');
        $this->post('/owner/coa', ['kode_akun' => '1' . random_int(500, 999), 'nama_akun' => 'Salah', 'kategori' => 'Beban', 'saldo_normal' => 'Debit'])->assertSessionHasErrors('kode_akun');
        $this->post('/owner/coa', ['kode_akun' => '12', 'nama_akun' => 'Pendek', 'kategori' => 'Aset', 'saldo_normal' => 'Debit'])->assertSessionHasErrors('kode_akun');

        $this->get('/owner/coa?kategori=Beban&cari=Uji')->assertSee('Beban Uji')->assertDontSee('Pendapatan Penjualan');
        $this->get('/owner/laporan/laba-rugi')->assertOk();

        $this->put("/owner/coa/{$kode}", ['nama_akun' => 'Beban Uji Ubah'])->assertSessionHas('pesan_sukses');
        $this->post("/owner/coa/{$kode}/toggle")->assertSessionHas('pesan_sukses');
        $this->assertDatabaseHas('coa', ['kode_akun' => $kode, 'aktif' => 0, 'nama_akun' => 'Beban Uji Ubah']);
        // Akun nonaktif tidak muncul di pilihan beban Kasir
        $this->actingAs(User::where('role', 'kasir')->firstOrFail())->get('/beban/create')->assertOk()->assertDontSee('Beban Uji Ubah');
        $this->actingAs($this->owner());

        // Akun tidak bisa dihapus (hanya dinonaktifkan); akun jurnal otomatis tidak boleh dinonaktifkan
        $this->delete("/owner/coa/{$kode}")->assertStatus(405);
        $this->assertDatabaseHas('coa', ['kode_akun' => $kode]);
        $this->get('/owner/coa')->assertOk()->assertDontSee('Hapus')->assertSee('Aktifkan');
        $this->post('/owner/coa/1101/toggle')->assertSessionHas('pesan_error');
        $this->assertDatabaseHas('coa', ['kode_akun' => '1101', 'aktif' => 1]);
    }

    public function test_saldo_normal_akun_otomatis_sesuai_aturan_akuntansi(): void
    {
        $this->actingAs($this->owner());

        // Form tidak punya isian saldo normal: hanya tampilan otomatis
        $this->get('/owner/coa/create')->assertOk()->assertSee('Saldo Normal')->assertSee('otomatis')
            ->assertDontSee('name="saldo_normal"', false)->assertDontSee('bisa diubah');

        $aturan = ['Aset' => ['1', 'Debit'], 'Kewajiban' => ['2', 'Kredit'], 'Ekuitas' => ['3', 'Kredit'], 'Pendapatan' => ['4', 'Kredit'], 'Beban' => ['6', 'Debit']];
        foreach ($aturan as $kategori => [$awalan, $normal]) {
            $kode = $awalan . random_int(800, 999);
            // saldo_normal yang dititipkan (sengaja dibalik) harus diabaikan
            $salah = $normal === 'Debit' ? 'Kredit' : 'Debit';
            $this->post('/owner/coa', ['kode_akun' => $kode, 'nama_akun' => "Akun {$kategori}", 'kategori' => $kategori, 'saldo_normal' => $salah])
                ->assertRedirect(route('coa.index'));
            $this->assertSame($normal, Coa::findOrFail($kode)->saldo_normal, "Saldo normal {$kategori} harus {$normal}");
        }

        $this->assertSame('Debit', Coa::saldoNormalUntuk('Beban'));
        $this->assertSame('Kredit', Coa::saldoNormalUntuk('Kewajiban'));
    }

    public function test_kelola_pengguna(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $username = 'baru_' . uniqid();

        $this->post('/owner/pengguna', ['name' => 'Pengguna Baru', 'username' => $username, 'email' => "{$username}@uji.test", 'role' => 'kasir', 'password' => 'kuncirahasia'])
            ->assertRedirect(route('pengguna.index'));
        $baru = User::where('username', $username)->firstOrFail();
        $this->assertTrue(Hash::check('kuncirahasia', $baru->password));
        $this->assertEquals('Aktif', $baru->status);

        $this->post('/owner/pengguna', ['name' => 'Ganda', 'username' => $username, 'email' => 'lain@uji.test', 'role' => 'kasir', 'password' => 'kuncirahasia'])->assertSessionHasErrors('username');
        $this->post('/owner/pengguna', ['name' => 'Pendek', 'username' => 'x' . uniqid(), 'email' => uniqid() . '@uji.test', 'role' => 'kasir', 'password' => 'pendek'])->assertSessionHasErrors('password');

        $this->put("/owner/pengguna/{$baru->id_user}", ['name' => 'Nama Ubah', 'username' => $username, 'email' => $baru->email, 'role' => 'kasir'])->assertSessionHas('pesan_sukses');
        $this->assertEquals('Nama Ubah', $baru->fresh()->name);
        $this->assertTrue(Hash::check('kuncirahasia', $baru->fresh()->password)); // password kosong = tidak diganti

        $this->post("/owner/pengguna/{$baru->id_user}/toggle")->assertSessionHas('pesan_sukses');
        $this->assertEquals('NonAktif', $baru->fresh()->status);
        $this->post("/owner/pengguna/{$owner->id_user}/toggle")->assertSessionHas('pesan_error'); // tidak bisa menonaktifkan diri sendiri
        $this->get('/owner/pengguna')->assertOk()->assertSee('Non-Aktif');
    }

    public function test_akun_terkunci_setelah_lima_kali_gagal_dan_bisa_dibuka_owner(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $u = $this->buatUser('kasir');

        for ($i = 1; $i <= 4; $i++) {
            $this->post('/login', ['identifier' => $u->username, 'password' => 'salah'])->assertSessionHas('pesan_error');
        }
        $this->assertNull($u->fresh()->terkunci_pada);

        $this->post('/login', ['identifier' => $u->username, 'password' => 'salah']);
        $this->assertNotNull($u->fresh()->terkunci_pada);

        // Password benar pun ditolak saat terkunci
        $this->post('/login', ['identifier' => $u->username, 'password' => 'rahasia123'])->assertSessionHas('pesan_error');
        $this->assertGuest();

        $this->actingAs($this->owner())->get('/owner/pengguna')->assertSee('terkunci setelah 5 kali gagal login');
        $this->post("/owner/pengguna/{$u->id_user}/buka-kunci")->assertSessionHas('pesan_sukses');
        $this->app['auth']->logout();

        $this->post('/login', ['identifier' => $u->username, 'password' => 'rahasia123'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($u->fresh());
        $this->assertEquals(0, $u->fresh()->gagal_login);
    }

    public function test_akun_nonaktif_tidak_bisa_login_dan_langsung_dikeluarkan(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $u = $this->buatUser('kasir', ['status' => 'NonAktif']);

        $this->post('/login', ['identifier' => $u->username, 'password' => 'rahasia123'])->assertSessionHas('pesan_error');
        $this->assertGuest();

        // Sedang login lalu dinonaktifkan → permintaan berikutnya ditolak
        $u->update(['status' => 'Aktif']);
        $this->actingAs($u)->get('/dashboard')->assertOk();
        $u->update(['status' => 'NonAktif']);
        $this->actingAs($u->fresh())->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_pendaftaran_mandiri_menunggu_persetujuan_owner(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->get('/register')->assertOk()->assertSee('Buat akun baru');
        $this->get('/login')->assertSee('Belum punya akun?');

        $data = ['name' => 'Calon Kasir', 'username' => 'calon_' . uniqid(), 'email' => uniqid() . '@uji.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];

        // role/status yang dititipkan di form diabaikan
        $this->post('/register', $data + ['role' => 'owner', 'status' => 'Aktif'])->assertRedirect(route('login'))->assertSessionHas('pesan_sukses');
        $baru = User::where('username', $data['username'])->firstOrFail();
        $this->assertSame('kasir', $baru->role);
        $this->assertSame('Menunggu', $baru->status);
        $this->assertTrue(Hash::check('rahasia123', $baru->password));

        // belum bisa login, dan penolakan ini tidak dihitung sebagai gagal login
        $this->post('/login', ['identifier' => $data['username'], 'password' => 'rahasia123'])->assertSessionHas('pesan_error', 'Akun Anda masih menunggu persetujuan Owner.');
        $this->assertGuest();
        $this->assertSame(0, $baru->fresh()->gagal_login);

        // validasi
        $this->post('/register', array_merge($data, ['password_confirmation' => 'beda']))->assertSessionHasErrors('password');
        $this->post('/register', array_merge($data, ['email' => 'lain@uji.test']))->assertSessionHasErrors('username');
        $this->post('/register', array_merge($data, ['username' => 'lain_' . uniqid()]))->assertSessionHasErrors('email');

        // Owner menyetujui → bisa login
        $this->actingAs($this->owner())->get('/owner/pengguna')->assertSee('menunggu persetujuan Anda')->assertSee('Setujui');
        $this->post("/owner/pengguna/{$baru->id_user}/toggle")->assertSessionHas('pesan_sukses');
        $this->assertSame('Aktif', $baru->fresh()->status);
        $this->app['auth']->logout();
        $this->post('/login', ['identifier' => $data['username'], 'password' => 'rahasia123'])->assertRedirect(route('home'));
    }

    public function test_tidak_ada_login_tanpa_password(): void
    {
        $this->get('/masuk-cepat/owner')->assertNotFound();
        $this->get('/login')->assertDontSee('Masuk Cepat');
    }
}
