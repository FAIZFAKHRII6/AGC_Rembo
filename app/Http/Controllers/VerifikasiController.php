<?php

namespace App\Http\Controllers;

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
            'pembelian' => Pembelian::with(['supplier', 'user', 'verifikator', 'detail.bahanBaku', 'detail.konversi', 'jurnal.akun'])->findOrFail($id),
            'penjualan' => Penjualan::with(['channel', 'pelanggan', 'user', 'verifikator', 'detail.menu', 'pemakaian.bahanBaku', 'jurnal.akun'])->findOrFail($id),
            'beban' => Beban::with(['user', 'verifikator', 'akun', 'jurnalDebit.akun', 'jurnal.akun'])->findOrFail($id),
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
                $model = $this->cariTransaksi($jenis, $id, true);

                if (($model->status ?? 'menunggu') !== 'menunggu') {
                    return;
                }

                if (! $model->jurnal()->exists()) {
                    $model->posting();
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

        try {
            DB::transaction(function () use ($request, $jenis, $id) {
                $model = $this->cariTransaksi($jenis, $id, true);

                if (($model->status ?? 'menunggu') !== 'menunggu') {
                    return;
                }

                if ($model->jurnal()->exists()) {
                    $model::batalkanEfek($model);
                }

                $model->status = 'ditolak';
                $model->diverifikasi_oleh = auth()->id();
                $model->diverifikasi_pada = now();
                $model->alasan_ditolak = $request->input('alasan_ditolak');
                $model->save();
            });

            return back()->with('pesan_sukses', 'Transaksi ditolak dengan alasan.');
        } catch (\Throwable $e) {
            return back()->with('pesan_error', $e->getMessage());
        }
    }

    private function cariTransaksi(string $jenis, int $id, bool $lock = false)
    {
        $query = match ($jenis) {
            'pembelian' => Pembelian::query(),
            'penjualan' => Penjualan::query(),
            'beban' => Beban::query(),
            default => abort(404),
        };

        return $lock ? $query->lockForUpdate()->findOrFail($id) : $query->findOrFail($id);
    }
}
