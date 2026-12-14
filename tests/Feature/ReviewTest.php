<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Film;
use App\Models\Review;
use App\Models\Showtime;
use App\Models\User;
use Tests\Feature\Booking\BookingTestCase;

/**
 * Waktu dibekukan (BookingTestCase): Jumat 4 Des 2026 10:00.
 * Film "Film Ditonton" sudah diputar 1 Des 19:00–20:40.
 */
class ReviewTest extends BookingTestCase
{
    private User $user;

    private Film $film;

    private Showtime $pastShowtime;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Budi Santoso']);
        $this->film = Film::factory()->create(['title' => 'Film Ditonton', 'duration_min' => 100]);
        $this->pastShowtime = Showtime::factory()->for($this->studio)->for($this->film)
            ->create(['show_date' => '2026-12-01', 'start_time' => '19:00:00']);
    }

    private function bookingFor(User $user, Showtime $showtime, BookingStatus $status = BookingStatus::Paid): Booking
    {
        return Booking::factory()->for($user)->for($showtime)->create([
            'status' => $status,
            'paid_at' => $status === BookingStatus::Paid ? now() : null,
        ]);
    }

    private function watcher(?string $name = null): User
    {
        $user = $name ? User::factory()->create(['name' => $name]) : $this->user;
        $this->bookingFor($user, $this->pastShowtime);

        return $user;
    }

    private function review(User $user, array $data = ['rating' => 5, 'comment' => 'Seru sekali!'])
    {
        return $this->actingAs($user)
            ->from(route('films.show', $this->film))
            ->post(route('reviews.store', $this->film), $data);
    }

    // --- Menulis ulasan ---

    public function test_penonton_bisa_memberi_rating_dan_ulasan(): void
    {
        $this->watcher();

        $this->review($this->user, ['rating' => 4, 'comment' => '  Ceritanya menyentuh.  '])
            ->assertRedirect(route('films.show', $this->film).'#ulasan')
            ->assertSessionHas('success', 'Terima kasih! Ulasan Anda sudah tersimpan.');

        $this->assertDatabaseHas('reviews', [
            'user_id' => $this->user->id,
            'film_id' => $this->film->id,
            'rating' => 4,
            'comment' => 'Ceritanya menyentuh.',
        ]);
    }

    public function test_ulasan_tanpa_komentar_diperbolehkan(): void
    {
        $this->watcher();

        $this->review($this->user, ['rating' => 3])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reviews', ['user_id' => $this->user->id, 'rating' => 3, 'comment' => null]);
    }

    public function test_menulis_lagi_memperbarui_ulasan_bukan_menambah(): void
    {
        $this->watcher();

        $this->review($this->user, ['rating' => 2, 'comment' => 'Biasa saja.']);
        $this->review($this->user, ['rating' => 5, 'comment' => 'Setelah dipikir, keren.'])
            ->assertSessionHas('success', 'Ulasan Anda berhasil diperbarui.');

        $this->assertSame(1, Review::count());
        $this->assertDatabaseHas('reviews', ['user_id' => $this->user->id, 'rating' => 5, 'comment' => 'Setelah dipikir, keren.']);
    }

    public function test_penonton_bisa_menghapus_ulasannya(): void
    {
        $this->watcher();
        $this->review($this->user);

        $this->actingAs($this->user)
            ->delete(route('reviews.destroy', $this->film))
            ->assertRedirect(route('films.show', $this->film).'#ulasan')
            ->assertSessionHas('success', 'Ulasan Anda sudah dihapus.');

        $this->assertSame(0, Review::count());
    }

    public function test_menghapus_hanya_ulasan_milik_sendiri(): void
    {
        $other = $this->watcher('Siti Rahma');
        $this->review($other);

        $this->actingAs($this->user)
            ->delete(route('reviews.destroy', $this->film))
            ->assertSessionHas('error', 'Ulasan tidak ditemukan.');

        $this->assertSame(1, Review::count());
    }

    // --- Siapa yang boleh mengulas ---

    public function test_belum_menonton_tidak_bisa_mengulas(): void
    {
        $this->review($this->user)
            ->assertRedirect(route('films.show', $this->film).'#ulasan')
            ->assertSessionHas('error', 'Ulasan hanya bisa diberikan setelah Anda menonton film ini di TikiTix.');

        $this->assertSame(0, Review::count());
    }

    public function test_tiket_yang_filmnya_belum_selesai_tidak_bisa_mengulas(): void
    {
        // Jadwal besok (5 Des 19:00) milik film yang sama: sudah lunas tapi belum ditonton.
        $upcoming = Showtime::factory()->for($this->studio)->for($this->film)
            ->create(['show_date' => '2026-12-05', 'start_time' => '19:00:00']);
        $this->bookingFor($this->user, $upcoming);

        $this->review($this->user)->assertSessionHas('error');

        $this->assertSame(0, Review::count());
    }

    public function test_film_yang_sedang_diputar_belum_bisa_diulas(): void
    {
        // Hari ini 09:00–10:40, sekarang 10:00: film belum selesai.
        $running = Showtime::factory()->for($this->studio)->for($this->film)
            ->create(['show_date' => '2026-12-04', 'start_time' => '09:00:00']);
        $this->bookingFor($this->user, $running);

        $this->review($this->user)->assertSessionHas('error');

        $this->assertSame(0, Review::count());
    }

    public function test_booking_pending_batal_atau_kedaluwarsa_tidak_bisa_mengulas(): void
    {
        foreach ([BookingStatus::Pending, BookingStatus::Cancelled, BookingStatus::Expired] as $status) {
            $this->bookingFor($this->user, $this->pastShowtime, $status);
        }

        $this->review($this->user)->assertSessionHas('error');

        $this->assertSame(0, Review::count());
    }

    public function test_tiket_film_lain_tidak_membuka_ulasan(): void
    {
        $otherFilm = Film::factory()->create(['duration_min' => 90]);
        $otherShowtime = Showtime::factory()->for($this->studio)->for($otherFilm)
            ->create(['show_date' => '2026-12-01', 'start_time' => '13:00:00']);
        $this->bookingFor($this->user, $otherShowtime);

        $this->review($this->user)->assertSessionHas('error');

        $this->assertSame(0, Review::count());
    }

    public function test_tiket_milik_orang_lain_tidak_membuka_ulasan(): void
    {
        $this->watcher('Siti Rahma');

        $this->review($this->user)->assertSessionHas('error');

        $this->assertSame(0, Review::count());
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->post(route('reviews.store', $this->film), ['rating' => 5])->assertRedirect(route('login'));
        $this->delete(route('reviews.destroy', $this->film))->assertRedirect(route('login'));

        $this->assertSame(0, Review::count());
    }

    // --- Validasi ---

    public function test_rating_wajib_diisi_dan_antara_1_sampai_5(): void
    {
        $this->watcher();

        foreach ([[], ['rating' => 0], ['rating' => 6], ['rating' => 'lima']] as $data) {
            $this->review($this->user, $data)
                ->assertRedirect(route('films.show', $this->film).'#ulasan')
                ->assertSessionHasErrors('rating');
        }

        $this->assertSame(0, Review::count());
    }

    public function test_komentar_maksimal_1000_karakter(): void
    {
        $this->watcher();

        $this->review($this->user, ['rating' => 4, 'comment' => str_repeat('a', 1001)])
            ->assertSessionHasErrors(['comment' => 'Ulasan maksimal 1000 karakter.']);

        $this->review($this->user, ['rating' => 4, 'comment' => str_repeat('a', 1000)])
            ->assertSessionHasNoErrors();
    }

    public function test_user_id_dan_film_id_dari_form_diabaikan(): void
    {
        $this->watcher();
        $victim = User::factory()->create();
        $otherFilm = Film::factory()->create();

        $this->review($this->user, ['rating' => 5, 'user_id' => $victim->id, 'film_id' => $otherFilm->id]);

        $this->assertDatabaseHas('reviews', ['user_id' => $this->user->id, 'film_id' => $this->film->id]);
        $this->assertDatabaseMissing('reviews', ['user_id' => $victim->id]);
    }

    // --- Tampilan ---

    public function test_halaman_film_menampilkan_ringkasan_dan_daftar_ulasan(): void
    {
        Review::factory()->for($this->film)->for(User::factory()->create(['name' => 'Siti Rahma']))
            ->create(['rating' => 5, 'comment' => 'Wajib ditonton!']);
        Review::factory()->for($this->film)->for(User::factory()->create(['name' => 'Andi']))
            ->create(['rating' => 4, 'comment' => '<script>alert(1)</script>']);

        $this->get(route('films.show', $this->film))
            ->assertOk()
            ->assertSee('Rating &amp; Ulasan', false)
            ->assertSee('4,5')
            ->assertSee('(2 ulasan)')
            ->assertSee('Siti R.')
            ->assertDontSee('Siti Rahma')
            ->assertSee('Wajib ditonton!')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_film_tanpa_ulasan_menampilkan_ajakan(): void
    {
        $this->get(route('films.show', $this->film))
            ->assertOk()
            ->assertSee('Belum ada ulasan')
            ->assertDontSee('data-film-rating', false);
    }

    public function test_formulir_hanya_untuk_penonton(): void
    {
        $this->get(route('films.show', $this->film))
            ->assertSee('untuk memberi ulasan setelah menonton')
            ->assertDontSee('data-review-form', false);

        $this->actingAs($this->user)->get(route('films.show', $this->film))
            ->assertSee('data-review-locked', false)
            ->assertDontSee('data-review-form', false);

        $this->watcher();
        $this->actingAs($this->user)->get(route('films.show', $this->film))
            ->assertSee('data-review-form', false)
            ->assertSee('Kirim ulasan');
    }

    public function test_formulir_terisi_ulasan_sendiri_saat_mengubah(): void
    {
        $this->watcher();
        $this->review($this->user, ['rating' => 2, 'comment' => 'Kurang greget.']);

        $this->actingAs($this->user)->get(route('films.show', $this->film))
            ->assertSee('Ubah ulasan Anda')
            ->assertSee('Kurang greget.')
            ->assertSee('Perbarui ulasan')
            ->assertSee('Hapus ulasan saya')
            ->assertSee('Ulasan Anda');
    }

    public function test_kartu_film_di_beranda_menampilkan_rating(): void
    {
        Review::factory()->for($this->showtime->film)->create(['rating' => 4]);
        Review::factory()->for($this->showtime->film)->create(['rating' => 3]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-card-rating', false)
            ->assertSee('3,5');
    }

    public function test_kartu_watched_punya_tautan_ulasan(): void
    {
        $this->watcher();
        \App\Models\BookingSeat::factory()
            ->forBookingSeat($this->user->bookings()->first(), $this->seat('A1'))
            ->create(['showtime_id' => $this->pastShowtime->id]);

        $this->actingAs($this->user)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Beri ulasan')
            ->assertSee(route('films.show', $this->film).'#ulasan', false);
    }

    // --- Admin ---

    public function test_admin_melihat_dan_menghapus_ulasan(): void
    {
        $admin = User::factory()->admin()->create();
        $review = Review::factory()->for($this->film)->for($this->user)->create(['comment' => 'Kata kasar']);

        $this->actingAs($admin)->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Ulasan Film')
            ->assertSee('Kata kasar')
            ->assertSee($this->user->email);

        $this->actingAs($admin)
            ->from(route('admin.reviews.index'))
            ->delete(route('admin.reviews.destroy', $review))
            ->assertRedirect(route('admin.reviews.index'))
            ->assertSessionHas('success', 'Ulasan berhasil dihapus.');

        $this->assertModelMissing($review);
    }

    public function test_admin_bisa_memfilter_ulasan(): void
    {
        $admin = User::factory()->admin()->create();
        Review::factory()->for($this->film)->create(['rating' => 1, 'comment' => 'Satu bintang']);
        Review::factory()->for($this->film)->create(['rating' => 5, 'comment' => 'Lima bintang']);
        Review::factory()->create(['rating' => 1, 'comment' => 'Film lain']);

        $this->actingAs($admin)->get(route('admin.reviews.index', ['film' => $this->film->id, 'rating' => 1]))
            ->assertOk()
            ->assertSee('Satu bintang')
            ->assertDontSee('Lima bintang')
            ->assertDontSee('Film lain');
    }

    public function test_user_biasa_tidak_bisa_membuka_atau_menghapus_di_admin(): void
    {
        $review = Review::factory()->for($this->film)->create();

        $this->actingAs($this->user)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($this->user)->delete(route('admin.reviews.destroy', $review))->assertForbidden();

        $this->assertModelExists($review);
    }

    public function test_ulasan_ikut_terhapus_saat_film_dihapus(): void
    {
        $review = Review::factory()->for($this->film)->create();

        $this->film->showtimes()->delete();
        $this->film->delete();

        $this->assertModelMissing($review);
    }
}
