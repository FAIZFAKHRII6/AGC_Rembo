<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $idEdit = (int) $request->query('edit', 0);
        $supplierEdit = $idEdit ? Supplier::find($idEdit) : null;

        $lihat = ($idLihat = (int) $request->query('lihat', 0)) ? Supplier::find($idLihat) : null;

        return view('master.supplier', [
            'lihat' => $lihat,
            'daftarSupplier' => Supplier::orderBy('nama_supplier')->get(),
            'supplierEdit' => $supplierEdit,
            'editTidakDitemukan' => $idEdit && ! $supplierEdit,
        ]);
    }

    public function store(Request $request)
    {
        Supplier::create($this->validasi($request));

        return redirect()->route('supplier.index')->with('pesan_sukses', 'Supplier berhasil ditambahkan.');
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validasi($request, $supplier));

        return redirect()->route('supplier.index')->with('pesan_sukses', 'Data supplier berhasil diperbarui.');
    }

    private function validasi(Request $request, ?Supplier $supplier = null): array
    {
        $data = $request->validate([
            'nama_supplier' => ['required', 'string', 'max:100',
                Rule::unique('supplier', 'nama_supplier')->ignore($supplier?->id_supplier, 'id_supplier')],
            'no_hp' => ['required', 'string', 'max:15'],
            'alamat' => ['nullable', 'string'],
        ], [
            'nama_supplier.unique' => 'Nama supplier tersebut sudah terdaftar.',
        ]);

        $data['alamat'] = ($data['alamat'] ?? '') === '' ? null : $data['alamat'];

        return $data;
    }
}
