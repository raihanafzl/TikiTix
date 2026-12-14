<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\User;

/** Waktu dibekukan Jumat 4 Des 2026 10:00. Jadwal default: Sabtu 5 Des 19:00 (belum tayang). */
class ShareWatchedTest extends BookingTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->studio->cinema->update(['name' => 'TikiTix Uji']);
    }

    private function booking(BookingStatus $status, ?Showtime $showtime = null, ?User $user = null, string $seat = 'A1'): Booking
    {
        $showtime ??= $this->showtime;

        $booking = Booking::factory()->for($user ?? $this->user)->for($showtime)->create([
            'status' => $status,
            'expires_at' => now()->addMinutes(5),
            'paid_at' => $status === BookingStatus::Paid ? now() : null,
        ]);

        BookingSeat::factory()->forBookingSeat($booking, $this->seat($seat, $showtime->studio))->create();

        return $booking;
    }

    private function pastShowtime(string $title = 'Film Lampau'): Showtime
    {
        return Showtime::factory()
            ->for($this->studio)
            ->for(Film::factory()->create(['duration_min' => 100, 'title' => $title]))
            ->create(['show_date' => '2026-12-01', 'start_time' => '19:00:00']);
    }

    private function history()
    {
        return $this->actingAs($this->user)->get(route('bookings.index'));
    }

    /** Isi atribut data-share-text pada kartu Watched milik booking tertentu (sudah di-decode). */
    private function shareTextOf(string $html, Booking $booking): ?string
    {
        $pattern = '/data-watched="'.preg_quote($booking->booking_code, '/').'"\s+data-share-text="([^"]*)"/';

        return preg_match($pattern, $html, $m) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5) : null;
    }

    public function test_kartu_watched_punya_tombol_bagikan_dan_teks_bagikan(): void
    {
        $booking = $this->booking(BookingStatus::Paid, $this->pastShowtime());

        $response = $this->history()
            ->assertOk()
            ->assertSee('Bagikan')
            ->assertSee('Simpan sebagai gambar')
            ->assertSee('watchedCard', false)
            ->assertSee('watched-'.$booking->booking_code.'.png')
            ->assertSee('data-share', false);

        $this->assertSame(
            'Saya sudah menonton Film Lampau di TikiTix Uji pada 1 Desember 2026 🎬 #TikiTix',
            $this->shareTextOf($response->getContent(), $booking),
        );
    }

    public function test_judul_dengan_karakter_khusus_aman_di_atribut(): void
    {
        $booking = $this->booking(BookingStatus::Paid, $this->pastShowtime('Dia & "Aku" <Selamanya>'));

        $html = $this->history()->assertOk()->getContent();

        $this->assertStringNotContainsString('<Selamanya>', $html);
        $this->assertSame(
            'Saya sudah menonton Dia & "Aku" <Selamanya> di TikiTix Uji pada 1 Desember 2026 🎬 #TikiTix',
            $this->shareTextOf($html, $booking),
        );
    }

    public function test_tombol_bagikan_tidak_ikut_tergambar(): void
    {
        $this->booking(BookingStatus::Paid, $this->pastShowtime());

        $html = $this->history()->getContent();

        $this->assertMatchesRegularExpression('/<div[^>]*data-html2canvas-ignore[^>]*>\s*<button[^>]*data-share/', $html);
    }

    public function test_booking_yang_belum_ditonton_tidak_bisa_dibagikan(): void
    {
        $this->booking(BookingStatus::Paid); // jadwal besok

        $this->history()
            ->assertOk()
            ->assertDontSee('data-share-text', false)
            ->assertDontSee('Bagikan');
    }

    public function test_booking_belum_lunas_tidak_bisa_dibagikan(): void
    {
        $past = $this->pastShowtime();
        $this->booking(BookingStatus::Pending, $past);
        $this->booking(BookingStatus::Cancelled, $past, seat: 'A2');

        $this->history()
            ->assertOk()
            ->assertDontSee('data-share-text', false);
    }

    public function test_kartu_milik_user_lain_tidak_tampil(): void
    {
        $other = $this->booking(BookingStatus::Paid, $this->pastShowtime(), User::factory()->create());

        $this->history()
            ->assertOk()
            ->assertDontSee('data-watched="'.$other->booking_code.'"', false)
            ->assertDontSee('data-share-text', false);
    }
}
