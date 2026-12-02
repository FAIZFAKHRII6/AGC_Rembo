@props(['baris'])
@php $namaAkun = \App\Models\Coa::pluck('nama_akun', 'kode_akun'); @endphp
<div class="bg-surface border border-line rounded-card overflow-hidden">
    <div class="px-5 py-4 border-b border-line"><h3 class="text-[16px] font-bold text-ink">Jurnal Otomatis</h3></div>
    <table class="w-full text-left">
        <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
            <tr><th class="px-5 py-3 w-28">Kode</th><th class="px-5 py-3">Akun</th><th class="px-5 py-3 text-right">Debit</th><th class="px-5 py-3 text-right">Kredit</th></tr>
        </thead>
        <tbody class="divide-y divide-line text-[14px]">
            @foreach ($baris as $j)
                <tr>
                    <td class="px-5 py-2.5 text-muted">{{ $j->kode_akun }}</td>
                    <td class="px-5 py-2.5 {{ $j->kredit > 0 ? 'pl-10' : '' }}">{{ $namaAkun[$j->kode_akun] ?? $j->kode_akun }}</td>
                    <td class="px-5 py-2.5 text-right">{{ $j->debit > 0 ? rupiah($j->debit) : '' }}</td>
                    <td class="px-5 py-2.5 text-right">{{ $j->kredit > 0 ? rupiah($j->kredit) : '' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot class="bg-primary-50 font-bold text-[14px]">
            <tr><td colspan="2" class="px-5 py-3 text-right">Total</td><td class="px-5 py-3 text-right">{{ rupiah($baris->sum('debit')) }}</td><td class="px-5 py-3 text-right">{{ rupiah($baris->sum('kredit')) }}</td></tr>
        </tfoot>
    </table>
</div>
