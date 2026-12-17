@extends('layouts.app')

@section('title', isset($pembelian) ? 'Edit Pembelian Bahan' : 'Catat Pembelian Bahan')

@section('content')
    @php
        $bahanAwal = $daftarBahan->first();
        $edit = isset($pembelian);
        $itemAwal = $edit
            ? $pembelian->detail->map(fn ($d) => ['id_bahan_baku' => $d->id_bahan_baku, 'qty' => (float) $d->qty, 'harga_beli' => (float) $d->harga_beli])->values()
            : collect([['id_bahan_baku' => $bahanAwal->id_bahan_baku ?? '', 'qty' => 1, 'harga_beli' => (float) ($bahanAwal->harga_rata_rata ?? 0)]]);
    @endphp
    <div x-data='{ items: @json($itemAwal) }' class="bg-surface border border-line rounded-card p-6">
        <form action="{{ $edit ? route('pembelian.update', $pembelian) : route('pembelian.store') }}" method="POST" class="space-y-6">
            @csrf
            @if ($edit) @method('PUT') @endif
            @if ($edit)
                <p class="text-[13px] text-muted">Mengubah nota ini akan menarik stok lama, mencatat stok baru, dan menghitung ulang jurnalnya otomatis.</p>
            @endif
            <div class="grid grid-cols-3 gap-5">
                <div>
                    <label for="id_supplier" class="text-[13px] font-bold text-ink">Supplier Mitra</label>
                    <select id="id_supplier" name="id_supplier" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" required>
                        <option value=""></option>
                        @foreach ($daftarSupplier as $s)
                            <option value="{{ $s->id_supplier }}" @selected(old('id_supplier', $pembelian->id_supplier ?? null) == $s->id_supplier)>{{ $s->nama_supplier }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="no_nota" class="text-[13px] font-bold text-ink">Nomor Nota Supplier</label>
                    <input id="no_nota" type="text" name="no_nota" value="{{ old('no_nota', $pembelian->no_nota ?? '') }}" placeholder="Contoh: INV-SUP-091" maxlength="50" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="tanggal_pembelian" class="text-[13px] font-bold text-ink">Tanggal Pembelian</label>
                    <input id="tanggal_pembelian" type="date" name="tanggal_pembelian" value="{{ old('tanggal_pembelian', isset($pembelian) ? $pembelian->tanggal_pembelian->toDateString() : today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
            </div>

            <div>
                <div class="flex justify-between items-center mb-2">
                    <h4 class="text-[15px] font-bold text-ink">Bahan Baku Dibeli</h4>
                    <button type="button" @click="items.push({ id_bahan_baku: {{ $bahanAwal->id_bahan_baku ?? "''" }}, qty: 1, harga_beli: 0 })" class="text-[13px] font-bold text-primary-600">+ Tambah Baris</button>
                </div>
                <table class="w-full text-left border border-line rounded-card overflow-hidden">
                    <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                        <tr><th class="px-4 py-3">Bahan Baku</th><th class="px-4 py-3 w-32">Kuantitas</th><th class="px-4 py-3 w-40 text-right">Harga Beli</th><th class="px-4 py-3 w-40 text-right">Subtotal</th><th class="px-4 py-3 w-16 text-center">Baris</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[14px]">
                        <template x-for="(b, idx) in items" :key="idx">
                            <tr>
                                <td class="px-4 py-2">
                                    <select :name="'items[' + idx + '][id_bahan_baku]'" x-model.number="b.id_bahan_baku" class="w-full h-9 rounded-btn border border-line text-[14px]" required>
                                        <option value=""></option>
                                        @foreach ($daftarBahan as $bb)
                                            <option value="{{ $bb->id_bahan_baku }}">{{ $bb->nama_bahan_baku }} ({{ $bb->satuan }})</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-4 py-2"><input type="number" step="1" :name="'items[' + idx + '][qty]'" x-model.number="b.qty" min="1" required class="w-full h-9 text-center rounded-btn border border-line text-[14px]"></td>
                                <td class="px-4 py-2"><input type="text" inputmode="decimal" data-uang autocomplete="off" :name="'items[' + idx + '][harga_beli]'" x-model="b.harga_beli" required class="w-full h-9 text-right rounded-btn border border-line text-[14px]"></td>
                                <td class="px-4 py-2 text-right font-bold" x-text="'Rp ' + Number(b.qty * b.harga_beli).toLocaleString('id-ID')"></td>
                                <td class="px-4 py-2 text-center"><button type="button" @click="if (items.length > 1) items.splice(idx, 1)" class="text-danger-700" aria-label="Hapus baris">&times;</button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ $edit ? route('pembelian.show', $pembelian) : route('pembelian.index') }}" class="px-5 py-2.5 bg-subtle border border-line rounded-btn text-[14px] font-bold">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">{{ $edit ? 'Simpan Perubahan' : 'Simpan Pembelian & Jurnal' }}</button>
            </div>
        </form>
    </div>
@endsection
