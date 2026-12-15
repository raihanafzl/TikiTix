<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * akun awal, ga pakai faker biar bisa jalan di hosting (--no-dev).
 * password dari SEED_PASSWORD di .env
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        self::account('Admin TikiTix', 'admin@admin.com', '081200000000', UserRole::Admin);
        self::account('Budi Santoso', 'budi@example.com', '081211111111');
        self::account('Siti Rahma', 'siti@example.com', '081222222222');
    }

    // bikin akun yg udah verified
    public static function account(string $name, string $email, string $phone, UserRole $role = UserRole::User): User
    {
        // hash sekali aja biar ga lambat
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
