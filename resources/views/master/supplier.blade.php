@extends('layouts.app')

@section('title', 'Supplier')

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-[22px] font-bold text-ink">Master Data Supplier</h2>
            <p class="text-[14px] text-muted mt-1">Kelola supplier untuk pencatatan pembelian bahan baku.</p>
        </div>

        @if ($editTidakDitemukan)
            <div class="p-4 rounded-btn bg-danger-50 border border-danger-700/20 text-danger-700 text-[14px] font-semibold">Data supplier yang ingin diedit tidak ditemukan.</div>
        @endif

        @if ($lihat)
            <x-panel-lihat :judul="'Detail Supplier: ' . $lihat->nama_supplier" :data="['Nama' => $lihat->nama_supplier, 'Nomor HP' => $lihat->no_hp, 'Alamat' => $lihat->alamat]"
                :statistik="['Jumlah Pembelian' => $lihat->pembelian()->count(), 'Total Pembelian' => rupiah($lihat->pembelian()->sum('total_pembelian'))]"
                :tutup="route('supplier.index')" :edit="route('supplier.index', ['edit' => $lihat->id_supplier])" />
        @endif

        <form action="{{ $supplierEdit ? route('supplier.update', $supplierEdit) : route('supplier.store') }}" method="POST" class="bg-surface border border-line rounded-card p-6">
            @csrf
            @if ($supplierEdit) @method('PUT') @endif
            <h3 class="text-[16px] font-bold text-ink mb-4">{{ $supplierEdit ? 'Ubah Data Supplier' : 'Tambah Supplier' }}</h3>
            <div class="grid grid-cols-3 gap-5">
                <div>
                    <label for="nama_supplier" class="text-[13px] font-bold text-ink">Nama Supplier</label>
                    <input id="nama_supplier" name="nama_supplier" value="{{ old('nama_supplier', $supplierEdit?->nama_supplier) }}" maxlength="100" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="no_hp" class="text-[13px] font-bold text-ink">Nomor HP</label>
                    <input id="no_hp" name="no_hp" type="tel" value="{{ old('no_hp', $supplierEdit?->no_hp) }}" maxlength="15" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="alamat" class="text-[13px] font-bold text-ink">Alamat</label>
                    <input id="alamat" name="alamat" value="{{ old('alamat', $supplierEdit?->alamat) }}" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
            </div>
            <div class="flex justify-end gap-3 mt-5">
                @if ($supplierEdit)
                    <a href="{{ route('supplier.index') }}" class="px-4 py-2 rounded-btn border border-line text-[14px] font-bold">Batal</a>
                @endif
                <button type="submit" class="px-5 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">{{ $supplierEdit ? 'Simpan Perubahan' : 'Tambah Supplier' }}</button>
            </div>
        </form>

        <div class="bg-surface border border-line rounded-card overflow-hidden">
            <div class="px-5 py-4 border-b border-line">
                <h3 class="text-[16px] font-bold text-ink">Daftar Supplier ({{ $daftarSupplier->count() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                        <tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Nomor HP</th><th class="px-5 py-3">Alamat</th><th class="px-5 py-3 text-right">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[14px]">
                        @forelse ($daftarSupplier as $supplier)
                            <tr class="hover:bg-page/50">
                                <td class="px-5 py-3 font-semibold text-ink">{{ $supplier->nama_supplier }}</td>
                                <td class="px-5 py-3 text-muted">{{ $supplier->no_hp ?: '-' }}</td>
                                <td class="px-5 py-3 text-muted">{{ $supplier->alamat ?: '-' }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('supplier.index', ['lihat' => $supplier->id_supplier]) }}" class="px-3 py-1.5 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle">Lihat</a>
                                        <a href="{{ route('supplier.index', ['edit' => $supplier->id_supplier]) }}" class="px-3 py-1.5 rounded-btn border border-primary-500 text-[12px] font-bold text-primary-600 hover:bg-primary-50">Edit</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-muted">Belum ada data supplier.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
