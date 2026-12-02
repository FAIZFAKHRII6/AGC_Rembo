@extends('layouts.app')

@section('title', 'Detail Beban')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="{{ route('beban.index') }}" class="text-[13px] text-muted hover:text-ink">&larr; Kembali ke riwayat</a>
            <h2 class="text-[22px] font-bold text-ink mt-1">{{ $beban->nama_beban }}</h2>
        </div>
        <a href="{{ route('beban.edit', $beban) }}" class="px-4 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">Edit</a>
    </div>

    <div class="space-y-6">
        <div class="bg-surface border border-line rounded-card p-6 grid grid-cols-4 gap-x-8 gap-y-4 text-[14px]">
            <div><p class="text-[12px] font-bold text-muted uppercase">Tanggal</p><p class="mt-1 text-ink">{{ $beban->tanggal_beban->translatedFormat('d F Y') }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Akun</p><p class="mt-1 text-ink">{{ $beban->jurnalDebit?->akun?->nama_akun ?? '-' }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Pencatat</p><p class="mt-1 text-ink">{{ $beban->user->name }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Total</p><p class="mt-1 font-bold text-ink">{{ rupiah($beban->total) }}</p></div>
        </div>

        <x-tabel-jurnal :baris="$beban->jurnal" />
    </div>
@endsection
