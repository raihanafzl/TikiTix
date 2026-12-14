<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;

/**
 * Inovasi "Lihat dari kursi (3D)" di halaman pilih kursi.
 * Pratinjau murni tampilan: data denah diambil dari studio asli,
 * aturan pemesanan tetap di server.
 */
class SeatPreview3DTest extends BookingTestCase
{
    public function test_tombol_dan_pratinjau_3d_tampil_di_halaman_kursi(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('seats.show', $this->showtime))
            ->assertOk()
            ->assertSee('Lihat dari kursi (3D)')
            ->assertSee('data-open-3d', false)
            ->assertSee('Pandangan dari Kursi')
            ->assertSee('Lihat seluruh studio')
            ->assertSee('Kembali ke denah')
            ->assertSee('x-data="seat3d(', false);
    }

    public function test_ukuran_denah_3d_mengikuti_studio(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('seats.show', $this->showtime))
            ->assertOk()
            ->assertSee('data-rows="3" data-seats="12" data-row-labels="A,B,C"', false);

        $besar = Studio::factory()->create(['rows' => 6, 'seats_per_row' => 9]);
        $jadwal = Showtime::factory()->for($besar)->for($this->showtime->film)->create([
            'show_date' => '2026-12-05',
            'start_time' => '21:30:00',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('seats.show', $jadwal))
            ->assertOk()
            ->assertSee('data-rows="6" data-seats="54" data-row-labels="A,B,C,D,E,F"', false);
    }

    public function test_kursi_terisi_tetap_ditandai_untuk_pratinjau(): void
    {
        $this->existingBooking(BookingStatus::Paid, ['B2'], now()->subHour());

        $response = $this->actingAs(User::factory()->create())
            ->get(route('seats.show', $this->showtime))
            ->assertOk();

        // Pratinjau 3D membaca daftar "occupied" milik halaman kursi.
        $this->assertStringContainsString(
            "occupied: JSON.parse('[".$this->seat('B2')->id."]')",
            $response->getContent(),
        );
    }

    public function test_tamu_tidak_bisa_membuka_pratinjau(): void
    {
        $this->get(route('seats.show', $this->showtime))
            ->assertRedirect('/login');
    }

    public function test_jadwal_yang_sudah_mulai_tidak_menampilkan_pratinjau(): void
    {
        $mulai = Showtime::factory()->for($this->studio)->for($this->showtime->film)->create([
            'show_date' => '2026-12-04',
            'start_time' => '09:00:00',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('seats.show', $mulai))
            ->assertNotFound();
    }

    public function test_kursi_terisi_tetap_ditolak_server_walau_dipilih(): void
    {
        $this->existingBooking(BookingStatus::Paid, ['A1'], now()->subHour());

        $this->book(User::factory()->create(), $this->seatIds('A1'))
            ->assertRedirect(route('seats.show', $this->showtime))
            ->assertSessionHas('error', 'Kursi A1 sudah dipesan orang lain. Silakan pilih kursi lain.');
    }
}
