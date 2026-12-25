@extends('layouts.app')

@php
    $status = $transaksi->status ?? 'menunggu';
    $idTransaksi = match ($jenis) {
        'pembelian' => $transaksi->id_pembelian,
        'penjualan' => $transaksi->id_penjualan,
        'beban' => $transaksi->id_beban,
    };
    $judul = match ($jenis) {
        'pembelian' => 'Pembelian Nota ' . ($transaksi->no_nota ?? ('#' . $idTransaksi)),
        'penjualan' => 'Penjualan Nota ' . ($transaksi->no_nota ?? ('#' . $idTransaksi)),
        'beban' => 'Beban: ' . ($transaksi->nama_beban ?? ('#' . $idTransaksi)),
        default => 'Detail Transaksi',
    };
@endphp

@section('title', 'Detail Verifikasi - ' . $judul)
@section('breadcrumb', 'Owner / Verifikasi Transaksi / Detail')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="{{ route('verifikasi.index') }}" class="text-[13px] text-muted hover:text-ink">&larr; Kembali ke daftar verifikasi</a>
            <div class="flex items-center gap-3 mt-1">
                <h2 class="text-[22px] font-bold text-ink">{{ $judul }}</h2>
                <x-label-status :status="$status" />
            </div>
        </div>
    </div>

    <div class="space-y-6">
        @if ($status === 'ditolak')
            <div class="bg-danger-50 border border-danger-200 rounded-card p-4 text-[14px] text-danger-700">
                <p class="font-bold">Transaksi Ditolak</p>
                <p class="mt-1">Alasan: {{ $transaksi->alasan_ditolak ?: '-' }}</p>
            </div>
        @endif

        @if ($jenis === 'penjualan')
            <div class="bg-surface border border-line rounded-card p-6 grid grid-cols-3 gap-x-8 gap-y-4 text-[14px]">
                <div><p class="text-[12px] font-bold text-muted uppercase">Waktu</p><p class="mt-1 text-ink">{{ $transaksi->tanggal_penjualan?->translatedFormat('d F Y, H:i') ?? '-' }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Channel</p><p class="mt-1 text-ink">{{ $transaksi->channel->nama_channel ?? '-' }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Metode Pembayaran</p><p class="mt-1 text-ink">{{ $transaksi->metode_pembayaran }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Pelanggan</p><p class="mt-1 text-ink">{{ $transaksi->pelanggan->nama_pelanggan ?? 'Pelanggan Umum' }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Pencatat</p><p class="mt-1 text-ink">{{ $transaksi->user->name ?? '-' }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">No Pesanan Platform</p><p class="mt-1 text-ink">{{ $transaksi->no_pesanan_channel ?: '-' }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Status</p><p class="mt-1"><x-label-status :status="$status" /></p></div>
                @if ($transaksi->verifikator)
                    <div><p class="text-[12px] font-bold text-muted uppercase">Diverifikasi Oleh</p><p class="mt-1 text-ink">{{ $transaksi->verifikator->name }}</p></div>
                @endif
            </div>

            @if (! empty($transaksi->ocr_teks))
                <div class="bg-surface border border-line rounded-card p-5">
                    <h3 class="text-[15px] font-bold text-ink mb-2">Teks Struk (OCR)</h3>
                    <pre class="p-3 bg-subtle rounded-btn text-[12px] text-ink whitespace-pre-wrap max-h-60 overflow-auto">{{ $transaksi->ocr_teks }}</pre>
                </div>
            @endif

            <div class="bg-surface border border-line rounded-card overflow-hidden">
                <div class="px-5 py-4 border-b border-line"><h3 class="text-[16px] font-bold text-ink">Menu Dipesan</h3></div>
                <table class="w-full text-left">
                    <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                        <tr><th class="px-5 py-3">Menu</th><th class="px-5 py-3 text-right">Qty</th><th class="px-5 py-3 text-right">Harga Satuan</th><th class="px-5 py-3 text-right">Subtotal</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[14px]">
                        @foreach ($transaksi->detail as $d)
                            <tr>
                                <td class="px-5 py-2.5 font-medium text-ink">{{ $d->menu->nama_menu ?? '-' }}</td>
                                <td class="px-5 py-2.5 text-right">{{ $d->qty }}</td>
                                <td class="px-5 py-2.5 text-right">{{ rupiah($d->harga_satuan) }}</td>
                                <td class="px-5 py-2.5 text-right font-bold">{{ rupiah($d->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="text-[14px]">
                        @if ($transaksi->komisi > 0)
                            <tr class="border-t border-line"><td colspan="3" class="px-5 py-2.5 text-right text-muted">Komisi platform</td><td class="px-5 py-2.5 text-right">{{ rupiah($transaksi->komisi) }}</td></tr>
                            <tr><td colspan="3" class="px-5 py-2.5 text-right text-muted">Bersih diterima</td><td class="px-5 py-2.5 text-right">{{ rupiah($transaksi->bersih_diterima) }}</td></tr>
                        @endif
                        <tr class="bg-primary-50 font-bold"><td colspan="3" class="px-5 py-3 text-right">Total Penjualan</td><td class="px-5 py-3 text-right">{{ rupiah($transaksi->total_penjualan) }}</td></tr>
                    </tfoot>
                </table>
            </div>

            @if ($transaksi->pemakaian->isNotEmpty())
                <div class="bg-surface border border-line rounded-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-line"><h3 class="text-[16px] font-bold text-ink">Pemakaian Bahan Baku (HPP)</h3></div>
                    <table class="w-full text-left">
                        <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                            <tr><th class="px-5 py-3">Bahan</th><th class="px-5 py-3 text-right">Jumlah</th><th class="px-5 py-3 text-right">Harga Pokok</th><th class="px-5 py-3 text-right">Subtotal</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line text-[14px]">
                            @foreach ($transaksi->pemakaian as $p)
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
        @elseif ($jenis === 'pembelian')
            <div class="bg-surface border border-line rounded-card p-6 grid grid-cols-5 gap-x-8 gap-y-4 text-[14px]">
                <div><p class="text-[12px] font-bold text-muted uppercase">Tanggal</p><p class="mt-1 text-ink">{{ $transaksi->tanggal_pembelian?->translatedFormat('d F Y') ?? '-' }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Supplier</p><p class="mt-1 text-ink">{{ $transaksi->supplier->nama_supplier ?? '-' }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Pencatat</p><p class="mt-1 text-ink">{{ $transaksi->user->name ?? '-' }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Total</p><p class="mt-1 font-bold text-ink">{{ rupiah($transaksi->total_pembelian) }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Status</p><p class="mt-1"><x-label-status :status="$status" /></p></div>
            </div>

            <div class="bg-surface border border-line rounded-card overflow-hidden">
                <div class="px-5 py-4 border-b border-line"><h3 class="text-[16px] font-bold text-ink">Bahan Baku Dibeli</h3></div>
                <table class="w-full text-left">
                    <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                        <tr><th class="px-5 py-3">Bahan Baku</th><th class="px-5 py-3 text-right">Kuantitas</th><th class="px-5 py-3 text-right">Harga Beli</th><th class="px-5 py-3 text-right">Subtotal</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[14px]">
                        @foreach ($transaksi->detail as $d)
                            <tr>
                                <td class="px-5 py-2.5 font-medium text-ink">{{ $d->bahanBaku->nama_bahan_baku ?? '-' }}</td>
                                <td class="px-5 py-2.5 text-right">{{ angka($d->qty, 3) }} {{ $d->konversi?->nama_satuan ?? $d->bahanBaku?->satuan ?? '' }}</td>
                                <td class="px-5 py-2.5 text-right">{{ rupiah($d->harga_beli) }}</td>
                                <td class="px-5 py-2.5 text-right font-bold">{{ rupiah($d->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr class="bg-primary-50 font-bold text-[14px]"><td colspan="3" class="px-5 py-3 text-right">Total Pembelian</td><td class="px-5 py-3 text-right">{{ rupiah($transaksi->total_pembelian) }}</td></tr></tfoot>
                </table>
            </div>
        @elseif ($jenis === 'beban')
            <div class="bg-surface border border-line rounded-card p-6 grid grid-cols-5 gap-x-8 gap-y-4 text-[14px]">
                <div><p class="text-[12px] font-bold text-muted uppercase">Tanggal</p><p class="mt-1 text-ink">{{ $transaksi->tanggal_beban?->translatedFormat('d F Y') ?? '-' }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Akun</p><p class="mt-1 text-ink">{{ $transaksi->akun?->nama_akun ?? $transaksi->jurnalDebit?->akun?->nama_akun ?? '-' }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Pencatat</p><p class="mt-1 text-ink">{{ $transaksi->user->name ?? '-' }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Total</p><p class="mt-1 font-bold text-ink">{{ rupiah($transaksi->total) }}</p></div>
                <div><p class="text-[12px] font-bold text-muted uppercase">Status</p><p class="mt-1"><x-label-status :status="$status" /></p></div>
            </div>
        @endif

        <x-tabel-jurnal :baris="$transaksi->jurnal" />

        @if ($status === 'menunggu')
            <div class="bg-surface border border-line rounded-card p-6 space-y-4">
                <h3 class="text-[16px] font-bold text-ink">Tindakan Verifikasi</h3>
                <div class="flex flex-col md:flex-row gap-4 items-stretch md:items-end justify-between">
                    <form method="POST" action="{{ route('verifikasi.setujui', [$jenis, $idTransaksi]) }}">
                        @csrf
                        <button type="submit" class="px-5 py-2.5 rounded-btn bg-success-700 text-white text-[14px] font-bold hover:opacity-90">
                            Setujui Transaksi
                        </button>
                    </form>

                    <form method="POST" action="{{ route('verifikasi.tolak', [$jenis, $idTransaksi]) }}" class="flex-1 flex flex-col sm:flex-row gap-2 md:justify-end">
                        @csrf
                        <input type="text" name="alasan_ditolak" required maxlength="500" placeholder="Alasan penolakan (wajib diisi)" class="w-full sm:w-80 h-10 px-3 rounded-btn border border-line text-[14px]">
                        <button type="submit" class="px-5 py-2.5 rounded-btn bg-danger-700 text-white text-[14px] font-bold hover:opacity-90 shrink-0">
                            Tolak Transaksi
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
