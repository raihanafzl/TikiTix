<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filmId = $request->integer('film') ?: null;
        $rating = $request->integer('rating') ?: null;

        $reviews = Review::query()
            ->with(['user:id,name,email', 'film:id,title'])
            ->when($filmId, fn ($q, $id) => $q->where('film_id', $id))
            ->when($rating && $rating >= 1 && $rating <= 5, fn ($q) => $q->where('rating', $rating))
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'films' => Film::orderBy('title')->get(['id', 'title']),
            'filmId' => $filmId,
            'rating' => $rating,
        ]);
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Ulasan berhasil dihapus.');
    }
}
