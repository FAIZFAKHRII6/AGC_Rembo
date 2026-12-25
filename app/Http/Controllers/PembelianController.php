<?php

namespace App\Http\Controllers;

use App\Exceptions\TransaksiGagal;
use App\Models\BahanBaku;
use App\Models\KonversiSatuan;
use App\Models\Pembelian;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PembelianController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        if (! in_array($status, ['menunggu', 'terverifikasi', 'ditolak'], true)) {
            $status = null;
        }

        $pembelian = Pembelian::with(['supplier', 'user'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('tanggal_pembelian')
            ->get();

        return view('pembelian.index', compact('pembelian', 'status'));
    }

    public function create()
    {
        return view('pembelian.create', [
            'daftarSupplier' => Supplier::orderBy('nama_supplier')->get(),
            'daftarBahan' => BahanBaku::with('konversiSatuan')->orderBy('nama_bahan_baku')->get(),
        ]);
    }

    public function show(Pembelian $pembelian)
    {
        $pembelian->load(['supplier', 'user', 'verifikator', 'detail.bahanBaku', 'detail.konversi', 'jurnal']);

        return view('pembelian.show', compact('pembelian'));
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'id_supplier' => ['required', 'integer', 'exists:supplier,id_supplier'],
            'no_nota' => ['required', 'string', 'max:50'],
            'tanggal_pembelian' => ['required', 'date', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_bahan_baku' => ['required', 'integer', 'exists:bahan_baku,id_bahan_baku'],
            'items.*.konversi_satuan_id' => ['nullable', 'integer', 'exists:konversi_satuan,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.harga_beli' => ['required', 'numeric', 'min:1'],
        ], [
            'items.required' => 'Nomor nota dan baris bahan baku wajib diisi.',
        ]);

        foreach ($data['items'] as $i => $it) {
            $kId = $it['konversi_satuan_id'] ?? null;
            if ($kId !== null && $kId !== '') {
                $cocok = KonversiSatuan::where('id', $kId)
                    ->where('bahan_baku_id', $it['id_bahan_baku'])
                    ->exists();
                if (! $cocok) {
                    throw ValidationException::withMessages([
                        "items.{$i}.konversi_satuan_id" => 'Satuan konversi tidak sesuai dengan bahan baku yang dipilih.',
                    ]);
                }
            }
        }

        return $data;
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
            ->with('pesan_sukses', "Nota {$pembelian->no_nota} tersimpan. Menunggu verifikasi Owner.");
    }
}
