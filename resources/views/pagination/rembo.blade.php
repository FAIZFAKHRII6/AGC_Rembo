@if ($paginator->hasPages())
    <nav class="no-print flex items-center gap-1" role="navigation" aria-label="Halaman">
        @if ($paginator->onFirstPage())
            <span class="w-9 h-9 flex items-center justify-center rounded-btn text-muted/50">‹</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="w-9 h-9 flex items-center justify-center rounded-btn hover:bg-subtle" rel="prev" aria-label="Sebelumnya">‹</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="w-9 h-9 flex items-center justify-center text-muted">{{ $element }}</span>
            @else
                @foreach ($element as $halaman => $url)
                    @if ($halaman == $paginator->currentPage())
                        <span class="w-9 h-9 flex items-center justify-center rounded-btn bg-primary-50 text-primary-600 font-bold text-[14px]" aria-current="page">{{ $halaman }}</span>
                    @else
                        <a href="{{ $url }}" class="w-9 h-9 flex items-center justify-center rounded-btn hover:bg-subtle text-[14px]">{{ $halaman }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="w-9 h-9 flex items-center justify-center rounded-btn hover:bg-subtle" rel="next" aria-label="Berikutnya">›</a>
        @else
            <span class="w-9 h-9 flex items-center justify-center rounded-btn text-muted/50">›</span>
        @endif
    </nav>
@endif
