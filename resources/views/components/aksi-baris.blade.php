@props(['lihat', 'edit' => null])
<div class="flex justify-end gap-2">
    <a href="{{ $lihat }}" class="px-2.5 py-1 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle text-ink">Lihat</a>
    @if ($edit)
        <a href="{{ $edit }}" class="px-2.5 py-1 rounded-btn border border-primary-500 text-[12px] font-bold text-primary-600 hover:bg-primary-50">Edit</a>
    @endif
</div>
