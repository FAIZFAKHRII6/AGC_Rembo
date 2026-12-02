@extends('layouts.app')

@section('title', 'Persediaan Bahan Baku')
@section('breadcrumb', 'Owner / Laporan / Persediaan')

@section('content')
    <div class="flex items-start justify-between mb-5">
        <div>
            <h2 class="text-[26px] font-bold text-ink">Persediaan Bahan Baku</h2>
            <p class="text-[14px] text-muted mt-1">Klik nama bahan untuk melihat riwayat mutasi stok.</p>
        </div>
        <div class="no-print flex items-center gap-3">
            <button type="button" onclick="window.print()" class="h-10 px-4 rounded-btn border border-primary-500 text-primary-600 hover:bg-primary-50 text-[14px] font-semibold flex items-center gap-2"><i data-lucide="download" class="w-4 h-4"></i> Unduh PDF</button>
            <button type="button" onclick="window.print()" class="h-10 px-4 rounded-btn border border-line hover:bg-subtle text-[14px] font-medium flex items-center gap-2"><i data-lucide="printer" class="w-4 h-4"></i> Cetak</button>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-5 mb-6">
        <x-kartu-kpi label="Nilai Persediaan" ikon="archive" :nilai="rupiah($nilaiPersediaan)" :catatan="$jumlahBahan . ' bahan baku'" />
        <x-kartu-kpi label="Stok Kritis" ikon="triangle-alert" :nilai="$kritis->count() . ' bahan'"
                     :catatan="$kritis->isEmpty() ? 'Tidak ada' : $kritis->pluck('nama_bahan_baku')->join(', ')" :kelas="$kritis->isEmpty() ? 'text-muted' : 'text-danger-700'" />
        <x-kartu-kpi label="Stok Menipis" ikon="trending-down" :nilai="$menipis->count() . ' bahan'"
                     :catatan="$menipis->isEmpty() ? 'Tidak ada' : $menipis->pluck('nama_bahan_baku')->join(', ')" :kelas="$menipis->isEmpty() ? 'text-muted' : 'text-secondary-700'" />
    </div>

    <div class="bg-surface border border-line rounded-card overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-subtle text-[12px] font-semibold text-muted uppercase">
                <tr><th class="px-5 py-3">Bahan</th><th class="px-5 py-3">Satuan</th><th class="px-5 py-3 text-right">Stok Saat Ini</th><th class="px-5 py-3 text-right">Stok Minimum</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Nilai Persediaan</th></tr>
            </thead>
            <tbody class="divide-y divide-line text-[14px]">
                @foreach ($daftar as $b)
                    <tr class="h-12 hover:bg-page/50">
                        <td class="px-5"><a href="{{ route('laporan.mutasi-stok', $b->id_bahan_baku) }}" class="font-semibold text-ink hover:text-primary-600 hover:underline">{{ $b->nama_bahan_baku }}</a></td>
                        <td class="px-5 text-muted">{{ $b->satuan }}</td>
                        <td class="px-5 text-right">{{ angka($b->stok, 2) }}</td>
                        <td class="px-5 text-right text-muted">{{ angka($b->stok_minimum, 2) }}</td>
                        <td class="px-5">
                            <span @class([
                                'px-3 py-0.5 rounded-full text-[12px] font-bold',
                                'bg-danger-50 text-danger-700' => $b->isKritis(),
                                'bg-secondary-50 text-secondary-700' => $b->isMenipis() && ! $b->isKritis(),
                                'bg-success-50 text-success-700' => ! $b->isMenipis(),
                            ])>{{ $b->isKritis() ? 'Kritis' : ($b->isMenipis() ? 'Menipis' : 'Aman') }}</span>
                        </td>
                        <td class="px-5 text-right font-semibold">{{ rupiah($b->stok * $b->harga_rata_rata) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4 flex items-center justify-between text-[13px] text-muted">
        <span>Menampilkan {{ $daftar->firstItem() }}–{{ $daftar->lastItem() }} dari {{ $daftar->total() }} bahan</span>
        {{ $daftar->links('pagination.rembo') }}
    </div>
@endsection
