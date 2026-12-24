<?php

namespace App\Http\Controllers;

use App\Models\Beban;
use App\Models\Coa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BebanController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        if (! in_array($status, ['menunggu', 'terverifikasi', 'ditolak'], true)) {
            $status = null;
        }

        return view('beban.index', [
            'daftarBeban' => Beban::with(['akun', 'jurnalDebit.akun', 'user'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest('tanggal_beban')->latest('id_beban')->get(),
            'status' => $status,
        ]);
    }

    public function create()
    {
        return view('beban.create', [
            'daftarAkunBeban' => Coa::akunBebanOperasional()->orderBy('kode_akun')->get(),
        ]);
    }

    public function show(Beban $beban)
    {
        $beban->load(['user', 'verifikator', 'akun', 'jurnalDebit.akun', 'jurnal.akun']);

        return view('beban.show', compact('beban'));
    }

    private function validasi(Request $request): array
    {
        $akunBoleh = Coa::akunBebanOperasional()->pluck('kode_akun')->all();

        return $request->validate([
            'tanggal_beban' => ['required', 'date', 'before_or_equal:today'],
            'kode_akun' => ['required', Rule::in($akunBoleh)],
            'nama_beban' => ['required', 'string', 'max:150'],
            'total' => ['required', 'numeric', 'min:1'],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $beban = Beban::catat($data, $request->user());

        return redirect()->route('beban.index')
            ->with('pesan_sukses', "Beban '{$beban->nama_beban}' tersimpan. Menunggu verifikasi Owner.");
    }
}
