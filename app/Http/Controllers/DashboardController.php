<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\Beban;
use App\Models\Laporan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Support\Periode;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Dashboard kasir: ringkasan dari transaksi terverifikasi pada periode terpilih (default bulan ini). */
    public function kasir(Request $request)
    {
        $periode = Periode::dari($request);
        $rentang = fn (Carbon $dari, Carbon $sampai) => [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()];
        $dalam = fn (Carbon $dari, Carbon $sampai) => Penjualan::where('status', 'terverifikasi')->whereBetween('tanggal_penjualan', $rentang($dari, $sampai));

        // Pembanding: periode sebelumnya dengan jumlah hari yang sama persis
        $hari = $periode->dari->diffInDays($periode->sampai) + 1;
        $dariLalu = $periode->dari->copy()->subDays($hari);
        $sampaiLalu = $periode->dari->copy()->subDay();

        $total = (float) $dalam($periode->dari, $periode->sampai)->sum('total_penjualan');
        $totalLalu = (float) $dalam($dariLalu, $sampaiLalu)->sum('total_penjualan');

        $beban = Beban::where('status', 'terverifikasi')->whereBetween('tanggal_beban', [$periode->dari->toDateString(), $periode->sampai->toDateString()]);
        $beli = Pembelian::where('status', 'terverifikasi')->whereBetween('tanggal_pembelian', [$periode->dari->toDateString(), $periode->sampai->toDateString()]);

        return view('kasir.dashboard', [
            'periode' => $periode,
            'dibanding' => $periode->kode === 'hari-ini' ? 'kemarin' : 'periode sebelumnya',
            'totalPenjualan' => $total,
            'persenNaik' => $totalLalu > 0 ? round(($total - $totalLalu) / $totalLalu * 100, 1) : null,
            'countTrx' => $dalam($periode->dari, $periode->sampai)->count(),
            'countDiTempat' => $dalam($periode->dari, $periode->sampai)->channelOnline(false)->count(),
            'countOnline' => $dalam($periode->dari, $periode->sampai)->channelOnline()->count(),
            'penjualanDiTempat' => (float) $dalam($periode->dari, $periode->sampai)->channelOnline(false)->sum('total_penjualan'),
            'penjualanOnline' => (float) $dalam($periode->dari, $periode->sampai)->channelOnline()->sum('total_penjualan'),
            'totalPembelian' => (float) (clone $beli)->sum('total_pembelian'),
            'countPembelian' => (clone $beli)->count(),
            'totalBeban' => (float) (clone $beban)->sum('total'),
            'bahanMenipis' => BahanBaku::menipis()->count(),
            'transaksiTerakhir' => Penjualan::with('channel')->latest('tanggal_penjualan')->latest('id_penjualan')->limit(5)->get(),
            'stokMenipisList' => BahanBaku::menipis()->orderByRaw('stok / stok_minimum')->limit(3)->get(),
        ]);
    }

    public function owner(Request $request)
    {
        // Periode = satu bulan (default bulan berjalan), dibandingkan dengan bulan sebelumnya.
        $bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan'))
            ? Carbon::createFromFormat('Y-m-d', $request->query('bulan') . '-01')->startOfMonth()
            : now()->startOfMonth();
        $dari = $bulan->copy()->startOfMonth();
        $sampai = $bulan->copy()->endOfMonth()->startOfDay();
        $dariLalu = $dari->copy()->subMonthNoOverflow()->startOfMonth();
        $sampaiLalu = $dariLalu->copy()->endOfMonth()->startOfDay();

        $lr = Laporan::labaRugi($dari, $sampai);
        $lrLalu = Laporan::labaRugi($dariLalu, $sampaiLalu);

        $pembelian = Pembelian::where('status', 'terverifikasi')->whereBetween('tanggal_pembelian', [$dari->toDateString(), $sampai->toDateString()]);
        $pendapatan = $lr['pendapatanBersih'];

        // Grafik berhenti di hari ini bila periodenya bulan berjalan.
        $akhirGrafik = $sampai->gt(today()) && $dari->lte(today()) ? today() : $sampai;
        $harian = Laporan::penjualanHarian($dari, $akhirGrafik);

        $channel = Laporan::penjualanPerChannel($dari, $sampai);
        $totalChannel = (float) $channel->sum('total');

        $ditolak = collect();
        Penjualan::where('status', 'ditolak')->latest('diverifikasi_pada')->latest('id_penjualan')->limit(5)->get()
            ->each(fn ($p) => $ditolak->push((object) [
                'jenis' => 'penjualan',
                'id' => $p->id_penjualan,
                'kode' => $p->no_nota ?? ('PJ-' . $p->id_penjualan),
                'waktu' => $p->diverifikasi_pada ?? $p->tanggal_penjualan,
                'total' => (float) $p->total_penjualan,
                'alasan' => $p->alasan_ditolak,
            ]));
        Pembelian::where('status', 'ditolak')->latest('diverifikasi_pada')->latest('id_pembelian')->limit(5)->get()
            ->each(fn ($p) => $ditolak->push((object) [
                'jenis' => 'pembelian',
                'id' => $p->id_pembelian,
                'kode' => $p->no_nota ?? ('PB-' . $p->id_pembelian),
                'waktu' => $p->diverifikasi_pada ?? $p->tanggal_pembelian,
                'total' => (float) $p->total_pembelian,
                'alasan' => $p->alasan_ditolak,
            ]));
        Beban::where('status', 'ditolak')->latest('diverifikasi_pada')->latest('id_beban')->limit(5)->get()
            ->each(fn ($b) => $ditolak->push((object) [
                'jenis' => 'beban',
                'id' => $b->id_beban,
                'kode' => 'BBN-' . $b->id_beban,
                'waktu' => $b->diverifikasi_pada ?? $b->tanggal_beban,
                'total' => (float) $b->total,
                'alasan' => $b->alasan_ditolak,
            ]));

        return view('owner.dashboard', [
            'bulan' => $dari,
            'ringkasan' => $lr,
            'persenPendapatan' => $lrLalu['pendapatanBersih'] > 0
                ? round(($pendapatan - $lrLalu['pendapatanBersih']) / $lrLalu['pendapatanBersih'] * 100, 1)
                : null,
            'marjinBersih' => $pendapatan > 0 ? round($lr['labaBersih'] / $pendapatan * 100, 1) : null,
            'marjinKotor' => $pendapatan > 0 ? round($lr['labaKotor'] / $pendapatan * 100, 1) : null,
            'totalBeli' => (float) (clone $pembelian)->sum('total_pembelian'),
            'jumlahNotaBeli' => (clone $pembelian)->count(),
            'grafik' => $this->siapkanGrafik($harian),
            'channel' => $channel->map(fn ($c) => (object) [
                'nama' => $c->nama_channel,
                'total' => (float) $c->total,
                'persen' => $totalChannel > 0 ? round($c->total / $totalChannel * 100, 1) : 0,
            ]),
            'menuTerlaris' => Laporan::menuTerlaris($dari, $sampai),
            'stokKritis' => BahanBaku::menipis()->orderByRaw('stok / stok_minimum')->limit(3)->get(),
            'transaksiDibatalkan' => $ditolak->sortByDesc(fn ($d) => $d->waktu?->timestamp ?? 0)->take(5)->values(),
        ]);
    }

    /**
     * Ubah deret harian menjadi titik SVG (area chart). Satuan sumbu Y otomatis: "jt" bila
     * nilai tertinggi >= 1 juta, selain itu "rb".
     *
     * @param  array<string,float>  $harian
     */
    private function siapkanGrafik(array $harian): array
    {
        $nilai = array_values($harian);
        $maks = max($nilai ?: [0]);
        $juta = $maks >= 1_000_000;
        $pembagi = $juta ? 1_000_000 : 1_000;

        // Batas atas "bulat" (1, 2, 2.5, 5 × 10^n) agar tiga garis bantu rapi.
        $mentah = max($maks / $pembagi, 1);
        $pangkat = 10 ** floor(log10($mentah));
        $atas = $pangkat;
        foreach ([1, 1.2, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10] as $k) {
            $atas = $k * $pangkat;
            if ($atas >= $mentah) {
                break;
            }
        }

        $kiri = 56; $kanan = 836; $atasY = 24; $bawahY = 296;
        $n = count($nilai);
        $titik = [];
        foreach ($nilai as $i => $v) {
            $titik[] = [
                'x' => $n > 1 ? $kiri + ($kanan - $kiri) * $i / ($n - 1) : ($kiri + $kanan) / 2,
                'y' => $bawahY - ($bawahY - $atasY) * (($v / $pembagi) / $atas),
                'nilai' => $v,
            ];
        }

        $garis = implode(' ', array_map(fn ($t) => round($t['x'], 1) . ',' . round($t['y'], 1), $titik));
        $tanggal = array_keys($harian);

        return [
            'ada' => $maks > 0,
            'satuan' => $juta ? 'juta rupiah per hari' : 'ribu rupiah per hari',
            'ticks' => array_map(fn ($f) => [
                'y' => $bawahY - ($bawahY - $atasY) * $f,
                'label' => rtrim(rtrim(number_format($atas * $f, 1, ',', '.'), '0'), ',') . ($juta ? ' jt' : ' rb'),
            ], [1, 0.5, 0]),
            'titik' => $titik,
            'garis' => $garis,
            'area' => $n ? $kiri . ',' . $bawahY . ' ' . $garis . ' ' . round(end($titik)['x'], 1) . ',' . $bawahY : '',
            'sumbuX' => array_filter(array_map(
                fn ($i) => ($n <= 16 ? $i % 2 === 0 : $i % ceil($n / 8) === 0) || $i === $n - 1
                    ? ['x' => $titik[$i]['x'], 'label' => (int) substr($tanggal[$i], 8, 2)] : null,
                array_keys($nilai)
            )),
            'bawahY' => $bawahY, 'kiri' => $kiri, 'kanan' => $kanan,
        ];
    }
}
