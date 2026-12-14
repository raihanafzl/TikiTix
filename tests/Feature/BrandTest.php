<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\ResetPassword;
use Tests\Feature\Booking\BookingTestCase;

/** Nama situs adalah TikiTix; nama lama tidak boleh muncul lagi di halaman. */
class BrandTest extends BookingTestCase
{
    public function test_beranda_dan_login_memakai_nama_tikitix(): void
    {
        foreach ([route('home'), route('login'), route('register')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<title>TikiTix – Tiket Bioskop Online</title>', false)
                ->assertSee('data-brand="tikitix"', false)
                ->assertDontSee('CineTix')
                ->assertDontSee('CINETIX');
        }
    }

    public function test_halaman_pengguna_masuk_memakai_nama_tikitix(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('films.show', $this->showtime->film))
            ->assertOk()
            ->assertSee('Tanya TikiTix')
            ->assertDontSee('CineTix');
    }

    public function test_kode_booking_baru_berawalan_ttx(): void
    {
        $this->book(User::factory()->create(), $this->seatIds('A1'));

        $this->assertMatchesRegularExpression('/^TTX-[A-Z0-9]{8}$/', Booking::sole()->booking_code);
    }

    public function test_email_reset_kata_sandi_memakai_nama_tikitix(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use ($user) {
            $this->assertSame('Atur Ulang Kata Sandi TikiTix', $n->toMail($user)->subject);

            return true;
        });
    }
}
