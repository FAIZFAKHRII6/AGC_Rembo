@props(['label', 'ikon', 'nilai', 'catatan' => null, 'kelas' => 'text-muted'])
<div class="bg-surface border border-line rounded-card p-5 shadow-[0_1px_2px_rgba(31,31,31,0.04)]">
    <div class="flex items-center gap-3">
        <span class="w-10 h-10 rounded-btn bg-primary-50 text-primary-600 flex items-center justify-center"><i data-lucide="{{ $ikon }}" class="w-5 h-5"></i></span>
        <span class="text-[15px] text-muted">{{ $label }}</span>
    </div>
    <p class="mt-4 text-[26px] font-bold text-ink leading-tight tracking-tight">{{ $nilai }}</p>
    @if ($catatan)<p class="mt-1.5 text-[13px] {{ $kelas }}">{{ $catatan }}</p>@endif
</div>
