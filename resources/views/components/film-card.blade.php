@props(['film', 'href'])

<a href="{{ $href }}" class="group block focus:outline-none" data-film-card>
    <div class="relative overflow-hidden rounded-xl ring-1 ring-white/10 transition duration-300 group-hover:-translate-y-1 group-hover:ring-gold-400/60 group-hover:shadow-glow group-focus-visible:ring-2 group-focus-visible:ring-gold-400">
        <x-poster :film="$film" size="sm" class="aspect-[2/3] transition duration-500 group-hover:scale-[1.03]" />

        <span class="absolute left-2 top-2 rounded-md bg-black/60 px-1.5 py-0.5 text-[10px] font-bold text-white ring-1 ring-white/20 backdrop-blur">{{ $film->rating }}</span>

        @if ($film->status === \App\Enums\FilmStatus::Upcoming)
            <span class="absolute right-2 top-2 rounded-md bg-gold-400 px-1.5 py-0.5 text-[10px] font-bold uppercase text-ink-950">Segera</span>
        @endif

        <div class="absolute inset-x-0 bottom-0 flex translate-y-full items-center justify-center bg-gradient-to-t from-black/90 to-transparent pb-3 pt-8 transition duration-300 group-hover:translate-y-0">
            <span class="rounded-full bg-gold-400 px-3 py-1 text-xs font-bold uppercase tracking-wider text-ink-950">
                {{ $film->status === \App\Enums\FilmStatus::Upcoming ? 'Lihat detail' : 'Beli tiket' }}
            </span>
        </div>
    </div>
    <div class="px-0.5 pt-3">
        <h3 class="font-semibold leading-snug text-white transition group-hover:text-gold-300">{{ $film->title }}</h3>
        <p class="mt-1 text-xs text-gray-400">{{ $film->genre }} · {{ $film->duration_min }} menit</p>
        @if ($film->status === \App\Enums\FilmStatus::Upcoming)
            <p class="mt-1 text-xs font-medium text-gold-300">Tayang {{ $film->release_date->translatedFormat('j F Y') }}</p>
        @endif
    </div>
</a>
