<?php

namespace App\Http\Requests\Kasir;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** J2b: minimal tukar dan saldo dicek ulang di PoinService::tarik setelah saldo dikunci. */
class TarikPoinRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'token_form' => ['required', 'uuid'],
            'pelanggan_id' => ['required', 'integer', Rule::exists('pengguna', 'id')->where('peran', User::PERAN_PELANGGAN)->where('aktif', true)],
            'poin' => ['required', 'integer', 'min:1', 'max:1000000'],
            'uang_diserahkan' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'pelanggan_id.required' => 'Pilih member dulu.',
            'pelanggan_id.exists' => 'Member tidak ditemukan atau nonaktif.',
            'poin.required' => 'Isi jumlah poin.',
            'uang_diserahkan.accepted' => 'Centang konfirmasi setelah uang diserahkan.',
        ];
    }
}
