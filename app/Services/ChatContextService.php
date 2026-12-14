<?php

namespace App\Services;

use App\Enums\FilmStatus;
use App\Models\Cinema;
use App\Models\Film;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ChatContextService
{
    private const CACHE_KEY = 'chatbot.context';

    private const CACHE_TTL_SECONDS = 300;

    private const MAX_SHOWTIMES = 40;

    public function build(): string
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): string {
            $limitDate = CarbonImmutable::now()->addDays(7)->toDateString();

            $nowPlaying = Film::query()
                ->where('status', FilmStatus::NowPlaying)
                ->whereHas('showtimes', fn ($q) => $q->upcoming()->whereDate('show_date', '<=', $limitDate))
                ->with([
                    'showtimes' => fn ($q) => $q->upcoming()
                        ->whereDate('show_date', '<=', $limitDate)
                        ->with('studio.cinema')
                        ->orderBy('show_date')
                        ->orderBy('start_time'),
                ])
                ->orderBy('title')
                ->get();

            $lines = ['FILM SEDANG TAYANG & JADWAL (7 HARI KE DEPAN):'];
            $scheduleCount = 0;

            if ($nowPlaying->isEmpty()) {
                $lines[] = '- Belum ada jadwal tayang aktif dalam 7 hari ke depan.';
            }

            foreach ($nowPlaying as $film) {
                $synopsis = Str::limit(trim((string) $film->synopsis), 200);
                $lines[] = "- {$film->title} | Genre: {$film->genre} | Durasi: {$film->duration_min} menit | Rating usia: {$film->rating} | Sinopsis: {$synopsis}";

                foreach ($film->showtimes as $showtime) {
                    if ($scheduleCount >= self::MAX_SHOWTIMES) {
                        break;
                    }

                    $cinema = $showtime->studio->cinema;
                    $date = $showtime->show_date->format('Y-m-d');
                    $time = substr((string) $showtime->start_time, 0, 5);
                    $studioType = $showtime->studio->type->label();
                    $price = 'Rp'.number_format($showtime->price(), 0, ',', '.');

                    $lines[] = "  * {$cinema->name} ({$cinema->city}) - {$showtime->studio->name} [{$studioType}] | {$date} {$time} | {$price}";
                    $scheduleCount++;
                }
            }

            $upcoming = Film::query()
                ->where('status', FilmStatus::Upcoming)
                ->orderBy('release_date')
                ->orderBy('title')
                ->get(['title', 'release_date']);

            $lines[] = '';
            $lines[] = 'FILM SEGERA TAYANG:';
            if ($upcoming->isEmpty()) {
                $lines[] = '- Belum ada film segera tayang.';
            } else {
                foreach ($upcoming as $film) {
                    $release = $film->release_date?->format('Y-m-d') ?? '-';
                    $lines[] = "- {$film->title} (Rilis: {$release})";
                }
            }

            $cinemas = Cinema::query()->orderBy('city')->orderBy('name')->get(['name', 'city', 'address']);
            $lines[] = '';
            $lines[] = 'DAFTAR BIOSKOP TIKITIX:';
            if ($cinemas->isEmpty()) {
                $lines[] = '- Belum ada data bioskop.';
            } else {
                foreach ($cinemas as $cinema) {
                    $lines[] = "- {$cinema->name} ({$cinema->city}): {$cinema->address}";
                }
            }

            $lines[] = '';
            $lines[] = 'CARA MEMESAN TIKET DI TIKITIX:';
            $lines[] = '1. Pilih film di Beranda, lalu pilih tanggal dan jam tayang di halaman detail film.';
            $lines[] = '2. Masuk ke akun dengan email terverifikasi (atau Masuk dengan Google), lalu pilih kursi di denah (maksimal 8 kursi, ditahan 10 menit).';
            $lines[] = '3. Pilih metode pembayaran di halaman Checkout dan selesaikan pembayaran lewat Midtrans.';
            $lines[] = '4. Setelah lunas, buka E-Ticket ber-QR di menu Riwayat untuk ditunjukkan saat check-in di bioskop.';

            return implode("\n", $lines);
        });
    }
}
