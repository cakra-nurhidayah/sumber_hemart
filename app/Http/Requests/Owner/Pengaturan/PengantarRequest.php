<?php

namespace App\Http\Requests\Owner\Pengaturan;

use Closure;

/** Daftar pengantar: satu nama per baris. Baris kosong dan nama dobel dibuang. */
class PengantarRequest extends PengaturanRequest
{
    protected function prepareForValidation(): void
    {
        $teks = $this->input('daftar_pengantar');
        if (! is_string($teks)) {
            return;
        }
        $nama = collect(preg_split('/\R/u', $teks))
            ->map(fn ($n) => trim(preg_replace('/\s+/u', ' ', $n)))
            ->filter()
            ->unique(fn ($n) => mb_strtolower($n));
        $this->merge(['daftar_pengantar' => $nama->implode("\n") ?: null]);
    }

    public function rules(): array
    {
        return ['daftar_pengantar' => ['present', 'nullable', 'string', function (string $kolom, mixed $nilai, Closure $gagal) {
            $nama = explode("\n", $nilai);
            if (count($nama) > 30) {
                $gagal('Maksimal 30 nama pengantar.');
            } elseif (max(array_map('mb_strlen', $nama)) > 100) {
                $gagal('Nama pengantar maksimal 100 karakter.');
            }
        }]];
    }
}
