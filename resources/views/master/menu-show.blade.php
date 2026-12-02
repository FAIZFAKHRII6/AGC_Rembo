@extends('layouts.app')

@section('title', 'Detail Menu & Resep')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="{{ route('master.menu') }}" class="text-[13px] text-muted hover:text-ink">&larr; Kembali ke daftar menu</a>
            <h2 class="text-[22px] font-bold text-ink mt-1">{{ $menu->nama_menu }}</h2>
        </div>
        <a href="{{ route('master.menu.edit', $menu->id_menu) }}" class="px-4 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">Edit</a>
    </div>

    <div class="space-y-6">
        <div class="bg-surface border border-line rounded-card p-6 grid grid-cols-5 gap-x-8 gap-y-4 text-[14px]">
            <div><p class="text-[12px] font-bold text-muted uppercase">Kategori</p><p class="mt-1 text-ink">{{ $menu->kategori_menu }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Harga Jual</p><p class="mt-1 text-ink">{{ rupiah($menu->harga_jual) }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">HPP / Porsi</p><p class="mt-1 text-ink">{{ rupiah($menu->hpp) }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Margin</p><p class="mt-1 text-ink">{{ rupiah($menu->margin_rp) }} ({{ angka($menu->margin_persen) }}%)</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Status</p><p class="mt-1 text-ink">{{ $menu->status }}</p></div>
        </div>

        <div class="bg-surface border border-line rounded-card overflow-hidden">
            <div class="px-5 py-4 border-b border-line"><h3 class="text-[16px] font-bold text-ink">Resep (Bahan per Porsi)</h3></div>
            <table class="w-full text-left">
                <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                    <tr><th class="px-5 py-3">Bahan Baku</th><th class="px-5 py-3 text-right">Jumlah Pakai</th><th class="px-5 py-3 text-right">Harga Rata-rata</th><th class="px-5 py-3 text-right">Biaya</th></tr>
                </thead>
                <tbody class="divide-y divide-line text-[14px]">
                    @forelse ($menu->resep as $r)
                        <tr>
                            <td class="px-5 py-2.5 font-medium text-ink">{{ $r->bahanBaku->nama_bahan_baku ?? '-' }}</td>
                            <td class="px-5 py-2.5 text-right">{{ angka($r->jumlah_pakai, 3) }} {{ $r->bahanBaku->satuan ?? '' }}</td>
                            <td class="px-5 py-2.5 text-right">{{ rupiah($r->bahanBaku->harga_rata_rata ?? 0) }}</td>
                            <td class="px-5 py-2.5 text-right font-bold">{{ rupiah($r->jumlah_pakai * ($r->bahanBaku->harga_rata_rata ?? 0)) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8 text-center text-muted">Menu ini belum punya resep.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
