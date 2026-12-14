<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentChannel;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingHistoryService;
use App\Services\PaymentService;
use Illuminate\Support\Carbon;
use Tests\Feature\Booking\BookingTestCase;

/**
 * Aplikasi memakai WIB (Asia/Jakarta). Jadwal "19:00" berarti 19:00 WIB = 12:00 UTC.
 * Jadwal uji: Sabtu 5 Des 2026 19:00, film 100 menit.
 */
class TimezoneTest extends BookingTestCase
{
    /** Bekukan waktu pada jam UTC tertentu, lepas dari zona waktu aplikasi. */
    private function atUtc(string $utc): void
    {
        Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
    }

    public function test_zona_waktu_aplikasi_adalah_wib(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', date_default_timezone_get());
        $this->assertSame('+07:00', now()->format('P'));
    }

    public function test_jadwal_19_wib_tidak_bisa_dipesan_pukul_19_10_wib(): void
    {
        // 12:10 UTC = 19:10 WIB: film sudah mulai. Dengan zona UTC, jadwal ini keliru masih bisa dipesan.
        $this->atUtc('2026-12-05 12:10:00');

        $this->book(User::factory()->create(), $this->seatIds('A1'))
            ->assertSessionHas('error', 'Jadwal ini sudah dimulai dan tidak bisa dipesan lagi.');

        $this->assertSame(0, Booking::count());
    }

    public function test_jadwal_19_wib_masih_bisa_dipesan_pukul_18_50_wib(): void
    {
        $this->atUtc('2026-12-05 11:50:00');

        $this->book(User::factory()->create(), $this->seatIds('A1'))->assertSessionMissing('error');

        $this->assertSame(1, Booking::count());
    }

    public function test_batas_bayar_di_checkout_ditampilkan_dalam_wib(): void
    {
        // 03:00 UTC = 10:00 WIB; hold 10 menit berakhir 10:10 WIB.
        $this->atUtc('2026-12-04 03:00:00');
        $user = User::factory()->create();
        $this->book($user, $this->seatIds('A1'));
        $booking = Booking::sole();

        $this->actingAs($user)->get(route('checkout.show', $booking))
            ->assertOk()
            ->assertSee('Selesaikan pembayaran sebelum 10:10');
    }

    public function test_kartu_watched_mengikuti_jam_selesai_wib(): void
    {
        $booking = $this->existingBooking(BookingStatus::Paid, ['A1'])->load('showtime.film');
        $history = app(BookingHistoryService::class);

        // Film selesai 20:40 WIB = 13:40 UTC.
        $this->atUtc('2026-12-05 13:39:00');
        $this->assertFalse($history->isWatched($booking));

        $this->atUtc('2026-12-05 13:40:00');
        $this->assertTrue($history->isWatched($booking));
    }

    public function test_waktu_mulai_kedaluwarsa_midtrans_memakai_offset_wib(): void
    {
        $this->book(User::factory()->create(), $this->seatIds('A1'));
        $booking = Booking::with(['user', 'bookingSeats.seat', 'showtime.film'])->sole();

        $params = app(PaymentService::class)->snapParams($booking, PaymentChannel::BankTransfer);

        $this->assertSame('2026-12-04 10:00:00 +0700', $params['expiry']['start_time']);
    }
}
