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
        <div class="relative flex min-h-screen flex-col overflow-x-clip">
            {{-- Cahaya proyektor samar di bagian atas --}}
            <div class="pointer-events-none absolute inset-x-0 top-0 -z-0 h-[420px] bg-[radial-gradient(ellipse_at_top,rgba(245,179,1,0.10),transparent_60%)]" aria-hidden="true"></div>

            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="relative border-b border-white/5 bg-ink-900/60">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="relative flex-1">
                {{ $slot }}
            </main>

            <footer class="relative mt-12 border-t border-white/5 bg-ink-950">
                <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-8 text-sm text-gray-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <x-application-logo />
                        <span class="hidden sm:inline">·</span>
                        <span>Nonton jadi lebih mudah.</span>
                    </div>
                    <p>&copy; {{ now()->year }} CineTix. Pembayaran aman melalui Midtrans.</p>
                </div>
            </footer>
        </div>

        <x-chatbot />
    </body>
</html>
