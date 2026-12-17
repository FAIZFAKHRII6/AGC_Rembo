@extends('layouts.app')

@section('title', 'Laporan Penjualan')
@section('breadcrumb', 'Owner / Laporan / Penjualan')

@section('content')
    <div class="mb-5">
        <h2 class="text-[26px] font-bold text-ink">Laporan Penjualan</h2>
        <p class="text-[14px] text-muted mt-1">Rekap penjualan semua channel.</p>
    </div>

    <x-filter-periode :periode="$periode" :keep="['tab', 'cari']">
        <select name="channel" class="h-10 px-3 rounded-btn border border-line text-[14px] bg-surface" disabled>
            <option value="">Semua Channel</option>
            @foreach ($daftarChannel as $c)
                <option value="{{ $c->id_channel }}" @selected($idChannel === $c->id_channel)>{{ $c->nama_channel }}</option>
            @endforeach
        </select>
        <select name="metode" class="h-10 px-3 rounded-btn border border-line text-[14px] bg-surface" disabled>
            <option value="">Semua Metode</option>
            @foreach (['Tunai', 'QRIS', 'Saldo Platform'] as $m)
                <option value="{{ $m }}" @selected($metode === $m)>{{ $m }}</option>
            @endforeach
        </select>
    </x-filter-periode>

    <div class="grid grid-cols-3 gap-5 mb-6">
        <x-kartu-kpi label="Total Penjualan" ikon="wallet" :nilai="rupiah($total)" :catatan="number_format($jumlah, 0, ',', '.') . ' transaksi'" />
        <x-kartu-kpi label="Komisi Platform" ikon="smartphone" :nilai="rupiah($komisi)" :catatan="$persenKomisi === null ? 'Tidak ada penjualan online' : angka($persenKomisi) . '% dari penjualan online'" />
        <x-kartu-kpi label="Rata-rata / Transaksi" ikon="bar-chart-2" :nilai="rupiah($rataRata)" catatan="Semua channel" />
    </div>

    <div class="bg-surface border border-line rounded-card p-6">
        <div class="no-print flex gap-2 border-b border-line mb-5">
            @foreach (['transaksi' => 'Per Transaksi', 'menu' => 'Per Menu', 'channel' => 'Per Channel'] as $kode => $label)
                <a href="{{ request()->fullUrlWithQuery(['tab' => $kode, 'page' => null]) }}"
                   @class(['px-4 py-3 text-[15px] -mb-px border-b-2', 'border-primary-500 text-primary-600 font-semibold' => $tab === $kode, 'border-transparent text-muted hover:text-ink' => $tab !== $kode])>{{ $label }}</a>
            @endforeach
        </div>

        <div class="border border-line rounded-card overflow-hidden">
            @if ($tab === 'menu')
                @php($totalBruto = $data->sum('pendapatan'))
                <table class="w-full text-left">
                    <thead class="bg-subtle text-[12px] font-semibold text-muted uppercase">
                        <tr><th class="px-4 py-3">Menu</th><th class="px-4 py-3 text-right">Qty Terjual</th><th class="px-4 py-3 text-right">Harga</th><th class="px-4 py-3 text-right">Pendapatan</th><th class="px-4 py-3 w-64">Kontribusi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[14px]">
                        @forelse ($data as $m)
                            @php($persen = $totalBruto > 0 ? $m->pendapatan / $totalBruto * 100 : 0)
                            <tr class="h-11">
                                <td class="px-4 font-semibold text-ink">{{ $m->nama_menu }}</td>
                                <td class="px-4 text-right">{{ number_format($m->qty, 0, ',', '.') }}</td>
                                <td class="px-4 text-right">{{ rupiah($m->qty > 0 ? $m->pendapatan / $m->qty : 0) }}</td>
                                <td class="px-4 text-right">{{ rupiah($m->pendapatan) }}</td>
                                <td class="px-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex-1 h-2 rounded-full bg-line overflow-hidden"><div class="h-full rounded-full bg-primary-500" style="width: {{ $persen }}%"></div></div>
                                        <span class="w-12 text-[12px] text-muted text-right">{{ angka($persen) }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-muted">Belum ada penjualan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($data->isNotEmpty())
                        <tfoot class="bg-subtle font-bold text-[14px]">
                            <tr class="h-11 border-t-2 border-line"><td class="px-4">Total</td><td class="px-4 text-right">{{ number_format($data->sum('qty'), 0, ',', '.') }}</td><td></td><td class="px-4 text-right">{{ rupiah($totalBruto) }}</td><td></td></tr>
                        </tfoot>
                    @endif
                </table>

            @elseif ($tab === 'channel')
                <table class="w-full text-left">
                    <thead class="bg-subtle text-[12px] font-semibold text-muted uppercase">
                        <tr><th class="px-4 py-3">Channel</th><th class="px-4 py-3 text-right">Nota</th><th class="px-4 py-3 text-right">Penjualan</th><th class="px-4 py-3 text-right">Komisi</th><th class="px-4 py-3 text-right">Bersih Diterima</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[14px]">
                        @forelse ($data as $c)
                            <tr class="h-11">
                                <td class="px-4 font-semibold text-ink">{{ $c->nama_channel }}</td>
                                <td class="px-4 text-right">{{ $c->nota }}</td>
                                <td class="px-4 text-right">{{ rupiah($c->total) }}</td>
                                <td class="px-4 text-right">{{ rupiah($c->komisi) }}</td>
                                <td class="px-4 text-right font-semibold">{{ rupiah($c->total - $c->komisi) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-muted">Belum ada penjualan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($data->isNotEmpty())
                        <tfoot class="bg-subtle font-bold text-[14px]">
                            <tr class="h-11 border-t-2 border-line"><td class="px-4">Total</td><td class="px-4 text-right">{{ $data->sum('nota') }}</td><td class="px-4 text-right">{{ rupiah($data->sum('total')) }}</td><td class="px-4 text-right">{{ rupiah($data->sum('komisi')) }}</td><td class="px-4 text-right">{{ rupiah($data->sum('total') - $data->sum('komisi')) }}</td></tr>
                        </tfoot>
                    @endif
                </table>

            @else
                <table class="w-full text-left">
                    <thead class="bg-subtle text-[12px] font-semibold text-muted uppercase">
                        <tr><th class="px-4 py-3">No Nota</th><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Channel</th><th class="px-4 py-3">Pelanggan</th><th class="px-4 py-3">Metode</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3 text-right">Bersih Diterima</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[14px]">
                        @forelse ($data as $p)
                            <tr class="h-11">
                                <td class="px-4 font-bold text-ink">{{ $p->no_nota }}</td>
                                <td class="px-4 text-muted text-[13px]">{{ $p->tanggal_penjualan->format('d/m/Y H:i') }}</td>
                                <td class="px-4"><x-badge-channel :channel="$p->channel" /></td>
                                <td class="px-4">{{ $p->pelanggan->nama_pelanggan ?? 'Pelanggan Umum' }}</td>
                                <td class="px-4">{{ $p->metode_pembayaran }}</td>
                                <td class="px-4 text-right">{{ rupiah($p->total_penjualan) }}</td>
                                <td class="px-4 text-right font-semibold">{{ rupiah($p->bersih_diterima) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-muted">Belum ada penjualan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        @if ($tab === 'transaksi' && $data->hasPages())
            <div class="mt-4 flex items-center justify-between text-[13px] text-muted">
                <span>Menampilkan {{ $data->firstItem() }}–{{ $data->lastItem() }} dari {{ $data->total() }} transaksi</span>
                {{ $data->links('pagination.rembo') }}
            </div>
        @endif
    </div>
@endsection
