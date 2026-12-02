@props(['route', 'icon', 'aktif' => null])
@php($isAktif = request()->routeIs(...explode(',', $aktif ?? $route)))
<a href="{{ route($route) }}" @class([
    'flex items-center gap-3 px-3 h-10 rounded-btn text-[14px]',
    'bg-primary-50 text-primary-600 font-semibold' => $isAktif,
    'text-ink hover:bg-subtle' => ! $isAktif,
])>
    <i data-lucide="{{ $icon }}" class="w-5 h-5"></i> {{ $slot }}
</a>
