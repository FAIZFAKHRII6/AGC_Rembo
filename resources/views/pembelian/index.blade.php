@extends('layouts.app')

@section('title', 'Pembelian Bahan')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-[16px] font-bold text-ink">Riwayat Pembelian Bahan Baku</h3>
        <a href="{{ route('pembelian.create') }}" class="px-4 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">+ Catat Pembelian Baru</a>
    </div>
    <div class="bg-surface border border-line rounded-card overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                <tr><th class="px-5 py-3">No Nota Supplier</th><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Supplier</th><th class="px-5 py-3">Pencatat</th><th class="px-5 py-3 text-right">Total Pembelian</th><th class="px-5 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line text-[14px]">
                @forelse ($pembelian as $p)
                    <tr class="h-12 hover:bg-page/50">
                        <td class="px-5 py-2 font-bold text-ink">{{ $p->no_nota }}</td>
                        <td class="px-5 py-2 text-muted">{{ $p->tanggal_pembelian->translatedFormat('d F Y') }}</td>
                        <td class="px-5 py-2 font-medium">{{ $p->supplier->nama_supplier }}</td>
                        <td class="px-5 py-2 text-muted">{{ $p->user->name }}</td>
                        <td class="px-5 py-2 text-right font-bold text-ink">{{ rupiah($p->total_pembelian) }}</td>
                        <td class="px-5 py-2"><x-aksi-baris :lihat="route('pembelian.show', $p)" :edit="route('pembelian.edit', $p)" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-muted">Belum ada pembelian.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
