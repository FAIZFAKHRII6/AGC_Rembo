@props(['status' => 'menunggu'])
@php
    $kode = strtolower((string) ($status ?: 'menunggu'));
    [$kelas, $teks] = match ($kode) {
        'terverifikasi' => ['bg-success-50 text-success-700', 'Terverifikasi'],
        'ditolak' => ['bg-danger-50 text-danger-700', 'Ditolak'],
        default => ['bg-secondary-50 text-secondary-700', 'Menunggu'],
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-[12px] font-semibold {$kelas}"]) }}>{{ $teks }}</span>
