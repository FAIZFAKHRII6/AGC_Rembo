{{--
    Bilah filter laporan: dropdown periode (Hari ini / Minggu ini / Bulan ini / Custom) + rentang tanggal, filter tambahan (slot),
    Terapkan, Unduh PDF, Cetak. Parameter lain yang perlu dipertahankan disebut di `keep`.
--}}
@props(['periode', 'keep' => []])
<form method="GET" class="no-print bg-surface border border-line rounded-card p-4 mb-6"
      x-data="{ mode: '{{ $periode->kode }}' }">
    @foreach ($keep as $nama)
        @if (request()->filled($nama))<input type="hidden" name="{{ $nama }}" value="{{ request($nama) }}">@endif
    @endforeach

    <div class="flex flex-wrap items-center gap-2.5">
        {{-- Dropdown periode: memilih Hari/Minggu/Bulan ini langsung menerapkan; Custom membuka isian tanggal. --}}
        <div class="relative">
            <label for="periode" class="sr-only">Periode</label>
            <select id="periode" name="periode" x-model="mode" @change="if (mode !== 'custom') $el.form.submit()"
                    class="h-10 pl-3 pr-9 rounded-btn border border-primary-500 bg-primary-50 text-primary-600 text-[14px] font-semibold min-w-[150px] cursor-pointer" disabled>
                @foreach (['hari-ini' => 'Hari ini', 'minggu-ini' => 'Minggu ini', 'bulan-ini' => 'Bulan ini', 'custom' => 'Custom'] as $kode => $label)
                    <option value="{{ $kode }}" @selected($periode->kode === $kode)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div x-show="mode !== 'custom'" class="h-10 px-3 rounded-btn border border-line flex items-center gap-2 text-[14px] text-ink">
            <i data-lucide="calendar" class="w-4 h-4 text-muted"></i> {{ $periode->label() }}
        </div>
        <div x-show="mode === 'custom'" x-cloak class="flex items-center gap-2">
            <input type="date" name="dari" value="{{ $periode->dari->toDateString() }}" max="{{ today()->toDateString() }}" class="h-10 w-[136px] px-2 rounded-btn border border-line text-[13px]">
            <span class="text-muted">–</span>
            <input type="date" name="sampai" value="{{ $periode->sampai->toDateString() }}" max="{{ today()->toDateString() }}" class="h-10 w-[136px] px-2 rounded-btn border border-line text-[13px]">
        </div>

        {{ $slot }}

        <button type="submit" class="h-10 px-5 rounded-btn bg-primary-500 hover:bg-primary-600 text-white text-[14px] font-semibold ml-auto">Terapkan</button>
    </div>

    <div class="flex items-center gap-3 mt-3">
        <button type="button" onclick="window.print()" class="h-10 px-4 rounded-btn border border-primary-500 text-primary-600 hover:bg-primary-50 text-[14px] font-semibold flex items-center gap-2">
            <i data-lucide="download" class="w-4 h-4"></i> Unduh PDF
        </button>
        <button type="button" onclick="window.print()" class="h-10 px-4 rounded-btn border border-line hover:bg-subtle text-[14px] font-medium flex items-center gap-2">
            <i data-lucide="printer" class="w-4 h-4"></i> Cetak
        </button>
    </div>
</form>
