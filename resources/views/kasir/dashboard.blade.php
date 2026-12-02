@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-6 flex items-start justify-between gap-4">
        <div>
            <h2 class="text-[26px] font-bold text-ink">Selamat bekerja, {{ $currentUser->namaDepan() }}!</h2>
            <p class="text-[14px] text-muted mt-1">Ringkasan operasional dan transaksi periode {{ $periode->label() }}</p>
        </div>
        <div class="no-print flex items-center gap-3 shrink-0">
            <button type="button" onclick="window.print()" class="h-10 px-4 rounded-btn border border-primary-500 text-primary-600 hover:bg-primary-50 text-[14px] font-semibold flex items-center gap-2"><i data-lucide="download" class="w-4 h-4"></i> Unduh PDF</button>
            <button type="button" onclick="window.print()" class="h-10 px-4 rounded-btn border border-line hover:bg-subtle text-[14px] font-medium flex items-center gap-2"><i data-lucide="printer" class="w-4 h-4"></i> Cetak</button>
        </div>
    </div>

    {{-- 4 KPI --}}
    @php
        $kpi = [
            ['Total Penjualan', 'receipt', rupiah($totalPenjualan),
                $persenNaik === null ? 'Belum ada data ' . $dibanding : ($persenNaik >= 0 ? '+' : '') . angka($persenNaik) . '% dari ' . $dibanding,
                $persenNaik === null ? 'font-medium text-muted' : ($persenNaik >= 0 ? 'font-semibold text-success-700' : 'font-semibold text-danger-700')],
            ['Jumlah Transaksi', 'shopping-cart', $countTrx . ' Nota', "{$countDiTempat} di tempat · {$countOnline} online", 'font-medium text-muted'],
            ['Penjualan Di Tempat', 'store', rupiah($penjualanDiTempat), $countDiTempat . ' nota', 'font-medium text-muted'],
            ['Penjualan Online', 'tablet-smartphone', rupiah($penjualanOnline), $countOnline . ' pesanan', 'font-medium text-muted'],
            ['Bahan Menipis', 'archive', $bahanMenipis . ' Bahan', $bahanMenipis > 0 ? 'Segera lakukan pembelian' : 'Semua persediaan aman', $bahanMenipis > 0 ? 'font-semibold text-danger-700' : 'font-semibold text-success-700'],
        ];
    @endphp
    <div class="grid grid-cols-5 gap-4 mb-6">
        @foreach ($kpi as [$label, $ikon, $nilai, $catatan, $kelasCatatan])
            <div class="bg-surface border border-line rounded-card p-5 h-[148px] flex flex-col justify-between">
                <div class="flex justify-between items-center">
                    <span class="text-[14px] text-muted">{{ $label }}</span>
                    <div class="w-9 h-9 rounded-btn bg-primary-50 text-primary-600 flex items-center justify-center"><i data-lucide="{{ $ikon }}" class="w-5 h-5"></i></div>
                </div>
                <div>
                    <h3 class="text-[22px] font-bold text-ink leading-tight">{{ $nilai }}</h3>
                    <p class="text-[12px] mt-1 {{ $kelasCatatan }}">{{ $catatan }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-2 gap-5 mb-6">
        <a href="{{ route('pembelian.index') }}" class="bg-surface border border-line rounded-card px-5 py-4 flex items-center justify-between hover:border-primary-500 transition-colors">
            <div><p class="text-[14px] text-muted">Pembelian Bahan Baku</p><p class="text-[20px] font-bold text-ink">{{ rupiah($totalPembelian) }}</p></div>
            <span class="text-[13px] text-muted">{{ $countPembelian }} nota</span>
        </a>
        <a href="{{ route('beban.index') }}" class="bg-surface border border-line rounded-card px-5 py-4 flex items-center justify-between hover:border-primary-500 transition-colors">
            <div><p class="text-[14px] text-muted">Pengeluaran Beban</p><p class="text-[20px] font-bold text-ink">{{ rupiah($totalBeban) }}</p></div>
            <span class="text-[13px] text-muted">pada periode ini</span>
        </a>
    </div>

    {{-- 3 Aksi Cepat --}}
    @php
        $aksi = [
            ['penjualan.di-tempat.tambah', 'receipt', 'Penjualan Di Tempat', 'Input pesanan pelanggan langsung'],
            ['penjualan.online', 'tablet-smartphone', 'Penjualan Online', 'Scan struk GoFood/Grab/Shopee (OCR)'],
            ['pembelian.create', 'package', 'Pembelian Bahan', 'Catat restok dari supplier mitra'],
        ];
    @endphp
    <div class="grid grid-cols-3 gap-5 mb-8">
        @foreach ($aksi as [$rute, $ikon, $judul, $sub])
            <a href="{{ route($rute) }}" class="bg-primary-50 border border-primary-100 rounded-card h-[90px] p-4 flex items-center justify-between hover:border-primary-500 transition-colors">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-tile bg-primary-500 text-white flex items-center justify-center"><i data-lucide="{{ $ikon }}" class="w-6 h-6"></i></div>
                    <div><h4 class="text-[16px] font-semibold text-ink">{{ $judul }}</h4><p class="text-[13px] text-muted">{{ $sub }}</p></div>
                </div>
                <i data-lucide="arrow-right" class="w-5 h-5 text-primary-600"></i>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-12 gap-6">
        {{-- Transaksi Terakhir --}}
        <div class="col-span-8 bg-surface border border-line rounded-card overflow-hidden">
            <div class="px-5 py-4 border-b border-line flex justify-between items-center">
                <h3 class="text-[16px] font-bold text-ink">Transaksi Terakhir</h3>
                <div class="flex gap-4">
                    <a href="{{ route('penjualan.di-tempat') }}" class="text-[13px] font-semibold text-primary-600 hover:underline">Penjualan di tempat</a>
                    <a href="{{ route('penjualan.online') }}" class="text-[13px] font-semibold text-primary-600 hover:underline">Penjualan online</a>
                </div>
            </div>
            <table class="w-full text-left">
                <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                    <tr><th class="px-5 py-3">No Nota</th><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Channel</th><th class="px-5 py-3">Metode</th><th class="px-5 py-3 text-right">Total</th><th class="px-5 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-line text-[14px]">
                    @forelse ($transaksiTerakhir as $t)
                        <tr class="h-12 hover:bg-page/50">
                            <td class="px-5 py-2 font-bold text-primary-600">{{ $t->no_nota }}</td>
                            <td class="px-5 py-2 text-muted">{{ $t->tanggal_penjualan->isToday() ? $t->tanggal_penjualan->format('H:i') . ' WIB' : $t->tanggal_penjualan->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-5 py-2"><x-badge-channel :channel="$t->channel" /></td>
                            <td class="px-5 py-2 text-ink">{{ $t->metode_pembayaran }}</td>
                            <td class="px-5 py-2 text-right font-bold text-ink">{{ rupiah($t->total_penjualan) }}</td>
                            <td class="px-5 py-2"><x-aksi-baris :lihat="route('penjualan.show', $t)" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-muted">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Stok Menipis --}}
        <div class="col-span-4 bg-surface border border-line rounded-card p-5 flex flex-col justify-between">
            <div>
                <div class="flex justify-between items-center pb-3 border-b border-line mb-4">
                    <h4 class="text-[15px] font-bold text-ink">Stok Menipis</h4>
                    <span class="text-[12px] text-muted">{{ $stokMenipisList->count() }} bahan kritis</span>
                </div>
                <div class="space-y-3">
                    @if ($stokMenipisList->isEmpty())<p class="text-[14px] text-muted">Semua persediaan aman.</p>@endif
                    @foreach ($stokMenipisList as $sm)
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-[14px] font-semibold text-ink">{{ $sm->nama_bahan_baku }}</p>
                                <p class="text-[12px] text-muted">{{ angka($sm->stok) }} {{ $sm->satuan }} (min {{ angka($sm->stok_minimum) }} {{ $sm->satuan }})</p>
                            </div>
                            <span @class([
                                'px-2 py-0.5 rounded-full text-[11px] font-bold',
                                'bg-danger-50 text-danger-700' => $sm->isKritis(),
                                'bg-secondary-50 text-secondary-700' => ! $sm->isKritis(),
                            ])>{{ $sm->isKritis() ? 'Kritis' : 'Menipis' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="pt-4 border-t border-line mt-4">
                <a href="{{ route('pembelian.create') }}" class="block w-full py-2 text-center rounded-btn border border-primary-500 text-primary-600 text-[14px] font-bold hover:bg-primary-50">Catat Pembelian</a>
            </div>
        </div>
    </div>
@endsection
