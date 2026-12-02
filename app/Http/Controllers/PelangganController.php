<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $idEdit = (int) $request->query('edit', 0);
        $pelangganEdit = $idEdit ? Pelanggan::find($idEdit) : null;

        $lihat = ($idLihat = (int) $request->query('lihat', 0)) ? Pelanggan::find($idLihat) : null;

        return view('master.pelanggan', [
            'lihat' => $lihat,
            'daftarPelanggan' => Pelanggan::orderBy('nama_pelanggan')->get(),
            'pelangganEdit' => $pelangganEdit,
            'editTidakDitemukan' => $idEdit && ! $pelangganEdit,
        ]);
    }

    public function store(Request $request)
    {
        Pelanggan::create($this->validasi($request));

        return redirect()->route('pelanggan.index')->with('pesan_sukses', 'Pelanggan berhasil ditambahkan.');
    }

    public function update(Request $request, Pelanggan $pelanggan)
    {
        $pelanggan->update($this->validasi($request));

        return redirect()->route('pelanggan.index')->with('pesan_sukses', 'Data pelanggan berhasil diperbarui.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:15'],
            'alamat' => ['nullable', 'string'],
        ]);

        return array_map(fn ($v) => $v === '' ? null : $v, $data);
    }
}
