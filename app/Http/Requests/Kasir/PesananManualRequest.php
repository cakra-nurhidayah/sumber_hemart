<?php

namespace App\Http\Requests\Kasir;

use App\Support\NoHp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pesanan dari WA/telepon yang dicatat kasir (F8). Harga, subtotal, jarak, dan total tidak diterima dari klien;
 * ongkir boleh diisi kasir (G4) dan aturannya dicek di PenjualanService::buatManual().
 */
class PesananManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->peran, ['kasir', 'owner'], true);
    }

    protected function prepareForValidation(): void
    {
        $rapi = fn (string $k) => is_string($this->input($k)) ? trim(preg_replace('/\s+/', ' ', $this->input($k))) : null;
        $ongkir = $this->input('ongkir');
        $this->merge([
            'nama_penerima' => $rapi('nama_penerima'),
            'no_hp_penerima' => NoHp::normalisasi(is_string($this->input('no_hp_penerima')) ? $this->input('no_hp_penerima') : null),
            'alamat_antar' => $rapi('alamat_antar') ?: null,
            'alasan_ongkir' => $rapi('alasan_ongkir') ?: null,
            'ongkir' => is_string($ongkir) && $ongkir !== '' ? preg_replace('/\D/', '', $ongkir) : $ongkir, // "10.000" → 10000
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
            'nama_penerima' => ['required', 'string', 'max:100'],
            'no_hp_penerima' => ['required', 'regex:/^08[0-9]{8,13}$/'],
            'pengambilan' => ['required', 'in:antar,ambil'],
            'alamat_antar' => ['nullable', 'required_if:pengambilan,antar', 'string', 'min:10', 'max:255'],
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'ongkir' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'alasan_ongkir' => ['nullable', 'string', 'max:255'],
            'metode' => ['required', 'in:cod,qris'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'token_form.*' => 'Form kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            'item.required' => 'Belum ada barang di pesanan.',
            'item.*.jumlah.*' => 'Jumlah barang harus 1 sampai 9.999.',
            'pelanggan_id.exists' => 'Member tidak ditemukan.',
            'nama_penerima.required' => 'Isi nama pelanggan.',
            'no_hp_penerima.required' => 'Isi nomor HP pelanggan.',
            'no_hp_penerima.regex' => 'Nomor HP tidak valid (mulai 08 atau +62, 10–15 angka).',
            'alamat_antar.required_if' => 'Isi alamat pengantaran.',
            'alamat_antar.min' => 'Alamat minimal 10 karakter (jalan, nomor, RT/RW).',
        ];
    }

    /** Data untuk PenjualanService::buatManual(). */
    public function dataPesanan(): array
    {
        $d = $this->validated();

        return [
            'item' => array_values(array_map(fn ($i) => [
                'varian_id' => (int) $i['varian_id'], 'satuan_id' => (int) $i['satuan_id'], 'jumlah' => (int) $i['jumlah'],
            ], $d['item'])),
            'pelanggan_id' => isset($d['pelanggan_id']) ? (int) $d['pelanggan_id'] : null,
            'nama_penerima' => $d['nama_penerima'],
            'no_hp_penerima' => $d['no_hp_penerima'],
            'pengambilan' => $d['pengambilan'],
            'alamat_antar' => $d['alamat_antar'] ?? null,
            'lat' => isset($d['lat']) ? (float) $d['lat'] : null,
            'lng' => isset($d['lng']) ? (float) $d['lng'] : null,
            'ongkir' => isset($d['ongkir']) ? (int) $d['ongkir'] : null,
            'alasan_ongkir' => $d['alasan_ongkir'] ?? null,
            'metode' => $d['metode'],
            'catatan' => $d['catatan'] ?? null,
        ];
    }
}
