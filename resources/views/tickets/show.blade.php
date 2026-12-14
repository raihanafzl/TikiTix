@php
    $studio = $showtime->studio;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between print:hidden">
            <a href="{{ route('bookings.show', $booking) }}" class="text-sm text-gray-400 hover:text-gold-300">&larr; Detail pesanan</a>
            <button type="button" onclick="window.print()"
                    class="btn-ghost !px-4 !py-1.5">
                Cetak
            </button>
        </div>
    </x-slot>

    <div class="py-8 print:py-0">
        <div class="max-w-md mx-auto px-4 print:px-0">
            <article class="overflow-hidden rounded-3xl bg-ink-800 shadow-2xl shadow-black/60 ring-1 ring-white/10 print:shadow-none print:border print:border-white/15"
                     aria-label="E-ticket {{ $booking->booking_code }}">
                {{-- Kepala tiket --}}
                <header class="relative overflow-hidden bg-gradient-to-br from-gold-300 to-gold-500 px-6 py-5 text-ink-950">
                    <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full border-[10px] border-ink-950/10" aria-hidden="true"></div>
                    <p class="text-xs font-bold uppercase tracking-[0.3em] text-ink-950/70">E-Ticket CineTix</p>
                    <h1 class="mt-1 font-display text-4xl uppercase leading-none tracking-wide">{{ $showtime->film->title }}</h1>
                    <p class="mt-1 text-sm font-medium text-ink-950/75">{{ $showtime->film->genre }} · {{ $showtime->film->duration_min }} menit · {{ $showtime->film->rating }}</p>
                </header>

                {{-- QR --}}
                <div class="flex flex-col items-center px-6 pt-6">
                    {{-- QR selalu di latar putih agar mudah dipindai --}}
                    <div class="rounded-2xl bg-white p-3 shadow-lg [&>svg]:h-auto [&>svg]:w-48" data-qr>
                        {!! $qrSvg !!}
                    </div>
                    <p class="mt-3 text-xs text-gray-400">Kode booking</p>
                    <p class="font-mono text-2xl font-bold tracking-widest text-gold-300">{{ $booking->booking_code }}</p>

                    @if ($booking->checked_in_at)
                        <p class="mt-2 rounded-full bg-ink-600 px-3 py-1 text-xs font-semibold text-gray-200">
                            Sudah digunakan {{ $booking->checked_in_at->translatedFormat('j M Y H:i') }}
                        </p>
                    @else
                        <p class="mt-2 rounded-full bg-emerald-500/15 px-3 py-1 text-xs font-semibold text-emerald-300 ring-1 ring-inset ring-emerald-400/30">Lunas · Siap digunakan</p>
                    @endif
                </div>

                {{-- Sobekan --}}
                <div class="relative my-5 border-t-2 border-dashed border-white/10">
                    <span class="absolute -left-4 -top-4 h-8 w-8 rounded-full bg-ink-900 print:hidden"></span>
                    <span class="absolute -right-4 -top-4 h-8 w-8 rounded-full bg-ink-900 print:hidden"></span>
                </div>

                {{-- Detail --}}
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 px-6 pb-6 text-sm">
                    <div class="col-span-2">
                        <dt class="text-xs text-gray-400">Bioskop</dt>
                        <dd class="font-semibold text-white">{{ $studio->cinema->name }}</dd>
                        <dd class="text-xs text-gray-400">{{ $studio->cinema->address }}, {{ $studio->cinema->city }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Tanggal</dt>
                        <dd class="font-semibold text-white">{{ $showtime->startsAt()->translatedFormat('D, j M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Jam</dt>
                        <dd class="font-semibold text-white">{{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Studio</dt>
                        <dd class="font-semibold text-white">{{ $studio->name }} ({{ $studio->type->label() }})</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Kursi ({{ $seatCodes->count() }})</dt>
                        <dd class="font-semibold text-white">{{ $seatCodes->implode(', ') }}</dd>
                    </div>
                    <div class="col-span-2 flex items-center justify-between border-t border-white/10 pt-3">
                        <dt class="text-xs text-gray-400">Total dibayar</dt>
                        <dd class="text-xl font-extrabold tracking-tight text-gold-300">Rp{{ number_format($booking->total_price, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <footer class="border-t border-white/5 bg-ink-850 px-6 py-3 text-center text-xs text-gray-400">
                    Tunjukkan QR Code ini kepada petugas di pintu masuk studio.
                </footer>
            </article>
        </div>
    </div>
</x-app-layout>
