<?php

namespace App\Http\Controllers;

use App\Models\Beban;
use App\Models\Coa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BebanController extends Controller
{
    public function index()
    {
        return view('beban.index', [
            'daftarBeban' => Beban::with(['jurnalDebit.akun', 'user'])->latest('tanggal_beban')->latest('id_beban')->get(),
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
        $beban->load(['user', 'jurnal.akun']);

        return view('beban.show', compact('beban'));
    }

    public function edit(Beban $beban)
    {
        return view('beban.create', [
            'beban' => $beban->load('jurnalDebit'),
            // Akun lama tetap tersedia walau kini bukan akun beban operasional aktif.
            'daftarAkunBeban' => Coa::akunBebanOperasional()->orWhere('kode_akun', $beban->jurnalDebit?->kode_akun)->orderBy('kode_akun')->get(),
        ]);
    }

    public function update(Request $request, Beban $beban)
    {
        $data = $this->validasi($request, $beban);
        Beban::catat($data, $request->user(), $beban);

        return redirect()->route('beban.show', $beban)
            ->with('pesan_sukses', "Beban '{$data['nama_beban']}' berhasil diperbarui dan jurnalnya dihitung ulang.");
    }

    private function validasi(Request $request, ?Beban $beban = null): array
    {
        $akunBoleh = Coa::akunBebanOperasional()->pluck('kode_akun')->push($beban?->jurnalDebit?->kode_akun)->filter()->all();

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

        Beban::catat($data, $request->user());

        return redirect()->route('beban.index')
            ->with('pesan_sukses', "Beban operasional '{$data['nama_beban']}' berhasil dicatat dan dijurnal otomatis.");
    }
}
