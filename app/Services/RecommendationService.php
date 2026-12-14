<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\FilmStatus;
use App\Models\Film;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Rekomendasi film di beranda.
 *
 * - Paling Laris: tiket LUNAS dalam 30 hari terakhir.
 * - Rating Tertinggi: rata-rata berbobot (Bayesian average) agar film dengan
 *   satu ulasan bintang 5 tidak langsung mengalahkan film dengan banyak ulasan bagus.
 *
 * Hanya film "Sedang Tayang" yang masih punya jadwal mendatang (bisa dibeli).
 * Urutan disimpan di cache 10 menit; data film selalu diambil segar.
 */
class RecommendationService
{
    public const LIMIT = 6;

    public const SALES_DAYS = 30;

    /** Bobot "ulasan bayangan" bernilai rata-rata global (m pada rumus Bayesian). */
    public const PRIOR_WEIGHT = 3;

    public const CACHE_TTL = 600;

    public const CACHE_BEST_SELLERS = 'rekomendasi.terlaris';

    public const CACHE_TOP_RATED = 'rekomendasi.rating';

    /** @return Collection<int, Film> film dengan atribut tambahan tickets_sold */
    public function bestSellers(int $limit = self::LIMIT): Collection
    {
        /** @var array<int, int> $sold film_id => jumlah tiket, sudah terurut */
        $sold = Cache::remember(self::CACHE_BEST_SELLERS, self::CACHE_TTL, function () {
            return DB::table('booking_seats')
                ->join('bookings', 'bookings.id', '=', 'booking_seats.booking_id')
                ->join('showtimes', 'showtimes.id', '=', 'bookings.showtime_id')
                ->where('bookings.status', BookingStatus::Paid->value)
                ->where('bookings.paid_at', '>=', now()->subDays(self::SALES_DAYS))
                ->groupBy('showtimes.film_id')
                ->orderByDesc('total')
                ->orderBy('showtimes.film_id')
                ->selectRaw('showtimes.film_id, COUNT(*) as total')
                ->pluck('total', 'showtimes.film_id')
                ->map(fn ($total) => (int) $total)
                ->all();
        });

        return $this->loadInOrder(array_keys($sold), $limit)
            ->each(fn (Film $film) => $film->setAttribute('tickets_sold', $sold[$film->id]));
    }

    /** @return Collection<int, Film> film dengan atribut tambahan weighted_rating */
    public function topRated(int $limit = self::LIMIT): Collection
    {
        /** @var array<int, float> $scores film_id => skor berbobot, sudah terurut */
        $scores = Cache::remember(self::CACHE_TOP_RATED, self::CACHE_TTL, function () {
            $globalAverage = (float) Review::avg('rating');

            return Review::query()
                ->selectRaw('film_id, AVG(rating) as average, COUNT(*) as total')
                ->groupBy('film_id')
                ->get()
                ->map(fn ($row) => [
                    'film_id' => (int) $row->film_id,
                    'total' => (int) $row->total,
                    'score' => $this->weightedRating((float) $row->average, (int) $row->total, $globalAverage),
                ])
                ->sortBy([['score', 'desc'], ['total', 'desc'], ['film_id', 'asc']])
                ->mapWithKeys(fn (array $row) => [$row['film_id'] => round($row['score'], 4)])
                ->all();
        });

        return $this->loadInOrder(array_keys($scores), $limit)
            ->each(fn (Film $film) => $film->setAttribute('weighted_rating', $scores[$film->id]));
    }

    /**
     * Bayesian average: (v / (v + m)) * R + (m / (v + m)) * C
     * R = rata-rata film, v = jumlah ulasan film, C = rata-rata semua ulasan, m = PRIOR_WEIGHT.
     */
    public function weightedRating(float $average, int $count, float $globalAverage): float
    {
        $m = self::PRIOR_WEIGHT;

        return ($count / ($count + $m)) * $average + ($m / ($count + $m)) * $globalAverage;
    }

    public static function forgetRatings(): void
    {
        Cache::forget(self::CACHE_TOP_RATED);
    }

    public static function forgetSales(): void
    {
        Cache::forget(self::CACHE_BEST_SELLERS);
    }

    /**
     * Ambil film yang masih bisa dibeli sesuai urutan id, maksimal $limit.
     *
     * @param  array<int, int>  $orderedIds
     * @return Collection<int, Film>
     */
    private function loadInOrder(array $orderedIds, int $limit): Collection
    {
        if ($orderedIds === []) {
            return collect();
        }

        $films = Film::query()
            ->whereIn('id', $orderedIds)
            ->where('status', FilmStatus::NowPlaying)
            ->whereHas('showtimes', fn (Builder $q) => $q->upcoming())
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->get()
            ->keyBy('id');

        return collect($orderedIds)
            ->filter(fn (int $id) => $films->has($id))
            ->take($limit)
            ->map(fn (int $id) => $films[$id])
            ->values();
    }
}
