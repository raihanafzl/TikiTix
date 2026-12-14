{{--
    Header model bioskop: bar biru tua (logo, cari film, lokasi, akun) + bar menu putih.
    $headerCinemas diisi View::composer di AppServiceProvider (bioskop per kota).
--}}
@php
    $cityOptions = $headerCinemas ?? collect();
    // Nilai query bisa berupa array (mis. ?q[]=x); hanya string yang dipakai.
    $headerQuery = is_string(request('q')) && request()->routeIs('home') ? request('q') : '';
    $currentCinema = is_numeric(request('cabang')) ? $cityOptions->flatten()->firstWhere('id', (int) request('cabang')) : null;
@endphp

<header x-data="{ open: false }" class="sticky top-0 z-40 shadow-sm" data-header>
    {{-- Bar atas biru tua --}}
    <div class="bg-navy-900 text-white">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" aria-label="TikiTix – Beranda" class="shrink-0">
                <x-application-logo light />
            </a>

            <form method="GET" action="{{ route('home') }}#daftar-film" role="search" class="ms-auto hidden md:block" data-header-search>
                <label for="cari-header" class="sr-only">Cari film</label>
                <div class="relative">
                    <input id="cari-header" type="search" name="q" value="{{ $headerQuery }}"
                           placeholder="Cari film…"
                           class="w-56 rounded-full border-navy-700 bg-navy-800 py-1.5 pe-9 ps-4 text-sm text-white placeholder-slate-300 focus:border-gold-400 focus:ring-gold-400 lg:w-72">
                    <button type="submit" class="absolute inset-y-0 end-0 flex items-center pe-3 text-slate-200 hover:text-white" aria-label="Cari">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                    </button>
                </div>
            </form>

            {{-- Lokasi: memilih bioskop untuk menyaring film & jadwal --}}
            <div class="relative hidden md:block" x-data="{ lokasi: false }" @click.outside="lokasi = false" data-location>
                <button type="button" @click="lokasi = ! lokasi" :aria-expanded="lokasi"
                        class="flex items-center gap-1.5 border-s border-navy-700 ps-4 text-sm font-semibold text-white hover:text-gold-300">
                    <svg class="h-4 w-4 text-gold-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                    {{ $currentCinema?->city ?? 'Semua lokasi' }}
                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4Z" clip-rule="evenodd"/></svg>
                </button>
                <div x-show="lokasi" x-cloak x-transition
                     class="absolute end-0 z-50 mt-3 w-64 rounded-xl border border-slate-200 bg-white p-2 text-sm text-slate-700 shadow-xl">
                    <a href="{{ route('home') }}#daftar-film" class="block rounded-lg px-3 py-2 font-semibold hover:bg-navy-50">Semua lokasi</a>
                    @foreach ($cityOptions as $city => $cityCinemas)
                        <p class="mt-2 px-3 text-xs font-bold uppercase tracking-wider text-slate-400">{{ $city }}</p>
                        @foreach ($cityCinemas as $cinema)
                            <a href="{{ route('home', ['cabang' => $cinema->id]) }}#daftar-film"
                               @class(['block rounded-lg px-3 py-2 hover:bg-navy-50', 'bg-navy-50 font-semibold text-navy-900' => $currentCinema?->id === $cinema->id])>
                                {{ $cinema->name }}
                            </a>
                        @endforeach
                    @endforeach
                </div>
            </div>

            {{-- Akun --}}
            <div class="ms-auto hidden items-center md:ms-0 md:flex">
                @auth
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-2 border-s border-navy-700 ps-4 text-sm font-semibold text-white hover:text-gold-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-400">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-gold-400 text-xs font-bold text-ink-950" aria-hidden="true">
                                    {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                                </span>
                                <span>{{ Auth::user()->name }}</span>
                                <svg class="h-4 w-4 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">Profil</x-dropdown-link>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault(); this.closest('form').submit();">
                                    Keluar
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @else
                    <div class="flex items-center gap-3 border-s border-navy-700 ps-4 text-sm font-semibold">
                        <a href="{{ route('login') }}" class="text-white hover:text-gold-300">Masuk</a>
                        <a href="{{ route('register') }}" class="rounded-md border border-white px-3 py-1 text-white transition hover:bg-white hover:text-navy-900">Daftar</a>
                    </div>
                @endauth
            </div>

            <!-- Hamburger -->
            <button @click="open = ! open" :aria-expanded="open" aria-label="Buka menu"
                    class="ms-auto inline-flex items-center justify-center rounded-md p-2 text-slate-200 transition hover:bg-navy-800 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-400 md:hidden">
                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                    <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Bar menu putih --}}
    <nav class="hidden border-b border-slate-200 bg-white md:block" aria-label="Menu utama">
        <div class="mx-auto flex h-11 max-w-7xl items-stretch gap-6 px-4 sm:px-6 lg:px-8">
            <x-nav-link :href="route('home')" :active="request()->routeIs('home', 'films.*') && request('tab') !== 'upcoming'">Sedang Tayang</x-nav-link>
            <x-nav-link :href="route('home', ['tab' => 'upcoming']).'#daftar-film'" :active="request()->routeIs('home') && request('tab') === 'upcoming'">Segera Tayang</x-nav-link>
            @auth
                <x-nav-link :href="route('bookings.index')" :active="request()->routeIs('bookings.*', 'tickets.*')">Riwayat</x-nav-link>
                @if (Auth::user()->isAdmin())
                    <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.*')">Admin</x-nav-link>
                @endif
            @endauth
        </div>
    </nav>

    <!-- Menu HP -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden border-b border-slate-200 bg-white md:hidden">
        <form method="GET" action="{{ route('home') }}#daftar-film" role="search" class="px-4 pt-3">
            <label for="cari-header-hp" class="sr-only">Cari film</label>
            <input id="cari-header-hp" type="search" name="q" placeholder="Cari film…" class="w-full rounded-full py-1.5 text-sm">
        </form>
        <div class="space-y-1 pb-3 pt-2">
            <x-responsive-nav-link :href="route('home')" :active="request()->routeIs('home', 'films.*') && request('tab') !== 'upcoming'">Sedang Tayang</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('home', ['tab' => 'upcoming']).'#daftar-film'" :active="request()->routeIs('home') && request('tab') === 'upcoming'">Segera Tayang</x-responsive-nav-link>
            @foreach ($cityOptions as $city => $cityCinemas)
                @foreach ($cityCinemas as $cinema)
                    <x-responsive-nav-link :href="route('home', ['cabang' => $cinema->id]).'#daftar-film'">{{ $cinema->name }}</x-responsive-nav-link>
                @endforeach
            @endforeach
            @auth
                <x-responsive-nav-link :href="route('bookings.index')" :active="request()->routeIs('bookings.*', 'tickets.*')">Riwayat</x-responsive-nav-link>
                @if (Auth::user()->isAdmin())
                    <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.*')">Admin</x-responsive-nav-link>
                @endif
            @endauth
        </div>

        <div class="border-t border-slate-200 pb-1 pt-4">
            @auth
                <div class="px-4">
                    <div class="text-base font-medium text-slate-800">{{ Auth::user()->name }}</div>
                    <div class="text-sm font-medium text-slate-500">{{ Auth::user()->email }}</div>
                </div>
                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('profile.edit')">Profil</x-responsive-nav-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-responsive-nav-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                            Keluar
                        </x-responsive-nav-link>
                    </form>
                </div>
            @else
                <div class="space-y-1">
                    <x-responsive-nav-link :href="route('login')">Masuk</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('register')">Daftar</x-responsive-nav-link>
                </div>
            @endauth
        </div>
    </div>
</header>
