@extends('layouts.app')

@section('title', 'Buku Besar')
@section('breadcrumb', 'Owner / Akuntansi / Buku Besar')

@section('content')
    <div class="no-print mb-5">
        <h2 class="text-[26px] font-bold text-ink">Buku Besar</h2>
        <p class="text-[14px] text-muted mt-1">Mutasi tiap akun dengan saldo berjalan, dari saldo awal periode.</p>
    </div>

    <x-filter-periode :periode="$periode">
        <select name="akun" class="h-10 px-3 rounded-btn border border-line text-[14px] bg-surface min-w-[220px]" aria-label="Akun">
            <option value="">Semua Akun</option>
            @foreach ($daftarAkun as $a)
                <option value="{{ $a->kode_akun }}" @selected($pilih && $a->kode_akun === $pilih->kode_akun)>{{ $a->kode_akun }} {{ $a->nama_akun }}</option>
            @endforeach
        </select>
    </x-filter-periode>

    @php
        $garis = 'border border-ink/70';
        $tglAwal = $periode->dari->format('d/m/Y');
    @endphp

    {{-- Format buku besar standar: satu bagian per akun (Tanggal | Keterangan | Debit | Kredit | Saldo) --}}
    <div class="bg-surface border border-line rounded-card p-6">
        <table class="w-full border-collapse text-[14px]">
            <thead>
                {{-- Satu sel digabung (merge) dan rata tengah: tiga baris judul tanpa garis pemisah --}}
                <tr class="bg-primary-600 text-white">
                    <th colspan="5" class="{{ $garis }} px-3 py-4 text-center font-bold leading-snug">
                        <p>AGC REMBO</p>
                        <p>Buku Besar</p>
                        <p>Periode {{ $periode->label() }}</p>
                    </th>
                </tr>
            </thead>

            @forelse ($buku as $b)
                <tbody class="break-inside-avoid">
                    <tr class="bg-neutral-200/70 font-bold">
                        <td class="{{ $garis }} px-3 py-1.5">Akun {{ $b->akun->kode_akun }}</td>
                        <td colspan="4" class="{{ $garis }} px-3 py-1.5">{{ $b->akun->nama_akun }}</td>
                    </tr>
                    <tr class="bg-neutral-100 font-bold text-center">
                        <td class="{{ $garis }} px-3 py-1.5 w-32">Tanggal</td>
                        <td class="{{ $garis }} px-3 py-1.5">Keterangan</td>
                        <td class="{{ $garis }} px-3 py-1.5 w-36">Debit</td>
                        <td class="{{ $garis }} px-3 py-1.5 w-36">Kredit</td>
                        <td class="{{ $garis }} px-3 py-1.5 w-40">Saldo</td>
                    </tr>
                    <tr>
                        <td class="{{ $garis }} px-3 py-1.5 whitespace-nowrap">{{ $tglAwal }}</td>
                        <td class="{{ $garis }} px-3 py-1.5 italic text-muted">Saldo awal</td>
                        <td class="{{ $garis }}"></td>
                        <td class="{{ $garis }}"></td>
                        <td class="{{ $garis }} px-3 py-1.5 text-right whitespace-nowrap">{{ angka($b->saldoAwal, 0) }}</td>
                    </tr>
                    @foreach ($b->baris as $r)
                        <tr>
                            <td class="{{ $garis }} px-3 py-1.5 whitespace-nowrap">{{ \Carbon\Carbon::parse($r->tgl)->format('d/m/Y') }}</td>
                            <td class="{{ $garis }} px-3 py-1.5">{{ $r->lawan_akun ?? $r->ket }}</td>
                            <td class="{{ $garis }} px-3 py-1.5 text-right whitespace-nowrap">{{ $r->debit > 0 ? angka($r->debit, 0) : '' }}</td>
                            <td class="{{ $garis }} px-3 py-1.5 text-right whitespace-nowrap">{{ $r->kredit > 0 ? angka($r->kredit, 0) : '' }}</td>
                            <td class="{{ $garis }} px-3 py-1.5 text-right whitespace-nowrap">{{ angka($r->saldo, 0) }}</td>
                        </tr>
                    @endforeach
                    <tr class="bg-primary-50 font-bold">
                        <td colspan="2" class="{{ $garis }} px-3 py-1.5">Saldo akhir</td>
                        <td class="{{ $garis }} px-3 py-1.5 text-right whitespace-nowrap">{{ angka($b->totalDebit, 0) }}</td>
                        <td class="{{ $garis }} px-3 py-1.5 text-right whitespace-nowrap">{{ angka($b->totalKredit, 0) }}</td>
                        <td class="{{ $garis }} px-3 py-1.5 text-right whitespace-nowrap">{{ angka($b->saldoAkhir, 0) }}</td>
                    </tr>
                    <tr><td colspan="5" class="h-4"></td></tr>
                </tbody>
            @empty
                <tbody>
                    <tr><td colspan="5" class="{{ $garis }} px-3 py-10 text-center text-muted">Belum ada akun bersaldo atau bermutasi pada periode ini.</td></tr>
                </tbody>
            @endforelse
        </table>

        @if ($disembunyikan > 0)
            <p class="no-print mt-3 text-[12px] text-muted">{{ $disembunyikan }} akun tanpa saldo awal dan tanpa mutasi pada periode ini tidak ditampilkan. Pilih akunnya di dropdown untuk melihatnya.</p>
        @endif
    </div>
@endsection
