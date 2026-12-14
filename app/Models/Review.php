<?php

namespace App\Models;

use App\Services\RecommendationService;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

// user_id dan film_id sengaja tidak fillable: diisi oleh ReviewService, bukan dari form.
#[Fillable(['rating', 'comment'])]
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    public const MAX_COMMENT = 1000;

    protected static function booted(): void
    {
        // Rekomendasi "Rating Tertinggi" dihitung ulang setelah ada perubahan ulasan.
        static::saved(fn () => RecommendationService::forgetRatings());
        static::deleted(fn () => RecommendationService::forgetRatings());
    }

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }

    /** Nama yang ditampilkan publik: nama depan + inisial nama belakang ("Budi S."). */
    public function reviewerName(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->user?->name)) ?: [];
        $first = $parts[0] ?? 'Penonton';

        return count($parts) > 1 ? $first.' '.Str::upper(Str::substr(end($parts), 0, 1)).'.' : $first;
    }
}
