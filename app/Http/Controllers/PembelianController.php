<?php

namespace App\Http\Controllers;

use App\Exceptions\TransaksiGagal;
use App\Models\BahanBaku;
use App\Models\Pembelian;
use App\Models\Supplier;
use Illuminate\Http\Request;

class PembelianController extends Controller
{
    public function index()
    {
        $pembelian = Pembelian::with(['supplier', 'user'])->latest('tanggal_pembelian')->get();

        return view('pembelian.index', compact('pembelian'));
    }

    public function create()
    {
        return view('pembelian.create', [
            'daftarSupplier' => Supplier::orderBy('nama_supplier')->get(),
            'daftarBahan' => BahanBaku::orderBy('nama_bahan_baku')->get(),
        ]);
    }

    public function show(Pembelian $pembelian)
    {
        $pembelian->load(['supplier', 'user', 'detail.bahanBaku', 'jurnal']);

        return view('pembelian.show', compact('pembelian'));
    }

    public function edit(Pembelian $pembelian)
    {
        return view('pembelian.create', [
            'pembelian' => $pembelian->load('detail'),
            'daftarSupplier' => Supplier::orderBy('nama_supplier')->get(),
            'daftarBahan' => BahanBaku::orderBy('nama_bahan_baku')->get(),
        ]);
    }

    public function update(Request $request, Pembelian $pembelian)
    {
        try {
            Pembelian::catat($this->validasi($request), $request->user(), $pembelian);
        } catch (TransaksiGagal $e) {
            return back()->withInput()->with('pesan_error', $e->getMessage());
        }

        return redirect()->route('pembelian.show', $pembelian)
            ->with('pesan_sukses', "Pembelian {$pembelian->no_nota} berhasil diperbarui. Stok dan jurnal dihitung ulang otomatis.");
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'id_supplier' => ['required', 'integer', 'exists:supplier,id_supplier'],
            'no_nota' => ['required', 'string', 'max:50'],
            'tanggal_pembelian' => ['required', 'date', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_bahan_baku' => ['required', 'integer', 'exists:bahan_baku,id_bahan_baku'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.harga_beli' => ['required', 'numeric', 'min:1'],
        ], [
            'items.required' => 'Nomor nota dan baris bahan baku wajib diisi.',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        try {
            $pembelian = Pembelian::catat($data, $request->user());
        } catch (TransaksiGagal $e) {
            return back()->withInput()->with('pesan_error', $e->getMessage());
        }

        return redirect()->route('pembelian.index')
            ->with('pesan_sukses', "Pembelian {$pembelian->no_nota} berhasil dicatat dan dijurnal otomatis.");
    }
}
