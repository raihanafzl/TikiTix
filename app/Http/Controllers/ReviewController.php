<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\ReviewRequest;
use App\Models\Film;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviews)
    {
    }

    public function store(ReviewRequest $request, Film $film): RedirectResponse
    {
        $isUpdate = $this->reviews->findOwn($request->user(), $film) !== null;

        try {
            $this->reviews->save($request->user(), $film, $request->validated());
        } catch (BusinessRuleException $e) {
            return redirect()->to(route('films.show', $film).'#ulasan')->with('error', $e->getMessage());
        }

        return redirect()->to(route('films.show', $film).'#ulasan')
            ->with('success', $isUpdate ? 'Ulasan Anda berhasil diperbarui.' : 'Terima kasih! Ulasan Anda sudah tersimpan.');
    }

    public function destroy(Request $request, Film $film): RedirectResponse
    {
        $deleted = $this->reviews->deleteOwn($request->user(), $film);

        return redirect()->to(route('films.show', $film).'#ulasan')
            ->with($deleted ? 'success' : 'error', $deleted ? 'Ulasan Anda sudah dihapus.' : 'Ulasan tidak ditemukan.');
    }
}
