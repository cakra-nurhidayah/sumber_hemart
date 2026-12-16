<?php

namespace App\Http\Requests\Owner;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/** Koreksi poin pelanggan oleh owner. Saldo dicek ulang di PoinService setelah dikunci. */
class KoreksiPoinRequest extends FormRequest
{
    protected $errorBag = 'koreksiPoin';

    public function authorize(): bool
    {
        return $this->user()->peran === User::PERAN_OWNER && $this->route('pengguna')->peran === User::PERAN_PELANGGAN;
    }

    public function rules(): array
    {
        return [
            'token_form' => ['required', 'uuid'],
            'arah' => ['required', 'in:tambah,kurangi'],
            'poin' => ['required', 'integer', 'min:1', 'max:100000'],
            'alasan' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'arah.*' => 'Pilih tambah atau kurangi.',
            'poin.required' => 'Isi jumlah poin.',
            'poin.integer' => 'Jumlah poin harus angka bulat.',
            'poin.min' => 'Jumlah poin minimal 1.',
            'poin.max' => 'Jumlah poin terlalu besar.',
            'alasan.required' => 'Alasan wajib diisi.',
            'alasan.min' => 'Alasan minimal 5 karakter.',
            'alasan.max' => 'Alasan maksimal 200 karakter.',
        ];
    }
}
