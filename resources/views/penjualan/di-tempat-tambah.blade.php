@extends('layouts.app')

@section('title', isset($penjualan) ? 'Edit Penjualan Di Tempat' : 'Catat Penjualan Di Tempat')

@section('content')
    @php $edit = isset($penjualan); @endphp
    <div x-data="penjualanDiTempat()">
        <form action="{{ $edit ? route('penjualan.update', $penjualan) : route('penjualan.store') }}" method="POST" class="bg-surface border border-line rounded-card p-6 space-y-6" @submit="sebelumKirim($event)">
            @csrf
            @if ($edit)
                @method('PUT')
                <p class="text-[13px] text-muted">Mengubah nota {{ $penjualan->no_nota }}: stok dikembalikan lalu dipotong ulang dan jurnal dihitung ulang otomatis.</p>
            @endif
            <input type="hidden" name="tipe_channel" value="di_tempat">
            <input type="hidden" name="id_channel" value="{{ $channel->id_channel }}">

            <div class="grid grid-cols-2 gap-5">
                <div>
                    <label for="id_pelanggan" class="text-[13px] font-bold text-ink">Pelanggan (Opsional)</label>
                    <select id="id_pelanggan" name="id_pelanggan" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                        <option value="">-- Pelanggan Umum --</option>
                        @foreach ($daftarPelanggan as $pl)
                            <option value="{{ $pl->id_pelanggan }}" @selected(old('id_pelanggan', $penjualan->id_pelanggan ?? null) == $pl->id_pelanggan)>{{ $pl->nama_pelanggan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="metode_pembayaran" class="text-[13px] font-bold text-ink">Metode Pembayaran</label>
                    <select id="metode_pembayaran" name="metode_pembayaran" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" required>
                        <option value=""></option>
                        <option value="Tunai" @selected(old('metode_pembayaran', $penjualan->metode_pembayaran ?? 'Tunai') === 'Tunai')>Tunai (Kas)</option>
                        <option value="QRIS" @selected(old('metode_pembayaran', $penjualan->metode_pembayaran ?? '') === 'QRIS')>QRIS (Bank &amp; QRIS)</option>
                    </select>
                </div>
            </div>

            <div>
                <div class="flex justify-between items-center mb-2">
                    <h4 class="text-[15px] font-bold text-ink">Daftar Menu Pesanan</h4>
                    <button type="button" @click="tambahBaris()" class="text-[13px] font-bold text-primary-600 hover:underline">+ Tambah Penjualan</button>
                </div>
                <div class="border border-line rounded-card overflow-hidden">
                    <table class="w-full text-left">
                        <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                            <tr><th class="px-4 py-3">Menu</th><th class="px-4 py-3 w-32">Kuantitas</th><th class="px-4 py-3 w-40 text-right">Harga Satuan</th><th class="px-4 py-3 w-40 text-right">Subtotal</th><th class="px-4 py-3 w-16 text-center">Baris</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line text-[14px]">
                            <template x-for="(b, idx) in items" :key="b.key">
                                <tr>
                                    <td class="px-4 py-2.5">
                                        <select :name="'items[' + idx + '][id_menu]'" x-model.number="b.id_menu" @change="updateHarga(idx)" class="w-full h-9 px-2 rounded-btn border border-line text-[14px]">
                                            <option value="">-- Pilih Menu --</option>
                                            @foreach ($daftarMenu as $dm)
                                                <option value="{{ $dm->id_menu }}">{{ $dm->nama_menu }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <input type="hidden" :name="'items[' + idx + '][harga_satuan]'" :value="b.harga_satuan">
                                        <input type="number" :name="'items[' + idx + '][qty]'" x-model.number="b.qty" min="1" class="w-full h-9 px-2 rounded-btn border border-line text-[14px] text-center">
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-medium" x-text="formatRupiah(b.harga_satuan)"></td>
                                    <td class="px-4 py-2.5 text-right font-bold" x-text="formatRupiah(b.qty * b.harga_satuan)"></td>
                                    <td class="px-4 py-2.5 text-center">
                                        <button type="button" @click="kurangiBaris(idx)" class="text-muted hover:text-ink font-bold text-[18px] leading-none" aria-label="Kosongkan baris">&times;</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t border-line">
                <div class="w-72 space-y-2">
                    <div class="flex justify-between text-[14px] text-muted"><span>Subtotal:</span><span class="font-bold text-ink" x-text="formatRupiah(hitungSubtotal())"></span></div>
                    <div class="flex justify-between text-[18px] font-bold text-ink pt-2 border-t border-line"><span>Total Pembayaran:</span><span class="text-primary-600" x-text="formatRupiah(hitungTotalNet())"></span></div>
                    <p class="text-[11px] text-muted text-right">Nota final tanpa input uang diterima / kembalian (bukan POS).</p>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ $edit ? route('penjualan.show', $penjualan) : route('penjualan.di-tempat') }}" class="px-5 py-2.5 bg-subtle border border-line rounded-btn text-[14px] font-bold">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">
                    {{ $edit ? 'Simpan Perubahan' : 'Simpan Transaksi & Jurnal Otomatis' }}
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    @php
        $itemAwal = isset($penjualan)
            ? $penjualan->detail->map(fn ($d) => ['id_menu' => $d->id_menu, 'qty' => (int) $d->qty, 'harga_satuan' => (float) $d->harga_satuan])->values()
            : [];
    @endphp
    <script>
        function penjualanDiTempat() {
            const menus = @json($daftarMenu);
            const awal = menus[0];
            let kunci = 0;
            const itemAwal = @json($itemAwal);
            const barisBaru = (id_menu = '', harga = 0, qty = 1) => ({ key: ++kunci, id_menu, qty, harga_satuan: Number(harga) || 0 });

            return {
                items: itemAwal.length
                    ? itemAwal.map(i => barisBaru(i.id_menu, i.harga_satuan, i.qty))
                    : [barisBaru(awal ? awal.id_menu : '', awal ? awal.harga_jual : 0)],
                menus,

                tambahBaris() { this.items.push(barisBaru()); },
                // Baris terakhir tidak dibuang, hanya dikosongkan, supaya form selalu punya satu baris.
                kurangiBaris(idx) { this.items.length > 1 ? this.items.splice(idx, 1) : Object.assign(this.items[0], barisBaru()); },
                updateHarga(idx) {
                    const m = this.menus.find(x => x.id_menu == this.items[idx].id_menu);
                    this.items[idx].harga_satuan = m ? Number(m.harga_jual) : 0;
                },
                itemValid() { return this.items.every(i => i.id_menu && i.qty >= 1); },
                sebelumKirim(e) {
                    if (!this.itemValid()) { e.preventDefault(); alert('Lengkapi menu dan jumlah pada setiap baris dulu.'); }
                },
                hitungSubtotal() { return this.items.reduce((t, i) => t + (i.qty * i.harga_satuan), 0); },
                hitungTotalNet() { return this.hitungSubtotal(); },
                formatRupiah(v) { return 'Rp ' + Number(v || 0).toLocaleString('id-ID'); }
            };
        }
    </script>
@endpush
