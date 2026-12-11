<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Kelola Kategori (bagian B1). Slug dibuat dari nama dan harus unik:
 * Impor CSV mencocokkan kategori lewat slug, jadi "Mi & Pasta" dan "Mi Pasta" dianggap sama.
 */
class KategoriRequest extends FormRequest
{
    /** Pilihan ikon (nama Material Symbols => label). Teks bebas tidak diterima karena dicetak di halaman pelanggan. */
    public const OPSI_IKON = [
        'rice_bowl' => 'Beras', 'skillet' => 'Masak', 'soup_kitchen' => 'Bumbu', 'ramen_dining' => 'Mi',
        'coffee' => 'Kopi', 'emoji_food_beverage' => 'Teh', 'local_drink' => 'Minuman', 'cookie' => 'Camilan',
        'bakery_dining' => 'Roti', 'icecream' => 'Es krim', 'ac_unit' => 'Beku', 'egg' => 'Telur',
        'set_meal' => 'Ikan', 'nutrition' => 'Buah', 'eco' => 'Sayur', 'kitchen' => 'Dapur',
        'cleaning_services' => 'Kebersihan', 'sanitizer' => 'Sabun', 'medication' => 'Obat', 'child_care' => 'Bayi',
        'pets' => 'Hewan', 'smoking_rooms' => 'Rokok', 'celebration' => 'Musiman', 'construction' => 'Perkakas',
        'edit' => 'Alat tulis', 'shopping_basket' => 'Umum',
    ];

    public function authorize(): bool
    {
        return $this->user()?->peran === 'owner';
    }

    protected function prepareForValidation(): void
    {
        $nama = $this->input('nama');
        $nama = is_string($nama) ? trim(preg_replace('/\s+/', ' ', $nama)) : null;

        $this->merge([
            'nama' => $nama === '' ? null : $nama,
            'slug' => $nama ? Str::slug($nama) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            // Kosong kalau nama hanya berisi simbol; abaikan kategori sendiri saat edit.
            'slug' => ['bail', 'required', 'max:120', Rule::unique('kategori', 'slug')->ignore($this->route('kategori'))],
            'ikon' => ['nullable', 'string', Rule::in(array_keys(self::OPSI_IKON))],
        ];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama kategori', 'ikon' => 'ikon'];
    }

    public function messages(): array
    {
        return [
            'slug.required' => 'Nama kategori harus memuat huruf atau angka.',
            'slug.unique' => 'Sudah ada kategori dengan nama ini (atau sangat mirip). Pakai nama lain.',
            'ikon.in' => 'Pilih ikon dari daftar yang tersedia.',
        ];
    }

    /** Data siap simpan: nama, slug, ikon. */
    public function dataKategori(): array
    {
        return $this->safe()->only(['nama', 'slug', 'ikon']);
    }
}
