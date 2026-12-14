<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\FilmStatus;
use App\Enums\PaymentChannel;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Film;
use App\Models\Review;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Aktivitas penonton agar aplikasi tidak kosong saat demo:
 * - penonton contoh yang sudah menonton (booking lunas di jadwal lampau) lalu
 *   memberi ulasan dari data/reviews.csv, sehingga ulasan sah menurut aturan
 *   "hanya yang sudah menonton";
 * - tiket lunas di jadwal mendatang (denah kursi, Paling Laris, rekap admin);
 * - Budi sudah menonton satu film tapi belum mengulas (untuk demo "Beri ulasan").
 */
class AudienceSeeder extends Seeder
{
    /** Penonton contoh. Semua akun memakai password "password". */
    public const VIEWERS = [
        ['Andi Pratama', 'andi@example.com'],
        ['Dewi Lestari', 'dewi@example.com'],
        ['Rizky Ramadhan', 'rizky@example.com'],
        ['Nadia Putri', 'nadia@example.com'],
        ['Fajar Nugroho', 'fajar@example.com'],
        ['Maya Sari', 'maya@example.com'],
        ['Yoga Saputra', 'yoga@example.com'],
        ['Intan Permata', 'intan@example.com'],
    ];

    /** Film yang sudah ditonton Budi tanpa ulasan. */
    public const BUDI_WATCHED = 'Desember Jani';

    public const PAST_START = '19:00:00';

    /** @var array<int, int> kursi berikutnya per showtime */
    private array $nextSeat = [];

    public function run(): void
    {
        $viewers = collect(self::VIEWERS)->map(fn ($v, $i) => User::factory()->create([
            'name' => $v[0],
            'email' => $v[1],
            'phone' => '08127'.str_pad((string) $i, 7, '0', STR_PAD_LEFT),
        ]));

        $films = Film::where('status', FilmStatus::NowPlaying)->orderBy('id')->get();
        $studios = Studio::with('seats')->orderBy('id')->get();
        $reviews = collect(FilmSeeder::readCsv(FilmSeeder::DATA_DIR.'/reviews.csv'))->groupBy(fn ($r) => Str::lower($r['judul']));

        foreach ($films as $k => $film) {
            $past = $this->pastShowtime($film, $studios[$k % $studios->count()], 1 + $k % 3);

            foreach ($reviews->pull(Str::lower($film->title), collect())->values() as $j => $row) {
                $viewer = $viewers[($k + $j) % $viewers->count()];
                $this->sell($viewer, $past, 1 + ($j + $k) % 3, $past->startsAt()->subHours(3 + $j));
                $this->review($viewer, $film, $row, $past->endsAt()->addHours(1 + $j));
            }

            if ($film->title === self::BUDI_WATCHED) {
                $this->sell(User::where('email', 'budi@example.com')->firstOrFail(), $past, 2, $past->startsAt()->subDay());
            }

            // Penjualan di jadwal mendatang: jumlah berbeda per film agar peringkat Paling Laris bervariasi.
            $upcoming = $film->showtimes()->where('show_date', '>=', now()->toDateString())
                ->orderBy('show_date')->orderBy('start_time')->get()
                ->filter(fn (Showtime $s) => $s->startsAt()->isFuture())->take(2);
            foreach ($upcoming as $i => $showtime) {
                $this->sell($viewers[($k + $i + 4) % $viewers->count()], $showtime, 2 + ($k * 3 + $i) % 5, now()->subHours(2 + $k + $i));
            }
        }

        if ($reviews->isNotEmpty()) {
            throw new RuntimeException('reviews.csv: judul film tidak dikenal atau bukan Sedang Tayang: '.$reviews->keys()->implode(', '));
        }
    }

    /** Jadwal yang sudah lewat (1–3 hari lalu, tidak sebelum tanggal rilis). */
    private function pastShowtime(Film $film, Studio $studio, int $daysAgo): Showtime
    {
        $date = now()->subDays($daysAgo)->startOfDay();
        $release = $film->release_date->copy()->startOfDay();

        if ($date->lt($release)) {
            $date = $release;
        }

        [$weekday, $weekend] = ShowtimeSeeder::PRICES[$studio->type->value];

        return Showtime::create([
            'film_id' => $film->id,
            'studio_id' => $studio->id,
            'show_date' => $date->toDateString(),
            'start_time' => self::PAST_START,
            'price_weekday' => $weekday,
            'price_weekend' => $weekend,
        ])->setRelation('film', $film);
    }

    /** Booking lunas beserta kursi dan catatan pembayaran (sandbox). */
    private function sell(User $user, Showtime $showtime, int $seats, \DateTimeInterface $paidAt): Booking
    {
        $studioSeats = $showtime->studio->seats->sortBy([['row_label', 'asc'], ['number', 'asc']])->values();
        $offset = $this->nextSeat[$showtime->id] ?? (int) floor($studioSeats->count() / 3);
        $chosen = $studioSeats->slice($offset, $seats);
        $this->nextSeat[$showtime->id] = $offset + $seats;

        if ($chosen->count() !== $seats) {
            throw new RuntimeException("Kursi studio {$showtime->studio->name} tidak cukup untuk data contoh.");
        }

        $price = $showtime->price();
        $booking = Booking::create([
            'user_id' => $user->id,
            'showtime_id' => $showtime->id,
            'booking_code' => 'CTX-'.Str::upper(Str::random(8)),
            'total_price' => $price * $seats,
            'status' => BookingStatus::Paid,
            'expires_at' => null,
            'paid_at' => $paidAt,
        ]);
        $booking->forceFill(['created_at' => $paidAt, 'updated_at' => $paidAt])->saveQuietly();

        $chosen->each(fn ($seat) => BookingSeat::create([
            'booking_id' => $booking->id,
            'showtime_id' => $showtime->id,
            'seat_id' => $seat->id,
            'price' => $price,
        ]));

        $method = ['bank_transfer', 'qris', 'gopay'][$booking->id % 3];
        $booking->payment()->create([
            'method' => $method,
            'channel' => $method === 'bank_transfer' ? PaymentChannel::BankTransfer : PaymentChannel::Ewallet,
            'midtrans_order_id' => $booking->booking_code,
            'status' => 'settlement',
        ]);

        return $booking;
    }

    /** @param array<string, string> $row */
    private function review(User $user, Film $film, array $row, \DateTimeInterface $at): void
    {
        $rating = (int) $row['bintang'];

        if ($rating < 1 || $rating > 5) {
            throw new RuntimeException("reviews.csv: bintang '{$row['bintang']}' untuk {$film->title} harus 1–5.");
        }

        $review = new Review(['rating' => $rating, 'comment' => Str::limit($row['ulasan'] ?? '', Review::MAX_COMMENT, '') ?: null]);
        $review->user()->associate($user);
        $review->film()->associate($film);
        $review->created_at = $at;
        $review->updated_at = $at;
        $review->save();
    }
}
