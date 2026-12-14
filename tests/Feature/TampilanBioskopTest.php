<?php

namespace Tests\Feature;

use App\Enums\FilmStatus;
use App\Models\Cinema;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Tests\Feature\Booking\BookingTestCase;

/**
 * Tampilan model bioskop (tema terang): header biru tua, slider hero, "Pilih Film",
 * dan jadwal per bioskop di detail film.
 * Jadwal uji: Sabtu 5 Des 2026 19:00 (waktu dibekukan Jumat 4 Des 10:00).
 */
class TampilanBioskopTest extends BookingTestCase
{
    public function test_semua_halaman_memakai_tema_terang(): void
    {
        foreach ([route('home'), route('films.show', $this->showtime->film), route('login')] as $url) {
            $this->get($url)->assertOk()->assertSee('data-theme="bioskop-terang"', false);
        }
    }

    public function test_header_tamu_memuat_cari_lokasi_masuk_dan_daftar(): void
    {
        $cinema = $this->studio->cinema;

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-header-search', false)
            ->assertSee('data-location', false)
            ->assertSee('Semua lokasi')
            ->assertSee(e(route('home', ['cabang' => $cinema->id])).'#daftar-film', false)
            ->assertSee('Masuk')
            ->assertSee('Daftar');
    }

    public function test_header_pengguna_menampilkan_nama_dan_riwayat(): void
    {
        $user = User::factory()->create(['name' => 'Sari Penonton']);

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('Sari Penonton')
            ->assertSee(route('bookings.index'), false)
            ->assertSee('Keluar');
    }

    public function test_lokasi_terpilih_tampil_di_header(): void
    {
        $cinema = $this->studio->cinema;

        $this->get(route('home', ['cabang' => $cinema->id]))
            ->assertOk()
            ->assertSee($cinema->city);
    }

    public function test_beranda_memuat_slider_dan_pilih_film(): void
    {
        // Film "Sedang Tayang" hanya muncul bila punya jadwal mendatang.
        foreach (Film::factory()->count(6)->create(['status' => FilmStatus::NowPlaying]) as $i => $film) {
            Showtime::factory()->for($film)->for($this->studio)->create([
                'show_date' => $this->showtime->show_date,
                'start_time' => sprintf('%02d:00:00', 9 + $i),
            ]);
        }

        $response = $this->get(route('home'))->assertOk();
        $html = $response->getContent();

        $response->assertSee('data-hero', false)
            ->assertSee('Pesan Sekarang')
            ->assertSee('Pilih Film')
            ->assertSee('Sedang Tayang')
            ->assertSee('Segera Tayang');

        // Slider berisi maksimal 5 film, dengan tombol navigasi.
        $this->assertSame(5, substr_count($html, 'data-hero-slide'));
        $this->assertStringContainsString('aria-label="Film berikutnya"', $html);
        $this->assertCount(5, $response->viewData('heroFilms'));
    }

    public function test_slider_tidak_tampil_saat_mencari(): void
    {
        $this->get(route('home', ['q' => 'Film']))
            ->assertOk()
            ->assertDontSee('data-hero', false);
    }

    public function test_detail_film_menampilkan_jadwal_per_bioskop_dan_studio(): void
    {
        $film = $this->showtime->film;

        $response = $this->get(route('films.show', $film))->assertOk();

        $response->assertSee('data-film-hero', false)
            ->assertSee('data-schedule-bar', false)
            ->assertSee('data-cabang="'.$this->studio->cinema_id.'"', false)
            ->assertSee('data-studio="'.$this->studio->id.'"', false)
            ->assertSee($this->studio->type->label())
            ->assertSee('Rp'.number_format($this->showtime->price(), 0, ',', '.'))
            ->assertSee('href="'.route('seats.show', $this->showtime).'"', false)
            ->assertSee('19:00');
    }

    public function test_dua_studio_di_bioskop_sama_dipisah(): void
    {
        $film = $this->showtime->film;
        $imax = Studio::factory()->for($this->studio->cinema)->create(['name' => 'Studio IMAX Uji', 'type' => 'imax', 'rows' => 2, 'seats_per_row' => 2]);
        $imaxShow = Showtime::factory()->for($film)->for($imax)->create([
            'show_date' => $this->showtime->show_date,
            'start_time' => '13:00:00',
        ]);

        $html = $this->get(route('films.show', $film))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-cabang="'.$this->studio->cinema_id.'"'));
        $this->assertStringContainsString('data-studio="'.$imax->id.'"', $html);
        $this->assertStringContainsString('href="'.route('seats.show', $imaxShow).'"', $html);
    }

    public function test_film_segera_tayang_tidak_punya_tombol_jam(): void
    {
        $film = Film::factory()->create(['status' => FilmStatus::Upcoming, 'release_date' => '2026-12-25']);

        $this->get(route('films.show', $film))
            ->assertOk()
            ->assertSee('Segera tayang mulai 25 Desember 2026')
            ->assertDontSee('data-schedule-bar', false)
            ->assertDontSee('Pilih kursi');
    }

    public function test_filter_tanpa_jadwal_menampilkan_pesan_kosong(): void
    {
        $lain = Cinema::factory()->create(['name' => 'Bioskop Kosong']);

        $this->get(route('films.show', ['film' => $this->showtime->film, 'cabang' => $lain->id]))
            ->assertOk()
            ->assertSee('data-schedule-bar', false)
            ->assertSee('Tidak ada jadwal yang sesuai dalam 7 hari ke depan.')
            ->assertDontSee('href="'.route('seats.show', $this->showtime).'"', false);
    }

    public function test_beranda_tanpa_kotak_filter(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Cari judul')
            ->assertDontSee('Semua cabang')
            ->assertDontSee('Semua tanggal')
            ->assertDontSee('data-active-filters', false);
    }

    public function test_filter_aktif_ditampilkan_dengan_tombol_hapus(): void
    {
        $cinema = $this->studio->cinema;

        $this->get(route('home', ['q' => 'Uji', 'cabang' => $cinema->id]))
            ->assertOk()
            ->assertSee('data-active-filters', false)
            ->assertSee('“Uji”', false)
            ->assertSee($cinema->name)
            ->assertSee('Hapus filter')
            ->assertSee('Film Uji');
    }

    public function test_query_tidak_valid_di_header_tidak_error(): void
    {
        $this->get('/?q[]=x&cabang[]=1')->assertOk();
        $this->get('/?cabang=abc')->assertOk()->assertSee('Semua lokasi');
    }
}
