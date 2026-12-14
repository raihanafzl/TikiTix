<?php

namespace Tests\Feature\Auth;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Booking\BookingTestCase;

class EmailVerifiedBookingTest extends BookingTestCase
{
    public function test_registrasi_mengirim_notifikasi_verifikasi_email(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/');

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_user_belum_verifikasi_tidak_bisa_memilih_kursi_dan_booking_tidak_dibuat(): void
    {
        $user = User::factory()->unverified()->create();

        $this->book($user, $this->seatIds('A1', 'A2'))
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(0, Booking::count());
    }

    public function test_user_belum_verifikasi_tidak_bisa_membuka_checkout(): void
    {
        $user = User::factory()->unverified()->create();
        $booking = $this->existingBooking(BookingStatus::Pending, ['A1']);
        $booking->user()->associate($user)->save();

        $this->actingAs($user)
            ->get(route('checkout.show', $booking))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_user_belum_verifikasi_tidak_bisa_meminta_token_pembayaran(): void
    {
        $user = User::factory()->unverified()->create();
        $booking = $this->existingBooking(BookingStatus::Pending, ['A1']);
        $booking->user()->associate($user)->save();

        $this->actingAs($user)
            ->post(route('payments.token', $booking), ['channel' => 'ewallet'])
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)
            ->postJson(route('payments.token', $booking), ['channel' => 'ewallet'])
            ->assertForbidden();

        $this->assertSame(0, Payment::count());
    }

    public function test_user_belum_verifikasi_tetap_bisa_membuka_katalog_denah_riwayat_dan_profil(): void
    {
        $user = User::factory()->unverified()->create();

        $pages = [
            route('home'),
            route('films.show', $this->showtime->film),
            route('seats.show', $this->showtime),
            route('bookings.index'),
            route('profile.edit'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_user_terverifikasi_tetap_bisa_memesan_kursi(): void
    {
        $user = User::factory()->create();

        $response = $this->book($user, $this->seatIds('A1', 'A2'));

        $booking = Booking::sole();
        $response->assertRedirect(route('checkout.show', $booking));
    }

    public function test_email_verifikasi_dan_reset_kata_sandi_berbahasa_indonesia(): void
    {
        $user = User::factory()->unverified()->create();

        $verifyMail = (new VerifyEmail)->toMail($user);
        $verifyHtml = (string) $verifyMail->render();

        $this->assertSame('Verifikasi Alamat Email', $verifyMail->subject);
        $this->assertStringContainsString('Halo!', $verifyHtml);
        $this->assertStringContainsString('Klik tombol di bawah untuk memverifikasi alamat email Anda.', $verifyHtml);
        $this->assertStringContainsString('Verifikasi Alamat Email', $verifyHtml);
        $this->assertStringContainsString('Jika Anda tidak membuat akun, abaikan email ini.', $verifyHtml);
        $this->assertStringContainsString('Salam,', $verifyHtml);

        $resetMail = (new ResetPassword('token-uji'))->toMail($user);
        $resetHtml = (string) $resetMail->render();

        $this->assertSame('Atur Ulang Kata Sandi TikiTix', $resetMail->subject);
        $this->assertStringContainsString('Anda menerima email ini karena ada permintaan atur ulang kata sandi untuk akun Anda.', $resetHtml);
        $this->assertStringContainsString('Atur Ulang Kata Sandi', $resetHtml);
        $this->assertStringContainsString('Tautan ini kedaluwarsa dalam 60 menit.', $resetHtml);
        $this->assertStringContainsString('Jika Anda tidak meminta atur ulang kata sandi, abaikan email ini.', $resetHtml);
    }

    public function test_halaman_verifikasi_email_berbahasa_indonesia_dan_bertema(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('data-theme="bioskop-terang"', false)
            ->assertSee('Verifikasi Email')
            ->assertSee('Kirim Ulang Email Verifikasi')
            ->assertSee('Keluar');
    }
}
