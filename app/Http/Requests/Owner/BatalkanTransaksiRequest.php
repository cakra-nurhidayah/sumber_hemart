<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class BatalkanTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'owner';
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('alasan_batal'))) {
            $this->merge(['alasan_batal' => trim($this->input('alasan_batal'))]);
        }
    }

    public function rules(): array
    {
        return ['alasan_batal' => ['required', 'string', 'min:10', 'max:255']];
    }

    public function messages(): array
    {
        return ['alasan_batal.required' => 'Tulis alasan pembatalan.', 'alasan_batal.min' => 'Alasan minimal 10 karakter.'];
    }
}
