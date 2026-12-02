@extends('layouts.app')

@section('title', $judul)

@section('content')
    <div class="p-8 bg-surface border border-line rounded-card text-center">
        <h3 class="text-[18px] font-bold text-ink">Modul {{ $judul }}</h3>
        <p class="text-[14px] text-muted mt-1">Modul ini belum tersedia. Gunakan navigasi di sidebar untuk mengakses fitur akuntansi dan operasional AGC Rembo.</p>
    </div>
@endsection
