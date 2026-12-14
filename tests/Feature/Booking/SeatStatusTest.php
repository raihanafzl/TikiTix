<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Showtime;
use App\Models\User;
use Illuminate\Support\Js;

class SeatStatusTest extends BookingTestCase
{
    private function fetchStatus(?Showtime $showtime = null)
    {
        return $this->actingAs(User::factory()->create())
            ->getJson(route('seats.status', $showtime ?? $this->showtime));
    }

    public function test_kursi_lunas_dan_tertahan_aktif_dilaporkan_terisi(): void
    {
        $this->existingBooking(BookingStatus::Paid, ['A1', 'B2'], now()->subHour());
        $this->existingBooking(BookingStatus::Pending, ['C4'], now()->addMinutes(3));

        $this->fetchStatus()
            ->assertOk()
            ->assertJsonPath('occupied', $this->seatIds('A1', 'B2', 'C4'))
            ->assertJsonStructure(['occupied', 'checked_at']);
    }

    public function test_kursi_kedaluwarsa_batal_dan_jadwal_lain_tidak_dihitung(): void
    {
        $this->existingBooking(BookingStatus::Pending, ['A1'], now()->subMinute()); // tahanan habis
        $this->existingBooking(BookingStatus::Cancelled, ['A2'], now()->addMinutes(5));
        $this->existingBooking(BookingStatus::Expired, ['A3'], now()->subMinutes(5));

        $otherShowtime = Showtime::factory()->for($this->studio)->for($this->showtime->film)->create([
            'show_date' => '2026-12-05',
            'start_time' => '14:00:00',
        ]);
        $this->book(User::factory()->create(), $this->seatIds('A4'), $otherShowtime)->assertRedirect();

        $this->fetchStatus()->assertOk()->assertExactJson([
            'occupied' => [],
            'checked_at' => now()->toIso8601String(),
        ]);
    }

    public function test_kursi_yang_dipesan_setelah_halaman_dibuka_muncul_di_polling_berikutnya(): void
    {
        $this->fetchStatus()->assertJsonPath('occupied', []);

        $this->book(User::factory()->create(), $this->seatIds('B3'))->assertRedirect();

        $this->fetchStatus()->assertJsonPath('occupied', $this->seatIds('B3'));
    }

    public function test_kursi_kembali_tersedia_setelah_tahanan_habis(): void
    {
        $this->existingBooking(BookingStatus::Pending, ['A2'], now()->addMinutes(2));
        $this->fetchStatus()->assertJsonPath('occupied', $this->seatIds('A2'));

        $this->travel(3)->minutes();

        $this->fetchStatus()->assertJsonPath('occupied', []);
    }

    public function test_respons_tidak_boleh_di_cache(): void
    {
        $cacheControl = $this->fetchStatus()->assertOk()->headers->get('Cache-Control');

        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_jadwal_yang_sudah_mulai_mengembalikan_410(): void
    {
        $started = Showtime::factory()->for($this->studio)->for($this->showtime->film)->create([
            'show_date' => '2026-12-04',
            'start_time' => '09:00:00',
        ]);

        $this->fetchStatus($started)
            ->assertStatus(410)
            ->assertJsonPath('message', 'Jadwal sudah dimulai.');
    }

    public function test_jadwal_tidak_ada_mengembalikan_404(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/jadwal/999999/kursi/status')
            ->assertNotFound();
    }

    public function test_tamu_tidak_bisa_mengakses_status_kursi(): void
    {
        $this->getJson(route('seats.status', $this->showtime))->assertUnauthorized();
    }

    public function test_halaman_kursi_memuat_url_polling_dan_status_awal(): void
    {
        $this->existingBooking(BookingStatus::Paid, ['A1'], now()->subHour());

        $html = $this->actingAs(User::factory()->create())
            ->get(route('seats.show', $this->showtime))
            ->assertOk()
            ->assertSee('Status kursi diperbarui otomatis')
            ->getContent();

        // @js() menulis URL sebagai string JavaScript (garis miring di-escape).
        $this->assertStringContainsString('statusUrl: '.Js::from(route('seats.status', $this->showtime)), $html);
        $this->assertStringContainsString('occupied: '.Js::from([$this->seat('A1')->id]), $html);
    }

    public function test_pilihan_lama_yang_sudah_terisi_tidak_dicentang_ulang(): void
    {
        $user = User::factory()->create();
        $this->existingBooking(BookingStatus::Paid, ['A1'], now()->subHour());

        // Kirim A1 (terisi) + A2: ditolak, kembali ke halaman dengan old('seats').
        $this->book($user, $this->seatIds('A1', 'A2'))->assertRedirect(route('seats.show', $this->showtime));

        $html = $this->actingAs($user)->get(route('seats.show', $this->showtime))->getContent();

        $this->assertStringContainsString('selected: '.Js::from([$this->seat('A2')->id]), $html);
    }
}
