@if ($paginator->hasPages())
<nav class="flex items-center justify-center gap-1" aria-label="Pagination">
    {{-- Previous Page --}}
    @if ($paginator->onFirstPage())
    <span class="px-3 py-2 text-sm text-slate-600 bg-slate-900 border border-white/5 rounded-xl cursor-not-allowed">←</span>
    @else
    <a href="{{ $paginator->previousPageUrl() }}"
       class="px-3 py-2 text-sm text-slate-300 hover:text-white bg-slate-900 hover:bg-slate-800 border border-white/5 rounded-xl transition-colors">
        ←
    </a>
    @endif

    {{-- Page Links --}}
    @foreach ($elements as $element)
        @if (is_string($element))
        <span class="px-3 py-2 text-sm text-slate-500">{{ $element }}</span>
        @endif

        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())
                <span class="px-3 py-2 text-sm font-bold text-white bg-indigo-600 border border-indigo-500 rounded-xl">{{ $page }}</span>
                @else
                <a href="{{ $url }}"
                   class="px-3 py-2 text-sm text-slate-300 hover:text-white bg-slate-900 hover:bg-slate-800 border border-white/5 rounded-xl transition-colors">
                    {{ $page }}
                </a>
                @endif
            @endforeach
        @endif
    @endforeach

    {{-- Next Page --}}
    @if ($paginator->hasMorePages())
    <a href="{{ $paginator->nextPageUrl() }}"
       class="px-3 py-2 text-sm text-slate-300 hover:text-white bg-slate-900 hover:bg-slate-800 border border-white/5 rounded-xl transition-colors">
        →
    </a>
    @else
    <span class="px-3 py-2 text-sm text-slate-600 bg-slate-900 border border-white/5 rounded-xl cursor-not-allowed">→</span>
    @endif
</nav>
@endif
