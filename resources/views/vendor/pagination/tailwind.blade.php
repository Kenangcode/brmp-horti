@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-[11px] text-brandMuted">
            Menampilkan
            @if ($paginator->firstItem())
                <span class="font-semibold text-brandText">{{ $paginator->firstItem() }}</span>
                <span class="mx-0.5">–</span>
                <span class="font-semibold text-brandText">{{ $paginator->lastItem() }}</span>
            @else
                <span class="font-semibold text-brandText">{{ $paginator->count() }}</span>
            @endif
            dari
            <span class="font-semibold text-brandText">{{ $paginator->total() }}</span>
            data
        </p>

        <div class="flex items-center justify-end gap-1.5 sm:ml-auto">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-brandBorder bg-white text-brandMuted hover:bg-gray-50 hover:text-brandText transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
            @endif

            {{-- Page numbers: jendela 4 halaman, sisanya diringkas jadi elipsis --}}
            @php
                $windowSize = 4;
                $currentPage = $paginator->currentPage();
                $lastPage = $paginator->lastPage();
                $windowStart = max(1, min($currentPage - 1, $lastPage - $windowSize + 1));
                $windowEnd = min($lastPage, $windowStart + $windowSize - 1);
            @endphp

            @if ($windowStart > 1)
                <span aria-hidden="true"
                    class="inline-flex items-center justify-center w-6 h-8 text-[11px] font-semibold text-gray-400 select-none">&hellip;</span>
            @endif

            @for ($page = $windowStart; $page <= $windowEnd; $page++)
                @if ($page === $currentPage)
                    <span aria-current="page"
                        class="inline-flex items-center justify-center min-w-8 h-8 px-2 rounded-lg border border-gray-300 bg-gray-100 text-[11px] font-bold text-brandText shadow-inner cursor-default">
                        {{ $page }}
                    </span>
                @else
                    <a href="{{ $paginator->url($page) }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}"
                        class="inline-flex items-center justify-center min-w-8 h-8 px-2 rounded-lg border border-brandBorder bg-white text-[11px] font-semibold text-brandMuted hover:bg-gray-50 hover:text-brandText transition">
                        {{ $page }}
                    </a>
                @endif
            @endfor

            @if ($windowEnd < $lastPage)
                <span aria-hidden="true"
                    class="inline-flex items-center justify-center w-6 h-8 text-[11px] font-semibold text-gray-400 select-none">&hellip;</span>
            @endif

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-brandBorder bg-white text-brandMuted hover:bg-gray-50 hover:text-brandText transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="{{ __('pagination.next') }}"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
