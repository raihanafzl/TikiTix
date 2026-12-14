<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\FilmStatus;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Film;
use App\Models\Review;
use App\Models\Showtime;
use App\Services\RecommendationService;
use Tests\Feature\Booking\BookingTestCase;

/**
 * Waktu dibekukan (BookingTestCase): Jumat 4 Des 2026 10:00.
 * Studio uji 3 baris x 4 kursi (A1–C4).
 */
class RecommendationTest extends BookingTestCase
{
    private RecommendationService $service;

    private int $slot = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(RecommendationService::class);
    }

    /** Film Sedang Tayang dengan satu jadwal mendatang (6 Des). */
    private function playingFilm(string $title, array $attributes = []): Film
    {
        $film = Film::factory()->create($attributes + ['title' => $title, 'status' => FilmStatus::NowPlaying, 'duration_min' => 100]);
        Showtime::factory()->for($this->studio)->for($film)->create(['show_date' => '2026-12-06', 'start_time' => '13:00:00']);

        return $film;
    }

    /** Jual $tickets kursi untuk film lewat satu booking. */
    private function sell(Film $film, int $tickets, BookingStatus $status = BookingStatus::Paid, ?string $paidAt = null): Booking
    {
        $showtime = Showtime::factory()->for($this->studio)->for($film)
            ->create(['show_date' => '2026-12-07', 'start_time' => sprintf('%02d:00:00', 8 + $this->slot++)]);

        $booking = Booking::factory()->for($showtime)->create([
            'status' => $status,
            'paid_at' => $status === BookingStatus::Paid ? ($paidAt ?? now()) : null,
        ]);

        foreach (array_slice(['A1', 'A2', 'A3', 'A4', 'B1', 'B2', 'B3', 'B4', 'C1', 'C2'], 0, $tickets) as $code) {
            BookingSeat::factory()->forBookingSeat($booking, $this->seat($code))->create();
        }

        return $booking;
    }

    /** @param array<int, int> $ratings */
    private function rate(Film $film, array $ratings): void
    {
        foreach ($ratings as $rating) {
            Review::factory()->for($film)->create(['rating' => $rating]);
        }
    }

    // --- Paling Laris ---

    public function test_terlaris_diurutkan_dari_tiket_lunas_terbanyak(): void
    {
        $a = $this->playingFilm('Film A');
        $b = $this->playingFilm('Film B');
        $c = $this->playingFilm('Film C');
        $this->sell($a, 2);
        $this->sell($b, 5);
        $this->sell($c, 3);

        $result = $this->service->bestSellers();

        $this->assertSame(['Film B', 'Film C', 'Film A'], $result->pluck('title')->all());
        $this->assertSame([5, 3, 2], $result->pluck('tickets_sold')->all());
    }

    public function test_booking_pending_batal_dan_kedaluwarsa_tidak_dihitung(): void
    {
        $a = $this->playingFilm('Film A');
        $b = $this->playingFilm('Film B');
        $this->sell($a, 1);
        $this->sell($b, 4, BookingStatus::Pending);
        $this->sell($b, 4, BookingStatus::Cancelled);
        $this->sell($b, 4, BookingStatus::Expired);

        $this->assertSame(['Film A'], $this->service->bestSellers()->pluck('title')->all());
    }

    public function test_penjualan_lebih_dari_30_hari_tidak_dihitung(): void
    {
        $lama = $this->playingFilm('Film Lama');
        $baru = $this->playingFilm('Film Baru');
        $this->sell($lama, 8, paidAt: '2026-11-03 09:00:00');
        $this->sell($baru, 1, paidAt: '2026-11-05 09:00:00');

        $this->assertSame(['Film Baru'], $this->service->bestSellers()->pluck('title')->all());
    }

    public function test_film_tanpa_jadwal_mendatang_atau_segera_tayang_tidak_muncul(): void
    {
        $habis = Film::factory()->create(['title' => 'Jadwal Habis', 'status' => FilmStatus::NowPlaying]);
        $segera = $this->playingFilm('Segera', ['status' => FilmStatus::Upcoming]);
        $tayang = $this->playingFilm('Masih Tayang');
        $this->sell($habis, 9);
        $this->sell($segera, 9);
        $this->sell($tayang, 1);

        // sell() membuat jadwal 7 Des untuk "Jadwal Habis"; jadikan jadwal lampau.
        $habis->showtimes()->update(['show_date' => '2026-12-01']);

        $this->assertSame(['Masih Tayang'], $this->service->bestSellers()->pluck('title')->all());
    }

    public function test_terlaris_maksimal_enam_film(): void
    {
        foreach (range(1, 8) as $i) {
            $this->sell($this->playingFilm("Film {$i}"), 1);
        }

        $this->assertCount(6, $this->service->bestSellers());
    }

    public function test_cache_terlaris_dihapus_saat_ada_tiket_lunas(): void
    {
        $a = $this->playingFilm('Film A');
        $b = $this->playingFilm('Film B');
        $this->sell($a, 2);
        $this->assertSame(['Film A'], $this->service->bestSellers()->pluck('title')->all());

        $pending = $this->sell($b, 3, BookingStatus::Pending);
        $this->assertSame(['Film A'], $this->service->bestSellers()->pluck('title')->all());

        $pending->update(['status' => BookingStatus::Paid, 'paid_at' => now()]);
        $this->assertSame(['Film B', 'Film A'], $this->service->bestSellers()->pluck('title')->all());
    }

    // --- Rating Tertinggi ---

    public function test_rating_berbobot_mengutamakan_banyak_ulasan_bagus(): void
    {
        $satu = $this->playingFilm('Satu Ulasan');
        $banyak = $this->playingFilm('Banyak Ulasan');
        $buruk = $this->playingFilm('Kurang Bagus');
        $this->rate($satu, [5]);
        $this->rate($banyak, [5, 5, 5, 5, 4, 5, 5, 4]);
        $this->rate($buruk, [2, 3, 2]);

        $result = $this->service->topRated();

        // Rata-rata mentah "Satu Ulasan" (5,0) lebih tinggi, tapi bobotnya kecil.
        $this->assertSame(['Banyak Ulasan', 'Satu Ulasan', 'Kurang Bagus'], $result->pluck('title')->all());
    }

    public function test_rumus_bayesian_average(): void
    {
        // (2/(2+3))*5 + (3/(2+3))*3 = 2 + 1,8 = 3,8
        $this->assertEqualsWithDelta(3.8, $this->service->weightedRating(5.0, 2, 3.0), 0.0001);
        // Tanpa ulasan sama dengan rata-rata global.
        $this->assertEqualsWithDelta(3.0, $this->service->weightedRating(0.0, 0, 3.0), 0.0001);
    }

    public function test_rating_tertinggi_hanya_film_yang_masih_bisa_dibeli(): void
    {
        $segera = $this->playingFilm('Segera', ['status' => FilmStatus::Upcoming]);
        $tanpaJadwal = Film::factory()->create(['title' => 'Tanpa Jadwal', 'status' => FilmStatus::NowPlaying]);
        $tayang = $this->playingFilm('Tayang');
        $this->rate($segera, [5, 5, 5]);
        $this->rate($tanpaJadwal, [5, 5, 5]);
        $this->rate($tayang, [3]);

        $this->assertSame(['Tayang'], $this->service->topRated()->pluck('title')->all());
    }

    public function test_cache_rating_dihapus_saat_ulasan_berubah(): void
    {
        $a = $this->playingFilm('Film A');
        $b = $this->playingFilm('Film B');
        $this->rate($a, [4]);
        $this->assertSame(['Film A'], $this->service->topRated()->pluck('title')->all());

        $this->rate($b, [5, 5, 5]);
        $this->assertSame(['Film B', 'Film A'], $this->service->topRated()->pluck('title')->all());

        Review::where('film_id', $b->id)->get()->each->delete();
        $this->assertSame(['Film A'], $this->service->topRated()->pluck('title')->all());
    }

    // --- Beranda ---

    public function test_beranda_menampilkan_dua_deret_rekomendasi(): void
    {
        $laris = $this->playingFilm('Film Laris');
        $favorit = $this->playingFilm('Film Favorit');
        $this->sell($laris, 3);
        $this->rate($favorit, [5, 5, 4]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-recommendation="terlaris"', false)
            ->assertSee('Paling Laris')
            ->assertSee('3 tiket terjual')
            ->assertSee('data-recommendation="rating"', false)
            ->assertSee('Rating Tertinggi')
            ->assertSee('4,7/5 · 3 ulasan')
            ->assertSeeInOrder(['data-recommendation="terlaris"', 'Film Laris', 'data-recommendation="rating"', 'Film Favorit'], false);
    }

    public function test_hero_menampilkan_film_terlaris(): void
    {
        $this->playingFilm('AAA Film Pertama Abjad');
        $laris = $this->playingFilm('Zebra Terlaris');
        $this->sell($laris, 2);

        $html = $this->get(route('home'))->assertOk()->getContent();

        preg_match('/<section[^>]*data-hero.*?<h1[^>]*>(.*?)<\/h1>/s', $html, $m);
        $this->assertSame('Zebra Terlaris', trim($m[1] ?? ''));
    }

    public function test_deret_disembunyikan_bila_belum_ada_data(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-hero', false)
            ->assertDontSee('data-recommendations', false);
    }

    public function test_deret_disembunyikan_saat_mencari_memfilter_atau_tab_lain(): void
    {
        $laris = $this->playingFilm('Film Laris');
        $this->sell($laris, 3);
        $this->rate($laris, [5]);

        foreach ([['q' => 'Film'], ['tipe' => 'regular'], ['tab' => 'upcoming'], ['page' => 2]] as $query) {
            $this->get(route('home', $query))
                ->assertOk()
                ->assertDontSee('data-recommendations', false);
        }
    }
}
