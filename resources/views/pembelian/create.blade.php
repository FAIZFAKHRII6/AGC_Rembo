@extends('layouts.app')

@section('title', 'Catat Pembelian Bahan')

@section('content')
    @php
        $bahanAwal = $daftarBahan->first();
        $dataBahan = $daftarBahan->map(fn ($b) => [
            'id' => $b->id_bahan_baku,
            'nama' => $b->nama_bahan_baku,
            'satuan' => $b->satuan,
            'konversi' => $b->konversiSatuan->map(fn ($k) => [
                'id' => $k->id,
                'nama' => $k->nama_satuan,
                'faktor' => (float) $k->faktor,
            ])->values(),
        ])->values();
        $oldItems = old('items');
        $itemAwal = is_array($oldItems) && count($oldItems)
            ? collect($oldItems)->map(fn ($it) => [
                'id_bahan_baku' => $it['id_bahan_baku'] ?? '',
                'konversi_id' => $it['konversi_satuan_id'] ?? '',
                'qty' => (float) ($it['qty'] ?? 1),
                'harga_beli' => (float) ($it['harga_beli'] ?? 0),
            ])->values()
            : collect([[
                'id_bahan_baku' => $bahanAwal->id_bahan_baku ?? '',
                'konversi_id' => '',
                'qty' => 1,
                'harga_beli' => (float) ($bahanAwal->harga_rata_rata ?? 0),
            ]]);
    @endphp
    <div x-data="formPembelian(@js(['bahan' => $dataBahan, 'items' => $itemAwal, 'bahanAwalId' => $bahanAwal->id_bahan_baku ?? '']))" class="bg-surface border border-line rounded-card p-6">
        <form action="{{ route('pembelian.store') }}" method="POST" x-data="{ sedangSimpan: false }" @submit="if (sedangSimpan) { $event.preventDefault(); } else { sedangSimpan = true; }" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label for="id_supplier" class="text-[13px] font-bold text-ink">Supplier Mitra</label>
                    <select id="id_supplier" name="id_supplier" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" required>
                        <option value=""></option>
                        @foreach ($daftarSupplier as $s)
                            <option value="{{ $s->id_supplier }}" @selected((string) old('id_supplier') === (string) $s->id_supplier)>{{ $s->nama_supplier }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="no_nota" class="text-[13px] font-bold text-ink">Nomor Nota Supplier</label>
                    <input id="no_nota" type="text" name="no_nota" value="{{ old('no_nota', '') }}" placeholder="Contoh: INV-SUP-091" maxlength="50" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="tanggal_pembelian" class="text-[13px] font-bold text-ink">Tanggal Pembelian</label>
                    <input id="tanggal_pembelian" type="date" name="tanggal_pembelian" value="{{ old('tanggal_pembelian', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
            </div>

            <div>
                <div class="flex justify-between items-center mb-2">
                    <h4 class="text-[15px] font-bold text-ink">Bahan Baku Dibeli</h4>
                    <button type="button" @click="tambahBaris()" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center px-2 text-[13px] font-bold text-primary-600">+ Tambah Baris</button>
                </div>
                <div class="border border-line rounded-card overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                            <tr><th class="px-4 py-3">Bahan Baku</th><th class="px-4 py-3 w-32">Kuantitas</th><th class="px-4 py-3 w-28">Satuan</th><th class="px-4 py-3 w-40 text-right">Harga Beli</th><th class="px-4 py-3 w-40 text-right">Subtotal</th><th class="px-4 py-3 w-16 text-center">Baris</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line text-[14px]">
                            <template x-for="(b, idx) in items" :key="idx">
                                <tr>
                                    <td class="px-4 py-2">
                                        <select :name="'items[' + idx + '][id_bahan_baku]'" x-model.number="b.id_bahan_baku" @change="b.konversi_id = ''" class="w-full h-9 rounded-btn border border-line text-[14px]" required>
                                            <option value=""></option>
                                            @foreach ($daftarBahan as $bb)
                                                <option value="{{ $bb->id_bahan_baku }}" :selected="b.id_bahan_baku == {{ $bb->id_bahan_baku }}">{{ $bb->nama_bahan_baku }} ({{ $bb->satuan }})</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-4 py-2"><input type="number" step="0.001" :name="'items[' + idx + '][qty]'" x-model.number="b.qty" min="0.001" required class="w-full h-9 text-center rounded-btn border border-line text-[14px]"></td>
                                    <td class="px-4 py-2">
                                        <input type="hidden" :name="'items[' + idx + '][konversi_satuan_id]'" :value="b.konversi_id">
                                        <template x-if="opsiSatuan(b).length > 1">
                                            <select x-model="b.konversi_id" class="w-full h-9 rounded-btn border border-line text-[14px]">
                                                <template x-for="o in opsiSatuan(b)" :key="String(o.id)">
                                                    <option :value="o.id" :selected="String(b.konversi_id) === String(o.id)" x-text="o.nama"></option>
                                                </template>
                                            </select>
                                        </template>
                                        <template x-if="opsiSatuan(b).length <= 1">
                                            <span class="text-muted text-[14px]" x-text="satuanTeks(b)"></span>
                                        </template>
                                    </td>
                                    <td class="px-4 py-2"><input type="text" inputmode="decimal" data-uang autocomplete="off" :name="'items[' + idx + '][harga_beli]'" x-model="b.harga_beli" required class="w-full h-9 text-right rounded-btn border border-line text-[14px]"></td>
                                    <td class="px-4 py-2 text-right font-bold" x-text="'Rp ' + ((Number(b.qty) || 0) * (Number(b.harga_beli) || 0)).toLocaleString('id-ID')"></td>
                                    <td class="px-4 py-2 text-center"><button type="button" @click="if (items.length > 1) items.splice(idx, 1)" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center text-danger-700" aria-label="Hapus baris">&times;</button></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('pembelian.index') }}" class="px-5 py-2.5 bg-subtle border border-line rounded-btn text-[14px] font-bold">Batal</a>
                <button type="submit" :disabled="sedangSimpan" class="px-6 py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500 disabled:opacity-50" x-text="sedangSimpan ? 'Menyimpan...' : 'Simpan Pembelian & Jurnal'">Simpan Pembelian &amp; Jurnal</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        function formPembelian(awal) {
            return {
                bahan: awal.bahan,
                items: awal.items,
                tambahBaris() {
                    this.items.push({ id_bahan_baku: awal.bahanAwalId, konversi_id: '', qty: 1, harga_beli: 0 });
                },
                cariBahan(b) {
                    return this.bahan.find(x => x.id == b.id_bahan_baku);
                },
                opsiSatuan(b) {
                    const bb = this.cariBahan(b);
                    if (!bb) return [];
                    return [{ id: '', nama: bb.satuan, faktor: 1 }, ...(bb.konversi || [])];
                },
                satuanTeks(b) {
                    const bb = this.cariBahan(b);
                    return bb ? bb.satuan : '–';
                }
            };
        }
    </script>
@endpush
