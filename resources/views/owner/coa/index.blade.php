@extends('layouts.app')

@section('title', 'Chart of Accounts')
@section('breadcrumb', 'Owner / Akuntansi / Chart of Accounts')

@section('content')
    <div class="flex items-start justify-between mb-5">
        <div>
            <h2 class="text-[26px] font-bold text-ink">Chart of Accounts</h2>
            <p class="text-[14px] text-muted mt-1">Daftar akun untuk pencatatan jurnal.</p>
        </div>
        <a href="{{ route('coa.create') }}" class="h-10 px-5 rounded-btn bg-primary-500 hover:bg-primary-600 text-white text-[14px] font-semibold inline-flex items-center gap-2"><i data-lucide="plus" class="w-4 h-4"></i> Tambah Akun</a>
    </div>

    <div class="bg-surface border border-line rounded-card p-4 mb-6 flex flex-wrap items-center gap-3">
        <a href="{{ route('coa.index', array_filter(['cari' => $cari])) }}" @class(['h-9 px-4 rounded-btn border text-[14px] font-medium inline-flex items-center', 'border-primary-500 text-primary-600 bg-primary-50' => ! $kategori, 'border-line hover:bg-subtle' => $kategori])>Semua ({{ $total }})</a>
        @foreach (['Aset' => 'Aset', 'Kewajiban' => 'Liabilitas', 'Ekuitas' => 'Ekuitas', 'Pendapatan' => 'Pendapatan', 'Beban' => 'Beban'] as $kode => $label)
            <a href="{{ route('coa.index', array_filter(['kategori' => $kode, 'cari' => $cari])) }}" @class(['h-9 px-4 rounded-btn border text-[14px] font-medium inline-flex items-center', 'border-primary-500 text-primary-600 bg-primary-50' => $kategori === $kode, 'border-line hover:bg-subtle' => $kategori !== $kode])>{{ $label }}</a>
        @endforeach

        <form method="GET" class="ml-auto relative">
            @if ($kategori)<input type="hidden" name="kategori" value="{{ $kategori }}">@endif
            <i data-lucide="search" class="w-4 h-4 text-muted absolute left-3 top-1/2 -translate-y-1/2"></i>
            <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari kode atau nama akun…" class="h-9 w-72 pl-9 pr-3 rounded-btn border border-line text-[14px]">
        </form>
    </div>

    <div class="bg-surface border border-line rounded-card p-4 mb-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-6 text-[14px]">
            <div>
                <span class="text-muted">Total Saldo Awal Debit:</span>
                <span class="ml-1.5 font-bold text-ink">{{ rupiah($totalSaldoDebit) }}</span>
            </div>
            <div>
                <span class="text-muted">Total Saldo Awal Kredit:</span>
                <span class="ml-1.5 font-bold text-ink">{{ rupiah($totalSaldoKredit) }}</span>
            </div>
        </div>
        @if (abs($totalSaldoDebit - $totalSaldoKredit) >= 0.01)
            <div class="px-3.5 py-2 rounded-btn border bg-secondary-50 border-secondary-700/20 text-secondary-700 text-[13px] font-semibold">
                Total saldo awal debit dan kredit belum seimbang.
            </div>
        @endif
    </div>

    <div class="bg-surface border border-line rounded-card overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-subtle text-[12px] font-semibold text-muted uppercase">
                <tr><th class="px-5 py-3">Kode Akun</th><th class="px-5 py-3">Nama Akun</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Saldo Normal</th><th class="px-5 py-3 text-right">Saldo</th><th class="px-5 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line text-[14px]">
                @forelse ($daftar as $a)
                    <tr @class(['h-12 hover:bg-page/50', 'opacity-60' => ! $a->aktif])>
                        <td class="px-5 font-mono font-semibold text-ink">{{ $a->kode_akun }}</td>
                        <td class="px-5">{{ $a->nama_akun }} @if (! $a->aktif)<span class="ml-2 px-2 py-0.5 rounded-full bg-subtle text-muted text-[11px] font-semibold">Nonaktif</span>@endif</td>
                        <td class="px-5 text-muted">{{ $a->label_kategori }}</td>
                        <td class="px-5 text-muted">{{ $a->saldo_normal }}</td>
                        <td class="px-5 text-right font-semibold">{{ rupiah($a->saldo) }}</td>
                        <td class="px-5">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('coa.edit', $a->kode_akun) }}" class="px-3 py-1.5 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle">Ubah</a>
                                <form action="{{ route('coa.toggle', $a->kode_akun) }}" method="POST">@csrf
                                    <button class="px-3 py-1.5 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle">{{ $a->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-muted">Tidak ada akun yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-[12px] text-muted">Akun tidak dapat dihapus karena terkait jurnal; nonaktifkan bila tidak dipakai lagi.</p>
@endsection
