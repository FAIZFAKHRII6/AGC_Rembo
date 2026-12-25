<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\Coa;
use App\Models\DetailPenjualan;
use App\Models\Laporan;
use App\Models\Menu;
use App\Models\PemakaianBahan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Supplier;
use App\Support\Periode;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    // ------------------------------------------------------------------ Laporan Penjualan
    public function penjualan(Request $request)
    {
        $p = Periode::dari($request);
        $idChannel = (int) $request->query('channel');
        $metode = array_key_exists((string) $request->query('metode'), Penjualan::AKUN_PENERIMAAN) ? $request->query('metode') : null;
        $tab = in_array($request->query('tab'), ['transaksi', 'menu', 'channel'], true) ? $request->query('tab') : 'menu';
        $cari = trim((string) $request->query('cari'));

        $dasar = fn () => Penjualan::query()
            ->where('penjualan.status', 'terverifikasi')
            ->whereBetween('penjualan.tanggal_penjualan', [$p->dari->copy()->startOfDay(), $p->sampai->copy()->endOfDay()])
            ->when($idChannel, fn ($q) => $q->where('penjualan.id_channel', $idChannel))
            ->when($metode, fn ($q) => $q->where('penjualan.metode_pembayaran', $metode));

        $total = (float) $dasar()->sum('total_penjualan');
        $jumlah = $dasar()->count();
        $komisi = (float) $dasar()->sum('komisi');
        $penjualanOnline = (float) $dasar()->channelOnline()->sum('total_penjualan');

        $data = match ($tab) {
            'transaksi' => $dasar()->with(['channel', 'pelanggan', 'user'])
                ->when($cari !== '', fn ($q) => $q->where('penjualan.no_nota', 'like', "%{$cari}%"))
                ->latest('penjualan.tanggal_penjualan')->paginate(15)->withQueryString(),
            'channel' => $dasar()->join('channel_penjualan as c', 'c.id_channel', '=', 'penjualan.id_channel')
                ->groupBy('c.id_channel', 'c.nama_channel')->orderByDesc('total')
                ->selectRaw('c.nama_channel, COUNT(*) AS nota, SUM(penjualan.total_penjualan) AS total, SUM(penjualan.komisi) AS komisi')
                ->toBase()->get(),
            default => DB::table('detail_penjualan as d')->join('menu as m', 'd.id_menu', '=', 'm.id_menu')
                ->whereIn('d.id_penjualan', $dasar()->select('penjualan.id_penjualan'))
                ->groupBy('m.id_menu', 'm.nama_menu')->orderByDesc('pendapatan')
                ->selectRaw('m.nama_menu, SUM(d.qty) AS qty, SUM(d.subtotal) AS pendapatan')->get(),
        };

        return view('laporan.penjualan', [
            'periode' => $p, 'tab' => $tab, 'data' => $data, 'cari' => $cari,
            'idChannel' => $idChannel, 'metode' => $metode,
            'daftarChannel' => \App\Models\ChannelPenjualan::orderBy('id_channel')->get(),
            'total' => $total, 'jumlah' => $jumlah, 'komisi' => $komisi,
            'persenKomisi' => $penjualanOnline > 0 ? round($komisi / $penjualanOnline * 100, 1) : null,
            'rataRata' => $jumlah > 0 ? $total / $jumlah : 0,
        ]);
    }

    // ------------------------------------------------------------------ Laporan Pembelian
    public function pembelian(Request $request)
    {
        $p = Periode::dari($request);
        $idSupplier = (int) $request->query('supplier');
        $cari = trim((string) $request->query('cari'));

        $dasar = fn () => Pembelian::query()
            ->where('status', 'terverifikasi')
            ->whereBetween('tanggal_pembelian', [$p->dari->toDateString(), $p->sampai->toDateString()])
            ->when($idSupplier, fn ($q) => $q->where('id_supplier', $idSupplier))
            ->when($cari !== '', fn ($q) => $q->where('no_nota', 'like', "%{$cari}%"));

        $daftar = $dasar()->with(['supplier', 'user', 'detail.bahanBaku', 'detail.konversi'])
            ->latest('tanggal_pembelian')->latest('id_pembelian')->paginate(10)->withQueryString();

        return view('laporan.pembelian', [
            'periode' => $p, 'idSupplier' => $idSupplier, 'cari' => $cari,
            'daftar' => $daftar,
            'daftarSupplier' => Supplier::orderBy('nama_supplier')->get(),
            'total' => (float) $dasar()->sum('total_pembelian'),
            'jumlah' => $dasar()->count(),
            'supplierAktif' => $dasar()->distinct()->count('id_supplier'),
            'bukaId' => (int) $request->query('buka'),
        ]);
    }

    // ------------------------------------------------------------------ Persediaan Bahan Baku
    public function persediaan()
    {
        $semua = BahanBaku::all();
        $kritis = $semua->filter->isKritis();
        $menipis = $semua->filter(fn ($b) => $b->isMenipis() && ! $b->isKritis());

        $daftar = BahanBaku::orderByRaw('CASE WHEN stok < stok_minimum * 0.5 THEN 0 WHEN stok < stok_minimum THEN 1 ELSE 2 END')
            ->orderBy('nama_bahan_baku')->paginate(10)->withQueryString();

        return view('laporan.persediaan', [
            'daftar' => $daftar,
            'nilaiPersediaan' => (float) $semua->sum(fn ($b) => $b->stok * $b->harga_rata_rata),
            'jumlahBahan' => $semua->count(),
            'kritis' => $kritis, 'menipis' => $menipis,
        ]);
    }

    /** Kartu stok satu bahan: masuk (pembelian) dan keluar (pemakaian resep saat penjualan). */
    public function mutasiStok(Request $request, BahanBaku $bahanBaku)
    {
        $p = Periode::dari($request);
        $id = $bahanBaku->id_bahan_baku;

        $masuk = DB::table('detail_pembelian as d')
            ->join('pembelian as p', 'd.id_pembelian', '=', 'p.id_pembelian')
            ->leftJoin('konversi_satuan as k', 'd.konversi_satuan_id', '=', 'k.id')
            ->where('d.id_bahan_baku', $id)
            ->where('p.status', 'terverifikasi')
            ->selectRaw("p.tanggal_pembelian AS tgl, CONCAT(p.tanggal_pembelian, ' 00:00:00') AS waktu, p.no_nota AS ref, 'Pembelian' AS jenis, (d.qty * COALESCE(k.faktor, 1)) AS masuk, 0 AS keluar")->get();
        $keluar = DB::table('pemakaian_bahan as u')->join('penjualan as p', 'u.id_penjualan', '=', 'p.id_penjualan')
            ->where('u.id_bahan_baku', $id)
            ->where('p.status', 'terverifikasi')
            ->selectRaw("DATE(p.tanggal_penjualan) AS tgl, p.tanggal_penjualan AS waktu, p.no_nota AS ref, 'Penjualan' AS jenis, 0 AS masuk, u.jumlah_pakai AS keluar")->get();

        $gerakan = $masuk->merge($keluar)->sortBy([['waktu', 'asc'], ['ref', 'asc']])->values();

        // Saldo awal periode = stok sekarang dikurangi seluruh perubahan sejak awal periode.
        $sejakAwal = $gerakan->filter(fn ($g) => $g->tgl >= $p->dari->toDateString());
        $saldo = (float) $bahanBaku->stok - ($sejakAwal->sum('masuk') - $sejakAwal->sum('keluar'));
        $saldoAwal = $saldo;

        $baris = $gerakan->filter(fn ($g) => $g->tgl >= $p->dari->toDateString() && $g->tgl <= $p->sampai->toDateString())
            ->map(function ($g) use (&$saldo) {
                $saldo += $g->masuk - $g->keluar;
                $g->saldo = $saldo;

                return $g;
            });

        return view('laporan.mutasi-stok', [
            'periode' => $p, 'bahan' => $bahanBaku, 'baris' => $baris, 'saldoAwal' => $saldoAwal,
        ]);
    }

    // ------------------------------------------------------------------ Jurnal Umum
    public function jurnal(Request $request)
    {
        $p = Periode::dari($request);
        $cari = trim((string) $request->query('cari'));

        // Jurnal umum dicatat kronologis: tanggal paling awal di atas
        $baris = Laporan::jurnalUmum($p->dari, $p->sampai, null, $cari, null, false);
        $grup = $baris->groupBy(fn ($r) => $r->sumber . '|' . $r->no_ref)->values();
        $halaman = max(1, (int) $request->query('page', 1));

        $paginator = new LengthAwarePaginator(
            $grup->forPage($halaman, 10)->values(), $grup->count(), 10, $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $noRefs = $paginator->getCollection()
            ->map(fn ($g) => $g->first())
            ->filter(fn ($r) => $r && strtolower((string) $r->sumber) === 'penjualan')
            ->pluck('no_ref')
            ->unique()
            ->values();

        $penjualanMap = Penjualan::whereIn('no_nota', $noRefs)
            ->orWhereIn('id_penjualan', $noRefs)
            ->get(['id_penjualan', 'no_nota']);

        $penjualanIds = $penjualanMap->pluck('id_penjualan')->unique()->values();
        $notaToId = $penjualanMap->pluck('id_penjualan', 'no_nota');

        $rincianById = PemakaianBahan::with('bahanBaku')
            ->whereIn('id_penjualan', $penjualanIds)
            ->get()
            ->groupBy('id_penjualan');

        $menuById = DetailPenjualan::with('menu')
            ->whereIn('id_penjualan', $penjualanIds)
            ->get()
            ->groupBy('id_penjualan');

        $rincianHpp = collect();
        $menuNota = collect();
        foreach ($noRefs as $ref) {
            $id = $notaToId[$ref] ?? $ref;
            if (isset($rincianById[$id])) {
                $rincianHpp[$ref] = $rincianById[$id];
            }
            if (isset($menuById[$id])) {
                $menuNota[$ref] = $menuById[$id];
            }
        }

        return view('laporan.jurnal', [
            'periode' => $p, 'cari' => $cari, 'paginator' => $paginator,
            'totalDebit' => (float) $baris->sum('debit'), 'totalKredit' => (float) $baris->sum('kredit'),
            'rincianHpp' => $rincianHpp, 'menuNota' => $menuNota,
        ]);
    }

    // ------------------------------------------------------------------ Buku Besar
    public function bukuBesar(Request $request)
    {
        $p = Periode::dari($request);
        $daftarAkun = Coa::orderBy('kode_akun')->get();
        $pilih = $daftarAkun->firstWhere('kode_akun', $request->query('akun')); // null = semua akun

        // Saldo awal tiap akun = saldo sampai sehari sebelum periode; mutasi periode dikelompokkan per akun.
        $sebelum = Laporan::mutasiPerAkun(null, $p->dari->copy()->subDay());
        $mutasi = Laporan::jurnalUmum($p->dari, $p->sampai, null, null, null, false)->groupBy('kode_akun');
        $perTransaksi = $mutasi->flatten()->groupBy(fn ($r) => $r->sumber . '|' . $r->no_ref);

        $buku = ($pilih ? collect([$pilih]) : $daftarAkun)->map(function ($akun) use ($sebelum, $mutasi, $perTransaksi) {
            $s = $sebelum->get($akun->kode_akun);
            $saldoAwal = $akun->hitungSaldo((float) ($s->d ?? 0), (float) ($s->k ?? 0));

            $saldo = $saldoAwal;
            $baris = $mutasi->get($akun->kode_akun, collect())->map(function ($r) use ($akun, &$saldo, $perTransaksi) {
                $saldo += $akun->saldo_normal === 'Debit' ? $r->debit - $r->kredit : $r->kredit - $r->debit;
                $r->saldo = $saldo;
                $grup = $perTransaksi->get($r->sumber . '|' . $r->no_ref, collect());
                if (strtolower((string) $r->sumber) === 'penjualan' && $r->kode_akun === '5101') {
                    $lawan = $grup->where('kode_akun', '1301')->pluck('nama_akun')->unique()->implode(', ');
                } elseif (strtolower((string) $r->sumber) === 'penjualan' && in_array($r->kode_akun, ['1101', '1102', '1103', '6101'], true)) {
                    $lawan = $grup->where('kode_akun', '4101')->pluck('nama_akun')->unique()->implode(', ');
                } elseif (strtolower((string) $r->sumber) === 'penjualan' && $r->kode_akun === '1301') {
                    $lawan = $grup->where('kode_akun', '5101')->pluck('nama_akun')->unique()->implode(', ');
                } elseif (strtolower((string) $r->sumber) === 'penjualan' && $r->kode_akun === '4101') {
                    $lawan = $grup->whereIn('kode_akun', ['1101', '1102', '1103', '6101'])->pluck('nama_akun')->unique()->implode(', ');
                } else {
                    $lawan = $grup->filter(fn ($x) => $r->debit > 0 ? $x->kredit > 0 : $x->debit > 0)
                        ->pluck('nama_akun')->unique()->implode(', ');
                }
                $r->lawan_akun = $lawan !== '' ? $lawan : $r->ket;

                return $r;
            });

            return (object) [
                'akun' => $akun, 'saldoAwal' => $saldoAwal, 'saldoAkhir' => $saldo, 'baris' => $baris,
                'totalDebit' => (float) $baris->sum('debit'), 'totalKredit' => (float) $baris->sum('kredit'),
            ];
        });

        // Pada tampilan semua akun, akun tanpa saldo awal dan tanpa mutasi tidak ditampilkan.
        $semuaAkun = $buku->count();
        if (! $pilih) {
            $buku = $buku->filter(fn ($b) => abs($b->saldoAwal) > 0.004 || $b->baris->isNotEmpty())->values();
        }

        return view('laporan.buku-besar', [
            'periode' => $p, 'daftarAkun' => $daftarAkun, 'pilih' => $pilih, 'buku' => $buku,
            'disembunyikan' => $semuaAkun - $buku->count(),
        ]);
    }

    // ------------------------------------------------------------------ Laba Rugi + Analisis HPP
    public function labaRugi(Request $request)
    {
        $p = Periode::dari($request);
        $tab = $request->query('tab') === 'hpp' ? 'hpp' : 'laporan';
        $lr = Laporan::labaRugiRinci($p->dari, $p->sampai);
        $pendapatan = $lr['pendapatanBersih'];

        $terbesar = collect($lr['beban'])->sortByDesc('jumlah')->first();

        $terjual = DB::table('detail_penjualan as d')->join('penjualan as j', 'd.id_penjualan', '=', 'j.id_penjualan')
            ->where('j.status', 'terverifikasi')
            ->whereBetween('j.tanggal_penjualan', [$p->dari->copy()->startOfDay(), $p->sampai->copy()->endOfDay()])
            ->groupBy('d.id_menu')->selectRaw('d.id_menu, SUM(d.qty) AS qty')->pluck('qty', 'id_menu');

        $menu = Menu::with('resep.bahanBaku')->get()->map(function ($m) use ($terjual) {
            $hpp = $m->resep->sum(fn ($r) => $r->jumlah_pakai * ($r->bahanBaku->harga_rata_rata ?? 0));
            $marjin = $m->harga_jual - $hpp;

            return (object) [
                'nama' => $m->nama_menu, 'harga' => $m->harga_jual, 'hpp' => $hpp, 'marjin' => $marjin,
                'persen' => $m->harga_jual > 0 ? round($marjin / $m->harga_jual * 100, 1) : 0,
                'qty' => (int) ($terjual[$m->id_menu] ?? 0),
            ];
        })->sortByDesc('qty')->values();

        return view('laporan.laba-rugi', [
            'periode' => $p, 'tab' => $tab, 'lr' => $lr,
            'marjinKotor' => $pendapatan > 0 ? round($lr['labaKotor'] / $pendapatan * 100, 1) : null,
            'marjinBersih' => $pendapatan > 0 ? round($lr['labaBersih'] / $pendapatan * 100, 1) : null,
            'bebanTerbesar' => $terbesar,
            'persenBebanTerbesar' => $terbesar && $lr['bebanOperasional'] > 0 ? round($terbesar['jumlah'] / $lr['bebanOperasional'] * 100, 1) : null,
            'menu' => $menu,
            'menuMarjinRendah' => $menu->filter(fn ($m) => $m->persen < 30)->values(),
        ]);
    }
}
