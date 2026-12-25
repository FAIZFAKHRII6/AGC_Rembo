@extends('layouts.app')

@section('title', $bahanEdit ? 'Ubah Bahan Baku' : 'Tambah Bahan Baku')

@section('content')
    <div class="bg-surface border border-line rounded-card p-6">
        <form action="{{ $bahanEdit ? route('master.bahan.update', $bahanEdit->id_bahan_baku) : route('master.bahan.store') }}" method="POST" class="space-y-6">
            @csrf
            @if ($bahanEdit) @method('PUT') @endif

            <div class="grid grid-cols-3 gap-5">
                <div>
                    <label for="nama_bahan_baku" class="text-[13px] font-bold text-ink">Nama Bahan Baku</label>
                    <input id="nama_bahan_baku" type="text" name="nama_bahan_baku" value="{{ old('nama_bahan_baku', $bahanEdit->nama_bahan_baku ?? '') }}" maxlength="100" required placeholder="Contoh: Daging Ayam Fillet" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="satuan" class="text-[13px] font-bold text-ink">Satuan</label>
                    <select id="satuan" name="satuan" required @disabled(isset($bahanEdit)) class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]{{ isset($bahanEdit) ? ' bg-subtle text-muted' : '' }}">
                        <option value=""></option>
                        @foreach (['kg' => 'Kilogram (kg)', 'gram' => 'Gram (g)', 'liter' => 'Liter (L)', 'ml' => 'Mililiter (ml)', 'pcs' => 'Pcs / Butir / Buah'] as $k => $l)
                            <option value="{{ $k }}" @selected(old('satuan', $bahanEdit->satuan ?? 'kg') === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="harga_rata_rata" class="text-[13px] font-bold text-ink">Harga Rata-Rata (Rp per satuan)</label>
                    <input id="harga_rata_rata" type="text" inputmode="decimal" data-uang autocomplete="off" name="harga_rata_rata" value="{{ old('harga_rata_rata', $bahanEdit->harga_rata_rata ?? 0) }}" required @readonly(isset($bahanEdit)) placeholder="Contoh: 45000" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]{{ isset($bahanEdit) ? ' bg-subtle text-muted' : '' }}">
                    <p class="mt-1 text-[11px] text-muted">Dasar hitungan HPP dan nilai persediaan; diperbarui otomatis saat ada pembelian.</p>
                </div>
                <div>
                    <label for="stok" class="text-[13px] font-bold text-ink">Stok Saat Ini</label>
                    <input id="stok" type="number" step="0.001" min="0" name="stok" value="{{ old('stok', $bahanEdit->stok ?? 0) }}" required @readonly(isset($bahanEdit)) class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]{{ isset($bahanEdit) ? ' bg-subtle text-muted' : '' }}">
                    <p class="mt-1 text-[11px] text-muted">Normalnya berubah lewat Pembelian dan penjualan.</p>
                </div>
                <div>
                    <label for="stok_minimum" class="text-[13px] font-bold text-ink">Batas Minimum Stok</label>
                    <input id="stok_minimum" type="number" step="0.001" min="0" name="stok_minimum" value="{{ old('stok_minimum', $bahanEdit->stok_minimum ?? 0) }}" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                    <p class="mt-1 text-[11px] text-muted">Di bawah batas ini bahan berstatus Menipis; di bawah separuhnya, Kritis.</p>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('master.bahan') }}" class="px-5 py-2.5 bg-subtle border border-line rounded-btn text-[14px] font-bold">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">{{ $bahanEdit ? 'Simpan Perubahan' : 'Simpan Bahan Baku' }}</button>
            </div>
        </form>
    </div>
@endsection
