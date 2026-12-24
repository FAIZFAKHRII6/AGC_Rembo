@extends('layouts.app')

@section('title', 'Penjualan Di Tempat')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-[16px] font-bold text-ink">Riwayat Penjualan Di Tempat</h3>
        <div class="flex items-center gap-3">
            <form method="GET" action="{{ route('penjualan.di-tempat') }}">
                <select name="status" onchange="this.form.submit()" class="px-3 py-2 bg-surface border border-line rounded-btn text-[14px] text-ink">
                    <option value="">Semua Status</option>
                    <option value="menunggu" @selected(($status ?? '') === 'menunggu')>Menunggu</option>
                    <option value="terverifikasi" @selected(($status ?? '') === 'terverifikasi')>Terverifikasi</option>
                    <option value="ditolak" @selected(($status ?? '') === 'ditolak')>Ditolak</option>
                </select>
            </form>
            <a href="{{ route('penjualan.di-tempat.tambah') }}" class="px-4 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">+ Catat Penjualan Baru</a>
        </div>
    </div>
    <div class="bg-surface border border-line rounded-card overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                <tr><th class="px-5 py-3">No Nota</th><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Pelanggan</th><th class="px-5 py-3">Metode</th><th class="px-5 py-3">Pencatat</th><th class="px-5 py-3 text-right">Total Penjualan</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line text-[14px]">
                @forelse ($penjualan as $p)
                    <tr class="h-12 hover:bg-page/50">
                        <td class="px-5 py-2 font-bold text-ink">{{ $p->no_nota }}</td>
                        <td class="px-5 py-2 text-muted">{{ $p->tanggal_penjualan->translatedFormat('d F Y, H:i') }}</td>
                        <td class="px-5 py-2 font-medium">{{ $p->pelanggan->nama_pelanggan ?? 'Pelanggan Umum' }}</td>
                        <td class="px-5 py-2">{{ $p->metode_pembayaran }}</td>
                        <td class="px-5 py-2 text-muted">{{ $p->user->name }}</td>
                        <td class="px-5 py-2 text-right font-bold text-ink">{{ rupiah($p->total_penjualan) }}</td>
                        <td class="px-5 py-2"><x-label-status :status="$p->status" /></td>
                        <td class="px-5 py-2"><x-aksi-baris :lihat="route('penjualan.show', $p)" /></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-8 text-center text-muted">Belum ada penjualan di tempat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($penjualan->hasPages())
        <div class="mt-4 flex items-center justify-between text-[13px] text-muted">
            <span>Menampilkan {{ $penjualan->firstItem() }}–{{ $penjualan->lastItem() }} dari {{ $penjualan->total() }} nota</span>
            {{ $penjualan->links('pagination.rembo') }}
        </div>
    @endif
@endsection
