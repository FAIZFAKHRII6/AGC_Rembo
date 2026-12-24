@extends('layouts.app')

@section('title', 'Dashboard Owner')
@section('breadcrumb', 'Owner / Dashboard')

@section('content')
    {{-- Pemilih periode --}}
    <div class="flex items-center justify-between mb-5">
        <p class="text-[14px] text-muted">Ringkasan <span class="font-semibold text-ink">{{ $bulan->translatedFormat('F Y') }}</span></p>
        <form method="GET" action="{{ route('owner.dashboard') }}" class="flex items-center gap-2">
            <label for="bulan" class="text-[13px] font-medium text-muted">Periode</label>
            <input id="bulan" type="month" name="bulan" value="{{ $bulan->format('Y-m') }}" max="{{ now()->format('Y-m') }}"
                   onchange="this.form.submit()" class="h-9 px-3 rounded-btn border border-line bg-surface text-[13px]">
        </form>
    </div>

    {{-- 4 KPI --}}
    @php
        $kpi = [
            ['Pendapatan', 'wallet', rupiah($ringkasan['pendapatanBersih']),
                $persenPendapatan === null ? 'Belum ada pembanding bulan lalu' : (($persenPendapatan >= 0 ? '+' : '') . angka($persenPendapatan) . '% dari periode lalu'),
                $persenPendapatan === null ? 'text-muted' : ($persenPendapatan >= 0 ? 'text-success-700' : 'text-danger-700')],
            ['Laba Bersih', 'trending-up', rupiah($ringkasan['labaBersih']),
                $marjinBersih === null ? 'Belum ada penjualan' : 'Marjin bersih ' . angka($marjinBersih) . '%',
                $marjinBersih === null ? 'text-muted' : ($ringkasan['labaBersih'] >= 0 ? 'text-success-700' : 'text-danger-700')],
            ['Total Pembelian', 'package', rupiah($totalBeli), $jumlahNotaBeli . ' nota pembelian', 'text-muted'],
            ['Marjin Kotor', 'bar-chart-2', $marjinKotor === null ? '–' : angka($marjinKotor) . '%', 'Pendapatan – HPP', 'text-muted'],
        ];
    @endphp
    <div class="grid grid-cols-4 gap-5 mb-6">
        @foreach ($kpi as [$label, $ikon, $nilai, $catatan, $kelas])
            <div class="bg-surface border border-line rounded-card p-5 shadow-[0_1px_2px_rgba(31,31,31,0.04)]">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-btn bg-primary-50 text-primary-600 flex items-center justify-center"><i data-lucide="{{ $ikon }}" class="w-5 h-5"></i></span>
                    <span class="text-[15px] text-muted">{{ $label }}</span>
                </div>
                <p class="mt-4 text-[28px] font-bold text-ink leading-tight tracking-tight">{{ $nilai }}</p>
                <p class="mt-1.5 text-[13px] {{ $kelas }}">{{ $catatan }}</p>
            </div>
        @endforeach
    </div>

    {{-- Grafik + per channel --}}
    <div class="grid grid-cols-12 gap-6 mb-6">
        <div class="col-span-8 bg-surface border border-line rounded-card p-6">
            <div class="flex items-start justify-between">
                <h3 class="text-[18px] font-bold text-ink">Penjualan Harian</h3>
                <span class="text-[12px] text-muted">{{ ucfirst($grafik['satuan']) }}</span>
            </div>

            @if ($grafik['ada'])
                <svg viewBox="0 0 860 330" class="w-full mt-2" role="img" aria-label="Grafik penjualan harian {{ $bulan->translatedFormat('F Y') }}">
                    @foreach ($grafik['ticks'] as $t)
                        <line x1="{{ $grafik['kiri'] }}" x2="{{ $grafik['kanan'] }}" y1="{{ $t['y'] }}" y2="{{ $t['y'] }}" stroke="#E8E2DA" stroke-width="1"/>
                        <text x="{{ $grafik['kiri'] - 10 }}" y="{{ $t['y'] + 4 }}" text-anchor="end" font-size="13" fill="#757575">{{ $t['label'] }}</text>
                    @endforeach
                    @if (count($grafik['titik']) > 1)
                        <polygon points="{{ $grafik['area'] }}" fill="#F57C00" fill-opacity="0.09"/>
                    @endif
                    <polyline points="{{ $grafik['garis'] }}" fill="none" stroke="#E06A00" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>
                    @php($t = end($grafik['titik']))
                    <circle cx="{{ $t['x'] }}" cy="{{ $t['y'] }}" r="5" fill="#E06A00"/>
                    @foreach ($grafik['titik'] as $i => $p)
                        <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="9" fill="transparent"><title>Tgl {{ $i + 1 }}: {{ rupiah($p['nilai']) }}</title></circle>
                    @endforeach
                    @foreach ($grafik['sumbuX'] as $s)
                        <text x="{{ $s['x'] }}" y="{{ $grafik['bawahY'] + 24 }}" text-anchor="middle" font-size="13" fill="#757575">{{ $s['label'] }}</text>
                    @endforeach
                </svg>
            @else
                <div class="h-[260px] flex items-center justify-center text-[14px] text-muted">Belum ada penjualan pada periode ini.</div>
            @endif
        </div>

        <div class="col-span-4 bg-surface border border-line rounded-card p-6 self-start">
            <h3 class="text-[18px] font-bold text-ink">Penjualan per Channel</h3>
            <div class="mt-4 space-y-4">
                @foreach ($channel as $c)
                    <div>
                        <div class="flex items-baseline justify-between text-[14px]">
                            <span class="text-ink">{{ $c->nama }}</span>
                            <span><span class="font-bold text-ink">{{ rupiah($c->total) }}</span> <span class="ml-3 text-[12px] text-muted">{{ angka($c->persen) }}%</span></span>
                        </div>
                        <div class="mt-1.5 h-2.5 rounded-full bg-line overflow-hidden">
                            <div class="h-full rounded-full bg-primary-500" style="width: {{ $c->persen }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Tiga kartu bawah --}}
    <div class="grid grid-cols-3 gap-6">
        <div class="bg-surface border border-line rounded-card p-6">
            <h3 class="text-[18px] font-bold text-ink">Menu Terlaris</h3>
            <ol class="mt-3">
                @forelse ($menuTerlaris as $i => $m)
                    <li class="flex items-center gap-4 py-3 {{ ! $loop->last ? 'border-b border-line' : '' }}">
                        <span class="w-4 text-[14px] font-bold text-primary-600">{{ $i + 1 }}</span>
                        <span class="flex-1 text-[15px] text-ink">{{ $m->nama_menu }}</span>
                        <span class="text-[13px] text-muted">{{ number_format($m->porsi, 0, ',', '.') }} porsi</span>
                    </li>
                @empty
                    <li class="py-6 text-[14px] text-muted">Belum ada penjualan pada periode ini.</li>
                @endforelse
            </ol>
        </div>

        <div class="bg-surface border border-line rounded-card p-6">
            <h3 class="text-[18px] font-bold text-ink">Stok Kritis</h3>
            <ul class="mt-3">
                @forelse ($stokKritis as $b)
                    <li class="flex items-center justify-between py-3 {{ ! $loop->last ? 'border-b border-line' : '' }}">
                        <div>
                            <p class="text-[15px] font-semibold text-ink">{{ $b->nama_bahan_baku }}</p>
                            <p class="text-[13px] text-muted">{{ angka($b->stok) }} {{ $b->satuan }} (min {{ angka($b->stok_minimum, 0) }})</p>
                        </div>
                        <span @class([
                            'px-3 py-0.5 rounded-full text-[12px] font-bold',
                            'bg-danger-50 text-danger-700' => $b->isKritis(),
                            'bg-secondary-50 text-secondary-700' => ! $b->isKritis(),
                        ])>{{ $b->isKritis() ? 'Kritis' : 'Menipis' }}</span>
                    </li>
                @empty
                    <li class="py-6 text-[14px] text-success-700 font-semibold">Semua persediaan aman.</li>
                @endforelse
            </ul>
        </div>

        <div class="bg-surface border border-line rounded-card p-6">
            <h3 class="text-[18px] font-bold text-ink">Transaksi Dibatalkan</h3>
            <div class="mt-4 border border-line rounded-btn overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-subtle text-[12px] font-semibold text-muted uppercase">
                        <tr><th class="px-4 py-2.5">ID</th><th class="px-4 py-2.5">Waktu</th><th class="px-4 py-2.5 text-right">Total</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[13px]">
                        @forelse ($transaksiDibatalkan ?? [] as $d)
                            <tr class="hover:bg-page/50">
                                <td class="px-4 py-2.5 font-semibold text-primary-600">
                                    <a href="{{ route('verifikasi.show', [$d->jenis, $d->id]) }}" class="hover:underline" title="{{ $d->alasan }}">{{ $d->kode }}</a>
                                </td>
                                <td class="px-4 py-2.5 text-muted">{{ $d->waktu?->translatedFormat('d M Y, H:i') ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-right font-bold text-ink">{{ rupiah($d->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-6 text-center text-[13px] text-muted">Belum ada transaksi ditolak.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
