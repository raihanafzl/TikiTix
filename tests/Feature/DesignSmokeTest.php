<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Tests\Feature\Booking\BookingTestCase;

/**
 * Uji asap desain: setiap halaman terbuka normal dan memakai tema "bioskop terang"
 * (layout bertanda data-theme) serta wordmark TikiTix. Hak akses tidak berubah.
 */
class DesignSmokeTest extends BookingTestCase
{
    private const THEME = 'data-theme="bioskop-terang"';

    private const BRAND = 'data-brand="tikitix"';

    private function assertThemed($response): void
    {
        $response->assertOk()
            ->assertSee(self::THEME, false)
            ->assertSee(self::BRAND, false);
    }

    /** Booking milik $user di jadwal default. */
    private function ownBooking(User $user, BookingStatus $status, string $seat): Booking
    {
        $booking = $this->existingBooking($status, [$seat], now()->addMinutes(8));
        $booking->user()->associate($user)->save();

        return $booking;
    }

    public function test_halaman_publik_memakai_tema(): void
    {
        $pages = [
            route('home'),
            route('home', ['tab' => 'upcoming']),
            route('films.show', $this->showtime->film),
            route('login'),
            route('register'),
            route('password.request'),
        ];

        foreach ($pages as $url) {
            $this->assertThemed($this->get($url));
        }
    }

    public function test_beranda_menampilkan_hero_film_unggulan(): void
    {
        $this->get(route('home'))
            ->assertSee('data-hero', false)
            ->assertSee('Pesan Sekarang');

        // Saat mencari, hero disembunyikan agar hasil langsung terlihat.
        $this->get(route('home', ['q' => 'Film']))->assertDontSee('data-hero', false);
    }

    public function test_halaman_pengguna_memakai_tema(): void
    {
        $user = User::factory()->create();
        $pending = $this->ownBooking($user, BookingStatus::Pending, 'A1');
        $paid = $this->ownBooking($user, BookingStatus::Paid, 'A2');

        $pages = [
            route('bookings.index'),
            route('profile.edit'),
            route('seats.show', $this->showtime),
            route('checkout.show', $pending),
            route('bookings.show', $pending),
            route('bookings.show', $paid),
            route('tickets.show', $paid),
        ];

        foreach ($pages as $url) {
            $this->assertThemed($this->actingAs($user)->get($url));
        }
    }

    public function test_qr_e_ticket_tetap_berlatar_putih_agar_mudah_dipindai(): void
    {
        $user = User::factory()->create();
        $paid = $this->ownBooking($user, BookingStatus::Paid, 'B1');

        $html = $this->actingAs($user)->get(route('tickets.show', $paid))->getContent();

        $this->assertMatchesRegularExpression('/class="[^"]*\bbg-white\b[^"]*"\s+data-qr/', $html);
    }

    public function test_halaman_admin_memakai_tema(): void
    {
        $admin = User::factory()->admin()->create();
        $film = $this->showtime->film;

        $pages = [
            route('admin.dashboard'),
            route('admin.films.index'),
            route('admin.films.create'),
            route('admin.films.edit', $film),
            route('admin.cinemas.index'),
            route('admin.cinemas.create'),
            route('admin.studios.index'),
            route('admin.studios.create'),
            route('admin.showtimes.index'),
            route('admin.showtimes.create'),
            route('admin.transactions.index'),
            route('admin.tickets.index'),
        ];

        foreach ($pages as $url) {
            $this->assertThemed($this->actingAs($admin)->get($url));
        }

        // Menu admin menandai halaman aktif.
        $this->actingAs($admin)->get(route('admin.films.index'))
            ->assertSee('aria-label="Menu admin"', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_user_biasa_tetap_tidak_bisa_membuka_admin(): void
    {
        $user = User::factory()->create();

        foreach ([route('admin.dashboard'), route('admin.films.index'), route('admin.transactions.index')] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
    }
}
