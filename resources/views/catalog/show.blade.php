@php
    use App\Enums\FilmStatus;
    $selectClass = 'text-sm';
    $rupiah = fn (int $v) => 'Rp'.number_format($v, 0, ',', '.');
@endphp

<x-app-layout>
    {{-- Info film: latar poster diburamkan --}}
    <section class="relative isolate overflow-hidden border-b border-white/5">
        <div class="absolute inset-0 -z-10">
            <x-poster :film="$film" size="lg" class="h-full w-full scale-110 opacity-35 blur-2xl" />
            <div class="absolute inset-0 bg-gradient-to-t from-ink-900 via-ink-900/80 to-ink-900/40"></div>
        </div>

        <div class="mx-auto max-w-6xl px-4 pb-10 pt-6 sm:px-6 lg:px-8">
            <a href="{{ route('home', $film->status === FilmStatus::Upcoming ? ['tab' => 'upcoming'] : []) }}" class="text-sm text-gray-400 hover:text-gold-300">&larr; Kembali ke daftar film</a>

            <div class="mt-6 flex flex-col gap-8 sm:flex-row sm:items-end">
                <div class="w-44 shrink-0 self-center overflow-hidden rounded-2xl shadow-2xl shadow-black/60 ring-1 ring-white/15 sm:w-52 sm:self-auto">
                    <x-poster :film="$film" size="md" class="aspect-[2/3]" />
                </div>
                <div class="min-w-0">
                    <span @class([
                        'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold uppercase tracking-widest ring-1 ring-inset',
                        'bg-curtain-500/15 text-curtain-400 ring-curtain-400/30' => $film->status === FilmStatus::NowPlaying,
                        'bg-gold-400/15 text-gold-300 ring-gold-400/30' => $film->status === FilmStatus::Upcoming,
                    ])>{{ $film->status->label() }}</span>
                    <h1 class="mt-3 font-display text-5xl uppercase leading-[0.95] tracking-wide text-white sm:text-6xl">{{ $film->title }}</h1>
                    <dl class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-300">
                        <div><dt class="sr-only">Genre</dt><dd>{{ $film->genre }}</dd></div>
                        <div><dt class="sr-only">Durasi</dt><dd>{{ $film->duration_min }} menit</dd></div>
                        <div><dt class="sr-only">Rating usia</dt><dd><span class="rounded border border-white/25 px-1.5 text-xs font-semibold">{{ $film->rating }}</span></dd></div>
                        <div><dt class="inline text-gray-500">Rilis:</dt> <dd class="inline">{{ $film->release_date->translatedFormat('j F Y') }}</dd></div>
                    </dl>
                    @if ($reviewSummary['count'] > 0)
                        <a href="#ulasan" class="mt-3 inline-flex items-center gap-2 rounded-full bg-black/30 px-3 py-1 text-sm ring-1 ring-white/10 transition hover:ring-gold-400/60" data-film-rating>
                            <x-star-rating :value="$reviewSummary['average']" />
                            <span class="font-bold text-white">{{ number_format($reviewSummary['average'], 1, ',', '') }}</span>
                            <span class="text-gray-400">({{ $reviewSummary['count'] }} ulasan)</span>
                        </a>
                    @endif
                    <p class="mt-4 max-w-2xl leading-relaxed text-gray-300">{{ $film->synopsis }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="py-8">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
            {{-- Jadwal --}}
            <section class="panel space-y-5 p-6" aria-labelledby="judul-jadwal">
                <h2 id="judul-jadwal" class="display-title text-3xl">Jadwal Tayang</h2>

                @if ($film->status === FilmStatus::Upcoming)
                    <p class="text-gray-300">Segera tayang mulai {{ $film->release_date->translatedFormat('j F Y') }}. Jadwal akan diumumkan kemudian.</p>
                @else
                    <form method="GET" action="{{ route('films.show', $film) }}" class="flex flex-wrap items-end gap-3">
                        @if ($selectedDate)
                            <input type="hidden" name="tanggal" value="{{ $selectedDate->toDateString() }}">
                        @endif
                        <div>
                            <x-input-label for="cabang" value="Cabang" />
                            <select id="cabang" name="cabang" class="mt-1 {{ $selectClass }}">
                                <option value="">Semua cabang</option>
                                @foreach ($cinemas as $cinema)
                                    <option value="{{ $cinema->id }}" @selected($filters->cinemaId === $cinema->id)>{{ $cinema->city }} – {{ $cinema->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="tipe" value="Tipe studio" />
                            <select id="tipe" name="tipe" class="mt-1 {{ $selectClass }}">
                                <option value="">Semua tipe</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}" @selected($filters->type === $type)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-secondary-button type="submit">Terapkan</x-secondary-button>
                    </form>

                    @if ($dates->isEmpty())
                        <p class="text-gray-300">Tidak ada jadwal yang sesuai dalam 7 hari ke depan.</p>
                    @else
                        {{-- Pilihan tanggal --}}
                        <nav class="flex gap-2 overflow-x-auto pb-1" aria-label="Pilih tanggal">
                            @foreach ($dates as $date)
                                @php $active = $selectedDate && $date->isSameDay($selectedDate); @endphp
                                <a href="{{ route('films.show', array_merge(['film' => $film], $filters->query(['tab' => null, 'q' => null, 'tanggal' => $date->toDateString()]))) }}"
                                   @class([
                                       'w-[4.5rem] shrink-0 rounded-xl border px-1.5 py-2 text-center text-sm transition',
                                       'border-gold-400 bg-gold-400 text-ink-950 shadow-glow' => $active,
                                       'border-white/10 bg-ink-850 text-gray-200 hover:border-gold-400/60' => ! $active,
                                   ])
                                   @if ($active) aria-current="date" @endif>
                                    <span class="block whitespace-nowrap text-[11px] uppercase tracking-wide opacity-80">{{ $date->isToday() ? 'Hari ini' : $date->translatedFormat('D') }}</span>
                                    <span class="block font-display text-2xl leading-none">{{ $date->translatedFormat('j') }}</span>
                                    <span class="block text-[11px] uppercase">{{ $date->translatedFormat('M') }}</span>
                                </a>
                            @endforeach
                        </nav>

                        {{-- Jadwal per cabang --}}
                        <div class="space-y-4">
                            @foreach ($schedule as $group)
                                <div class="rounded-xl border border-white/10 bg-ink-850/60 p-4" data-cabang="{{ $group['cinema']->id }}">
                                    <h3 class="font-semibold text-white">{{ $group['cinema']->name }}</h3>
                                    <p class="text-xs text-gray-400">{{ $group['cinema']->city }} · {{ $group['cinema']->address }}</p>

                                    <ul class="mt-3 flex flex-wrap gap-2">
                                        @foreach ($group['showtimes'] as $showtime)
                                            <li>
                                                <a href="{{ route('seats.show', $showtime) }}"
                                                   class="block min-w-[8.5rem] rounded-xl border border-white/10 bg-ink-800 px-3 py-2 text-sm transition hover:-translate-y-0.5 hover:border-gold-400 hover:bg-gold-400/10 focus:outline-none focus:ring-2 focus:ring-gold-400"
                                                   aria-label="Pilih kursi {{ $showtime->startsAt()->format('H:i') }} di {{ $showtime->studio->name }}">
                                                    <span class="block font-display text-2xl leading-none text-white">{{ $showtime->startsAt()->format('H:i') }}</span>
                                                    <span class="block text-xs text-gray-400">s.d. {{ $showtime->endsAt()->format('H:i') }}</span>
                                                    <span class="block text-xs text-gray-300">{{ $showtime->studio->name }} · {{ $showtime->studio->type->label() }}</span>
                                                    <span class="block text-xs font-medium text-gold-300">{{ $rupiah($showtime->price()) }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif
            </section>

            @include('catalog._reviews')
        </div>
    </div>
</x-app-layout>
