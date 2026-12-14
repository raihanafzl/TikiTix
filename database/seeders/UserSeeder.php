<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun awal. Tidak memakai factory/Faker agar seeding tetap jalan di server
 * produksi yang dipasang dengan `composer install --no-dev`.
 *
 * Password semua akun seed diambil dari SEED_PASSWORD di .env
 * (default "password" untuk pengembangan lokal). Di hosting, isi SEED_PASSWORD
 * dengan password yang kuat sebelum menjalankan seeder.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        self::account('Admin TikiTix', 'admin@admin.com', '081200000000', UserRole::Admin);
        self::account('Budi Santoso', 'budi@example.com', '081211111111');
        self::account('Siti Rahma', 'siti@example.com', '081222222222');
    }

    /** Membuat akun terverifikasi; dipakai juga oleh AudienceSeeder. */
    public static function account(string $name, string $email, string $phone, UserRole $role = UserRole::User): User
    {
        // Hash dibuat sekali per password (bcrypt lambat), tetapi mengikuti perubahan konfigurasi.
        static $hashes = [];
        $password = (string) config('app.seed_password');
        $hash = $hashes[$password] ??= Hash::make($password);

        return User::forceCreate([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => $hash,
            'role' => $role,
            'email_verified_at' => now(),
        ]);
    }
}
