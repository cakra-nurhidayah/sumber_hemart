<?php

namespace App\Http\Requests\Pelanggan;

use Illuminate\Foundation\Http\FormRequest;

/** Hanya PILIHAN pelanggan; ongkir, potongan, total dihitung server (PenjualanService::buatOnline). */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isPelanggan();
    }

    public function rules(): array
    {
        return [
            'token_form' => ['required', 'uuid'],
            'pengambilan' => ['required', 'in:antar,ambil'],
            'alamat_id' => ['nullable', 'required_if:pengambilan,antar', 'integer'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'metode' => ['required', 'in:cod,qris,transfer'],
            'poin_dipakai' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'pengambilan.required' => 'Pilih cara terima barang.',
            'alamat_id.required_if' => 'Pilih alamat pengantaran.',
            'metode.required' => 'Pilih metode pembayaran.',
            'token_form.*' => 'Form kedaluwarsa. Muat ulang halaman checkout.',
        ];
    }
}
