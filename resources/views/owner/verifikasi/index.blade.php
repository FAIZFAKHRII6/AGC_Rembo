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
        <div class="mb-4 p-4 rounded-card border border-amber-300 bg-amber-50 text-amber-900 text-[14px] font-medium">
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
                        <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format((float) $row->total, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'px-2.5 py-0.5 rounded-full text-[12px] font-semibold',
                                'bg-warning-50 text-warning-700' => $row->status === 'menunggu',
                                'bg-success-50 text-success-700' => $row->status === 'terverifikasi',
                                'bg-danger-50 text-danger-700' => $row->status === 'ditolak',
                            ])>
                                {{ ucfirst($row->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if ($row->status === 'menunggu')
                                @if ($row->jenis === 'pembelian')
                                    <a href="{{ route('pembelian.show', $row->id) }}" class="px-2.5 py-1 rounded-btn border border-line text-[12px] font-semibold text-ink hover:bg-subtle mr-1">Lihat</a>
                                @elseif ($row->jenis === 'penjualan')
                                    <a href="{{ route('penjualan.show', $row->id) }}" class="px-2.5 py-1 rounded-btn border border-line text-[12px] font-semibold text-ink hover:bg-subtle mr-1">Lihat</a>
                                @endif
                                <form method="POST" action="{{ route('verifikasi.setujui', [$row->jenis, $row->id]) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-btn bg-emerald-600 text-white text-[12px] font-semibold hover:bg-emerald-700" style="background-color:#059669;color:#fff">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('verifikasi.tolak', [$row->jenis, $row->id]) }}" class="inline ml-1" onsubmit="const a = prompt('Alasan penolakan (wajib diisi):'); if (!a || !a.trim()) return false; this.querySelector('[name=alasan_ditolak]').value = a.trim(); return true;">
                                    @csrf
                                    <input type="hidden" name="alasan_ditolak" value="">
                                    <button type="submit" class="px-3 py-1 rounded-btn bg-rose-600 text-white text-[12px] font-semibold hover:bg-rose-700" style="background-color:#e11d48;color:#fff">Tolak</button>
                                </form>
                            @else
                                <span class="text-[12px] text-muted">Selesai</span>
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
