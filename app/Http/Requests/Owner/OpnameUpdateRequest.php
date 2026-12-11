<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Simpan hasil hitung opname (aksi=draf) atau setujui penyesuaian (aksi=setujui).
 * JS mengirim hasil hitung sebagai satu field `detail_json` supaya opname seluruh toko (ratusan baris)
 * tidak terpotong batas PHP max_input_vars (default 1000). Tanpa JS, field detail[...] biasa tetap diterima.
 */
class OpnameUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'owner';
    }

    protected function prepareForValidation(): void
    {
        $detail = $this->input('detail');
        if (is_string($this->input('detail_json'))) {
            $detail = json_decode($this->input('detail_json'), true);
        }
        if (! is_array($detail)) {
            $this->merge(['detail' => []]);

            return;
        }

        foreach ($detail as $id => $d) {
            $fisik = is_array($d) ? ($d['stok_fisik'] ?? null) : null;
            $alasan = is_array($d) ? ($d['alasan'] ?? null) : null;
            $detail[$id] = [
                'stok_fisik' => $fisik === '' || $fisik === null ? null : preg_replace('/\D/', '', (string) $fisik),
                'alasan' => is_string($alasan) && trim($alasan) !== '' ? trim($alasan) : null,
            ];
        }
        $this->merge(['detail' => $detail]);
    }

    public function rules(): array
    {
        return [
            'aksi' => ['required', 'in:draf,setujui'],
            'detail' => ['present', 'array', 'max:20000'],
            'detail.*.stok_fisik' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'detail.*.alasan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'detail.*.stok_fisik.integer' => 'Stok fisik harus angka.',
            'detail.*.alasan.max' => 'Alasan maksimal 255 karakter.',
        ];
    }
}
