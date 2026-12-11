<?php

namespace App\Http\Requests\Owner;

use App\Support\NoHp;
use Illuminate\Foundation\Http\FormRequest;

/** Supplier (D5). Nama sengaja tidak unik (satu perusahaan bisa punya beberapa sales). */
class PemasokRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'owner';
    }

    protected function prepareForValidation(): void
    {
        $bersih = [];
        foreach (['nama', 'kontak', 'no_hp', 'alamat', 'produk_dipasok'] as $k) {
            $v = $this->input($k);
            $bersih[$k] = is_string($v) && trim($v) !== '' ? trim(preg_replace('/\s+/', ' ', $v)) : null;
        }
        $this->merge($bersih);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'kontak' => ['required', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{6,20}$/'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'produk_dipasok' => ['nullable', 'string', 'max:500'],
            'cara_bayar' => ['nullable', 'in:tunai,tempo'],
        ];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama supplier', 'kontak' => 'contact person', 'no_hp' => 'nomor HP', 'produk_dipasok' => 'produk yang dipasok', 'cara_bayar' => 'cara bayar'];
    }

    public function messages(): array
    {
        return ['no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, +, -, atau tanda kurung.'];
    }

    /** Data siap simpan: nomor HP seluler dinormalisasi ke 08…; telepon kantor dibiarkan. */
    public function dataPemasok(): array
    {
        $data = $this->validated();
        if ($data['no_hp'] && preg_match('/^\(?\+?62|^08/', $data['no_hp'])) {
            $data['no_hp'] = NoHp::normalisasi($data['no_hp']);
        }

        return $data;
    }
}
