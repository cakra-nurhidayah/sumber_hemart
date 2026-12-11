<?php

namespace App\Http\Requests\Kasir;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** K2: kasir hanya mengirim member, berat, dan hasil periksa. Nilai dan poin dihitung server (PoinService::setor). */
class SetoranMinyakRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('alasan_tolak')) {
            $this->merge(['alasan_tolak' => preg_replace('/\s+/', ' ', trim((string) $this->input('alasan_tolak')))]);
        }
    }

    public function rules(): array
    {
        return [
            'token_form' => ['required', 'uuid'],
            'pelanggan_id' => ['required', 'integer', Rule::exists('pengguna', 'id')->where('peran', User::PERAN_PELANGGAN)->where('aktif', true)],
            'berat_gram' => ['required', 'integer', 'between:100,50000'], // 0,1–50 kg [Asumsi]
            'status' => ['required', 'in:diterima,ditolak'],
            'sudah_disaring' => ['accepted_if:status,diterima'],
            'alasan_tolak' => ['required_if:status,ditolak', 'nullable', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'pelanggan_id.required' => 'Pilih member dulu.',
            'pelanggan_id.exists' => 'Member tidak ditemukan atau nonaktif.',
            'berat_gram.required' => 'Isi berat hasil timbang.',
            'berat_gram.between' => 'Berat harus 0,1–50 kg.',
            'sudah_disaring.accepted_if' => 'Minyak yang belum disaring harus ditolak.',
            'alasan_tolak.required_if' => 'Isi alasan ditolak.',
            'alasan_tolak.min' => 'Alasan ditolak minimal 5 huruf.',
        ];
    }
}
