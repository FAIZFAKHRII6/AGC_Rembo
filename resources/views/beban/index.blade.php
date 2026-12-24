@extends('layouts.app')

@section('title', 'Pengeluaran Beban')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-[16px] font-bold text-ink">Riwayat Pengeluaran Beban</h3>
        <div class="flex items-center gap-3">
            <form method="GET" action="{{ route('beban.index') }}">
                <select name="status" onchange="this.form.submit()" class="px-3 py-2 bg-surface border border-line rounded-btn text-[14px] text-ink">
                    <option value="">Semua Status</option>
                    <option value="menunggu" @selected(($status ?? '') === 'menunggu')>Menunggu</option>
                    <option value="terverifikasi" @selected(($status ?? '') === 'terverifikasi')>Terverifikasi</option>
                    <option value="ditolak" @selected(($status ?? '') === 'ditolak')>Ditolak</option>
                </select>
            </form>
            <a href="{{ route('beban.create') }}" class="px-4 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">+ Catat Beban Baru</a>
        </div>
    </div>
    <div class="bg-surface border border-line rounded-card overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                <tr><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Keterangan</th><th class="px-5 py-3">Akun</th><th class="px-5 py-3">Pencatat</th><th class="px-5 py-3 text-right">Total Beban</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line text-[14px]">
                @forelse ($daftarBeban as $b)
                    <tr class="h-12 hover:bg-page/50">
                        <td class="px-5 py-2 text-muted">{{ $b->tanggal_beban->translatedFormat('d F Y') }}</td>
                        <td class="px-5 py-2 font-bold text-ink">{{ $b->nama_beban }}</td>
                        <td class="px-5 py-2 font-medium">{{ $b->akun?->nama_akun ?? $b->jurnalDebit?->akun?->nama_akun ?? '-' }}</td>
                        <td class="px-5 py-2 text-muted">{{ $b->user->name }}</td>
                        <td class="px-5 py-2 text-right font-bold text-ink">{{ rupiah($b->total) }}</td>
                        <td class="px-5 py-2"><x-label-status :status="$b->status" /></td>
                        <td class="px-5 py-2"><x-aksi-baris :lihat="route('beban.show', $b)" /></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-8 text-center text-muted">Belum ada beban tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
