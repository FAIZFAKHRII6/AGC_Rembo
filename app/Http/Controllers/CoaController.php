<?php

namespace App\Http\Controllers;

use App\Models\Coa;
use App\Models\Laporan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CoaController extends Controller
{
    public function index(Request $request)
    {
        $kategori = array_key_exists($request->query('kategori'), Coa::PANDUAN) ? $request->query('kategori') : null;
        $cari = trim((string) $request->query('cari'));

        $semua = Coa::orderBy('kode_akun')->get();
        $mutasi = Laporan::mutasiPerAkun();

        $daftar = $semua
            ->when($kategori, fn ($c) => $c->where('kategori', $kategori))
            ->when($cari !== '', fn ($c) => $c->filter(fn ($a) => str_contains(mb_strtolower($a->kode_akun . ' ' . $a->nama_akun), mb_strtolower($cari))))
            ->map(function ($a) use ($mutasi) {
                $r = $mutasi[$a->kode_akun] ?? null;
                $a->saldo = $a->hitungSaldo((float) ($r->d ?? 0), (float) ($r->k ?? 0));

                return $a;
            })->values();

        return view('owner.coa.index', [
            'daftar' => $daftar, 'kategori' => $kategori, 'cari' => $cari,
            'jumlah' => $semua->groupBy('kategori')->map->count(), 'total' => $semua->count(),
        ]);
    }

    public function create()
    {
        return view('owner.coa.form', ['akun' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode_akun' => ['required', 'digits:4', 'unique:coa,kode_akun'],
            'nama_akun' => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::in(array_keys(Coa::PANDUAN))],
        ], [
            'kode_akun.digits' => 'Kode akun harus 4 digit angka, contoh 6106.',
            'kode_akun.unique' => 'Kode akun tersebut sudah dipakai.',
        ]);

        $awalan = Coa::PANDUAN[$data['kategori']][0];
        if (! in_array(substr($data['kode_akun'], 0, 1), $awalan, true)) {
            return back()->withInput()->withErrors([
                'kode_akun' => 'Kode akun ' . $data['kategori'] . ' harus diawali angka ' . implode(' atau ', $awalan) . '.',
            ]);
        }

        // Saldo normal tidak diinput: ditentukan sistem dari kategori sesuai aturan akuntansi.
        Coa::create($data + ['saldo_normal' => Coa::saldoNormalUntuk($data['kategori']), 'saldo_awal' => 0, 'aktif' => true]);

        return redirect()->route('coa.index')->with('pesan_sukses', "Akun {$data['kode_akun']} - {$data['nama_akun']} berhasil ditambahkan.");
    }

    public function edit(Coa $coa)
    {
        return view('owner.coa.form', ['akun' => $coa]);
    }

    public function update(Request $request, Coa $coa)
    {
        $data = $request->validate(['nama_akun' => ['required', 'string', 'max:100']]);
        $coa->update($data);

        return redirect()->route('coa.index')->with('pesan_sukses', 'Nama akun berhasil diperbarui.');
    }

    public function toggle(Coa $coa)
    {
        if ($coa->aktif && in_array($coa->kode_akun, [Coa::KAS, Coa::BANK_QRIS, Coa::SALDO_PLATFORM, Coa::PERSEDIAAN,
            Coa::PENDAPATAN, Coa::POTONGAN_PENJUALAN, Coa::HPP, Coa::KOMISI_PLATFORM], true)) {
            return redirect()->route('coa.index')->with('pesan_error', 'Akun ini dipakai jurnal otomatis dan tidak boleh dinonaktifkan.');
        }

        $coa->update(['aktif' => ! $coa->aktif]);

        return redirect()->route('coa.index')
            ->with('pesan_sukses', "Akun {$coa->kode_akun} " . ($coa->aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }
}
