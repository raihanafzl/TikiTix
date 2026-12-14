<?php

namespace Tests\Feature;

use App\Enums\FilmStatus;
use App\Enums\StudioType;
use App\Models\Cinema;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    private const API_KEY = 'kunci-gemini-rahasia-uji';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        CarbonImmutable::setTestNow('2026-12-04 10:00:00');

        config([
            'services.gemini.key' => self::API_KEY,
            'services.gemini.model' => 'gemini-2.5-flash',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function fakeGeminiReply(string $text = 'Film Uji Tayang hadir pukul 19:00.'): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => $text],
                            ],
                        ],
                    ],
                ],
            ]),
        ]);
    }

    public function test_tamu_bisa_bertanya_dan_request_ke_gemini_memuat_data_db_serta_header_key(): void
    {
        $cinema = Cinema::factory()->create([
            'name' => 'TikiTix Grand Indonesia',
            'city' => 'Jakarta',
            'address' => 'Jl. M.H. Thamrin No. 1',
        ]);
        $studio = Studio::factory()->for($cinema)->create([
            'name' => 'Studio 1',
            'type' => StudioType::Imax,
            'rows' => 2,
            'seats_per_row' => 2,
        ]);
        $nowPlaying = Film::factory()->create([
            'title' => 'Film Uji Tayang',
            'genre' => 'Sci-Fi',
            'duration_min' => 125,
            'rating' => '13+',
            'status' => FilmStatus::NowPlaying,
        ]);
        Showtime::factory()->for($studio)->for($nowPlaying)->create([
            'show_date' => '2026-12-05',
            'start_time' => '19:00:00',
            'price_weekday' => 50000,
            'price_weekend' => 65000,
        ]);
        Film::factory()->create([
            'title' => 'Film Segera Hadir',
            'release_date' => '2026-12-25',
            'status' => FilmStatus::Upcoming,
        ]);

        $this->fakeGeminiReply('Film Uji Tayang tayang Sabtu 19:00 di IMAX seharga Rp65.000.');

        $this->assertTrue(Route::has('chatbot.send'));
        $this->assertTrue(Route::has('chatbot.reset'));
        $this->assertGuest();

        $response = $this->postJson('/asisten', [
            'message' => 'Film apa yang sedang tayang?',
        ]);

        $response->assertOk()
            ->assertExactJson([
                'reply' => 'Film Uji Tayang tayang Sabtu 19:00 di IMAX seharga Rp65.000.',
            ])
            ->assertDontSee(self::API_KEY);

        Http::assertSent(function (Request $request) {
            $payload = json_encode($request->data());

            return str_contains($request->url(), 'models/gemini-2.5-flash:generateContent')
                && ! str_contains($request->url(), self::API_KEY)
                && $request->hasHeader('x-goog-api-key', self::API_KEY)
                && str_contains($payload, 'Film Uji Tayang')
                && str_contains($payload, 'TikiTix Grand Indonesia')
                && str_contains($payload, 'IMAX')
                && str_contains($payload, '65.000')
                && str_contains($payload, 'Film Segera Hadir');
        });
    }

    public function test_riwayat_tersimpan_di_session_dikirim_pada_pesan_kedua_dan_maksimal_10_pesan(): void
    {
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Jawaban 1']]]]]])
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Jawaban 2']]]]]])
            ->whenEmpty(Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Jawaban lanjut']]]]]]));

        $this->postJson('/asisten', ['message' => 'Pertanyaan pertama'])->assertOk();
        $this->postJson('/asisten', ['message' => 'Pertanyaan kedua'])->assertOk();

        $recorded = Http::recorded();
        $secondPayload = $recorded[1][0]->data();

        $this->assertSame([
            ['role' => 'user', 'parts' => [['text' => 'Pertanyaan pertama']]],
            ['role' => 'model', 'parts' => [['text' => 'Jawaban 1']]],
            ['role' => 'user', 'parts' => [['text' => 'Pertanyaan kedua']]],
        ], $secondPayload['contents']);

        for ($i = 3; $i <= 6; $i++) {
            $this->postJson('/asisten', ['message' => "Pertanyaan ke-{$i}"])->assertOk();
        }

        $history = session('chatbot.history');
        $this->assertCount(10, $history);
        $this->assertSame('Pertanyaan kedua', $history[0]['parts'][0]['text']);
        $this->assertSame('Jawaban lanjut', $history[9]['parts'][0]['text']);
    }

    public function test_validasi_pesan_kosong_dan_lebih_dari_500_karakter_menghasilkan_422(): void
    {
        $this->fakeGeminiReply();

        $this->postJson('/asisten', ['message' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        $this->postJson('/asisten', ['message' => str_repeat('a', 501)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        Http::assertNothingSent();
    }

    public function test_gemini_error_500_menghasilkan_422_tanpa_membocorkan_api_key(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'Server error '.self::API_KEY],
            ], 500),
        ]);

        $this->postJson('/asisten', ['message' => 'Halo'])
            ->assertStatus(422)
            ->assertJson(['message' => 'Asisten sedang sibuk. Coba lagi sebentar lagi.'])
            ->assertDontSee(self::API_KEY);
    }

    public function test_gemini_timeout_dan_key_kosong_menghasilkan_422_tanpa_membocorkan_api_key(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        $this->postJson('/asisten', ['message' => 'Halo'])
            ->assertStatus(422)
            ->assertJson(['message' => 'Asisten sedang sibuk. Coba lagi sebentar lagi.'])
            ->assertDontSee(self::API_KEY);

        config(['services.gemini.key' => '']);

        $this->postJson('/asisten', ['message' => 'Halo lagi'])
            ->assertStatus(422)
            ->assertJson(['message' => 'Asisten sedang sibuk. Coba lagi sebentar lagi.']);
    }

    public function test_request_ke_11_dalam_semenit_menghasilkan_429(): void
    {
        $this->fakeGeminiReply();

        for ($i = 1; $i <= 10; $i++) {
            $this->postJson('/asisten', ['message' => "Pesan {$i}"])->assertOk();
        }

        $this->postJson('/asisten', ['message' => 'Pesan 11'])
            ->assertStatus(429);
    }

    public function test_delete_asisten_mengosongkan_riwayat_session(): void
    {
        $this->fakeGeminiReply();

        $this->postJson('/asisten', ['message' => 'Halo'])->assertOk();
        $this->assertNotEmpty(session('chatbot.history'));

        $this->deleteJson('/asisten')->assertNoContent();
        $this->assertEmpty(session('chatbot.history'));
    }

    public function test_widget_chatbot_tampil_di_halaman_utama_dan_aman_dari_xss(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Tanya TikiTix')
            ->assertSee('Halo! Mau nonton apa hari ini? Tanyakan jadwal, harga, atau film yang sedang tayang.')
            ->assertSee('Percakapan baru')
            ->assertDontSee('x-html', false);
    }

    public function test_konteks_mengabaikan_jadwal_lewat_atau_lebih_dari_7_hari_dan_dicache(): void
    {
        $studio = Studio::factory()->create(['rows' => 1, 'seats_per_row' => 2]);
        $activeFilm = Film::factory()->create(['title' => 'Film Minggu Ini', 'status' => FilmStatus::NowPlaying]);
        $pastOnlyFilm = Film::factory()->create(['title' => 'Film Sudah Lewat', 'status' => FilmStatus::NowPlaying]);
        $farFutureFilm = Film::factory()->create(['title' => 'Film Dua Minggu Lagi', 'status' => FilmStatus::NowPlaying]);

        Showtime::factory()->for($studio)->for($activeFilm)->create([
            'show_date' => '2026-12-11',
            'start_time' => '18:00:00',
        ]);
        Showtime::factory()->for($studio)->for($pastOnlyFilm)->create([
            'show_date' => '2026-12-04',
            'start_time' => '09:00:00',
        ]);
        Showtime::factory()->for($studio)->for($farFutureFilm)->create([
            'show_date' => '2026-12-12',
            'start_time' => '18:00:00',
        ]);

        $this->fakeGeminiReply();

        $this->postJson('/asisten', ['message' => 'Jadwal minggu ini?'])->assertOk();

        // Film baru setelah cache terbentuk belum masuk selama cache 5 menit aktif.
        Film::factory()->create(['title' => 'Film Baru Setelah Cache', 'status' => FilmStatus::Upcoming]);

        $this->postJson('/asisten', ['message' => 'Ada film baru?'])->assertOk();

        $recorded = Http::recorded();
        $firstPayload = json_encode($recorded[0][0]->data());
        $secondPayload = json_encode($recorded[1][0]->data());

        $this->assertStringContainsString('Film Minggu Ini', $firstPayload);
        $this->assertStringNotContainsString('Film Sudah Lewat', $firstPayload);
        $this->assertStringNotContainsString('Film Dua Minggu Lagi', $firstPayload);
        $this->assertStringNotContainsString('Film Baru Setelah Cache', $secondPayload);
    }
}
