<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Model laporan keuangan. Tidak terikat ke satu tabel; membaca gabungan jurnal
 * pembelian, penjualan, dan beban sebagai satu sumber kebenaran.
 */
class Laporan
{
    /**
     * Jurnal gabungan. Kolom: tgl, no_ref, ket, sumber (penjualan|pembelian|beban), ref_id,
     * seq, kode_akun, nama_akun, kategori, debit, kredit.
     */
    public static function jurnalQuery(): Builder
    {
        $pembelian = DB::table('jurnal_umum_pembelian as j')
            ->join('pembelian as p', 'j.id_pembelian', '=', 'p.id_pembelian')
            ->join('supplier as s', 'p.id_supplier', '=', 's.id_supplier')
            ->join('coa as c', 'j.kode_akun', '=', 'c.kode_akun')
            ->where('p.status', 'terverifikasi')
            ->selectRaw("p.tanggal_pembelian AS tgl, p.no_nota AS no_ref, CONCAT('Pembelian bahan – ', s.nama_supplier) AS ket, 'pembelian' AS sumber, p.id_pembelian AS ref_id, j.id AS seq, j.kode_akun, c.nama_akun, c.kategori, j.debit, j.kredit");

        $penjualan = DB::table('jurnal_umum_penjualan as j')
            ->join('penjualan as p', 'j.id_penjualan', '=', 'p.id_penjualan')
            ->join('channel_penjualan as ch', 'p.id_channel', '=', 'ch.id_channel')
            ->join('coa as c', 'j.kode_akun', '=', 'c.kode_akun')
            ->where('p.status', 'terverifikasi')
            ->selectRaw("DATE(p.tanggal_penjualan), p.no_nota, CASE WHEN ch.nama_channel = 'Di Tempat' THEN CONCAT('Penjualan ', CASE p.metode_pembayaran WHEN 'Tunai' THEN 'tunai' ELSE p.metode_pembayaran END, ' di tempat') ELSE CONCAT('Penjualan ', ch.nama_channel) END, 'penjualan', p.id_penjualan, j.id, j.kode_akun, c.nama_akun, c.kategori, j.debit, j.kredit");

        $beban = DB::table('jurnal_umum_beban as j')
            ->join('beban as b', 'j.id_beban', '=', 'b.id_beban')
            ->join('coa as c', 'j.kode_akun', '=', 'c.kode_akun')
            ->where('b.status', 'terverifikasi')
            ->selectRaw("b.tanggal_beban, CONCAT('BBN-', b.id_beban), b.nama_beban, 'beban', b.id_beban, j.id, j.kode_akun, c.nama_akun, c.kategori, j.debit, j.kredit");

        return DB::query()->fromSub($pembelian->unionAll($penjualan)->unionAll($beban), 'jurnal');
    }

    private static function batasTanggal(Builder $q, ?Carbon $dari, ?Carbon $sampai): Builder
    {
        if ($dari) {
            $q->where('tgl', '>=', $dari->toDateString());
        }
        if ($sampai) {
            $q->where('tgl', '<=', $sampai->toDateString());
        }

        return $q;
    }

    /**
     * Baris jurnal umum. Dalam satu bukti, baris Debit selalu di atas Kredit.
     *
     * @return Collection<int, object>
     */
    public static function jurnalUmum(?Carbon $dari = null, ?Carbon $sampai = null, ?string $sumber = null,
        ?string $cari = null, ?string $kodeAkun = null, bool $terbaruDulu = true): Collection
    {
        $q = self::batasTanggal(self::jurnalQuery(), $dari, $sampai)
            ->when($sumber, fn ($q) => $q->where('sumber', $sumber))
            ->when($cari, fn ($q) => $q->where('no_ref', 'like', '%' . $cari . '%'))
            ->when($kodeAkun, fn ($q) => $q->where('kode_akun', $kodeAkun));

        return $q->orderBy('tgl', $terbaruDulu ? 'desc' : 'asc')
            ->orderBy('no_ref', $terbaruDulu ? 'desc' : 'asc')
            ->orderByRaw('CASE WHEN debit > 0 THEN 0 ELSE 1 END')
            ->orderBy('seq')
            ->get();
    }

    /** Total debit (d) dan kredit (k) per akun pada rentang tanggal; hasil di-key kode akun. */
    public static function mutasiPerAkun(?Carbon $dari = null, ?Carbon $sampai = null): Collection
    {
        return self::batasTanggal(self::jurnalQuery(), $dari, $sampai)
            ->groupBy('kode_akun', 'nama_akun', 'kategori')
            ->selectRaw('kode_akun, nama_akun, kategori, SUM(debit) AS d, SUM(kredit) AS k')
            ->get()->keyBy('kode_akun');
    }

