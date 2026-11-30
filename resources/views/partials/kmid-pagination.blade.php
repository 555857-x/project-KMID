{{-- Pagination gaya KMID (lingkaran biru). Pakai: $paginator->links('partials.kmid-pagination') --}}
@if ($paginator->hasPages())
    <nav class="flex items-center justify-center gap-2 mt-12 sm:mt-16" aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <span class="w-9 h-9 rounded-full flex items-center justify-center text-[#C4CEE0]" aria-hidden="true">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="w-9 h-9 rounded-full flex items-center justify-center text-[#004ADA] hover:bg-blue-50 transition-colors" aria-label="Halaman sebelumnya">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="w-9 h-9 flex items-center justify-center text-[#91A0B8] text-sm">…</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="w-9 h-9 rounded-full flex items-center justify-center bg-[#004ADA] text-white font-bold text-sm shadow-md shadow-blue-500/25">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="w-9 h-9 rounded-full flex items-center justify-center text-[#004ADA] font-semibold text-sm hover:bg-blue-50 transition-colors">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="w-9 h-9 rounded-full flex items-center justify-center text-[#004ADA] hover:bg-blue-50 transition-colors" aria-label="Halaman berikutnya">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>
        @else
            <span class="w-9 h-9 rounded-full flex items-center justify-center text-[#C4CEE0]" aria-hidden="true">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </span>
        @endif
    </nav>
@endif
