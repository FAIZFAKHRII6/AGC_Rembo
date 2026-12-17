@extends('layouts.app')

@section('title', 'Bahan Baku')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-[16px] font-bold text-ink">Daftar Bahan Baku</h3>
        <a href="{{ route('master.bahan.create') }}" class="px-4 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">+ Tambah Bahan Baku Baru</a>
    </div>

    <div class="bg-surface border border-line rounded-card overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex flex-wrap items-center justify-between gap-3">
            <span class="text-[13px] text-muted">
                {{ $daftarBahan->count() }}{{ $daftarBahan->count() !== $totalBahan ? ' dari ' . $totalBahan : '' }} bahan · {{ $jumlahKritis }} kritis · {{ $jumlahMenipis }} menipis.
                Stok bertambah lewat Pembelian dan berkurang otomatis saat penjualan.
            </span>
            <form method="GET" action="{{ route('master.bahan') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-muted absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama bahan…" class="h-9 w-52 pl-9 pr-3 rounded-btn border border-line text-[13px]">
                </div>
                <select name="kondisi" class="h-9 px-3 rounded-btn border border-line text-[13px] bg-surface" disabled>
                    <option value="">Semua Kondisi</option>
                    @foreach (['kritis' => 'Kritis', 'menipis' => 'Menipis', 'aman' => 'Aman'] as $k => $l)<option value="{{ $k }}" @selected($kondisi === $k)>{{ $l }}</option>@endforeach
                </select>
                <button type="submit" class="h-9 px-4 rounded-btn bg-primary-600 hover:bg-primary-500 text-white text-[13px] font-bold">Terapkan</button>
                @if ($cari !== '' || $kondisi)
                    <a href="{{ route('master.bahan') }}" class="text-[13px] font-semibold text-primary-600 hover:underline">Reset</a>
                @endif
            </form>
        </div>

        <table class="w-full text-left">
            <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                <tr>
                    <th class="px-5 py-3">Nama Bahan Baku</th>
                    <th class="px-5 py-3 text-right">Stok</th>
                    <th class="px-5 py-3 text-right">Batas Minimum</th>
                    <th class="px-5 py-3 text-right">Harga Rata-Rata</th>
                    <th class="px-5 py-3 text-right">Nilai Persediaan</th>
                    <th class="px-5 py-3 text-center">Dipakai di</th>
                    <th class="px-5 py-3 text-center">Kondisi</th>
                    <th class="px-5 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line text-[14px]">
                @forelse ($daftarBahan as $b)
                    <tr class="h-12 hover:bg-page/50">
                        <td class="px-5 py-2 font-bold text-ink">{{ $b->nama_bahan_baku }}</td>
                        <td class="px-5 py-2 text-right font-semibold text-ink whitespace-nowrap">{{ number_format($b->stok, 3, ',', '.') }} {{ $b->satuan }}</td>
                        <td class="px-5 py-2 text-right text-muted whitespace-nowrap">{{ number_format($b->stok_minimum, 3, ',', '.') }} {{ $b->satuan }}</td>
                        <td class="px-5 py-2 text-right whitespace-nowrap">{{ rupiah($b->harga_rata_rata) }}</td>
                        <td class="px-5 py-2 text-right font-bold text-ink whitespace-nowrap">{{ rupiah($b->stok * $b->harga_rata_rata) }}</td>
                        <td class="px-5 py-2 text-center text-muted">{{ $b->resep_count ? $b->resep_count . ' resep' : '–' }}</td>
                        <td class="px-5 py-2 text-center">
                            <span @class([
                                'px-2.5 py-1 rounded-full text-[12px] font-bold',
                                'bg-danger-50 text-danger-700' => $b->isKritis(),
                                'bg-secondary-50 text-secondary-700' => $b->isMenipis() && ! $b->isKritis(),
                                'bg-success-50 text-success-700' => ! $b->isMenipis(),
                            ])>{{ $b->isKritis() ? 'Kritis' : ($b->isMenipis() ? 'Menipis' : 'Aman') }}</span>
                        </td>
                        <td class="px-5 py-2 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <a href="{{ route('master.bahan.show', $b->id_bahan_baku) }}" class="px-2.5 py-1 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle text-ink">Lihat</a>
                                <a href="{{ route('master.bahan.edit', $b->id_bahan_baku) }}" class="px-2.5 py-1 rounded-btn border border-primary-500 text-[12px] font-bold text-primary-600 hover:bg-primary-50">Edit</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-8 text-center text-muted">{{ $totalBahan ? 'Tidak ada bahan baku yang cocok dengan pencarian.' : 'Belum ada data bahan baku yang tersimpan.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
