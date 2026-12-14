<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogle(array $data, bool $verified = true): void
    {
        $googleUser = (new GoogleUser)
            ->setRaw(['email_verified' => $verified])
            ->map([
                'id' => $data['id'] ?? 'g-123',
                'name' => $data['name'] ?? 'Rina',
                'email' => $data['email'],
            ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_redirect_mengarahkan_ke_halaman_otorisasi_google(): void
    {
        config([
            'services.google.client_id' => 'client-id-uji',
            'services.google.client_secret' => 'client-secret-uji',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);

        $response = $this->get('/auth/google');

        $response->assertRedirect();
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth', (string) $response->headers->get('Location'));
    }

    public function test_user_baru_dibuat_dengan_role_user_email_terverifikasi_dan_login(): void
    {
        $this->fakeGoogle([
            'id' => 'g-baru-01',
            'name' => 'Rina Putri',
            'email' => 'rina@example.com',
        ]);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $user = User::where('email', 'rina@example.com')->sole();
        $this->assertSame('Rina Putri', $user->name);
        $this->assertSame('g-baru-01', $user->google_id);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame(UserRole::User, $user->role);
        $this->assertFalse($user->isAdmin());
        $this->assertNotEmpty($user->password);
        $this->assertFalse($user->isFillable('google_id'));
        $this->assertArrayNotHasKey('google_id', $user->toArray());
    }

    public function test_user_lama_dengan_email_sama_ditautkan_tanpa_user_ganda(): void
    {
        $existing = User::factory()->unverified()->create([
            'email' => 'lama@example.com',
        ]);

        $this->fakeGoogle([
            'id' => 'g-lama-01',
            'name' => 'Nama Google',
            'email' => 'lama@example.com',
        ], verified: true);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect('/');
        $this->assertSame(1, User::count());
        $this->assertAuthenticatedAs($existing);

        $existing->refresh();
        $this->assertSame('g-lama-01', $existing->google_id);
        $this->assertTrue($existing->hasVerifiedEmail());
    }

    public function test_email_google_belum_terverifikasi_ditolak_dan_akun_lama_tidak_ditautkan(): void
    {
        $existing = User::factory()->create([
            'email' => 'korban@example.com',
        ]);

        $this->fakeGoogle([
            'id' => 'g-unverified-01',
            'email' => 'korban@example.com',
        ], verified: false);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull($existing->fresh()->google_id);
    }

    public function test_email_google_baru_belum_terverifikasi_tidak_membuat_akun(): void
    {
        $this->fakeGoogle([
            'id' => 'g-unverified-02',
            'email' => 'baru-unverified@example.com',
        ], verified: false);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'baru-unverified@example.com']);
    }

    public function test_admin_login_lewat_google_tetap_admin_dan_diarahkan_ke_admin(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@cinetix.test',
        ]);

        $this->fakeGoogle([
            'id' => 'g-admin-01',
            'email' => 'admin@cinetix.test',
        ]);

        $this->get('/auth/google/callback')
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
        $admin->refresh();
        $this->assertTrue($admin->isAdmin());
        $this->assertSame('g-admin-01', $admin->google_id);
    }

    public function test_login_berikutnya_ditemukan_lewat_google_id_walaupun_email_google_berubah(): void
    {
        $user = User::factory()->create(['email' => 'awal@example.com']);
        $user->forceFill(['google_id' => 'g-tetap-99'])->save();

        $this->fakeGoogle([
            'id' => 'g-tetap-99',
            'email' => 'berubah@example.com',
        ]);

        $this->get('/auth/google/callback')->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
    }

    public function test_callback_exception_diarahkan_ke_login_dengan_pesan_gagal(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andThrow(new RuntimeException('User cancelled OAuth'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Login dengan Google gagal. Silakan coba lagi.']);

        $this->assertGuest();
    }

    public function test_user_yang_sudah_login_diarahkan_pergi_oleh_middleware_guest(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/auth/google')->assertRedirect('/');
        $this->actingAs($user)->get('/auth/google/callback')->assertRedirect('/');
    }

    public function test_tombol_google_tampil_di_login_dan_register_hanya_jika_client_id_diisi(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/login')->assertOk()->assertDontSee('Masuk dengan Google');
        $this->get('/register')->assertOk()->assertDontSee('Masuk dengan Google');

        config(['services.google.client_id' => 'client-id-uji']);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk dengan Google')
            ->assertSee(url('/auth/google'), false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('Masuk dengan Google')
            ->assertSee(url('/auth/google'), false);
    }
}
