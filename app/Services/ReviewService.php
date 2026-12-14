<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Rating dan ulasan film.
 *
 * Hanya penonton yang boleh mengulas: punya booking lunas untuk film itu
 * dan jadwalnya sudah selesai diputar (aturan yang sama dengan kartu Watched).
 * Satu ulasan per pengguna per film; menulis lagi berarti memperbarui.
 */
class ReviewService
{
    public const PER_PAGE = 5;

    public function __construct(private BookingHistoryService $history)
    {
    }

    public function hasWatched(User $user, Film $film): bool
    {
        return Booking::query()
            ->where('user_id', $user->id)
            ->where('status', BookingStatus::Paid)
            ->whereHas('showtime', fn ($q) => $q->where('film_id', $film->id)->whereDate('show_date', '<=', today()))
            ->with('showtime.film')
            ->get()
            ->contains(fn (Booking $booking) => $this->history->isWatched($booking));
    }

    /** @param array{rating: int, comment?: string|null} $data */
    public function save(User $user, Film $film, array $data): Review
    {
        if (! $this->hasWatched($user, $film)) {
            throw new BusinessRuleException('Ulasan hanya bisa diberikan setelah Anda menonton film ini di TikiTix.');
        }

        $review = Review::firstOrNew(['user_id' => $user->id, 'film_id' => $film->id]);
        $review->fill([
            'rating' => (int) $data['rating'],
            'comment' => filled($data['comment'] ?? null) ? trim($data['comment']) : null,
        ]);
        $review->user_id = $user->id;
        $review->film_id = $film->id;
        $review->save();

        return $review;
    }

    /** Hapus ulasan milik pengguna sendiri. Mengembalikan false bila tidak ada. */
    public function deleteOwn(User $user, Film $film): bool
    {
        return Review::where('user_id', $user->id)->where('film_id', $film->id)->delete() > 0;
    }

    public function findOwn(User $user, Film $film): ?Review
    {
        return Review::where('user_id', $user->id)->where('film_id', $film->id)->first();
    }

    /**
     * Ringkasan rating sebuah film.
     *
     * @return array{average: float|null, count: int, distribution: array<int, int>}
     */
    public function summary(Film $film): array
    {
        $counts = $film->reviews()
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $distribution = [];
        foreach ([5, 4, 3, 2, 1] as $star) {
            $distribution[$star] = (int) ($counts[$star] ?? 0);
        }

        $count = array_sum($distribution);
        $sum = array_sum(array_map(fn ($star, $n) => $star * $n, array_keys($distribution), $distribution));

        return [
            'average' => $count > 0 ? round($sum / $count, 1) : null,
            'count' => $count,
            'distribution' => $distribution,
        ];
    }

    /** Ulasan terbaru sebuah film (dipaginasi dengan parameter ?ulasan=). */
    public function latest(Film $film): LengthAwarePaginator
    {
        return $film->reviews()
            ->with('user:id,name')
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE, pageName: 'ulasan')
            ->withQueryString()
            ->fragment('ulasan');
    }
}
