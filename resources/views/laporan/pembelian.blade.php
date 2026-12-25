@extends('layouts.app')

@section('title', 'Laporan Pembelian')
@section('breadcrumb', 'Owner / Laporan / Pembelian')

@section('content')
    @php
        $dataNota = $daftar->mapWithKeys(fn ($p) => [$p->id_pembelian => [
            'no' => $p->no_nota, 'supplier' => $p->supplier->nama_supplier, 'tanggal' => $p->tanggal_pembelian->translatedFormat('d F Y'),
            'total' => rupiah($p->total_pembelian), 'jurnal' => route('laporan.jurnal', ['periode' => 'custom', 'dari' => $p->tanggal_pembelian->toDateString(), 'sampai' => $p->tanggal_pembelian->toDateString(), 'cari' => $p->no_nota]),
            'item' => $p->detail->map(fn ($d) => ['bahan' => $d->bahanBaku->nama_bahan_baku, 'qty' => angka($d->qty, 3) . ' ' . ($d->konversi?->nama_satuan ?? $d->bahanBaku?->satuan ?? ''), 'subtotal' => rupiah($d->subtotal)])->all(),
        ]]);
    @endphp

    <div x-data="{ buka: {{ $bukaId && $dataNota->has($bukaId) ? $bukaId : 'null' }}, nota: @js($dataNota) }" @keydown.escape.window="buka = null">
        <div class="mb-5">
            <h2 class="text-[26px] font-bold text-ink">Laporan Pembelian</h2>
            <p class="text-[14px] text-muted mt-1">Klik thumbnail untuk melihat foto nota asli.</p>
        </div>

        <x-filter-periode :periode="$periode" :keep="['cari']">
            <select name="supplier" class="h-10 px-3 rounded-btn border border-line text-[14px] bg-surface">
                <option value="">Semua Supplier</option>
                @foreach ($daftarSupplier as $s)
                    <option value="{{ $s->id_supplier }}" @selected($idSupplier === $s->id_supplier)>{{ $s->nama_supplier }}</option>
                @endforeach
            </select>
        </x-filter-periode>

        <div class="grid grid-cols-2 gap-5 mb-6 max-w-3xl">
            <x-kartu-kpi label="Total Pembelian" ikon="package" :nilai="rupiah($total)" :catatan="$jumlah . ' nota'" />
            <x-kartu-kpi label="Supplier Aktif" ikon="truck" :nilai="$supplierAktif" catatan="Periode ini" />
        </div>

        <div class="bg-surface border border-line rounded-card overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-subtle text-[12px] font-semibold text-muted uppercase">
                    <tr><th class="px-5 py-3">No. Nota</th><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Supplier</th><th class="px-5 py-3">Dicatat oleh</th><th class="px-5 py-3 text-right">Total</th><th class="px-5 py-3 text-center">Nota</th></tr>
                </thead>
                <tbody class="divide-y divide-line text-[14px]">
                    @forelse ($daftar as $p)
                        <tr class="h-12 hover:bg-page/50">
                            <td class="px-5 font-bold text-ink">{{ $p->no_nota }}</td>
                            <td class="px-5 text-muted">{{ $p->tanggal_pembelian->translatedFormat('d M Y') }}</td>
                            <td class="px-5">{{ $p->supplier->nama_supplier }}</td>
                            <td class="px-5 text-muted">{{ $p->user->name }}</td>
                            <td class="px-5 text-right font-semibold">{{ rupiah($p->total_pembelian) }}</td>
                            <td class="px-5 text-center">
                                <button type="button" @click="buka = {{ $p->id_pembelian }}" class="w-9 h-9 rounded-btn border border-line hover:border-primary-500 text-primary-600 inline-flex items-center justify-center" aria-label="Lihat nota {{ $p->no_nota }}">
                                    <i data-lucide="file-text" class="w-4 h-4"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-muted">Belum ada pembelian pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($daftar->hasPages())
            <div class="mt-4 flex items-center justify-between text-[13px] text-muted">
                <span>Menampilkan {{ $daftar->firstItem() }}–{{ $daftar->lastItem() }} dari {{ $daftar->total() }} nota</span>
                {{ $daftar->links('pagination.rembo') }}
            </div>
        @endif

        {{-- Pratinjau nota --}}
        <div x-show="buka" x-cloak x-transition.opacity class="no-print fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-6" @click.self="buka = null">
            <div class="bg-surface rounded-card shadow-xl w-full max-w-3xl p-6" role="dialog" aria-modal="true">
                <template x-if="buka && nota[buka]">
                    <div>
                        <h3 class="text-[18px] font-bold text-ink" x-text="'Nota ' + nota[buka].no + ' · ' + nota[buka].supplier"></h3>
                        <p class="text-[13px] text-muted mt-0.5" x-text="nota[buka].tanggal"></p>
                        <div class="grid grid-cols-2 gap-6 mt-5">
                            <div>
                                <p class="text-[13px] font-semibold text-ink mb-2">Foto nota asli</p>
                                <div class="h-64 rounded-btn border-2 border-dashed border-line bg-subtle flex flex-col items-center justify-center text-center px-6">
                                    <i data-lucide="image-off" class="w-8 h-8 text-muted"></i>
                                    <p class="mt-2 text-[13px] text-muted">Foto nota belum tersedia. Unggah bukti nota belum didukung pada pencatatan pembelian.</p>
                                </div>
                            </div>
                            <div>
                                <p class="text-[13px] font-semibold text-ink mb-2">Rincian item</p>
                                <table class="w-full text-[14px]">
                                    <thead class="text-[12px] text-muted uppercase"><tr><th class="py-2 text-left">Bahan</th><th class="py-2 text-right">Qty</th><th class="py-2 text-right">Subtotal</th></tr></thead>
                                    <tbody class="divide-y divide-line">
                                        <template x-for="i in nota[buka].item"><tr><td class="py-2" x-text="i.bahan"></td><td class="py-2 text-right" x-text="i.qty"></td><td class="py-2 text-right" x-text="i.subtotal"></td></tr></template>
                                    </tbody>
                                    <tfoot><tr class="border-t-2 border-line font-bold"><td class="py-2" colspan="2">Total</td><td class="py-2 text-right" x-text="nota[buka].total"></td></tr></tfoot>
                                </table>
                            </div>
                        </div>
                        <div class="flex justify-end gap-3 mt-6">
                            <button type="button" @click="buka = null" class="px-5 h-10 rounded-btn border border-line text-[14px] font-semibold">Tutup</button>
                            <a :href="nota[buka].jurnal" class="px-5 h-10 rounded-btn bg-primary-500 hover:bg-primary-600 text-white text-[14px] font-semibold inline-flex items-center">Lihat Jurnal</a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>document.addEventListener('alpine:initialized', () => window.lucide && lucide.createIcons());</script>
@endpush
