<x-admin-layout title="Dashboard Admin">
    <section class="panel p-4" aria-labelledby="penjualan-hari-ini">
        <div class="flex items-center justify-between gap-3">
            <h3 id="penjualan-hari-ini" class="display-title text-2xl">Penjualan Hari Ini</h3>
            <a href="{{ route('admin.transactions.index', ['dari' => now()->toDateString(), 'sampai' => now()->toDateString()]) }}"
               class="text-sm text-gold-700 hover:underline">Lihat rekap</a>
        </div>
        <dl class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div>
                <dt class="text-sm text-slate-500">Pendapatan Hari Ini</dt>
                <dd class="mt-1 break-words text-2xl font-extrabold tracking-tight text-gold-700 sm:text-3xl" data-stat="pendapatan-hari-ini">Rp{{ number_format($todaySales['revenue'], 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500">Transaksi Lunas Hari Ini</dt>
                <dd class="mt-1 font-display text-4xl leading-none tracking-wide text-navy-900" data-stat="lunas-hari-ini">{{ $todaySales['paid'] }}</dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500">Tiket Terjual</dt>
                <dd class="mt-1 font-display text-4xl leading-none tracking-wide text-navy-900">{{ $todaySales['tickets'] }}</dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500">Menunggu Pembayaran</dt>
                <dd class="mt-1 font-display text-4xl leading-none tracking-wide text-navy-900">{{ $todaySales['pending'] }}</dd>
            </div>
        </dl>
    </section>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-5">
        @foreach ($stats as $label => $value)
            <div class="panel p-4">
                <div class="text-sm text-slate-500">{{ $label }}</div>
                <div class="mt-1 font-display text-4xl leading-none tracking-wide text-navy-900">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="panel">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
            <h3 class="display-title text-2xl">Jadwal Hari Ini</h3>
            <a href="{{ route('admin.showtimes.index', ['tanggal' => now()->toDateString()]) }}" class="text-sm text-gold-700 hover:underline">Lihat semua</a>
        </div>

        @if ($todayShowtimes->isEmpty())
            <p class="px-6 py-4 text-sm text-slate-500">Belum ada jadwal untuk hari ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="table-dark">
                    <thead>
                        <tr>
                            <th class="px-6 py-2">Jam</th>
                            <th class="px-6 py-2">Film</th>
                            <th class="px-6 py-2">Studio</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($todayShowtimes as $showtime)
                            <tr>
                                <td class="px-6 py-2 whitespace-nowrap">{{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}</td>
                                <td class="px-6 py-2">{{ $showtime->film->title }}</td>
                                <td class="px-6 py-2">{{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-admin-layout>
