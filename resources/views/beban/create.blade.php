@extends('layouts.app')

@section('title', isset($beban) ? 'Edit Pengeluaran Beban' : 'Catat Pengeluaran Beban')

@section('content')
    @php $edit = isset($beban); @endphp
    <div class="bg-surface border border-line rounded-card p-6">
        <form action="{{ $edit ? route('beban.update', $beban) : route('beban.store') }}" method="POST" class="space-y-6">
            @csrf
            @if ($edit) @method('PUT') @endif
            <p class="text-[13px] text-muted">Pengeluaran kas non-bahan baku otomatis dijurnal: akun beban (debit) dan Kas (kredit).</p>

            <div class="grid grid-cols-3 gap-5">
                <div>
                    <label for="tanggal_beban" class="text-[13px] font-bold text-ink">Tanggal</label>
                    <input id="tanggal_beban" type="date" name="tanggal_beban" value="{{ old('tanggal_beban', $edit ? $beban->tanggal_beban->toDateString() : today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="kode_akun" class="text-[13px] font-bold text-ink">Akun COA</label>
                    <select id="kode_akun" name="kode_akun" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" required>
                        <option value=""></option>
                        @foreach ($daftarAkunBeban as $akun)
                            <option value="{{ $akun->kode_akun }}" @selected(old('kode_akun', $beban->jurnalDebit->kode_akun ?? null) === $akun->kode_akun)>{{ $akun->kode_akun }} - {{ $akun->nama_akun }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="total" class="text-[13px] font-bold text-ink">Total Pengeluaran (Rp)</label>
                    <input id="total" type="text" inputmode="decimal" data-uang autocomplete="off" name="total" value="{{ old('total', $edit ? (float) $beban->total : '') }}" placeholder="0" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
            </div>

            <div>
                <label for="nama_beban" class="text-[13px] font-bold text-ink">Keterangan Beban</label>
                <input id="nama_beban" type="text" name="nama_beban" value="{{ old('nama_beban', $beban->nama_beban ?? '') }}" placeholder="Contoh: Bayar listrik November" maxlength="150" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ $edit ? route('beban.show', $beban) : route('beban.index') }}" class="px-5 py-2.5 bg-subtle border border-line rounded-btn text-[14px] font-bold">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500">{{ $edit ? 'Simpan Perubahan' : 'Simpan Beban & Jurnal' }}</button>
            </div>
        </form>
    </div>
@endsection
