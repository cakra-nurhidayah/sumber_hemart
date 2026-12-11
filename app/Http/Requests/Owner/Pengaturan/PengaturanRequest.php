<?php

namespace App\Http\Requests\Owner\Pengaturan;

use Illuminate\Foundation\Http\FormRequest;

/** Dasar form pengaturan: hanya owner; field rupiah berformat "5.000" dibersihkan dulu. */
abstract class PengaturanRequest extends FormRequest
{
    /** @var array<int, string> */
    protected array $kolomRupiah = [];

    public function authorize(): bool
    {
        return $this->user()?->peran === 'owner';
    }

    protected function prepareForValidation(): void
    {
        $bersih = [];
        foreach ($this->kolomRupiah as $k) {
            if (is_string($this->input($k))) {
                $bersih[$k] = preg_replace('/\D/', '', $this->input($k));
            }
        }
        foreach ($this->all() as $k => $v) {
            if (is_string($v) && ! in_array($k, $this->kolomRupiah, true)) {
                $bersih[$k] = trim($v);
            }
        }
        $this->merge($bersih);
    }
}
