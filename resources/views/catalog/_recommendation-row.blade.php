{{-- Satu deret rekomendasi (geser horizontal). $kind: 'terlaris' | 'rating' --}}
@php $isSales = $kind === 'terlaris'; @endphp

<section class="space-y-4" aria-labelledby="judul-{{ $kind }}" data-recommendation="{{ $kind }}">
    <div class="flex items-end justify-between gap-3">
        <div>
            <h2 id="judul-{{ $kind }}" class="display-title flex items-center gap-2 text-3xl">
                @if ($isSales)
                    <svg class="h-6 w-6 text-curtain-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 0 0-1.071-.136 9.742 9.742 0 0 0-3.539 6.176 7.547 7.547 0 0 1-1.705-1.715.75.75 0 0 0-1.152-.082A9 9 0 1 0 15.68 4.534a7.46 7.46 0 0 1-2.717-2.248ZM15.75 14.25a3.75 3.75 0 1 1-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 0 1 1.925-3.546 3.75 3.75 0 0 1 3.255 3.718Z" clip-rule="evenodd"/></svg>
                    Paling Laris
                @else
                    <svg class="h-6 w-6 text-gold-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 1.5l2.6 5.3 5.9.9-4.25 4.1 1 5.85L10 14.9l-5.25 2.75 1-5.85L1.5 7.7l5.9-.9L10 1.5z"/></svg>
                    Rating Tertinggi
                @endif
            </h2>
            <p class="text-sm text-slate-500">
                {{ $isSales ? 'Tiket paling banyak terjual dalam '.\App\Services\RecommendationService::SALES_DAYS.' hari terakhir.' : 'Pilihan penonton TikiTix berdasarkan rating dan jumlah ulasan.' }}
            </p>
        </div>
    </div>

    <ol class="-mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0" role="list">
        @foreach ($films as $film)
            <li class="w-36 shrink-0 snap-start sm:w-44" data-rank="{{ $loop->iteration }}">
                <span class="sr-only">Peringkat {{ $loop->iteration }}:</span>
                <x-film-card :film="$film" :href="route('films.show', $film)" />
                <p class="mt-1 flex items-center gap-1.5 px-0.5 text-xs font-medium {{ $isSales ? 'text-curtain-600' : 'text-gold-700' }}">
                    <span class="rounded bg-gold-400 px-1.5 font-display text-sm leading-5 text-ink-950" aria-hidden="true">#{{ $loop->iteration }}</span>
                    @if ($isSales)
                        {{ $film->tickets_sold }} tiket terjual
                    @else
                        {{ number_format((float) $film->reviews_avg_rating, 1, ',', '') }}/5 · {{ $film->reviews_count }} ulasan
                    @endif
                </p>
            </li>
        @endforeach
    </ol>
</section>
