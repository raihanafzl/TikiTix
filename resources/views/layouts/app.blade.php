<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="bg-slate-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0B1F4B">

        <title>TikiTix – Tiket Bioskop Online</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=bebas-neue:400|figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased" data-theme="bioskop-terang">
        <div class="relative flex min-h-screen flex-col overflow-x-clip">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="relative border-b border-slate-200 bg-white">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="relative flex-1">
                {{ $slot }}
            </main>

            <footer class="relative mt-12 bg-navy-900 text-sm text-slate-300" data-footer>
                <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:grid-cols-3 sm:px-6 lg:px-8">
                    <div class="space-y-3">
                        <x-application-logo light />
                        <p>Nonton jadi lebih mudah. Pilih film, jadwal, dan kursi favoritmu dalam beberapa langkah.</p>
                    </div>
                    <div>
                        <p class="mb-3 text-xs font-bold uppercase tracking-wider text-white">Film</p>
                        <ul class="space-y-2">
                            <li><a href="{{ route('home') }}" class="hover:text-white">Sedang Tayang</a></li>
                            <li><a href="{{ route('home', ['tab' => 'upcoming']) }}#daftar-film" class="hover:text-white">Segera Tayang</a></li>
                            @auth
                                <li><a href="{{ route('bookings.index') }}" class="hover:text-white">Riwayat Transaksi</a></li>
                            @endauth
                        </ul>
                    </div>
                    <div>
                        <p class="mb-3 text-xs font-bold uppercase tracking-wider text-white">Bioskop</p>
                        <ul class="space-y-2">
                            @foreach (\App\Models\Cinema::orderBy('city')->orderBy('name')->get(['id', 'name', 'city']) as $footerCinema)
                                <li><a href="{{ route('home', ['cabang' => $footerCinema->id]) }}#daftar-film" class="hover:text-white">{{ $footerCinema->name }}, {{ $footerCinema->city }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <div class="border-t border-navy-800">
                    <p class="mx-auto max-w-7xl px-4 py-4 text-xs text-slate-400 sm:px-6 lg:px-8">&copy; {{ now()->year }} TikiTix. Pembayaran aman melalui Midtrans.</p>
                </div>
            </footer>
        </div>

        {{-- di halaman kursi tombol chatbot disembunyiin di hp biar ga nutupin tombol lanjut --}}
        @unless (request()->routeIs('seats.show'))
            <x-chatbot />
        @endunless
    </body>
</html>
