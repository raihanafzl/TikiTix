<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class GoogleAuthService
{
    public function findOrCreate(SocialiteUser $google): User
    {
        $byGoogleId = User::where('google_id', $google->getId())->first();
        if ($byGoogleId !== null) {
            return $byGoogleId;
        }

        $raw = property_exists($google, 'user') && is_array($google->user) ? $google->user : [];
        if (($raw['email_verified'] ?? false) !== true || ! $google->getEmail()) {
            throw new BusinessRuleException('Email Google belum terverifikasi.');
        }

        $existing = User::where('email', $google->getEmail())->first();
        if ($existing !== null) {
            $existing->forceFill([
                'google_id' => $google->getId(),
                'email_verified_at' => $existing->email_verified_at ?? now(),
            ])->save();

            return $existing;
        }

        // Role tidak diisi agar selalu mengikuti default kolom ('user').
        $user = new User([
            'name' => $google->getName() ?: Str::before($google->getEmail(), '@'),
            'email' => $google->getEmail(),
            'password' => Str::password(32),
        ]);
        $user->forceFill([
            'google_id' => $google->getId(),
            'email_verified_at' => now(),
        ])->save();

        return $user->refresh();
    }
}
