<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

/** Stok Keluar: retur ke supplier (D7), rusak/hilang (D8). Jumlah dalam satuan terkecil. */
class StokKeluarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'owner';
    }

    protected function prepareForValidation(): void
    {
        // pemasok hanya untuk retur; jenis lain dipaksa null walau dikirim
        if ($this->input('jenis') !== 'retur') {
            $this->merge(['pemasok_id' => null]);
        }
        if (is_string($this->input('alasan'))) {
            $this->merge(['alasan' => trim($this->input('alasan'))]);
        }
    }

    public function rules(): array
    {
        return [
            'token_form' => ['required', 'uuid'],
            'jenis' => ['required', 'in:rusak,hilang,retur'],
            'pemasok_id' => ['nullable', 'required_if:jenis,retur', 'integer', 'exists:pemasok,id'],
            'tanggal' => ['required', 'date', 'before_or_equal:today', 'after:-1 year'],
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
            'detail' => ['required', 'array', 'min:1', 'max:200'],
            'detail.*.varian_id' => ['required', 'integer', 'distinct', 'exists:varian,id'],
            'detail.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    public function attributes(): array
    {
        return ['pemasok_id' => 'supplier', 'detail' => 'daftar barang', 'detail.*.jumlah' => 'jumlah'];
    }

    public function messages(): array
    {
        return [
            'pemasok_id.required_if' => 'Pilih supplier tujuan retur.',
            'detail.required' => 'Tambahkan minimal satu barang.',
            'detail.*.varian_id.distinct' => 'Ada barang yang tercatat dua kali.',
            'alasan.min' => 'Alasan minimal 5 huruf.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'token_form.required' => 'Form kedaluwarsa. Muat ulang halaman.',
        ];
    }
}
