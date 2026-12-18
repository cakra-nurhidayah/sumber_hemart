<?php

namespace App\Http\Requests\Kasir;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class TolakPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->peran, [User::PERAN_KASIR, User::PERAN_OWNER], true);
    }

    public function rules(): array
    {
        return [
            'bukti_id' => ['nullable', 'integer'],
            'alasan_tolak' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'alasan_tolak.required' => 'Tulis alasan penolakan supaya pelanggan tahu yang harus diperbaiki.',
            'alasan_tolak.min' => 'Alasan penolakan minimal 5 karakter.',
        ];
    }
}
