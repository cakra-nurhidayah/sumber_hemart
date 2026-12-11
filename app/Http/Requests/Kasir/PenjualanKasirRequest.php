<?php

namespace App\Http\Requests\Kasir;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Simpan transaksi kasir. Klien hanya mengirim varian, satuan, jumlah, member, jumlah POIN, metode, dan uang diterima.
 * Harga, subtotal, potongan rupiah, dan total TIDAK diterima dari klien: dihitung ulang di PenjualanService.
 */
class PenjualanKasirRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->peran, ['kasir', 'owner'], true);
    }

    protected function prepareForValidation(): void
    {
        $uang = $this->input('uang_diterima');
        $this->merge([
            // "100.000" → 100000
            'uang_diterima' => is_string($uang) && $uang !== '' ? preg_replace('/\D/', '', $uang) : $uang,
            'potongan_poin' => $this->filled('potongan_poin') ? $this->input('potongan_poin') : 0,
        ]);
    }

    public function rules(): array
    {
        return [
            'token_form' => ['required', 'uuid'],
            'item' => ['required', 'array', 'min:1', 'max:100'],
            'item.*.varian_id' => ['required', 'integer'],
            'item.*.satuan_id' => ['required', 'integer'],
            'item.*.jumlah' => ['required', 'integer', 'min:1', 'max:9999'],
            'pelanggan_id' => ['nullable', 'integer', Rule::exists('pengguna', 'id')->where('peran', 'pelanggan')->where('aktif', true)],
            'potongan_poin' => ['integer', 'min:0', 'max:1000000'],
            'metode' => ['required', 'in:tunai,qris,transfer'],
            'uang_diterima' => ['required_if:metode,tunai', 'nullable', 'integer', 'min:0', 'max:1000000000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'item' => 'keranjang',
            'item.*.jumlah' => 'jumlah barang',
            'pelanggan_id' => 'member',
            'potongan_poin' => 'poin',
            'uang_diterima' => 'uang diterima',
        ];
    }

    public function messages(): array
    {
        return [
            'item.required' => 'Keranjang masih kosong.',
            'token_form.*' => 'Form kasir kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'uang_diterima.required_if' => 'Isi uang yang diterima untuk pembayaran tunai.',
        ];
    }

    /** Data untuk PenjualanService::buatDariKasir(). */
    public function dataTransaksi(): array
    {
        $d = $this->validated();

        return [
            'item' => array_values(array_map(fn ($i) => [
                'varian_id' => (int) $i['varian_id'],
                'satuan_id' => (int) $i['satuan_id'],
                'jumlah' => (int) $i['jumlah'],
            ], $d['item'])),
            'pelanggan_id' => isset($d['pelanggan_id']) ? (int) $d['pelanggan_id'] : null,
            'potongan_poin' => (int) ($d['potongan_poin'] ?? 0),
            'metode' => $d['metode'],
            'uang_diterima' => isset($d['uang_diterima']) ? (int) $d['uang_diterima'] : null,
        ];
    }
}