    /**
     * Laba rugi rinci per akun. Pendapatan bersih = pendapatan (4101) dikurangi potongan (4102);
     * komisi platform dihitung sebagai beban operasional, tidak mengurangi pendapatan.
     */
    public static function labaRugiRinci(?Carbon $dari = null, ?Carbon $sampai = null): array
    {
        $m = self::mutasiPerAkun($dari, $sampai);
        $bersih = fn (string $kode) => isset($m[$kode]) ? (float) $m[$kode]->d - (float) $m[$kode]->k : 0.0;

        $pendapatan = -$bersih(Coa::PENDAPATAN);
        $potongan = $bersih(Coa::POTONGAN_PENJUALAN);
        $hpp = $bersih(Coa::HPP);

        $beban = $m->filter(fn ($r) => $r->kategori === 'Beban' && $r->kode_akun !== Coa::HPP)
            ->map(fn ($r) => ['kode' => $r->kode_akun, 'nama' => $r->nama_akun, 'jumlah' => (float) $r->d - (float) $r->k])
            ->sortBy('kode')->values()->all();
        $totalBeban = array_sum(array_column($beban, 'jumlah'));

        $pendapatanBersih = $pendapatan - $potongan;
        $labaKotor = $pendapatanBersih - $hpp;

        return [
            'pendapatan' => $pendapatan,
            'potongan' => $potongan,
            'pendapatanBersih' => $pendapatanBersih,
            'hpp' => $hpp,
            'labaKotor' => $labaKotor,
            'beban' => $beban,
            'bebanOperasional' => $totalBeban,
            'labaBersih' => $labaKotor - $totalBeban,
        ];
    }

    /** Ringkasan laba rugi (seluruh waktu bila tanpa periode). */
    public static function labaRugi(?Carbon $dari = null, ?Carbon $sampai = null): array
    {
        return array_intersect_key(
            self::labaRugiRinci($dari, $sampai),
            array_flip(['pendapatanBersih', 'hpp', 'labaKotor', 'bebanOperasional', 'labaBersih'])
        );
    }

    /** Total penjualan (setelah diskon) per hari, mengisi 0 untuk hari tanpa transaksi. @return array<string,float> */
    public static function penjualanHarian(Carbon $dari, Carbon $sampai): array
    {
        $data = DB::table('penjualan')
            ->where('status', 'terverifikasi')
            ->whereBetween('tanggal_penjualan', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->selectRaw('DATE(tanggal_penjualan) AS tgl, SUM(total_penjualan) AS total')
            ->groupBy('tgl')->pluck('total', 'tgl');

        $hasil = [];
        for ($d = $dari->copy(); $d->lte($sampai); $d->addDay()) {
            $hasil[$d->toDateString()] = (float) ($data[$d->toDateString()] ?? 0);
        }

        return $hasil;
    }

    /** Penjualan per channel (semua channel, termasuk yang 0). */
    public static function penjualanPerChannel(Carbon $dari, Carbon $sampai): Collection
    {
        return DB::table('channel_penjualan as c')
            ->leftJoin('penjualan as p', function ($j) use ($dari, $sampai) {
                $j->on('p.id_channel', '=', 'c.id_channel')
                    ->where('p.status', 'terverifikasi')
                    ->whereBetween('p.tanggal_penjualan', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()]);
            })
            ->groupBy('c.id_channel', 'c.nama_channel')
            ->orderBy('c.id_channel')
            ->selectRaw('c.nama_channel, COALESCE(SUM(p.total_penjualan), 0) AS total')
            ->get();
    }

    /** Menu terlaris berdasarkan jumlah porsi terjual. */
    public static function menuTerlaris(Carbon $dari, Carbon $sampai, int $batas = 5): Collection
    {
        return DB::table('detail_penjualan as d')
            ->join('penjualan as p', 'd.id_penjualan', '=', 'p.id_penjualan')
            ->join('menu as m', 'd.id_menu', '=', 'm.id_menu')
            ->where('p.status', 'terverifikasi')
            ->whereBetween('p.tanggal_penjualan', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->groupBy('m.id_menu', 'm.nama_menu')
            ->orderByDesc('porsi')
            ->limit($batas)
            ->selectRaw('m.nama_menu, SUM(d.qty) AS porsi')
            ->get();
    }
}
