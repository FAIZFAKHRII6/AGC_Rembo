@extends('layouts.app')

@section('title', 'Verifikasi Transaksi')
@section('breadcrumb', 'Owner / Verifikasi Transaksi')

@section('content')
    <div class="mb-5">
        <h2 class="text-[26px] font-bold text-ink">Verifikasi Transaksi</h2>
        <p class="text-[14px] text-muted mt-1">Periksa dan setujui transaksi sebelum masuk ke Jurnal Umum, Laba Rugi, dan memperbarui stok bahan baku.</p>
    </div>

    @php $jumlahMenunggu = $daftar->where('status', 'menunggu')->count(); @endphp
    @if ($jumlahMenunggu > 0)
        <div class="mb-4 p-4 rounded-card border border-secondary-700/20 bg-secondary-50 text-secondary-700 text-[14px] font-medium">
            Ada <strong>{{ $jumlahMenunggu }}</strong> transaksi yang menunggu verifikasi Anda.
        </div>
    @endif

    <form method="GET" class="mb-4 flex flex-wrap gap-3 items-center">
        <select name="jenis" class="h-10 px-3 rounded-btn border border-line text-[14px] bg-surface" onchange="this.form.submit()">
            <option value="semua" @selected($jenis === 'semua')>Semua Jenis</option>
            <option value="pembelian" @selected($jenis === 'pembelian')>Pembelian</option>
            <option value="penjualan" @selected($jenis === 'penjualan')>Penjualan</option>
            <option value="beban" @selected($jenis === 'beban')>Beban</option>
        </select>

        <select name="status" class="h-10 px-3 rounded-btn border border-line text-[14px] bg-surface" onchange="this.form.submit()">
            <option value="menunggu" @selected($status === 'menunggu')>Menunggu Verifikasi</option>
            <option value="terverifikasi" @selected($status === 'terverifikasi')>Terverifikasi</option>
            <option value="ditolak" @selected($status === 'ditolak')>Ditolak</option>
            <option value="semua" @selected($status === 'semua')>Semua Status</option>
        </select>
    </form>

    <div class="bg-surface border border-line rounded-card overflow-x-auto">
        <table class="w-full text-[14px] border-collapse">
            <thead>
                <tr class="bg-neutral-100 text-left border-b border-line">
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3">Keterangan</th>
                    <th class="px-4 py-3">Pencatat</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $row)
                    <tr class="border-b border-line/60">
                        <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($row->tanggal)->translatedFormat('d M Y') }}</td>
                        <td class="px-4 py-3">{{ $row->label }}</td>
                        <td class="px-4 py-3">
                            {{ $row->keterangan }}
                            @if ($row->alasan_ditolak)
                                <p class="text-[12px] text-danger-700 mt-1">Alasan ditolak: {{ $row->alasan_ditolak }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $row->pencatat }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ rupiah($row->total) }}</td>
                        <td class="px-4 py-3">
                            <x-label-status :status="$row->status" />
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('verifikasi.show', [$row->jenis, $row->id]) }}" class="px-2.5 py-1 rounded-btn border border-line text-[12px] font-bold text-ink hover:bg-subtle">Lihat</a>
                            @if ($row->status === 'menunggu')
                                <form method="POST" action="{{ route('verifikasi.setujui', [$row->jenis, $row->id]) }}" class="inline ml-1">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-btn bg-success-700 text-white text-[12px] font-semibold hover:opacity-90">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('verifikasi.tolak', [$row->jenis, $row->id]) }}" class="inline ml-1" onsubmit="const a = prompt('Alasan penolakan (wajib diisi):'); if (!a || !a.trim()) return false; this.querySelector('[name=alasan_ditolak]').value = a.trim(); return true;">
                                    @csrf
                                    <input type="hidden" name="alasan_ditolak" value="">
                                    <button type="submit" class="px-3 py-1 rounded-btn bg-danger-700 text-white text-[12px] font-semibold hover:opacity-90">Tolak</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-muted">Tidak ada transaksi pada filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
