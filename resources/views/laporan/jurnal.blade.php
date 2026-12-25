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

    {{-- Format jurnal umum standar: Tanggal | Akun | Ref | Debit | Kredit --}}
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
                    <th class="{{ $garis }} px-3 py-1.5">Akun</th>
                    <th class="{{ $garis }} px-3 py-1.5 w-28">Ref</th>
                    <th class="{{ $garis }} px-3 py-1.5 w-44">Debit</th>
                    <th class="{{ $garis }} px-3 py-1.5 w-44">Kredit</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($paginator as $urut => $grup)
                    @php
                        $awal = $grup->first();
                        $latar = $urut % 2 === 1 ? 'bg-neutral-200/70' : 'bg-white';
                        if (strtolower((string) $awal->sumber) === 'penjualan') {
                            $hppSide = $grup->filter(fn ($x) => str_contains(strtolower($x->nama_akun), 'harga pokok') || str_contains(strtolower($x->nama_akun), 'persediaan bahan'))
                                ->sortBy(fn ($x) => $x->debit > 0 ? 0 : 1)
                                ->values();
                            $revSide = $grup->reject(fn ($x) => str_contains(strtolower($x->nama_akun), 'harga pokok') || str_contains(strtolower($x->nama_akun), 'persediaan bahan'))
                                ->sortBy(fn ($x) => $x->debit > 0 ? 0 : 1)
                                ->values();
                            $barisUrut = $revSide->concat($hppSide)->values();
                        } else {
                            $barisUrut = $grup->sortBy(fn ($x) => $x->debit > 0 ? 0 : 1)->values();
                        }
                        $rincian = $rincianHpp[$awal->no_ref] ?? collect();
                        $daftarMenu = $menuNota[$awal->no_ref] ?? collect();
                    @endphp
                    @foreach ($barisUrut as $i => $r)
                        <tr class="{{ $latar }}">
                            @if ($i === 0)
                                <td rowspan="{{ $barisUrut->count() + 1 }}" class="{{ $garis }} {{ $latar }} px-3 text-center align-middle">
                                    <p class="text-ink">{{ \Carbon\Carbon::parse($awal->tgl)->format('d/m/Y') }}</p>
                                </td>
                            @endif
                            <td class="{{ $garis }} px-3 py-1.5 text-ink {{ $r->kredit > 0 ? 'pl-8' : '' }}">{{ $r->nama_akun }}</td>
                            <td class="{{ $garis }} px-3 py-1.5 text-center text-muted">{{ $r->kode_akun }}</td>
                            <td class="{{ $garis }} px-3 py-1.5 text-right whitespace-nowrap">{{ $r->debit > 0 ? 'Rp' . number_format((float) $r->debit, 0, ',', '.') : '' }}</td>
                            <td class="{{ $garis }} px-3 py-1.5 text-right whitespace-nowrap">{{ $r->kredit > 0 ? 'Rp' . number_format((float) $r->kredit, 0, ',', '.') : '' }}</td>
                        </tr>
                    @endforeach
                    {{-- Uraian transaksi (catatan di bawah kedua sisi jurnal) --}}
                    <tr class="{{ $latar }}">
                        <td class="{{ $garis }} px-3 py-1 text-[12px] italic text-muted">
                            ({{ $awal->ket }}) <span class="font-semibold not-italic text-ink ml-1">{{ $awal->no_ref }}</span> <span class="ml-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-semibold not-italic">{{ ucfirst($awal->sumber) }}</span>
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
                            Total
                            <span @class(['ml-2 px-3 py-0.5 rounded-full text-[12px]', 'bg-emerald-100 text-emerald-800' => abs($totalDebit - $totalKredit) < 0.01, 'bg-rose-100 text-rose-800' => abs($totalDebit - $totalKredit) >= 0.01])>{{ abs($totalDebit - $totalKredit) < 0.01 ? 'Balance' : 'Tidak balance' }}</span>
                        </td>
                        <td class="{{ $garis }} px-3 py-2.5 text-right whitespace-nowrap">{{ 'Rp' . number_format((float) $totalDebit, 0, ',', '.') }}</td>
                        <td class="{{ $garis }} px-3 py-2.5 text-right whitespace-nowrap">{{ 'Rp' . number_format((float) $totalKredit, 0, ',', '.') }}</td>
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
