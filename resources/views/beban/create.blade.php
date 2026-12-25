@extends('layouts.app')

@section('title', 'Catat Pengeluaran Beban')

@section('content')
    <div class="bg-surface border border-line rounded-card p-6">
        <form action="{{ route('beban.store') }}" method="POST" x-data="{ sedangSimpan: false }" @submit="if (sedangSimpan) { $event.preventDefault(); } else { sedangSimpan = true; }" class="space-y-6">
            @csrf
            <p class="text-[13px] text-muted">Pengeluaran kas non-bahan baku otomatis dijurnal: akun beban (debit) dan Kas (kredit).</p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label for="tanggal_beban" class="text-[13px] font-bold text-ink">Tanggal</label>
                    <input id="tanggal_beban" type="date" name="tanggal_beban" value="{{ old('tanggal_beban', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="kode_akun" class="text-[13px] font-bold text-ink">Akun COA</label>
                    <select id="kode_akun" name="kode_akun" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" required>
                        <option value=""></option>
                        @foreach ($daftarAkunBeban as $akun)
                            <option value="{{ $akun->kode_akun }}" @selected((string) old('kode_akun') === (string) $akun->kode_akun)>{{ $akun->kode_akun }} - {{ $akun->nama_akun }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="total" class="text-[13px] font-bold text-ink">Total Pengeluaran (Rp)</label>
                    <input id="total" type="text" inputmode="decimal" data-uang autocomplete="off" name="total" value="{{ old('total', '') }}" placeholder="0" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
            </div>

            <div>
                <label for="nama_beban" class="text-[13px] font-bold text-ink">Keterangan Beban</label>
                <input id="nama_beban" type="text" name="nama_beban" value="{{ old('nama_beban', '') }}" placeholder="Contoh: Bayar listrik November" maxlength="150" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('beban.index') }}" class="px-5 py-2.5 bg-subtle border border-line rounded-btn text-[14px] font-bold">Batal</a>
                <button type="submit" :disabled="sedangSimpan" class="px-6 py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500 disabled:opacity-50" x-text="sedangSimpan ? 'Menyimpan...' : 'Simpan Beban & Jurnal'">Simpan Beban &amp; Jurnal</button>
            </div>
        </form>
    </div>
@endsection
