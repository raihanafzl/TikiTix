<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="bg-ink-900">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0B0B12">

        <title>CineTix – Tiket Bioskop Online</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=bebas-neue:400|figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased" data-theme="bioskop-gelap">
        <div class="relative flex min-h-screen overflow-hidden">
            {{-- Sisi kiri (desktop): suasana bioskop --}}
            <aside class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-ink-950 p-12 lg:flex" aria-hidden="true">
                <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,rgba(245,179,1,0.22),transparent_55%)]"></div>
                <div class="absolute inset-x-0 bottom-0 h-1/2 bg-[repeating-linear-gradient(90deg,rgba(190,18,60,0.35)_0_28px,rgba(120,10,40,0.35)_28px_56px)] [mask-image:linear-gradient(to_top,black,transparent)]"></div>

                <x-application-logo class="relative" />

                <div class="relative">
                    <p class="font-display text-6xl leading-none tracking-wide text-white">Lampu padam.<br><span class="text-gold-400">Film dimulai.</span></p>
                    <p class="mt-4 max-w-sm text-gray-400">Pilih film, tentukan kursi favoritmu, bayar dalam hitungan detik, dan simpan tiket digital di saku.</p>
                </div>

                <p class="relative text-xs text-gray-600">&copy; {{ now()->year }} CineTix</p>
            </aside>

            {{-- Sisi kanan: formulir --}}
            <div class="relative flex w-full flex-col items-center justify-center px-6 py-10 lg:w-1/2">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(245,179,1,0.08),transparent_60%)] lg:hidden" aria-hidden="true"></div>

                <a href="{{ route('home') }}" class="relative mb-8 lg:hidden">
                    <x-application-logo />
                </a>

                <div class="panel relative w-full max-w-md px-6 py-8 sm:px-8">
                    {{ $slot }}
                </div>

                <a href="{{ route('home') }}" class="relative mt-6 text-sm text-gray-500 hover:text-gold-300">&larr; Kembali ke beranda</a>
            </div>
        </div>
    </body>
</html>
