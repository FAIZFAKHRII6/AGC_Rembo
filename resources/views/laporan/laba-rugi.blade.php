@extends('layouts.app')

@section('title', 'Laba Rugi')
@section('breadcrumb', 'Owner / Laporan Keuangan / Laba Rugi')

@section('content')
    <div class="no-print mb-5">
        <h2 class="text-[26px] font-bold text-ink">Laba Rugi</h2>
        <p class="text-[14px] text-muted mt-1">Klik nama akun untuk menelusuri Buku Besar.</p>
    </div>

    <x-filter-periode :periode="$periode" :keep="['tab']" />

    <div class="no-print flex gap-2 border-b border-line mb-6">
        @foreach (['laporan' => 'Laporan', 'hpp' => 'Analisis HPP & Marjin'] as $kode => $label)
            <a href="{{ request()->fullUrlWithQuery(['tab' => $kode]) }}"
               @class(['px-4 py-3 text-[15px] -mb-px border-b-2', 'border-primary-500 text-primary-600 font-semibold' => $tab === $kode, 'border-transparent text-muted hover:text-ink' => $tab !== $kode])>{{ $label }}</a>
        @endforeach
    </div>

    @if ($tab === 'laporan')
        @php
            $bb = fn ($kode) => route('laporan.buku-besar', ['akun' => $kode] + $periode->query());
            $sel = 'border border-primary-100 px-4 py-2';
            // Baris data berselang-seling (biru muda / putih); baris judul bagian tidak ikut berselang
            $pita = 0;
            $latar = function () use (&$pita) { return $pita++ % 2 === 0 ? 'bg-primary-50' : 'bg-white'; };
            $rugi = $lr['labaBersih'] < 0;
        @endphp

        <div class="grid grid-cols-[1fr_300px] gap-6 items-start">
            {{-- Format laporan laba rugi standar: label | rincian akun | total --}}
            <div class="bg-surface border border-line rounded-card p-6">
                <div class="bg-primary-600 text-white text-center text-[18px] font-bold leading-snug py-4 mb-4">
                    <p>AGC REMBO</p>
                    <p>Laporan Laba Rugi</p>
                    <p>Periode {{ $periode->label() }}</p>
                </div>

                <table class="w-full border-collapse text-[15px] text-ink">
                    <tbody>
                        {{-- PENDAPATAN --}}
                        <tr><td colspan="3" class="px-4 pt-3 pb-1 font-semibold">Pendapatan</td></tr>
                        @php $k = $latar(); @endphp
                        <tr class="{{ $k }}">
                            <td class="{{ $sel }} font-bold w-[38%]"><a href="{{ $bb('4101') }}" class="hover:underline">Pendapatan Penjualan</a></td>
                            <td class="{{ $sel }} text-right whitespace-nowrap">{{ rupiah($lr['pendapatan']) }}</td>
                            <td class="{{ $sel }} w-[28%]"></td>
                        </tr>
                        @if ($lr['potongan'] != 0)
                            @php $k = $latar(); @endphp
                            <tr class="{{ $k }}">
                                <td class="{{ $sel }} font-bold"><a href="{{ $bb('4102') }}" class="hover:underline">Potongan Penjualan</a></td>
                                <td class="{{ $sel }} text-right whitespace-nowrap">({{ rupiah($lr['potongan']) }})</td>
                                <td class="{{ $sel }}"></td>
                            </tr>
                        @endif
                        @php $k = $latar(); @endphp
                        <tr class="{{ $k }}">
                            <td class="{{ $sel }} font-bold pl-12">Total Pendapatan</td>
                            <td class="{{ $sel }}"></td>
                            <td class="{{ $sel }} text-right whitespace-nowrap">{{ rupiah($lr['pendapatanBersih']) }}</td>
                        </tr>

                        {{-- BEBAN (harga pokok penjualan + beban operasional) --}}
                        <tr><td colspan="3" class="px-4 pt-3 pb-1 font-semibold">Beban</td></tr>
                        @php $k = $latar(); @endphp
                        <tr class="{{ $k }}">
                            <td class="{{ $sel }} font-bold"><a href="{{ $bb('5101') }}" class="hover:underline">Harga Pokok Penjualan</a></td>
                            <td class="{{ $sel }} text-right whitespace-nowrap">{{ rupiah($lr['hpp']) }}</td>
                            <td class="{{ $sel }}"></td>
                        </tr>
                        @foreach ($lr['beban'] as $b)
                            @php $k = $latar(); @endphp
                            <tr class="{{ $k }}">
                                <td class="{{ $sel }} font-bold"><a href="{{ $bb($b['kode']) }}" class="hover:underline">{{ $b['nama'] }}</a></td>
                                <td class="{{ $sel }} text-right whitespace-nowrap">{{ rupiah($b['jumlah']) }}</td>
                                <td class="{{ $sel }}"></td>
                            </tr>
                        @endforeach
                        @php $k = $latar(); @endphp
                        <tr class="{{ $k }}">
                            <td class="{{ $sel }} font-bold pl-12">Total Beban</td>
                            <td class="{{ $sel }}"></td>
                            <td class="{{ $sel }}  text-right whitespace-nowrap">{{ rupiah($lr['hpp'] + $lr['bebanOperasional']) }}</td>
                        </tr>

                        {{-- HASIL --}}
                        @php $k = $latar(); @endphp
                        <tr class="{{ $k }} font-bold">
                            <td class="{{ $sel }}">{{ $rugi ? 'Rugi Bersih' : 'Laba Bersih' }}</td>
                            <td class="{{ $sel }}"></td>
                            <td class="{{ $sel }} text-right whitespace-nowrap {{ $rugi ? 'text-danger-700' : '' }}">{{ rupiah(abs($lr['labaBersih'])) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="no-print space-y-5">
                <x-kartu-kpi label="Laba Kotor" ikon="wallet" :nilai="rupiah($lr['labaKotor'])" catatan="Pendapatan − harga pokok penjualan" />
                <x-kartu-kpi label="Marjin Kotor" ikon="bar-chart-2" :nilai="$marjinKotor === null ? '–' : angka($marjinKotor) . '%'" catatan="Laba kotor ÷ pendapatan" />
                <x-kartu-kpi label="Marjin Bersih" ikon="trending-up" :nilai="$marjinBersih === null ? '–' : angka($marjinBersih) . '%'" catatan="Laba bersih ÷ pendapatan" />
                <x-kartu-kpi label="Beban Operasional Terbesar" ikon="wallet" :nilai="$bebanTerbesar['nama'] ?? '–'"
                             :catatan="$bebanTerbesar ? rupiah($bebanTerbesar['jumlah']) . ' · ' . angka($persenBebanTerbesar) . '% dari beban operasional' : null" />
            </div>
        </div>
    @else
        <div class="bg-surface border border-line rounded-card p-6">
            <h3 class="text-[18px] font-bold text-ink">Analisis HPP &amp; Marjin per Menu</h3>
            <p class="text-[13px] text-muted mt-1">HPP per porsi dihitung dari resep (bill of material) dengan harga rata-rata bahan saat ini. Qty terjual untuk periode {{ $periode->label() }}.</p>

            <div class="mt-5 border border-line rounded-card overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-subtle text-[12px] font-semibold text-muted uppercase">
                        <tr><th class="px-4 py-3">Menu</th><th class="px-4 py-3 text-right">Harga Jual</th><th class="px-4 py-3 text-right">HPP / Porsi</th><th class="px-4 py-3 text-right">Marjin</th><th class="px-4 py-3 text-right">Marjin %</th><th class="px-4 py-3 text-right">Qty Terjual</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[14px]">
                        @foreach ($menu as $m)
                            <tr class="h-11">
                                <td class="px-4 font-semibold text-ink">{{ $m->nama }}</td>
                                <td class="px-4 text-right">{{ rupiah($m->harga) }}</td>
                                <td class="px-4 text-right">{{ rupiah($m->hpp) }}</td>
                                <td class="px-4 text-right">{{ rupiah($m->marjin) }}</td>
                                <td class="px-4 text-right"><span @class(['font-bold', 'text-danger-700' => $m->persen < 30, 'text-success-700' => $m->persen >= 30])>{{ angka($m->persen) }}%</span></td>
                                <td class="px-4 text-right">{{ number_format($m->qty, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($menuMarjinRendah->isNotEmpty())
                <div class="mt-4 p-4 rounded-btn bg-secondary-50 border border-secondary-700/20 text-secondary-700 text-[14px] flex items-start gap-3">
                    <i data-lucide="triangle-alert" class="w-5 h-5 shrink-0"></i>
                    <span>{{ $menuMarjinRendah->pluck('nama')->join(', ', ' dan ') }} memiliki marjin di bawah 30%. Pertimbangkan menaikkan harga atau meninjau resepnya.</span>
                </div>
            @endif
        </div>
    @endif
@endsection
