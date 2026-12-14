@php
    $studio = $showtime->studio;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between print:hidden">
            <a href="{{ route('bookings.show', $booking) }}" class="text-sm text-slate-500 hover:text-gold-700">&larr; Detail pesanan</a>
            <button type="button" onclick="window.print()"
                    class="btn-ghost !px-4 !py-1.5">
                Cetak
            </button>
        </div>
    </x-slot>

    <div class="py-8 print:py-0">
        <div class="max-w-md mx-auto px-4 print:px-0">
            <article class="overflow-hidden rounded-3xl bg-white shadow-2xl shadow-slate-900/10 ring-1 ring-slate-200 print:shadow-none print:border print:border-slate-200"
                     aria-label="E-ticket {{ $booking->booking_code }}">
                {{-- Kepala tiket --}}
                <header class="relative overflow-hidden bg-gradient-to-br from-gold-300 to-gold-500 px-6 py-5 text-ink-950">
                    <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full border-[10px] border-ink-950/10" aria-hidden="true"></div>
                    <p class="text-xs font-bold uppercase tracking-[0.3em] text-ink-950/70">E-Ticket TikiTix</p>
                    <h1 class="mt-1 font-display text-4xl uppercase leading-none tracking-wide">{{ $showtime->film->title }}</h1>
                    <p class="mt-1 text-sm font-medium text-ink-950/75">{{ $showtime->film->genre }} · {{ $showtime->film->duration_min }} menit · {{ $showtime->film->rating }}</p>
                </header>

                {{-- QR --}}
                <div class="flex flex-col items-center px-6 pt-6">
                    {{-- QR selalu di latar putih agar mudah dipindai --}}
                    <div class="rounded-2xl bg-white p-3 shadow-lg [&>svg]:h-auto [&>svg]:w-48" data-qr>
                        {!! $qrSvg !!}
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Kode booking</p>
                    <p class="font-mono text-2xl font-bold tracking-widest text-gold-700">{{ $booking->booking_code }}</p>

                    @if ($booking->checked_in_at)
                        <p class="mt-2 rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-700">
                            Sudah digunakan {{ $booking->checked_in_at->translatedFormat('j M Y H:i') }}
                        </p>
                    @else
                        <p class="mt-2 rounded-full bg-emerald-500/15 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-400/30">Lunas · Siap digunakan</p>
                    @endif
                </div>

                {{-- Sobekan --}}
                <div class="relative my-5 border-t-2 border-dashed border-slate-200">
                    <span class="absolute -left-4 -top-4 h-8 w-8 rounded-full bg-slate-50 print:hidden"></span>
                    <span class="absolute -right-4 -top-4 h-8 w-8 rounded-full bg-slate-50 print:hidden"></span>
                </div>

                {{-- Detail --}}
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 px-6 pb-6 text-sm">
                    <div class="col-span-2">
                        <dt class="text-xs text-slate-500">Bioskop</dt>
                        <dd class="font-semibold text-navy-900">{{ $studio->cinema->name }}</dd>
                        <dd class="text-xs text-slate-500">{{ $studio->cinema->address }}, {{ $studio->cinema->city }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Tanggal</dt>
                        <dd class="font-semibold text-navy-900">{{ $showtime->startsAt()->translatedFormat('D, j M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Jam</dt>
                        <dd class="font-semibold text-navy-900">{{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Studio</dt>
                        <dd class="font-semibold text-navy-900">{{ $studio->name }} ({{ $studio->type->label() }})</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Kursi ({{ $seatCodes->count() }})</dt>
                        <dd class="font-semibold text-navy-900">{{ $seatCodes->implode(', ') }}</dd>
                    </div>
                    <div class="col-span-2 flex items-center justify-between border-t border-slate-200 pt-3">
                        <dt class="text-xs text-slate-500">Total dibayar</dt>
                        <dd class="text-xl font-extrabold tracking-tight text-gold-700">Rp{{ number_format($booking->total_price, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <footer class="border-t border-slate-100 bg-white px-6 py-3 text-center text-xs text-slate-500">
                    Tunjukkan QR Code ini kepada petugas di pintu masuk studio.
                </footer>
            </article>
        </div>
    </div>
</x-app-layout>
