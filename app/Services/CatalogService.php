<?php

namespace App\Services;

use App\Enums\FilmStatus;
use App\Models\Film;
use App\Models\Showtime;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CatalogService
{
    public const PER_PAGE = 12;

    /**
     * daftar film per tab. now playing cuma tampil kalau ada jadwal yg cocok sama filter
     */
    public function films(CatalogFilters $filters): LengthAwarePaginator
    {
        $query = Film::query()
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('status', $filters->tab)
            // karakter % _ dibiarin aja, cuma bikin hasil lebih luas
            ->when($filters->search, fn (Builder $q, string $s) => $q->where('title', 'like', '%'.$s.'%'));

        if ($filters->tab === FilmStatus::NowPlaying) {
            $query->whereHas('showtimes', fn (Builder $q) => $this->applyScheduleFilters($q, $filters));
            $query->orderBy('title');
        } else {
            $query->orderBy('release_date')->orderBy('title');
        }

        return $query->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * tanggal yg ada jadwal film ini
     *
     * @return Collection<int, CarbonImmutable>
     */
    public function availableDates(Film $film, CatalogFilters $filters): Collection
    {
        $withoutDate = new CatalogFilters($filters->tab, null, $filters->cinemaId, null, $filters->type);

        return $film->showtimes()
            ->tap(fn (Builder $q) => $this->applyScheduleFilters($q, $withoutDate))
            ->get(['show_date'])
            ->map(fn (Showtime $s) => CarbonImmutable::parse($s->show_date->toDateString()))
            ->unique(fn (CarbonImmutable $d) => $d->toDateString())
            ->sort()
            ->values();
    }

    /**
     * jadwal film di satu tanggal, dikelompokin per bioskop
     *
     * @return Collection<int, array{cinema: \App\Models\Cinema, showtimes: Collection<int, Showtime>}>
     */
    public function scheduleForDate(Film $film, CarbonImmutable $date, CatalogFilters $filters): Collection
    {
        $onDate = new CatalogFilters($filters->tab, null, $filters->cinemaId, $date, $filters->type);

        return $film->showtimes()
            ->with(['film', 'studio.cinema'])
            ->tap(fn (Builder $q) => $this->applyScheduleFilters($q, $onDate))
            ->orderBy('start_time')
            ->get()
            ->groupBy(fn (Showtime $s) => $s->studio->cinema_id)
            ->map(fn (Collection $items) => [
                'cinema' => $items->first()->studio->cinema,
                'showtimes' => $items->values(),
            ])
            ->sortBy(fn (array $group) => $group['cinema']->name)
            ->values();
    }

    private function applyScheduleFilters(Builder $query, CatalogFilters $filters): Builder
    {
        $today = CarbonImmutable::today();

        return $query
            ->upcoming()
            ->whereDate('show_date', '<=', $today->addDays(CatalogFilters::DAYS_AHEAD - 1)->toDateString())
            ->when($filters->date, fn (Builder $q, CarbonImmutable $d) => $q->whereDate('show_date', $d->toDateString()))
            ->when($filters->cinemaId || $filters->type, function (Builder $q) use ($filters) {
                $q->whereHas('studio', function (Builder $studio) use ($filters) {
                    $studio
                        ->when($filters->cinemaId, fn (Builder $s, int $id) => $s->where('cinema_id', $id))
                        ->when($filters->type, fn (Builder $s, $type) => $s->where('type', $type));
                });
            });
    }
}
