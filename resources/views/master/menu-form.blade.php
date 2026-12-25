@extends('layouts.app')

@section('title', $menuEdit ? 'Ubah Menu & Resep' : 'Tambah Menu & Resep')

@section('content')
    @php
        $dataBahan = $daftarBahan->map(fn ($b) => [
            'id' => $b->id_bahan_baku,
            'nama' => $b->nama_bahan_baku,
            'satuan' => $b->satuan,
            'harga' => (float) $b->harga_rata_rata,
            'konversi' => $b->konversiSatuan->map(fn ($k) => [
                'id' => $k->id,
                'nama' => $k->nama_satuan,
                'faktor' => (float) $k->faktor,
            ])->values(),
        ])->values();

        // Isi awal baris resep: input lama (bila validasi gagal) → resep tersimpan → satu baris kosong
        $barisResep = old('resep')
            ? collect(old('resep'))->values()->map(fn ($r) => [
                'id' => $r['id_bahan_baku'] ?? '',
                'jumlah' => $r['jumlah_pakai'] ?? 1,
                'konversi_id' => $r['konversi_satuan_id'] ?? '',
            ])->all()
            : ($menuEdit && $menuEdit->resep->isNotEmpty()
                ? $menuEdit->resep->map(fn ($r) => [
                    'id' => $r->id_bahan_baku,
                    'jumlah' => (float) ($r->jumlah_input ?? $r->jumlah_pakai),
                    'konversi_id' => $r->konversi_satuan_id ?? '',
                ])->all()
                : [['id' => '', 'jumlah' => 1, 'konversi_id' => '']]);
    @endphp

    <div x-data="formMenuResep(@js(['bahan' => $dataBahan, 'baris' => $barisResep, 'harga' => (float) old('harga_jual', $menuEdit->harga_jual ?? 0)]))" class="bg-surface border border-line rounded-card p-6">
        <form action="{{ $menuEdit ? route('master.menu.update', $menuEdit->id_menu) : route('master.menu.store') }}" method="POST" class="space-y-6">
            @csrf
            @if ($menuEdit) @method('PUT') @endif

            <div class="grid grid-cols-4 gap-5">
                <div>
                    <label for="nama_menu" class="text-[13px] font-bold text-ink">Nama Menu</label>
                    <input id="nama_menu" type="text" name="nama_menu" value="{{ old('nama_menu', $menuEdit->nama_menu ?? '') }}" maxlength="100" required placeholder="Contoh: Ayam Geprek Rembo" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="kategori_menu" class="text-[13px] font-bold text-ink">Kategori</label>
                    <select id="kategori_menu" name="kategori_menu" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                        <option value=""></option>
                        @foreach (['Makanan' => 'Makanan', 'Minuman' => 'Minuman', 'Tambahan' => 'Tambahan / Side'] as $k => $l)
                            <option value="{{ $k }}" @selected(old('kategori_menu', $menuEdit->kategori_menu ?? 'Makanan') === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="harga_jual" class="text-[13px] font-bold text-ink">Harga Jual (Rp)</label>
                    <input id="harga_jual" type="text" inputmode="decimal" data-uang autocomplete="off" name="harga_jual" x-model="hargaJual" required placeholder="0" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="status" class="text-[13px] font-bold text-ink">Status</label>
                    <select id="status" name="status" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                        <option value=""></option>
                        @foreach (['Tersedia', 'Habis'] as $s)
                            <option value="{{ $s }}" @selected(old('status', $menuEdit->status ?? 'Tersedia') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <div class="flex justify-between items-center mb-2">
                    <div>
                        <h4 class="text-[15px] font-bold text-ink">Komposisi Resep (Per Porsi)</h4>
                        <p class="text-[12px] text-muted">Dipakai menghitung HPP dan memotong stok bahan saat menu terjual.</p>
                    </div>
                    <button type="button" @click="tambahBaris()" class="text-[13px] font-bold text-primary-600">+ Tambah Bahan</button>
                </div>
                <table class="w-full text-left border border-line rounded-card overflow-hidden">
                    <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                        <tr><th class="px-4 py-3">Bahan Baku</th><th class="px-4 py-3 w-36">Jumlah Pakai</th><th class="px-4 py-3 w-24">Satuan</th><th class="px-4 py-3 w-40 text-right">Biaya Bahan</th><th class="px-4 py-3 w-16 text-center">Baris</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[14px]">
                        <template x-for="(r, idx) in baris" :key="r.key">
                            <tr>
                                <td class="px-4 py-2">
                                    <select :name="'resep[' + idx + '][id_bahan_baku]'" x-model.number="r.id" @change="r.konversi_id = ''" class="w-full h-9 rounded-btn border border-line text-[14px]">
                                        <option value="">-- Pilih Bahan Baku --</option>
                                        <template x-for="b in bahan" :key="b.id"><option :value="b.id" x-text="b.nama" :selected="b.id == r.id"></option></template>
                                    </select>
                                </td>
                                <td class="px-4 py-2"><input type="number" step="0.001" min="0.001" :name="'resep[' + idx + '][jumlah_pakai]'" x-model.number="r.jumlah" class="w-full h-9 text-center rounded-btn border border-line text-[14px]"></td>
                                <td class="px-4 py-2">
                                    <input type="hidden" :name="'resep[' + idx + '][konversi_satuan_id]'" :value="r.konversi_id">
                                    <template x-if="opsiSatuan(r).length > 1">
                                        <select x-model="r.konversi_id" class="w-full h-9 px-2 rounded-btn border border-line text-[14px]">
                                            <template x-for="opt in opsiSatuan(r)" :key="String(opt.id)">
                                                <option :value="opt.id" x-text="opt.nama" :selected="String(opt.id) === String(r.konversi_id ?? '')"></option>
                                            </template>
                                        </select>
                                    </template>
                                    <template x-if="opsiSatuan(r).length <= 1">
                                        <span class="text-muted" x-text="satuanDasar(r)"></span>
                                    </template>
                                </td>
                                <td class="px-4 py-2 text-right font-bold" x-text="rupiah(biaya(r))"></td>
                                <td class="px-4 py-2 text-center"><button type="button" @click="kurangiBaris(idx)" class="text-muted hover:text-ink font-bold text-[18px] leading-none" aria-label="Buang baris resep">&times;</button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="p-4 rounded-btn bg-subtle border border-line flex flex-wrap items-center gap-8">
                <div><span class="text-[12px] text-muted block">Harga Jual</span><span class="text-[16px] font-bold text-ink" x-text="rupiah(hargaJual)"></span></div>
                <div><span class="text-[12px] text-muted block">HPP per Porsi</span><span class="text-[16px] font-bold text-amber-700" x-text="rupiah(hpp())"></span></div>
                <div><span class="text-[12px] text-muted block">Margin</span><span class="text-[16px] font-bold" :class="margin() >= 0 ? 'text-success-700' : 'text-danger-700'" x-text="rupiah(margin()) + ' (' + persen() + '%)'"></span></div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('master.menu') }}" class="px-5 py-2.5 bg-subtle border border-line rounded-btn text-[14px] font-bold">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">{{ $menuEdit ? 'Simpan Perubahan' : 'Simpan Menu' }}</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        function formMenuResep(awal) {
            let kunci = 0;
            const baru = (r = { id: '', jumlah: 1, konversi_id: '' }) => ({ key: ++kunci, id: r.id, jumlah: r.jumlah, konversi_id: r.konversi_id ?? '' });

            return {
                bahan: awal.bahan,
                hargaJual: awal.harga,
                baris: awal.baris.map(baru),

                tambahBaris() { this.baris.push(baru()); },
                // Baris terakhir dikosongkan (bukan dibuang) agar form selalu punya satu baris.
                kurangiBaris(idx) { this.baris.length > 1 ? this.baris.splice(idx, 1) : Object.assign(this.baris[0], baru()); },
                cari(r) { return this.bahan.find(b => b.id == r.id); },
                satuanDasar(r) { const b = this.cari(r); return b ? b.satuan : '–'; },
                opsiSatuan(r) {
                    const b = this.cari(r);
                    if (!b) return [];
                    return [{ id: '', nama: b.satuan, faktor: 1 }, ...(b.konversi || [])];
                },
                faktor(r) {
                    const opsi = this.opsiSatuan(r);
                    const pilih = opsi.find(o => String(o.id) === String(r.konversi_id ?? '')) || opsi[0];
                    return pilih ? pilih.faktor : 1;
                },
                biaya(r) { const b = this.cari(r); return b ? (Number(r.jumlah) || 0) * this.faktor(r) * b.harga : 0; },
                hpp() { return this.baris.reduce((t, r) => t + this.biaya(r), 0); },
                margin() { return (Number(this.hargaJual) || 0) - this.hpp(); },
                persen() { return this.hargaJual > 0 ? Math.round(this.margin() / this.hargaJual * 1000) / 10 : 0; },
                rupiah(v) { return (v < 0 ? '-' : '') + 'Rp ' + Math.abs(Math.round(v || 0)).toLocaleString('id-ID'); }
            };
        }
    </script>
@endpush
