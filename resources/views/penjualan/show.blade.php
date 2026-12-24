@extends('layouts.app')

@section('title', 'Detail Penjualan')

@section('content')
    @php $kembali = $online ? route('penjualan.online') : route('penjualan.di-tempat'); @endphp
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="{{ $kembali }}" class="text-[13px] text-muted hover:text-ink">&larr; Kembali ke riwayat</a>
            <div class="flex items-center gap-3 mt-1">
                <h2 class="text-[22px] font-bold text-ink">Nota {{ $penjualan->no_nota }}</h2>
                <x-label-status :status="$penjualan->status" />
            </div>
        </div>
    </div>

    <div class="space-y-6">
        @if (($penjualan->status ?? 'menunggu') === 'ditolak')
            <div class="bg-danger-50 border border-danger-200 rounded-card p-4 text-[14px] text-danger-700">
                <p class="font-bold">Transaksi Ditolak</p>
                <p class="mt-1">Alasan: {{ $penjualan->alasan_ditolak ?: '-' }}</p>
            </div>
        @endif

        <div class="bg-surface border border-line rounded-card p-6 grid grid-cols-3 gap-x-8 gap-y-4 text-[14px]">
            <div><p class="text-[12px] font-bold text-muted uppercase">Waktu</p><p class="mt-1 text-ink">{{ $penjualan->tanggal_penjualan->translatedFormat('d F Y, H:i') }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Channel</p><p class="mt-1 text-ink">{{ $penjualan->channel->nama_channel ?? '-' }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Metode Pembayaran</p><p class="mt-1 text-ink">{{ $penjualan->metode_pembayaran }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Pelanggan</p><p class="mt-1 text-ink">{{ $penjualan->pelanggan->nama_pelanggan ?? 'Pelanggan Umum' }}</p></div>
            <div><p class="text-[12px] font-bold text-muted uppercase">Pencatat</p><p class="mt-1 text-ink">{{ $penjualan->user->name }}</p></div>
            @if ($online)
                <div><p class="text-[12px] font-bold text-muted uppercase">No Pesanan Platform</p><p class="mt-1 text-ink">{{ $penjualan->no_pesanan_channel ?: '-' }}</p></div>
            @endif
            <div><p class="text-[12px] font-bold text-muted uppercase">Status</p><p class="mt-1"><x-label-status :status="$penjualan->status" /></p></div>
        </div>

        <div class="bg-surface border border-line rounded-card overflow-hidden">
            <div class="px-5 py-4 border-b border-line"><h3 class="text-[16px] font-bold text-ink">Menu Dipesan</h3></div>
            <table class="w-full text-left">
                <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                    <tr><th class="px-5 py-3">Menu</th><th class="px-5 py-3 text-right">Qty</th><th class="px-5 py-3 text-right">Harga Satuan</th><th class="px-5 py-3 text-right">Subtotal</th></tr>
                </thead>
                <tbody class="divide-y divide-line text-[14px]">
                    @foreach ($penjualan->detail as $d)
                        <tr>
                            <td class="px-5 py-2.5 font-medium text-ink">{{ $d->menu->nama_menu ?? '-' }}</td>
                            <td class="px-5 py-2.5 text-right">{{ $d->qty }}</td>
                            <td class="px-5 py-2.5 text-right">{{ rupiah($d->harga_satuan) }}</td>
                            <td class="px-5 py-2.5 text-right font-bold">{{ rupiah($d->subtotal) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="text-[14px]">
                    @if ($penjualan->komisi > 0)
                        <tr class="border-t border-line"><td colspan="3" class="px-5 py-2.5 text-right text-muted">Komisi platform</td><td class="px-5 py-2.5 text-right">{{ rupiah($penjualan->komisi) }}</td></tr>
                        <tr><td colspan="3" class="px-5 py-2.5 text-right text-muted">Bersih diterima</td><td class="px-5 py-2.5 text-right">{{ rupiah($penjualan->bersih_diterima) }}</td></tr>
                    @endif
                    <tr class="bg-primary-50 font-bold"><td colspan="3" class="px-5 py-3 text-right">Total Penjualan</td><td class="px-5 py-3 text-right">{{ rupiah($penjualan->total_penjualan) }}</td></tr>
                </tfoot>
            </table>
        </div>

        @if ($penjualan->pemakaian->isNotEmpty())
            <div class="bg-surface border border-line rounded-card overflow-hidden">
                <div class="px-5 py-4 border-b border-line"><h3 class="text-[16px] font-bold text-ink">Pemakaian Bahan Baku (HPP)</h3></div>
                <table class="w-full text-left">
                    <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                        <tr><th class="px-5 py-3">Bahan</th><th class="px-5 py-3 text-right">Jumlah</th><th class="px-5 py-3 text-right">Harga Pokok</th><th class="px-5 py-3 text-right">Subtotal</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[14px]">
                        @foreach ($penjualan->pemakaian as $p)
                            <tr>
                                <td class="px-5 py-2.5">{{ $p->bahanBaku->nama_bahan_baku ?? '-' }}</td>
                                <td class="px-5 py-2.5 text-right">{{ angka($p->jumlah_pakai, 3) }} {{ $p->bahanBaku->satuan ?? '' }}</td>
                                <td class="px-5 py-2.5 text-right">{{ rupiah($p->harga_pokok) }}</td>
                                <td class="px-5 py-2.5 text-right font-bold">{{ rupiah($p->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-tabel-jurnal :baris="$penjualan->jurnal" />
    </div>
@endsection
