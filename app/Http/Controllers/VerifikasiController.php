<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\Beban;
use App\Models\Pembelian;
use App\Models\Penjualan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerifikasiController extends Controller
{
    public function index(Request $request)
    {
        $jenis = $request->query('jenis', 'semua');
        $status = $request->query('status', 'menunggu');

        $daftar = collect();

        if (in_array($jenis, ['semua', 'pembelian'])) {
            Pembelian::with('supplier', 'user')
                ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
                ->latest('tanggal_pembelian')
                ->get()
                ->each(fn ($item) => $daftar->push((object) [
                    'jenis' => 'pembelian',
                    'label' => 'Pembelian',
                    'id' => $item->id_pembelian,
                    'tanggal' => $item->tanggal_pembelian,
                    'keterangan' => ($item->no_nota ?? '-') . ' · ' . ($item->supplier->nama_supplier ?? '-'),
                    'total' => (float) $item->total_pembelian,
                    'status' => $item->status ?? 'menunggu',
                    'alasan_ditolak' => $item->alasan_ditolak,
                    'pencatat' => $item->user->name ?? '-',
                ]));
        }

        if (in_array($jenis, ['semua', 'penjualan'])) {
            Penjualan::with('user')
                ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
                ->latest('tanggal_penjualan')
                ->get()
                ->each(fn ($item) => $daftar->push((object) [
                    'jenis' => 'penjualan',
                    'label' => 'Penjualan',
                    'id' => $item->id_penjualan,
                    'tanggal' => $item->tanggal_penjualan,
                    'keterangan' => $item->no_nota ?? ('Penjualan #' . $item->id_penjualan),
                    'total' => (float) $item->total_penjualan,
                    'status' => $item->status ?? 'menunggu',
                    'alasan_ditolak' => $item->alasan_ditolak,
                    'pencatat' => $item->user->name ?? '-',
                ]));
        }

        if (in_array($jenis, ['semua', 'beban'])) {
            Beban::with('user')
                ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
                ->latest('tanggal_beban')
                ->get()
                ->each(fn ($item) => $daftar->push((object) [
                    'jenis' => 'beban',
                    'label' => 'Beban',
                    'id' => $item->id_beban,
                    'tanggal' => $item->tanggal_beban,
                    'keterangan' => $item->nama_beban ?? '-',
                    'total' => (float) $item->total,
                    'status' => $item->status ?? 'menunggu',
                    'alasan_ditolak' => $item->alasan_ditolak,
                    'pencatat' => $item->user->name ?? '-',
                ]));
        }

        return view('owner.verifikasi.index', [
            'daftar' => $daftar->sortByDesc('tanggal')->values(),
            'jenis' => $jenis,
            'status' => $status,
        ]);
    }

    public function show(string $jenis, int $id)
    {
        $transaksi = match ($jenis) {
            'pembelian' => Pembelian::with(['supplier', 'user', 'verifikator', 'detail.bahanBaku', 'jurnal.akun'])->findOrFail($id),
            'penjualan' => Penjualan::with(['channel', 'pelanggan', 'user', 'verifikator', 'detail.menu', 'pemakaian.bahanBaku', 'jurnal.akun'])->findOrFail($id),
            'beban' => Beban::with(['user', 'verifikator', 'jurnalDebit.akun', 'jurnal.akun'])->findOrFail($id),
            default => abort(404),
        };

        return view('owner.verifikasi.show', [
            'jenis' => $jenis,
            'transaksi' => $transaksi,
        ]);
    }

    public function setujui(string $jenis, int $id)
    {
        try {
            DB::transaction(function () use ($jenis, $id) {
                $model = $this->cariTransaksi($jenis, $id);

                if (($model->status ?? 'menunggu') === 'terverifikasi') {
                    return;
                }

                if ($jenis === 'penjualan') {
                    $model->load('detail.menu.resep.konversi');
                    foreach ($model->detail as $detail) {
                        foreach ($detail->menu->resep ?? [] as $resep) {
                            $faktor = $resep->konversi->faktor ?? 1;
                            $butuh = $resep->qty * $faktor * $detail->qty;
                            $bahan = BahanBaku::where('id_bahan_baku', $resep->id_bahan_baku)->lockForUpdate()->first();
                            if (! $bahan || $bahan->stok < $butuh) {
                                $nama = $bahan->nama_bahan ?? 'Bahan Baku';
                                throw new \RuntimeException("Stok {$nama} tidak cukup");
                            }
                            $bahan->decrement('stok', $butuh);
                        }
                    }
                } elseif ($jenis === 'pembelian') {
                    $model->load('detail.konversi');
                    foreach ($model->detail as $detail) {
                        $faktor = $detail->konversi->faktor ?? 1;
                        $masuk = $detail->qty * $faktor;
                        $bahan = BahanBaku::where('id_bahan_baku', $detail->id_bahan_baku)->lockForUpdate()->first();
                        if ($bahan && $masuk > 0) {
                            $nilaiLama = $bahan->stok * ($bahan->harga_per_satuan_dasar ?? 0);
                            $nilaiBaru = $detail->qty * $detail->harga_beli;
                            $stokBaru = $bahan->stok + $masuk;
                            $bahan->stok = $stokBaru;
                            $bahan->harga_per_satuan_dasar = $stokBaru > 0 ? ($nilaiLama + $nilaiBaru) / $stokBaru : 0;
                            $bahan->save();
                        }
                    }
                }

                $model->status = 'terverifikasi';
                $model->diverifikasi_oleh = auth()->id();
                $model->diverifikasi_pada = now();
                $model->alasan_ditolak = null;
                $model->save();
            });

            return back()->with('pesan_sukses', 'Transaksi berhasil diverifikasi.');
        } catch (\Throwable $e) {
            return back()->with('pesan_error', $e->getMessage());
        }
    }

    public function tolak(Request $request, string $jenis, int $id)
    {
        $request->validate([
            'alasan_ditolak' => ['required', 'string', 'max:500'],
        ]);

        $model = $this->cariTransaksi($jenis, $id);
        $model->status = 'ditolak';
        $model->diverifikasi_oleh = auth()->id();
        $model->diverifikasi_pada = now();
        $model->alasan_ditolak = $request->input('alasan_ditolak');
        $model->save();

        return back()->with('pesan_sukses', 'Transaksi ditolak dengan alasan.');
    }

    private function cariTransaksi(string $jenis, int $id)
    {
        return match ($jenis) {
            'pembelian' => Pembelian::findOrFail($id),
            'penjualan' => Penjualan::findOrFail($id),
            'beban' => Beban::findOrFail($id),
            default => abort(404),
        };
    }
}
