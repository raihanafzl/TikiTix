{{-- Pagination bertema gelap CineTix (menggantikan tampilan bawaan Laravel). --}}
@if ($paginator->hasPages())
    @php
        $base = 'inline-flex h-9 min-w-[2.25rem] items-center justify-center rounded-full px-3 text-sm font-medium transition';
        $idle = $base.' border border-white/10 bg-ink-800 text-gray-300 hover:border-gold-400/60 hover:text-white';
        $off = $base.' border border-white/5 bg-ink-850 text-gray-600 cursor-not-allowed';
    @endphp

    <nav role="navigation" aria-label="Navigasi halaman" class="mt-6 flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
        <p class="text-sm text-gray-400">
            Menampilkan
            <span class="font-semibold text-gray-200">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-gray-200">{{ $paginator->lastItem() }}</span>
            dari <span class="font-semibold text-gray-200">{{ $paginator->total() }}</span>
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="{{ $off }}" aria-disabled="true" aria-label="Sebelumnya">&lsaquo;</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $idle }}" aria-label="Sebelumnya">&lsaquo;</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="{{ $off }} !border-transparent !bg-transparent">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="{{ $base }} bg-gold-400 font-bold text-ink-950">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="{{ $idle }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $idle }}" aria-label="Berikutnya">&rsaquo;</a>
            @else
                <span class="{{ $off }}" aria-disabled="true" aria-label="Berikutnya">&rsaquo;</span>
            @endif
        </div>
    </nav>
@endif
