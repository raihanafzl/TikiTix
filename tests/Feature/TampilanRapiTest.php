<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GeminiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Booking\BookingTestCase;

/**
 * Perapian tampilan sebelum presentasi:
 * - memilih hari/filter tidak melompat ke atas halaman,
 * - tombol chatbot tidak menutupi tombol "Lanjut" di halaman pilih kursi,
 * - jawaban chatbot tanpa tanda Markdown.
 * Jadwal uji: Sabtu 5 Des 2026 19:00 (waktu dibekukan Jumat 4 Des 10:00).
 */
class TampilanRapiTest extends BookingTestCase
{
    public function test_pilih_hari_dan_filter_di_detail_film_langsung_ke_jadwal(): void
    {
        $film = $this->showtime->film;
        $tanggal = route('films.show', ['film' => $film, 'tanggal' => '2026-12-05']).'#jadwal';

        $this->get(route('films.show', $film))
            ->assertOk()
            ->assertSee('id="jadwal"', false)
            ->assertSee('action="'.route('films.show', $film).'#jadwal"', false)
            ->assertSee('href="'.e($tanggal).'"', false);
    }

    public function test_cari_tab_dan_hapus_filter_beranda_langsung_ke_daftar_film(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="daftar-film"', false)
            // Kotak cari di header langsung menuju daftar film.
            ->assertSee('action="'.route('home').'#daftar-film"', false)
            ->assertSee('href="'.route('home', ['tab' => 'upcoming']).'#daftar-film"', false);

        // Tombol "Hapus filter" (muncul saat ada pencarian) juga kembali ke daftar film.
        $this->get(route('home', ['q' => 'Uji']))
            ->assertSee('data-clear-filters', false)
            ->assertSee('href="'.route('home').'#daftar-film"', false);
    }

    public function test_chatbot_tidak_tampil_di_halaman_pilih_kursi(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('seats.show', $this->showtime))
            ->assertOk()
            ->assertSee('Lanjut')
            ->assertDontSee('Tanya TikiTix');
    }

    public function test_chatbot_tetap_tampil_di_halaman_lain(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('home'))->assertSee('Tanya TikiTix');
        $this->get(route('films.show', $this->showtime->film))->assertSee('Tanya TikiTix');
        $this->get(route('bookings.index'))->assertSee('Tanya TikiTix');
    }

    public function test_jawaban_chatbot_dibersihkan_dari_markdown(): void
    {
        config(['services.gemini.key' => 'kunci-uji', 'services.gemini.model' => 'gemini-2.5-flash']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [[
                'text' => "Film yang tayang besok adalah **Film Uji**.\n* **Studio 1**: Rp50.000\n## Catatan\nPesan lewat `TikiTix`",
            ]]]]]]),
        ]);

        $this->postJson('/asisten', ['message' => 'Film apa besok?'])
            ->assertOk()
            ->assertJsonPath('reply', "Film yang tayang besok adalah Film Uji.\n• Studio 1: Rp50.000\nCatatan\nPesan lewat TikiTix");

        Http::assertSent(fn (Request $r) => str_contains(
            $r['system_instruction']['parts'][0]['text'],
            'tanpa format Markdown'
        ));
    }

    public function test_pembersih_markdown_tidak_merusak_teks_biasa(): void
    {
        $this->assertSame('Harga 2*3 tiket tetap Rp50.000.', GeminiService::plainText('Harga 2*3 tiket tetap Rp50.000.'));
        $this->assertSame('Halo! Mau nonton apa?', GeminiService::plainText("  Halo! Mau nonton apa?\n"));
        $this->assertSame("• satu\n• dua", GeminiService::plainText("- satu\n+ dua"));
    }
}
