@extends('layouts.app')

@section('title', 'Riwayat Mutasi Stok')
@section('breadcrumb', 'Owner / Laporan / Persediaan / ' . $bahan->nama_bahan_baku)

@section('content')
    <div class="flex items-start justify-between mb-5">
        <div>
            <h2 class="text-[26px] font-bold text-ink">Kartu Stok</h2>
            <p class="text-[14px] text-muted mt-1">Riwayat masuk–keluar per bahan baku. Klik referensi untuk membuka transaksi asal.</p>
        </div>
        <a href="{{ route('laporan.persediaan') }}" class="no-print h-10 px-4 rounded-btn border border-line hover:bg-subtle text-[14px] font-semibold flex items-center gap-2"><i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali</a>
    </div>

    <div class="bg-surface border border-line rounded-card p-5 mb-6 flex items-center justify-between">
        <div>
            <div class="flex items-center gap-3">
                <h3 class="text-[20px] font-bold text-ink">{{ $bahan->nama_bahan_baku }}</h3>
                <span @class([
                    'px-3 py-0.5 rounded-full text-[12px] font-bold',
                    'bg-danger-50 text-danger-700' => $bahan->isKritis(),
                    'bg-secondary-50 text-secondary-700' => $bahan->isMenipis() && ! $bahan->isKritis(),
                    'bg-success-50 text-success-700' => ! $bahan->isMenipis(),
                ])>{{ $bahan->isKritis() ? 'Kritis' : ($bahan->isMenipis() ? 'Menipis' : 'Aman') }}</span>
            </div>
            <p class="text-[13px] text-muted mt-1">Satuan {{ $bahan->satuan }} · Stok minimum {{ angka($bahan->stok_minimum, 2) }} {{ $bahan->satuan }}</p>
        </div>
        <p class="text-[22px] font-bold text-ink">Stok: {{ angka($bahan->stok, 2) }} {{ $bahan->satuan }}</p>
    </div>

    <x-filter-periode :periode="$periode" />

    @php($sat = $bahan->satuan)
    <div class="bg-surface border border-line rounded-card overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-subtle text-[12px] font-semibold text-muted uppercase">
                <tr><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Jenis</th><th class="px-5 py-3">Referensi</th><th class="px-5 py-3 text-right">Masuk</th><th class="px-5 py-3 text-right">Keluar</th><th class="px-5 py-3 text-right">Saldo</th></tr>
            </thead>
            <tbody class="divide-y divide-line text-[14px]">
                <tr class="h-11 bg-page/60">
                    <td class="px-5">{{ $periode->dari->translatedFormat('d M Y') }}</td>
                    <td class="px-5 text-muted">Saldo awal</td><td class="px-5 text-muted">–</td><td></td><td></td>
                    <td class="px-5 text-right font-semibold">{{ angka($saldoAwal, 2) }} {{ $sat }}</td>
                </tr>
                @foreach ($baris as $g)
                    <tr class="h-11 hover:bg-page/50">
                        <td class="px-5">{{ \Carbon\Carbon::parse($g->tgl)->translatedFormat('d M Y') }}</td>
                        <td class="px-5">
                            <span @class(['px-2.5 py-0.5 rounded-full text-[12px] font-semibold', 'bg-success-50 text-success-700' => $g->masuk > 0, 'bg-primary-50 text-primary-600' => $g->keluar > 0])>{{ $g->jenis }} {{ $g->masuk > 0 ? '+' : '−' }}</span>
                        </td>
                        <td class="px-5 font-medium">
                            <a href="{{ route('laporan.jurnal', ['periode' => 'custom', 'dari' => $g->tgl, 'sampai' => $g->tgl, 'cari' => $g->ref]) }}" class="text-primary-600 hover:underline">{{ $g->ref }}</a>
                        </td>
                        <td class="px-5 text-right text-success-700">{{ $g->masuk > 0 ? angka($g->masuk, 2) . ' ' . $sat : '' }}</td>
                        <td class="px-5 text-right text-danger-700">{{ $g->keluar > 0 ? angka($g->keluar, 2) . ' ' . $sat : '' }}</td>
                        <td class="px-5 text-right font-semibold">{{ angka($g->saldo, 2) }} {{ $sat }}</td>
                    </tr>
                @endforeach
                @if ($baris->isEmpty())
                    <tr><td colspan="6" class="px-5 py-8 text-center text-muted">Tidak ada pergerakan stok pada periode ini.</td></tr>
                @endif
            </tbody>
        </table>
    </div>
@endsection
