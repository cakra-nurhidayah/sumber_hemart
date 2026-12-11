<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class TolakPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'owner';
    }

    public function rules(): array
    {
        return [
            'pembayaran_id' => ['required', 'integer', 'exists:pembayaran,id'],
            'alasan_tolak' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['alasan_tolak.required' => 'Tulis alasan penolakan supaya pelanggan tahu yang harus diperbaiki.'];
    }
}
