<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * Kesiapan hosting: seeder tanpa Faker (composer --no-dev), password seed dari .env,
 * https otomatis, halaman error berbahasa Indonesia tanpa detail teknis,
 * dan contoh .env produksi yang aman.
 */
class SiapHostingTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_tidak_memakai_factory_atau_faker(): void
    {
        foreach (glob(database_path('seeders/*.php')) as $file) {
            $code = file_get_contents($file);
            $this->assertStringNotContainsString('::factory(', $code, basename($file).' memakai factory (butuh Faker, tidak ada saat --no-dev).');
            $this->assertStringNotContainsString('fake(', $code, basename($file).' memakai Faker.');
        }
    }

    public function test_password_akun_seed_diambil_dari_konfigurasi(): void
    {
        config(['app.seed_password' => 'RahasiaDemo#2026']);
        Storage::fake('public');
        $this->seed();

        $admin = User::where('email', 'admin@admin.com')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('RahasiaDemo#2026', $admin->password));
        $this->assertFalse(Hash::check('password', $admin->password));
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_tautan_memakai_https_bila_app_url_https(): void
    {
        config(['app.url' => 'https://tikitix.my.id']);
        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('https://', route('home'));
    }

    public function test_tautan_tetap_http_di_lokal(): void
    {
        config(['app.url' => 'http://localhost:8000']);
        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('http://', route('home'));
    }

    public function test_halaman_404_berbahasa_indonesia(): void
    {
        config(['app.debug' => false]);

        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('data-error-page="404"', false)
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Kembali ke Beranda');
    }

    public function test_halaman_403_menampilkan_pesan_aplikasi(): void
    {
        config(['app.debug' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertSee('Halaman ini khusus admin.');
    }

    public function test_halaman_500_tidak_membocorkan_detail_error(): void
    {
        config(['app.debug' => false]);
        Route::get('/uji-error-500', fn () => throw new RuntimeException('SQLSTATE rahasia DB_PASSWORD'));

        $this->get('/uji-error-500')
            ->assertStatus(500)
            ->assertSee('Terjadi kesalahan')
            ->assertDontSee('SQLSTATE')
            ->assertDontSee('DB_PASSWORD');
    }

    public function test_contoh_env_produksi_aman(): void
    {
        $env = file_get_contents(base_path('.env.production.example'));

        $this->assertStringContainsString("APP_ENV=production\n", $env);
        $this->assertStringContainsString("APP_DEBUG=false\n", $env);
        $this->assertStringContainsString("SESSION_SECURE_COOKIE=true\n", $env);
        $this->assertMatchesRegularExpression('/^APP_URL=https:\/\//m', $env);
        $this->assertMatchesRegularExpression('/^APP_KEY=$/m', $env);

        // Kunci rahasia hanya berisi penanda <...>, tidak ada nilai asli.
        foreach (['MIDTRANS_SERVER_KEY', 'MIDTRANS_CLIENT_KEY', 'GOOGLE_CLIENT_SECRET', 'GEMINI_API_KEY', 'DB_PASSWORD', 'MAIL_PASSWORD', 'SEED_PASSWORD'] as $key) {
            $this->assertMatchesRegularExpression('/^'.$key.'=<[^>]+>$/m', $env, $key.' harus berupa penanda, bukan nilai asli.');
        }
    }
}
