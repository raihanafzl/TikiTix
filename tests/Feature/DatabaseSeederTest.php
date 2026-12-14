<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\FilmStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Cinema;
use App\Models\Film;
use App\Models\Review;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use App\Services\BookingHistoryService;
use App\Services\RecommendationService;
use App\Services\ReviewService;
use Database\Seeders\AudienceSeeder;
use Database\Seeders\FilmSeeder;
use Database\Seeders\ShowtimeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed();
    }

    public function test_seeder_membuat_admin_dua_user_demo_dan_penonton_contoh(): void
    {
        $this->assertSame(3 + count(AudienceSeeder::VIEWERS), User::count());
        $this->assertSame(0, User::whereNull('email_verified_at')->count(), 'Semua akun contoh harus terverifikasi.');

        $admin = User::where('email', 'admin@admin.com')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->isAdmin());

        $this->assertSame(2 + count(AudienceSeeder::VIEWERS), User::where('role', UserRole::User)->count());
    }

    public function test_seeder_membuat_dua_bioskop_dan_empat_studio_semua_tipe(): void
    {
        $this->assertSame(2, Cinema::count());
        $this->assertSame(4, Studio::count());

        $types = Studio::pluck('type')->map->value->unique()->sort()->values()->all();
        $this->assertSame(['imax', 'premiere', 'regular'], $types);
    }

    public function test_jumlah_kursi_tiap_studio_sama_dengan_rows_kali_seats_per_row(): void
    {
        foreach (Studio::withCount('seats')->get() as $studio) {
            $this->assertSame($studio->rows * $studio->seats_per_row, $studio->seats_count, $studio->name);
        }
    }

    public function test_film_diambil_dari_csv_beserta_poster(): void
    {
        $this->assertSame(12, Film::count());
        $this->assertSame(9, Film::where('status', FilmStatus::NowPlaying)->count());
        $this->assertSame(3, Film::where('status', FilmStatus::Upcoming)->count());

        $film = Film::where('title', 'Hexed')->firstOrFail();
        $this->assertSame('Animasi, Keluarga', $film->genre);
        $this->assertSame(103, $film->duration_min);
        $this->assertSame('SU', $film->rating);
        $this->assertSame('2026-11-25', $film->release_date->toDateString());

        // File poster berisi WebP walau bernama .jpg: disimpan dengan ekstensi sesuai isinya.
        $this->assertSame('posters/hexed.webp', $film->poster);

        foreach (Film::all() as $film) {
            $this->assertNotNull($film->poster, $film->title);
            Storage::disk('public')->assertExists($film->poster);
        }
    }

    public function test_jadwal_mendatang_tujuh_hari_hanya_untuk_film_tayang(): void
    {
        $dates = Showtime::query()->where('show_date', '>=', now()->toDateString())
            ->distinct()->orderBy('show_date')->pluck('show_date')
            ->map(fn ($d) => $d->toDateString())->all();

        $expected = collect(range(0, 6))->map(fn ($i) => now()->addDays($i)->toDateString())->all();
        $this->assertSame($expected, $dates);

        $this->assertSame(4 * count(ShowtimeSeeder::SLOTS) * 7, Showtime::where('show_date', '>=', now()->toDateString())->count());

        $this->assertFalse(
            Showtime::whereHas('film', fn ($q) => $q->where('status', FilmStatus::Upcoming))->exists(),
            'Film upcoming tidak boleh punya jadwal.'
        );
    }

    public function test_jadwal_lampau_satu_per_film_tayang_dan_tidak_sebelum_rilis(): void
    {
        $past = Showtime::with('film')->where('show_date', '<', now()->toDateString())->get();

        $this->assertCount(9, $past);
        $this->assertSame(9, $past->pluck('film_id')->unique()->count());

        foreach ($past as $showtime) {
            $this->assertTrue($showtime->show_date->gte($showtime->film->release_date), $showtime->film->title);
        }
    }

    public function test_ulasan_dari_csv_hanya_ditulis_penonton_yang_sudah_menonton(): void
    {
        $this->assertSame(34, Review::count());

        $history = app(BookingHistoryService::class);

        foreach (Review::with('film')->get() as $review) {
            $watched = Booking::with('showtime.film')
                ->where('user_id', $review->user_id)
                ->whereHas('showtime', fn ($q) => $q->where('film_id', $review->film_id))
                ->get()
                ->contains(fn (Booking $b) => $history->isWatched($b));

            $this->assertTrue($watched, "Pengulas {$review->film->title} belum menonton.");
        }

        $review = Review::whereHas('film', fn ($q) => $q->where('title', 'Hajatan Setan'))->where('rating', 5)->firstOrFail();
        $this->assertSame('Sound design gamelan dan terornya sukses bikin satu studio teriak bareng.', $review->comment);
    }

    public function test_transaksi_lunas_lengkap_dengan_kursi_dan_pembayaran(): void
    {
        $paid = Booking::with(['bookingSeats', 'payment', 'showtime'])->get();

        $this->assertGreaterThan(30, $paid->count());

        foreach ($paid as $booking) {
            $this->assertSame(BookingStatus::Paid, $booking->status);
            $this->assertNotNull($booking->paid_at);
            $this->assertSame('settlement', $booking->payment->status);
            $this->assertSame($booking->bookingSeats->sum('price'), $booking->total_price);
            $this->assertSame($booking->showtime->price() * $booking->bookingSeats->count(), $booking->total_price);
        }
    }

    public function test_beranda_langsung_punya_rekomendasi(): void
    {
        $service = app(RecommendationService::class);

        $this->assertCount(6, $service->bestSellers());
        $this->assertCount(6, $service->topRated());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-recommendation="terlaris"', false)
            ->assertSee('data-recommendation="rating"', false);
    }

    public function test_budi_sudah_menonton_film_demo_dan_belum_mengulas(): void
    {
        $budi = User::where('email', 'budi@example.com')->firstOrFail();
        $film = Film::where('title', AudienceSeeder::BUDI_WATCHED)->firstOrFail();

        $this->assertTrue(app(ReviewService::class)->hasWatched($budi, $film));
        $this->assertFalse(Review::where('user_id', $budi->id)->exists());
    }

    public function test_csv_titik_koma_dan_bom_dari_excel_terbaca(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, "\xEF\xBB\xBFJudul;Bintang;Ulasan\nFilm A;5;\"Bagus; seru\"\n\nFilm B;4;Oke\n");

        $rows = array_values(FilmSeeder::readCsv($path));
        unlink($path);

        $this->assertSame([
            ['judul' => 'Film A', 'bintang' => '5', 'ulasan' => 'Bagus; seru'],
            ['judul' => 'Film B', 'bintang' => '4', 'ulasan' => 'Oke'],
        ], $rows);
    }

    public function test_csv_tidak_ada_memberi_pesan_jelas(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('File data seeder tidak ditemukan');

        FilmSeeder::readCsv(__DIR__.'/tidak-ada.csv');
    }

    public function test_harga_jadwal_sesuai_tipe_studio(): void
    {
        $showtime = Showtime::whereHas('studio', fn ($q) => $q->where('type', 'imax'))->firstOrFail();

        $this->assertSame(60000, $showtime->price_weekday);
        $this->assertSame(75000, $showtime->price_weekend);
    }
}
