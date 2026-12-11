<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

/** Barang Masuk (D3). Jumlah & harga beli per satuan terkecil (pcs). */
class BarangMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'owner';
    }

    protected function prepareForValidation(): void
    {
        $detail = $this->input('detail');
        if (is_array($detail)) {
            foreach ($detail as $i => $d) {
                if (is_array($d) && isset($d['harga_beli']) && is_string($d['harga_beli'])) {
                    $detail[$i]['harga_beli'] = preg_replace('/\D/', '', $d['harga_beli']);
                }
            }
            $this->merge(['detail' => $detail]);
        }
    }

    public function rules(): array
    {
        return [
            'token_form' => ['required', 'uuid'],
            'pemasok_id' => ['required', 'integer', 'exists:pemasok,id'],
            'tanggal' => ['required', 'date', 'before_or_equal:today', 'after:-1 year'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'detail' => ['required', 'array', 'min:1', 'max:200'],
            'detail.*.varian_id' => ['required', 'integer', 'distinct', 'exists:varian,id'],
            'detail.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'detail.*.harga_beli' => ['required', 'integer', 'min:0', 'max:100000000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'pemasok_id' => 'supplier',
            'detail' => 'daftar barang',
            'detail.*.varian_id' => 'barang',
            'detail.*.jumlah' => 'jumlah',
            'detail.*.harga_beli' => 'harga beli',
        ];
    }

    public function messages(): array
    {
        return [
            'detail.required' => 'Tambahkan minimal satu barang.',
            'detail.*.varian_id.distinct' => 'Ada barang yang tercatat dua kali.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'tanggal.after' => 'Tanggal terlalu jauh ke belakang (maksimal 1 tahun).',
            'token_form.required' => 'Form kedaluwarsa. Muat ulang halaman.',
        ];
    }
}
