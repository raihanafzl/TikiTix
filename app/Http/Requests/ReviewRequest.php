<?php

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;

class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:'.Review::MAX_COMMENT],
        ];
    }

    /** Bila validasi gagal, kembali ke bagian ulasan di halaman film. */
    protected function getRedirectUrl(): string
    {
        return route('films.show', $this->route('film')).'#ulasan';
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Pilih jumlah bintang terlebih dahulu.',
            'rating.integer' => 'Rating harus antara 1 sampai 5 bintang.',
            'rating.between' => 'Rating harus antara 1 sampai 5 bintang.',
            'comment.max' => 'Ulasan maksimal :max karakter.',
        ];
    }
}
