<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Master Bahan Baku. Bahan tidak dihapus karena sudah terkait resep, pembelian, dan pemakaian
 * (riwayat stok dan jurnal harus tetap utuh).
 */
class BahanBakuController extends Controller
{
    private const SATUAN = ['kg', 'gram', 'liter', 'ml', 'pcs'];

    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari'));
        $kondisi = in_array($request->query('kondisi'), ['kritis', 'menipis', 'aman'], true) ? $request->query('kondisi') : null;

        $semua = BahanBaku::withCount('resep')->orderBy('nama_bahan_baku')->get();

        $daftarBahan = $semua
            ->when($cari !== '', fn ($c) => $c->filter(fn ($b) => str_contains(mb_strtolower($b->nama_bahan_baku), mb_strtolower($cari))))
            ->when($kondisi, fn ($c) => $c->filter(fn ($b) => match ($kondisi) {
                'kritis' => $b->isKritis(),
                'menipis' => $b->isMenipis() && ! $b->isKritis(),
                default => ! $b->isMenipis(),
            }))
            ->values();

        return view('master.bahan', [
            'daftarBahan' => $daftarBahan,
            'totalBahan' => $semua->count(),
            'jumlahKritis' => $semua->filter->isKritis()->count(),
            'jumlahMenipis' => $semua->filter(fn ($b) => $b->isMenipis() && ! $b->isKritis())->count(),
            'cari' => $cari, 'kondisi' => $kondisi,
        ]);
    }

    public function create()
    {
        return view('master.bahan-form', ['bahanEdit' => null]);
    }

    public function show(BahanBaku $bahanBaku)
    {
        return view('master.bahan-show', [
            'bahan' => $bahanBaku->load('resep.menu'),
            'pembelian' => \Illuminate\Support\Facades\DB::table('detail_pembelian as d')
                ->join('pembelian as p', 'd.id_pembelian', '=', 'p.id_pembelian')
                ->leftJoin('konversi_satuan as k', 'd.konversi_satuan_id', '=', 'k.id')
                ->where('d.id_bahan_baku', $bahanBaku->id_bahan_baku)
                ->orderByDesc('p.tanggal_pembelian')->orderByDesc('p.id_pembelian')->limit(8)
                ->select('p.id_pembelian', 'p.no_nota', 'p.tanggal_pembelian', 'd.qty', 'd.harga_beli', 'k.nama_satuan')->get(),
        ]);
    }

    public function edit(BahanBaku $bahanBaku)
    {
        return view('master.bahan-form', ['bahanEdit' => $bahanBaku]);
    }

    public function store(Request $request)
    {
        $bahan = BahanBaku::create($request->validate($this->aturan()));
        $bahan->isiKonversiBawaan();

        return redirect()->route('master.bahan')->with('pesan_sukses', 'Bahan baku berhasil ditambahkan.');
    }

    public function update(Request $request, BahanBaku $bahanBaku)
    {
        $data = $request->validate([
            'nama_bahan_baku' => ['required', 'string', 'max:100', Rule::unique('bahan_baku', 'nama_bahan_baku')->ignore($bahanBaku->id_bahan_baku, 'id_bahan_baku')],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
        ]);
        $bahanBaku->update($data);

        return redirect()->route('master.bahan')->with('pesan_sukses', 'Bahan baku berhasil diperbarui.');
    }

    private function aturan(?BahanBaku $bahan = null): array
    {
        return [
            'nama_bahan_baku' => ['required', 'string', 'max:100', Rule::unique('bahan_baku', 'nama_bahan_baku')->ignore($bahan?->id_bahan_baku, 'id_bahan_baku')],
            'satuan' => ['required', Rule::in(self::SATUAN)],
            'stok' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'harga_rata_rata' => ['required', 'numeric', 'min:0'],
        ];
    }
}
