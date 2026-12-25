@extends('layouts.app')

@section('title', 'Detail Bahan Baku')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="{{ route('master.bahan') }}" class="text-[13px] text-muted hover:text-ink">&larr; Kembali ke daftar bahan</a>
            <h2 class="text-[22px] font-bold text-ink mt-1">{{ $bahan->nama_bahan_baku }}</h2>
        </div>
        <a href="{{ route('master.bahan.edit', $bahan->id_bahan_baku) }}" class="px-4 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">Edit</a>
    </div>

    <div class="space-y-6">
        <div class="bg-surface border border-line rounded-card p-6 grid grid-cols-5 gap-x-8 gap-y-4 text-[14px]">
            <div><p class="text-[12px] font-bold text-muted uppercase">Satuan</p><p class="mt-1 text-ink">{{ $bahan->satuan }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Stok</p><p class="mt-1 text-ink">{{ angka($bahan->stok, 3) }} {{ $bahan->satuan }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Stok Minimum</p><p class="mt-1 text-ink">{{ angka($bahan->stok_minimum, 3) }} {{ $bahan->satuan }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Harga Rata-rata</p><p class="mt-1 text-ink">{{ rupiah($bahan->harga_rata_rata) }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Kondisi</p><p class="mt-1 text-ink">{{ $bahan->isKritis() ? 'Kritis' : ($bahan->isMenipis() ? 'Menipis' : 'Aman') }}</p></div>
        </div>

        <div class="grid grid-cols-2 gap-6 items-start">
            <div class="bg-surface border border-line rounded-card overflow-hidden">
                <div class="px-5 py-4 border-b border-line"><h3 class="text-[16px] font-bold text-ink">Dipakai di Menu</h3></div>
                <div class="divide-y divide-line text-[14px]">
                    @forelse ($bahan->resep as $r)
                        <div class="px-5 py-2.5 flex justify-between"><span class="text-ink">{{ $r->menu->nama_menu ?? '-' }}</span><span class="text-muted">{{ angka($r->jumlah_pakai, 3) }} {{ $bahan->satuan }} / porsi</span></div>
                    @empty
                        <p class="px-5 py-6 text-center text-muted">Belum dipakai di resep mana pun.</p>
                    @endforelse
                </div>
            </div>
            <div class="bg-surface border border-line rounded-card overflow-hidden">
                <div class="px-5 py-4 border-b border-line"><h3 class="text-[16px] font-bold text-ink">Pembelian Terakhir</h3></div>
                <div class="divide-y divide-line text-[14px]">
                    @forelse ($pembelian as $d)
                        <a href="{{ route('pembelian.show', $d->id_pembelian) }}" class="px-5 py-2.5 flex justify-between hover:bg-page/50">
                            <span class="text-ink">{{ $d->no_nota }} <span class="text-muted">· {{ \Carbon\Carbon::parse($d->tanggal_pembelian)->translatedFormat('d M Y') }}</span></span>
                            <span class="text-muted">{{ angka($d->qty, 3) }} {{ $d->nama_satuan ?? $bahan->satuan }} @ {{ rupiah($d->harga_beli) }}</span>
                        </a>
                    @empty
                        <p class="px-5 py-6 text-center text-muted">Belum pernah dibeli.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
