<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Tulis pertanyaan terlebih dahulu.',
            'message.string' => 'Pertanyaan harus berupa teks.',
            'message.max' => 'Pertanyaan maksimal :max karakter.',
        ];
    }
}
