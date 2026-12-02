@props(['judul', 'data' => [], 'statistik' => [], 'tutup', 'edit' => null])
<div class="bg-surface border border-primary-500/40 rounded-card p-6">
    <div class="flex justify-between items-start mb-4">
        <h3 class="text-[16px] font-bold text-ink">{{ $judul }}</h3>
        <div class="flex gap-2">
            @if ($edit)<a href="{{ $edit }}" class="px-3 py-1.5 rounded-btn border border-primary-500 text-[12px] font-bold text-primary-600 hover:bg-primary-50">Edit</a>@endif
            <a href="{{ $tutup }}" class="px-3 py-1.5 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle">Tutup</a>
        </div>
    </div>
    <div class="grid grid-cols-3 gap-x-8 gap-y-4 text-[14px]">
        @foreach ($data as $label => $nilai)
            <div><p class="text-[12px] font-bold text-muted uppercase">{{ $label }}</p><p class="mt-1 text-ink">{{ $nilai !== null && $nilai !== '' ? $nilai : '-' }}</p></div>
        @endforeach
    </div>
    @if ($statistik)
        <div class="mt-5 pt-4 border-t border-line grid grid-cols-3 gap-x-8 text-[14px]">
            @foreach ($statistik as $label => $nilai)
                <div><p class="text-[12px] font-bold text-muted uppercase">{{ $label }}</p><p class="mt-1 font-bold text-ink">{{ $nilai }}</p></div>
            @endforeach
        </div>
    @endif
</div>
