<?php

namespace App\Http\Controllers;

use App\Enums\FilmStatus;
use App\Enums\StudioType;
use App\Models\Cinema;
use App\Models\Film;
use App\Services\CatalogFilters;
use App\Services\CatalogService;
use App\Services\RecommendationService;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(
        private CatalogService $catalog,
        private ReviewService $reviews,
        private RecommendationService $recommendations,
    )
    {
    }

    public function index(Request $request): View
    {
        $filters = CatalogFilters::fromRequest($request);
        $films = $this->catalog->films($filters);

        // Hero & rekomendasi hanya di halaman pertama "Sedang Tayang" tanpa pencarian/filter.
        $isLanding = $filters->tab === FilmStatus::NowPlaying
            && ! $filters->search
            && ! $filters->hasScheduleFilters()
            && $films->onFirstPage();

        $bestSellers = $isLanding ? $this->recommendations->bestSellers() : collect();
        $topRated = $isLanding ? $this->recommendations->topRated() : collect();

        return view('catalog.index', [
            'filters' => $filters,
            'films' => $films,
            // Slider hero: film terlaris dulu, dilengkapi film di daftar (maks. 5).
            // Slide pertama = terlaris #1; bila belum ada penjualan, film pertama di daftar.
            'heroFilms' => $isLanding
                ? $bestSellers->concat($films->getCollection())->unique('id')->take(5)->values()
                : collect(),
            'bestSellers' => $bestSellers,
            'topRated' => $topRated,
            'cinemas' => Cinema::orderBy('city')->orderBy('name')->get(),
            'types' => StudioType::cases(),
            'dates' => CatalogFilters::selectableDates(),
        ]);
    }

    public function show(Request $request, Film $film): View
    {
        $filters = CatalogFilters::fromRequest($request);

        $dates = collect();
        $selectedDate = null;
        $schedule = collect();

        if ($film->status === FilmStatus::NowPlaying) {
            $dates = $this->catalog->availableDates($film, $filters);

            // Tanggal terpilih harus punya jadwal; jika tidak, pakai tanggal terdekat.
            $selectedDate = $dates->first(fn ($d) => $filters->date && $d->isSameDay($filters->date))
                ?? $dates->first();

            if ($selectedDate) {
                $schedule = $this->catalog->scheduleForDate($film, $selectedDate, $filters);
            }
        }

        $user = $request->user();

        return view('catalog.show', [
            'film' => $film,
            'reviewSummary' => $this->reviews->summary($film),
            'reviews' => $this->reviews->latest($film),
            'myReview' => $user ? $this->reviews->findOwn($user, $film) : null,
            'canReview' => $user ? $this->reviews->hasWatched($user, $film) : false,
            'filters' => $filters,
            'dates' => $dates,
            'selectedDate' => $selectedDate,
            'schedule' => $schedule,
            'cinemas' => Cinema::orderBy('city')->orderBy('name')->get(),
            'types' => StudioType::cases(),
        ]);
    }
}
