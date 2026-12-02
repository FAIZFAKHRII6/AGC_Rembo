@extends('layouts.app')

@section('title', 'Pelanggan')

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-[22px] font-bold text-ink">Master Data Pelanggan</h2>
            <p class="text-[14px] text-muted mt-1">Kelola pelanggan untuk pencatatan transaksi penjualan.</p>
        </div>

        @if ($editTidakDitemukan)
            <div class="p-4 rounded-btn bg-danger-50 border border-danger-700/20 text-danger-700 text-[14px] font-semibold">Data pelanggan yang ingin diedit tidak ditemukan.</div>
        @endif

        @if ($lihat)
            <x-panel-lihat :judul="'Detail Pelanggan: ' . $lihat->nama_pelanggan" :data="['Nama' => $lihat->nama_pelanggan, 'Nomor HP' => $lihat->no_hp, 'Alamat' => $lihat->alamat]"
                :statistik="['Jumlah Transaksi' => $lihat->penjualan()->count(), 'Total Belanja' => rupiah($lihat->penjualan()->sum('total_penjualan'))]"
                :tutup="route('pelanggan.index')" :edit="route('pelanggan.index', ['edit' => $lihat->id_pelanggan])" />
        @endif

        <form action="{{ $pelangganEdit ? route('pelanggan.update', $pelangganEdit) : route('pelanggan.store') }}" method="POST" class="bg-surface border border-line rounded-card p-6">
            @csrf
            @if ($pelangganEdit) @method('PUT') @endif
            <h3 class="text-[16px] font-bold text-ink mb-4">{{ $pelangganEdit ? 'Ubah Data Pelanggan' : 'Tambah Pelanggan' }}</h3>
            <div class="grid grid-cols-3 gap-5">
                <div>
                    <label for="nama_pelanggan" class="text-[13px] font-bold text-ink">Nama Pelanggan</label>
                    <input id="nama_pelanggan" name="nama_pelanggan" value="{{ old('nama_pelanggan', $pelangganEdit?->nama_pelanggan) }}" maxlength="100" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="no_hp" class="text-[13px] font-bold text-ink">Nomor HP</label>
                    <input id="no_hp" name="no_hp" type="tel" value="{{ old('no_hp', $pelangganEdit?->no_hp) }}" maxlength="15" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="alamat" class="text-[13px] font-bold text-ink">Alamat</label>
                    <input id="alamat" name="alamat" value="{{ old('alamat', $pelangganEdit?->alamat) }}" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
            </div>
            <div class="flex justify-end gap-3 mt-5">
                @if ($pelangganEdit)
                    <a href="{{ route('pelanggan.index') }}" class="px-4 py-2 rounded-btn border border-line text-[14px] font-bold">Batal</a>
                @endif
                <button type="submit" class="px-5 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">{{ $pelangganEdit ? 'Simpan Perubahan' : 'Tambah Pelanggan' }}</button>
            </div>
        </form>

        <div class="bg-surface border border-line rounded-card overflow-hidden">
            <div class="px-5 py-4 border-b border-line">
                <h3 class="text-[16px] font-bold text-ink">Daftar Pelanggan ({{ $daftarPelanggan->count() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                        <tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Nomor HP</th><th class="px-5 py-3">Alamat</th><th class="px-5 py-3 text-right">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line text-[14px]">
                        @forelse ($daftarPelanggan as $pelanggan)
                            <tr class="hover:bg-page/50">
                                <td class="px-5 py-3 font-semibold text-ink">{{ $pelanggan->nama_pelanggan }}</td>
                                <td class="px-5 py-3 text-muted">{{ $pelanggan->no_hp ?: '-' }}</td>
                                <td class="px-5 py-3 text-muted">{{ $pelanggan->alamat ?: '-' }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('pelanggan.index', ['lihat' => $pelanggan->id_pelanggan]) }}" class="px-3 py-1.5 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle">Lihat</a>
                                        <a href="{{ route('pelanggan.index', ['edit' => $pelanggan->id_pelanggan]) }}" class="px-3 py-1.5 rounded-btn border border-primary-500 text-[12px] font-bold text-primary-600 hover:bg-primary-50">Edit</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-muted">Belum ada data pelanggan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
