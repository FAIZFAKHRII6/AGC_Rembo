@extends('layouts.app')

@section('title', 'Menu & Resep')

@section('content')
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-[16px] font-bold text-ink">Daftar Menu &amp; Resep</h3>
        <a href="{{ route('master.menu.create') }}" class="px-4 py-2 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">+ Tambah Menu Baru</a>
    </div>

    @if ($tanpaResep > 0)
        <div class="mb-6 p-4 rounded-btn bg-secondary-50 border border-secondary-700/20 text-secondary-700 text-[13px] font-semibold flex items-center gap-2">
            <i data-lucide="triangle-alert" class="w-5 h-5 shrink-0"></i>
            <span>{{ $tanpaResep }} menu belum punya resep. Penjualannya tidak akan memotong stok bahan dan tidak mencatat HPP. Lengkapi lewat tombol Edit.</span>
        </div>
    @endif

    <div class="bg-surface border border-line rounded-card overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex flex-wrap items-center justify-between gap-3">
            <span class="text-[13px] text-muted">
                {{ $daftarMenu->count() }}{{ $daftarMenu->count() !== $totalMenu ? ' dari ' . $totalMenu : '' }} menu · margin dihitung otomatis dari HPP resep per porsi
            </span>
            <form method="GET" action="{{ route('master.menu') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-muted absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama menu…" class="h-9 w-52 pl-9 pr-3 rounded-btn border border-line text-[13px]">
                </div>
                <select name="kategori" class="h-9 px-3 rounded-btn border border-line text-[13px] bg-surface" disabled>
                    <option value="">Semua Kategori</option>
                    @foreach (['Makanan', 'Minuman', 'Tambahan'] as $k)<option value="{{ $k }}" @selected($kategori === $k)>{{ $k }}</option>@endforeach
                </select>
                <select name="status" class="h-9 px-3 rounded-btn border border-line text-[13px] bg-surface" disabled>
                    <option value="">Semua Status</option>
                    @foreach (['Tersedia', 'Habis'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>@endforeach
                </select>
                <button type="submit" class="h-9 px-4 rounded-btn bg-primary-600 hover:bg-primary-500 text-white text-[13px] font-bold">Terapkan</button>
                @if ($cari !== '' || $kategori || $status)
                    <a href="{{ route('master.menu') }}" class="text-[13px] font-semibold text-primary-600 hover:underline">Reset</a>
                @endif
            </form>
        </div>

        <table class="w-full text-left">
            <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                <tr>
                    <th class="px-5 py-3">Menu &amp; Komposisi Resep</th>
                    <th class="px-5 py-3">Kategori</th>
                    <th class="px-5 py-3 text-right">Harga</th>
                    <th class="px-5 py-3 text-right">HPP</th>
                    <th class="px-5 py-3 text-right">Margin</th>
                    <th class="px-5 py-3 text-center">Status</th>
                    <th class="px-5 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line text-[14px]">
                @forelse ($daftarMenu as $m)
                    <tr class="hover:bg-page/50 align-top {{ $m->status === 'Habis' ? 'opacity-70' : '' }}">
                        <td class="px-5 py-3 max-w-[320px]">
                            <p class="font-bold text-ink">{{ $m->nama_menu }}</p>
                            @if ($m->tanpa_resep)
                                <p class="mt-0.5 text-[12px] font-semibold text-secondary-700">Resep belum diisi</p>
                            @else
                                <p class="mt-0.5 text-[12px] text-muted">
                                    {{ $m->resep->map(fn ($r) => ($r->bahanBaku->nama_bahan_baku ?? '?') . ' ' . rtrim(rtrim(number_format($r->jumlah_pakai, 3, ',', '.'), '0'), ',') . ' ' . ($r->bahanBaku->satuan ?? ''))->join(' · ') }}
                                </p>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-muted">{{ $m->kategori_menu }}</td>
                        <td class="px-5 py-3 text-right font-bold text-ink whitespace-nowrap">{{ rupiah($m->harga_jual) }}</td>
                        <td class="px-5 py-3 text-right text-muted whitespace-nowrap">{{ rupiah($m->hpp) }}</td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <span class="font-bold text-success-700">{{ rupiah($m->margin_rp) }}</span>
                            <span @class(['ml-1 text-[12px] font-semibold', 'text-success-700' => $m->margin_persen >= 30, 'text-secondary-700' => $m->margin_persen < 30])>{{ $m->margin_persen }}%</span>
                        </td>
                        <td class="px-5 py-3 text-center">
                            <span class="px-2.5 py-1 rounded-full text-[12px] font-bold {{ $m->status === 'Tersedia' ? 'bg-success-50 text-success-700' : 'bg-danger-50 text-danger-700' }}">{{ $m->status }}</span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex items-center justify-center gap-2">
                                <a href="{{ route('master.menu.show', $m->id_menu) }}" class="px-2.5 py-1 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle text-ink">Lihat</a>
                                <a href="{{ route('master.menu.edit', $m->id_menu) }}" class="px-2.5 py-1 rounded-btn border border-primary-500 text-[12px] font-bold text-primary-600 hover:bg-primary-50">Edit</a>
                                <form action="{{ route('master.menu.status', $m->id_menu) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle whitespace-nowrap {{ $m->status === 'Tersedia' ? 'text-secondary-700' : 'text-success-700' }}">
                                        {{ $m->status === 'Tersedia' ? 'Tandai Habis' : 'Tandai Tersedia' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-8 text-center text-muted">{{ $totalMenu ? 'Tidak ada menu yang cocok dengan pencarian.' : 'Belum ada menu yang tersimpan.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
