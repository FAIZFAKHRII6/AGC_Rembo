@extends('layouts.app')

@section('title', 'Channel Penjualan')

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-[22px] font-bold text-ink">Master Data Channel Penjualan</h2>
            <p class="text-[14px] text-muted mt-1">Kelola saluran penjualan dan persentase komisi platform. Channel NonAktif tidak muncul di form Penjualan Online.</p>
        </div>

        @if ($editTidakDitemukan)
            <div class="p-4 rounded-btn bg-danger-50 border border-danger-700/20 text-danger-700 text-[14px] font-semibold">Data channel yang ingin diedit tidak ditemukan.</div>
        @endif

        @if ($channelEdit?->isDiTempat())
            <div class="p-4 rounded-btn bg-secondary-50 border border-secondary-700/20 text-secondary-700 text-[14px] font-semibold">Channel "Di Tempat" bawaan sistem dan tidak dapat diubah.</div>
            @php($channelEdit = null)
        @endif

        @if ($lihat)
            <x-panel-lihat :judul="'Detail Channel: ' . $lihat->nama_channel" :data="['Channel' => $lihat->nama_channel, 'Jenis' => $lihat->isDiTempat() ? 'Di Tempat' : 'Online', 'Komisi' => angka($lihat->persen_komisi) . '%', 'Status' => $lihat->status]"
                :statistik="['Jumlah Penjualan' => $lihat->penjualan()->count(), 'Total Penjualan' => rupiah($lihat->penjualan()->sum('total_penjualan')), 'Total Komisi' => rupiah($lihat->penjualan()->sum('komisi'))]"
                :tutup="route('channel.index')" :edit="$lihat->isDiTempat() ? null : route('channel.index', ['edit' => $lihat->id_channel])" />
        @endif

        <form action="{{ $channelEdit ? route('channel.update', $channelEdit->id_channel) : route('channel.store') }}" method="POST" class="bg-surface border border-line rounded-card p-6">
            @csrf
            @if ($channelEdit) @method('PUT') @endif
            <h3 class="text-[16px] font-bold text-ink mb-4">{{ $channelEdit ? 'Ubah Channel Penjualan' : 'Tambah Channel Penjualan' }}</h3>
            <div class="grid grid-cols-3 gap-5">
                <div>
                    <label for="nama_channel" class="text-[13px] font-bold text-ink">Nama Channel</label>
                    <input id="nama_channel" name="nama_channel" value="{{ old('nama_channel', $channelEdit?->nama_channel) }}" maxlength="50" required placeholder="Contoh: GoFood" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="persen_komisi" class="text-[13px] font-bold text-ink">Komisi Platform (%)</label>
                    <input id="persen_komisi" name="persen_komisi" type="number" step="0.01" min="0" max="100" value="{{ old('persen_komisi', $channelEdit?->persen_komisi ?? 0) }}" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="status" class="text-[13px] font-bold text-ink">Status</label>
                    <select id="status" name="status" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" disabled>
                        @foreach (['Aktif', 'NonAktif'] as $s)
                            <option value="{{ $s }}" @selected(old('status', $channelEdit?->status ?? 'Aktif') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-3 mt-5">
                @if ($channelEdit)
                    <a href="{{ route('channel.index') }}" class="px-4 py-2 rounded-btn border border-line text-[14px] font-bold">Batal</a>
                @endif
                <button type="submit" class="px-5 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">{{ $channelEdit ? 'Simpan Perubahan' : 'Tambah Channel' }}</button>
            </div>
        </form>

        <div class="bg-surface border border-line rounded-card overflow-hidden">
            <div class="px-5 py-4 border-b border-line">
                <h3 class="text-[16px] font-bold text-ink">Daftar Channel ({{ $daftarChannel->count() }})</h3>
            </div>
            <table class="w-full text-left">
                <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                    <tr><th class="px-5 py-3">Channel</th><th class="px-5 py-3">Jenis</th><th class="px-5 py-3 text-right">Komisi</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Transaksi</th><th class="px-5 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-line text-[14px]">
                    @foreach ($daftarChannel as $c)
                        <tr class="hover:bg-page/50">
                            <td class="px-5 py-3 font-semibold text-ink">{{ $c->nama_channel }}</td>
                            <td class="px-5 py-3 text-muted">{{ $c->isDiTempat() ? 'Langsung (di tempat)' : 'Online' }}</td>
                            <td class="px-5 py-3 text-right">{{ rtrim(rtrim(number_format($c->persen_komisi, 2, ',', '.'), '0'), ',') }}%</td>
                            <td class="px-5 py-3">
                                <span @class(['px-2.5 py-0.5 rounded-full text-[12px] font-semibold', 'bg-success-50 text-success-700' => $c->status === 'Aktif', 'bg-subtle text-muted' => $c->status !== 'Aktif'])>{{ $c->status }}</span>
                            </td>
                            <td class="px-5 py-3 text-right text-muted">{{ $c->penjualan_count }}</td>
                            <td class="px-5 py-3">
                                @if ($c->isDiTempat())
                                    <div class="flex justify-end items-center gap-3"><span class="text-[12px] text-muted">Bawaan sistem</span><a href="{{ route('channel.index', ['lihat' => $c->id_channel]) }}" class="px-3 py-1.5 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle">Lihat</a></div>
                                @else
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('channel.index', ['lihat' => $c->id_channel]) }}" class="px-3 py-1.5 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle">Lihat</a>
                                        <a href="{{ route('channel.index', ['edit' => $c->id_channel]) }}" class="px-3 py-1.5 rounded-btn border border-primary-500 text-[12px] font-bold text-primary-600 hover:bg-primary-50">Edit</a>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
