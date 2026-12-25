@extends('layouts.app')

@section('title', $akun ? 'Ubah Akun' : 'Tambah Akun')
@section('breadcrumb', 'Owner / Akuntansi / Chart of Accounts / ' . ($akun ? 'Ubah' : 'Tambah'))

@section('content')
    @php
        $panduan = collect(\App\Models\Coa::PANDUAN)->map(fn ($p, $k) => ['awalan' => implode(' / ', array_map(fn ($a) => $a . 'xxx', $p[0])), 'normal' => $p[1], 'nama' => $k === 'Kewajiban' ? 'Liabilitas' : $k]);
    @endphp

    <div class="mb-5">
        <h2 class="text-[26px] font-bold text-ink">{{ $akun ? 'Ubah Akun' : 'Tambah Akun' }}</h2>
        <p class="text-[14px] text-muted mt-1">Atribut COA: Kode_Akun, Nama_Akun, Kategori, Saldo_Normal.</p>
    </div>

    <div class="grid grid-cols-[1fr_340px] gap-6 items-start"
         x-data="{ kategori: @js(old('kategori', $akun?->kategori ?? '')), tetap: @js($akun?->saldo_normal),
                   bawaan: { Aset: 'Debit', Kewajiban: 'Kredit', Ekuitas: 'Kredit', Pendapatan: 'Kredit', Beban: 'Debit' },
                   normal() { return this.tetap || this.bawaan[this.kategori] || ''; } }">
        <form action="{{ $akun ? route('coa.update', $akun->kode_akun) : route('coa.store') }}" method="POST" class="bg-surface border border-line rounded-card p-6 space-y-6">
            @csrf
            @if ($akun) @method('PUT') @endif
            <h3 class="text-[18px] font-bold text-ink">Data Akun</h3>

            <div class="grid grid-cols-2 gap-5">
                <div>
                    <label for="kode_akun" class="text-[13px] font-bold text-ink">Kode Akun</label>
                    <input id="kode_akun" name="kode_akun" value="{{ old('kode_akun', $akun?->kode_akun) }}" maxlength="4" inputmode="numeric" placeholder="Masukkan kode akun" @disabled($akun) @required(! $akun)
                           class="w-full h-11 px-3 mt-1 rounded-btn border border-line text-[14px] font-mono disabled:bg-subtle disabled:text-muted">
                    <p class="mt-1.5 text-[12px] text-muted">Format: 4 digit, awalan sesuai kategori, contoh 6106</p>
                </div>
                <div>
                    <label for="kategori" class="text-[13px] font-bold text-ink">Kategori</label>
                    @if ($akun)
                        <input value="{{ $akun->label_kategori }}" disabled class="w-full h-11 px-3 mt-1 rounded-btn border border-line text-[14px] bg-subtle text-muted">
                    @else
                        <select id="kategori" name="kategori" x-model="kategori" required class="w-full h-11 px-3 mt-1 rounded-btn border border-line text-[14px]">
                           <option value=""></option>
                            <option value="">Pilih kategori</option>
                            @foreach ($panduan as $k => $p)<option value="{{ $k }}">{{ $p['nama'] }}</option>@endforeach
                        </select>
                    @endif
                </div>
            </div>

            <div>
                <label for="nama_akun" class="text-[13px] font-bold text-ink">Nama Akun</label>
                <input id="nama_akun" name="nama_akun" value="{{ old('nama_akun', $akun?->nama_akun) }}" maxlength="100" required placeholder="Masukkan nama akun" class="w-full h-11 px-3 mt-1 rounded-btn border border-line text-[14px]">
            </div>

            <div x-show="['Aset', 'Kewajiban', 'Ekuitas'].includes(kategori)" x-cloak>
                <label for="saldo_awal" class="text-[13px] font-bold text-ink">Saldo Awal (Rp)</label>
                <input id="saldo_awal" type="text" inputmode="decimal" data-uang autocomplete="off" name="saldo_awal"
                       value="{{ old('saldo_awal', isset($akun) ? (float) $akun->saldo_awal : 0) }}"
                       placeholder="0"
                       class="w-full h-11 px-3 mt-1 rounded-btn border border-line text-[14px]">
                <p class="mt-1.5 text-[12px] text-muted">Hanya diisi untuk akun neraca (Aset, Liabilitas, Ekuitas).</p>
            </div>

            <div>
                <p class="text-[13px] font-bold text-ink">Saldo Normal <span class="font-normal text-muted">· otomatis</span></p>
                {{-- Hanya tampilan: saldo normal ditentukan sistem dari kategori, tidak dikirim dari form. --}}
                <div class="grid grid-cols-2 gap-4 mt-1" aria-live="polite">
                    @foreach (['Debit' => 'Bertambah di sisi debit', 'Kredit' => 'Bertambah di sisi kredit'] as $s => $ket)
                        <div class="flex items-start gap-3 p-4 rounded-btn border transition-colors"
                             :class="normal() === '{{ $s }}' ? 'border-primary-500 bg-primary-50' : 'border-line opacity-50'">
                            <span class="mt-1 w-4 h-4 rounded-full border-2 shrink-0" :class="normal() === '{{ $s }}' ? 'border-primary-500 bg-primary-500 ring-2 ring-inset ring-white' : 'border-line'"></span>
                            <span><span class="block text-[14px] font-semibold text-ink">{{ $s }}</span><span class="text-[12px] text-muted">{{ $ket }}</span></span>
                        </div>
                    @endforeach
                </div>
                <p x-show="!normal()" class="mt-2 text-[12px] text-secondary-700 font-semibold">Pilih kategori untuk menentukan saldo normal.</p>
                <p class="mt-2 text-[12px] text-muted">Ditentukan sistem sesuai aturan akuntansi: Aset dan Beban bersaldo normal Debit; Liabilitas, Ekuitas, dan Pendapatan bersaldo normal Kredit.</p>
                <p class="mt-1 text-[12px] text-muted">Akun tidak dapat dihapus karena terkait jurnal; nonaktifkan bila tidak dipakai lagi.</p>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('coa.index') }}" class="px-5 h-10 inline-flex items-center rounded-btn border border-line text-[14px] font-semibold">Batal</a>
                <button type="submit" class="px-6 h-10 rounded-btn bg-primary-500 hover:bg-primary-600 text-white text-[14px] font-semibold">Simpan Akun</button>
            </div>
        </form>

        <div class="bg-surface border border-line rounded-card p-6">
            <h3 class="text-[16px] font-bold text-ink">Panduan kode akun</h3>
            <table class="w-full mt-3 text-[13px]">
                <thead class="text-[11px] text-muted uppercase"><tr><th class="py-2 text-left">Awalan</th><th class="py-2 text-left">Kategori</th><th class="py-2 text-left">Saldo Normal</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($panduan as $p)<tr><td class="py-2 font-mono">{{ $p['awalan'] }}</td><td class="py-2">{{ $p['nama'] }}</td><td class="py-2">{{ $p['normal'] }}</td></tr>@endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
