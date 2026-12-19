@extends('layouts.app')

@section('title', 'Jurnal Umum')
@section('breadcrumb', 'Owner / Akuntansi / Jurnal Umum')

@section('content')
    <div class="no-print mb-5">
        <h2 class="text-[26px] font-bold text-ink">Jurnal Umum</h2>
        <p class="text-[14px] text-muted mt-1">Dibuat otomatis dari transaksi penjualan, pembelian, dan beban.</p>
    </div>

    <x-filter-periode :periode="$periode" :keep="['cari']" />

    @if ($cari !== '')
        <p class="no-print mb-4 text-[13px] text-muted">Menyaring bukti <span class="font-semibold text-ink">{{ $cari }}</span> · <a href="{{ request()->fullUrlWithQuery(['cari' => null]) }}" class="text-primary-600 hover:underline">Hapus saringan</a></p>
    @endif

    @php
        // Tahun hanya ditulis pada tanggal bila periode melewati pergantian tahun
        $formatTgl = $periode->dari->year === $periode->sampai->year ? 'j F' : 'j F Y';
        $garis = 'border border-ink/70';
    @endphp

    {{-- Format jurnal umum standar: Tanggal | Keterangan | Debit | Kredit --}}
    <div class="bg-surface border border-line rounded-card p-6">
        <table class="w-full border-collapse text-[14px]">
            <thead>
                {{-- Judul: satu sel digabung (merge) dan rata tengah, sama seperti Buku Besar --}}
                <tr class="bg-primary-600 text-white">
                    <th colspan="5" class="{{ $garis }} px-3 py-4 text-center font-bold leading-snug">
                        <p>AGC REMBO</p>
                        <p>Jurnal Umum</p>
                        <p>Periode {{ $periode->label() }}</p>
                    </th>
                </tr>
                <tr class="bg-neutral-100 font-bold text-center">
                    <th class="{{ $garis }} px-3 py-1.5 w-40">Tanggal</th>
                    <th class="{{ $garis }} px-3 py-1.5">Keterangan</th>
                    <th class="{{ $garis }} px-3 py-1.5 w-28">Kode Akun</th>
                    <th class="{{ $garis }} px-3 py-1.5 w-44">Debit (Rp)</th>
                    <th class="{{ $garis }} px-3 py-1.5 w-44">Kredit (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($paginator as $urut => $grup)
                    @php
                        $awal = $grup->first();
                        $latar = $urut % 2 === 1 ? 'bg-neutral-200/70' : 'bg-white';
                    @endphp
                    @foreach ($grup as $i => $r)
                        <tr class="{{ $latar }}">
                            @if ($i === 0)
                                <td rowspan="{{ $grup->count() + 1 }}" class="{{ $garis }} {{ $latar }} px-3 text-center align-middle">
                                    <p class="text-ink">{{ \Carbon\Carbon::parse($awal->tgl)->translatedFormat($formatTgl) }}</p>
                                </td>
                            @endif
                            <td class="{{ $garis }} px-3 py-1.5 text-ink {{ $r->kredit > 0 ? 'pl-8' : '' }}">{{ $r->nama_akun }}</td>
                            <td class="{{ $garis }} px-3 py-1.5 text-center text-muted">{{ $r->kode_akun }}</td>
                            <td class="{{ $garis }} px-3 py-1.5 text-right whitespace-nowrap">{{ $r->debit > 0 ? rupiah($r->debit) : '' }}</td>
                            <td class="{{ $garis }} px-3 py-1.5 text-right whitespace-nowrap">{{ $r->kredit > 0 ? rupiah($r->kredit) : '' }}</td>
                        </tr>
                    @endforeach
                    {{-- Uraian transaksi (catatan di bawah kedua sisi jurnal) --}}
                    @php
                        $isPenjualan = $awal->sumber === 'penjualan';
                        $daftarMenu = $isPenjualan ? ($menuNota[$awal->no_ref] ?? collect()) : collect();
                        $rincian = $isPenjualan ? ($rincianHpp[$awal->no_ref] ?? collect()) : collect();
                        $teksMenu = $daftarMenu->map(fn ($d) => $d->qty . '× ' . ($d->menu->nama_menu ?? '-'))->implode(', ');
                    @endphp
                    <tr class="{{ $latar }}">
                        <td class="{{ $garis }} px-3 py-1 text-[12px] italic text-muted">
                            ({{ $awal->ket }}) <span class="font-semibold not-italic text-ink ml-1">{{ $awal->no_ref }}</span> <span class="ml-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-semibold not-italic">{{ ucfirst($awal->sumber) }}</span>@if ($teksMenu !== '') {{ $teksMenu }}@endif
                            @if ($rincian->isNotEmpty())
                                <details class="mt-1 not-italic">
                                    <summary class="cursor-pointer text-primary-600 hover:underline font-medium">Lihat rincian HPP</summary>
                                    <table class="mt-2 w-full border-collapse text-[12px] bg-white">
                                        <thead>
                                            <tr class="bg-neutral-100 text-left">
                                                <th class="{{ $garis }} px-2 py-1">Bahan baku</th>
                                                <th class="{{ $garis }} px-2 py-1 text-right">Jumlah pakai</th>
                                                <th class="{{ $garis }} px-2 py-1 text-right">Harga rata-rata / satuan</th>
                                                <th class="{{ $garis }} px-2 py-1 text-right">Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($rincian as $item)
                                                <tr>
                                                    <td class="{{ $garis }} px-2 py-1">{{ $item->bahanBaku->nama_bahan ?? '-' }}</td>
                                                    <td class="{{ $garis }} px-2 py-1 text-right">{{ number_format((float) $item->jumlah_pakai, 2, ',', '.') }} {{ $item->bahanBaku->satuan ?? '' }}</td>
                                                    <td class="{{ $garis }} px-2 py-1 text-right">Rp {{ number_format((float) $item->harga_pokok, 2, ',', '.') }}</td>
                                                    <td class="{{ $garis }} px-2 py-1 text-right">Rp {{ number_format((float) $item->subtotal, 2, ',', '.') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr class="font-bold bg-primary-50">
                                                <td colspan="3" class="{{ $garis }} px-2 py-1">Total HPP (= debit Harga Pokok Penjualan)</td>
                                                <td class="{{ $garis }} px-2 py-1 text-right">Rp {{ number_format((float) $rincian->sum('subtotal'), 0, ',', '.') }}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </details>
                            @endif
                        </td>
                        <td class="{{ $garis }}"></td>
                        <td class="{{ $garis }}"></td>
                        <td class="{{ $garis }}"></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="{{ $garis }} px-3 py-10 text-center text-muted">Belum ada jurnal pada periode ini.</td></tr>
                @endforelse
            </tbody>
            @if ($paginator->total() > 0)
                <tfoot>
                    <tr class="font-bold bg-primary-50">
                        <td colspan="3" class="{{ $garis }} px-3 py-2.5 text-right">
                            Total seluruh periode
                            <span @class(['ml-2 px-3 py-0.5 rounded-full text-[12px]', 'bg-success-50 text-success-700' => abs($totalDebit - $totalKredit) < 0.01, 'bg-danger-50 text-danger-700' => abs($totalDebit - $totalKredit) >= 0.01])>{{ abs($totalDebit - $totalKredit) < 0.01 ? 'Balance' : 'Tidak balance' }}</span>
                        </td>
                        <td class="{{ $garis }} px-3 py-2.5 text-right whitespace-nowrap">{{ rupiah($totalDebit) }}</td>
                        <td class="{{ $garis }} px-3 py-2.5 text-right whitespace-nowrap">{{ rupiah($totalKredit) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <div class="mt-4 flex items-center justify-between text-[13px] text-muted">
        <span>Menampilkan {{ $paginator->count() }} dari {{ number_format($paginator->total(), 0, ',', '.') }} jurnal</span>
        {{ $paginator->links('pagination.rembo') }}
    </div>
@endsection
