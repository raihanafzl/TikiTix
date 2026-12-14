@php
    use App\Enums\FilmStatus;
    $isNowPlaying = $filters->tab === FilmStatus::NowPlaying;
    $selectClass = 'text-sm';
@endphp

<x-app-layout>
    @if ($featured)
        {{-- Hero film unggulan --}}
        <section class="relative isolate overflow-hidden border-b border-white/5" data-hero>
            <div class="absolute inset-0 -z-10">
                <x-poster :film="$featured" size="lg" class="h-full w-full scale-110 opacity-40 blur-2xl" />
                <div class="absolute inset-0 bg-gradient-to-r from-ink-900 via-ink-900/85 to-ink-900/30"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-ink-900 via-transparent to-transparent"></div>
            </div>

            <div class="mx-auto grid max-w-7xl items-center gap-8 px-4 py-12 sm:px-6 md:grid-cols-[1fr_auto] lg:px-8 lg:py-16">
                <div class="max-w-xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-curtain-500/15 px-3 py-1 text-xs font-bold uppercase tracking-widest text-curtain-400 ring-1 ring-inset ring-curtain-400/30">
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-curtain-400"></span>
                        Sedang Tayang
                    </span>
                    <h1 class="mt-4 font-display text-5xl uppercase leading-[0.95] tracking-wide text-white sm:text-6xl lg:text-7xl">{{ $featured->title }}</h1>
                    <p class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-gray-300">
                        <span>{{ $featured->genre }}</span>
                        <span class="text-gray-600">•</span>
                        <span>{{ $featured->duration_min }} menit</span>
                        <span class="rounded border border-white/25 px-1.5 text-xs font-semibold">{{ $featured->rating }}</span>
                    </p>
                    <p class="mt-4 line-clamp-3 text-gray-400">{{ $featured->synopsis }}</p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('films.show', $featured) }}" class="btn-gold">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v1.5a1.5 1.5 0 0 0 0 3V12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-1.5a1.5 1.5 0 0 0 0-3V6Z"/></svg>
                            Beli Tiket
                        </a>
                        <a href="#daftar-film" class="btn-ghost">Lihat semua film</a>
                    </div>
                </div>

                <div class="hidden w-56 rotate-2 overflow-hidden rounded-2xl shadow-2xl shadow-black/60 ring-1 ring-white/15 md:block lg:w-64">
                    <x-poster :film="$featured" size="md" class="aspect-[2/3]" />
                </div>
            </div>
        </section>
    @endif

    @if ($bestSellers->isNotEmpty() || $topRated->isNotEmpty())
        <div class="mx-auto max-w-7xl space-y-10 px-4 pt-10 sm:px-6 lg:px-8" data-recommendations>
            @if ($bestSellers->isNotEmpty())
                @include('catalog._recommendation-row', ['kind' => 'terlaris', 'films' => $bestSellers])
            @endif
            @if ($topRated->isNotEmpty())
                @include('catalog._recommendation-row', ['kind' => 'rating', 'films' => $topRated])
            @endif
        </div>
    @endif

    <div class="py-8" id="daftar-film">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="display-title text-4xl">Film di CineTix</h2>
                    <p class="text-sm text-gray-400">Pilih film, jadwal, dan kursi favoritmu.</p>
                </div>

                {{-- Tab --}}
                <nav class="inline-flex self-start rounded-full border border-white/10 bg-ink-800 p-1" aria-label="Kategori film">
                    @foreach ([FilmStatus::NowPlaying, FilmStatus::Upcoming] as $tab)
                        <a href="{{ route('home', $tab === FilmStatus::NowPlaying ? array_filter(['q' => $filters->search]) : array_filter(['tab' => $tab->value, 'q' => $filters->search])) }}"
                           @class(['pill', 'pill-active' => $filters->tab === $tab])
                           @if ($filters->tab === $tab) aria-current="page" @endif>
                            {{ $tab->label() }}
                        </a>
                    @endforeach
                </nav>
            </div>

            {{-- Pencarian & filter --}}
            <form method="GET" action="{{ route('home') }}" class="panel p-4">
                @unless ($isNowPlaying)
                    <input type="hidden" name="tab" value="{{ $filters->tab->value }}">
                @endunless

                <div class="flex flex-col gap-3 md:flex-row md:items-end">
                    <div class="flex-1">
                        <x-input-label for="q" value="Cari judul" />
                        <div class="relative mt-1">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 3.47 9.77l3.13 3.13a.75.75 0 1 0 1.06-1.06l-3.13-3.13A5.5 5.5 0 0 0 9 3.5ZM5 9a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z" clip-rule="evenodd"/></svg>
                            <x-text-input id="q" type="search" name="q" :value="$filters->search" placeholder="Contoh: Mudik" class="block w-full pl-9" />
                        </div>
                    </div>

                    @if ($isNowPlaying)
                        <div>
                            <x-input-label for="cabang" value="Cabang" />
                            <select id="cabang" name="cabang" class="mt-1 block w-full {{ $selectClass }}">
                                <option value="">Semua cabang</option>
                                @foreach ($cinemas as $cinema)
                                    <option value="{{ $cinema->id }}" @selected($filters->cinemaId === $cinema->id)>{{ $cinema->city }} – {{ $cinema->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="tanggal" value="Tanggal" />
                            <select id="tanggal" name="tanggal" class="mt-1 block w-full {{ $selectClass }}">
                                <option value="">Semua tanggal</option>
                                @foreach ($dates as $date)
                                    <option value="{{ $date->toDateString() }}" @selected($filters->date?->isSameDay($date))>
                                        {{ $date->isToday() ? 'Hari ini' : $date->translatedFormat('D, j M') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="tipe" value="Tipe studio" />
                            <select id="tipe" name="tipe" class="mt-1 block w-full {{ $selectClass }}">
                                <option value="">Semua tipe</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}" @selected($filters->type === $type)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="flex items-center gap-2">
                        <x-primary-button>Terapkan</x-primary-button>
                        @if ($filters->search || $filters->hasScheduleFilters())
                            <a href="{{ route('home', $isNowPlaying ? [] : ['tab' => $filters->tab->value]) }}"
                               class="inline-flex items-center px-3 text-sm text-gray-400 hover:text-gold-300">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Daftar film --}}
            @if ($films->isEmpty())
                <div class="panel flex flex-col items-center p-12 text-center text-gray-300">
                    <svg class="h-12 w-12 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 0 1-1.125-1.125M3.375 19.5h1.5C5.496 19.5 6 18.996 6 18.375m-3.75.125v-13.5c0-.621.504-1.125 1.125-1.125h17.25c.621 0 1.125.504 1.125 1.125v13.5m-19.5 0V5.625M21 18.375V5.625M6 18.375V5.625m12 12.75V5.625"/></svg>
                    <p class="mt-3 font-semibold">Film tidak ditemukan.</p>
                    <p class="mt-1 text-sm text-gray-400">Coba ubah kata kunci atau filter yang dipilih.</p>
                </div>
            @else
                <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                    @foreach ($films as $film)
                        <x-film-card :film="$film"
                                     :href="route('films.show', array_merge(['film' => $film], $filters->query(['tab' => null, 'q' => null])))" />
                    @endforeach
                </div>

                {{ $films->links() }}
            @endif
        </div>
    </div>
</x-app-layout>
