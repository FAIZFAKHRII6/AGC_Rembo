@extends('layouts.app')

@section('title', 'Detail Beban')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="{{ route('beban.index') }}" class="text-[13px] text-muted hover:text-ink">&larr; Kembali ke riwayat</a>
            <div class="flex items-center gap-3 mt-1">
                <h2 class="text-[22px] font-bold text-ink">{{ $beban->nama_beban }}</h2>
                <x-label-status :status="$beban->status" />
            </div>
        </div>
    </div>

    <div class="space-y-6">
        @if (($beban->status ?? 'menunggu') === 'ditolak')
            <div class="bg-danger-50 border border-danger-200 rounded-card p-4 text-[14px] text-danger-700">
                <p class="font-bold">Transaksi Ditolak</p>
                <p class="mt-1">Alasan: {{ $beban->alasan_ditolak ?: '-' }}</p>
            </div>
        @endif

        <div class="bg-surface border border-line rounded-card p-6 grid grid-cols-5 gap-x-8 gap-y-4 text-[14px]">
            <div><p class="text-[12px] font-bold text-muted uppercase">Tanggal</p><p class="mt-1 text-ink">{{ $beban->tanggal_beban->translatedFormat('d F Y') }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Akun</p><p class="mt-1 text-ink">{{ $beban->akun?->nama_akun ?? $beban->jurnalDebit?->akun?->nama_akun ?? '-' }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Pencatat</p><p class="mt-1 text-ink">{{ $beban->user->name }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Total</p><p class="mt-1 font-bold text-ink">{{ rupiah($beban->total) }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Status</p><p class="mt-1"><x-label-status :status="$beban->status" /></p></div>
        </div>

        <x-tabel-jurnal :baris="$beban->jurnal" />
    </div>
@endsection
