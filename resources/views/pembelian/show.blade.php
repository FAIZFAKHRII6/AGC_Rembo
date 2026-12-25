@extends('layouts.app')

@section('title', 'Detail Pembelian')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="{{ route('pembelian.index') }}" class="text-[13px] text-muted hover:text-ink">&larr; Kembali ke riwayat</a>
            <div class="flex items-center gap-3 mt-1">
                <h2 class="text-[22px] font-bold text-ink">Nota {{ $pembelian->no_nota }}</h2>
                <x-label-status :status="$pembelian->status" />
            </div>
        </div>
    </div>

    <div class="space-y-6">
        @if (($pembelian->status ?? 'menunggu') === 'ditolak')
            <div class="bg-danger-50 border border-danger-200 rounded-card p-4 text-[14px] text-danger-700">
                <p class="font-bold">Transaksi Ditolak</p>
                <p class="mt-1">Alasan: {{ $pembelian->alasan_ditolak ?: '-' }}</p>
            </div>
        @endif

        <div class="bg-surface border border-line rounded-card p-6 grid grid-cols-5 gap-x-8 gap-y-4 text-[14px]">
            <div><p class="text-[12px] font-bold text-muted uppercase">Tanggal</p><p class="mt-1 text-ink">{{ $pembelian->tanggal_pembelian->translatedFormat('d F Y') }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Supplier</p><p class="mt-1 text-ink">{{ $pembelian->supplier->nama_supplier }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Pencatat</p><p class="mt-1 text-ink">{{ $pembelian->user->name }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Total</p><p class="mt-1 font-bold text-ink">{{ rupiah($pembelian->total_pembelian) }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Status</p><p class="mt-1"><x-label-status :status="$pembelian->status" /></p></div>
        </div>

        <div class="bg-surface border border-line rounded-card overflow-hidden">
            <div class="px-5 py-4 border-b border-line"><h3 class="text-[16px] font-bold text-ink">Bahan Baku Dibeli</h3></div>
            <table class="w-full text-left">
                <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                    <tr><th class="px-5 py-3">Bahan Baku</th><th class="px-5 py-3 text-right">Kuantitas</th><th class="px-5 py-3 text-right">Harga Beli</th><th class="px-5 py-3 text-right">Subtotal</th></tr>
                </thead>
                <tbody class="divide-y divide-line text-[14px]">
                    @foreach ($pembelian->detail as $d)
                        <tr>
                            <td class="px-5 py-2.5 font-medium text-ink">{{ $d->bahanBaku->nama_bahan_baku ?? '-' }}</td>
                            <td class="px-5 py-2.5 text-right">{{ angka($d->qty, 3) }} {{ $d->konversi?->nama_satuan ?? $d->bahanBaku?->satuan ?? '' }}</td>
                            <td class="px-5 py-2.5 text-right">{{ rupiah($d->harga_beli) }}</td>
                            <td class="px-5 py-2.5 text-right font-bold">{{ rupiah($d->subtotal) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr class="bg-primary-50 font-bold text-[14px]"><td colspan="3" class="px-5 py-3 text-right">Total Pembelian</td><td class="px-5 py-3 text-right">{{ rupiah($pembelian->total_pembelian) }}</td></tr></tfoot>
            </table>
        </div>

        <x-tabel-jurnal :baris="$pembelian->jurnal" />
    </div>
@endsection
