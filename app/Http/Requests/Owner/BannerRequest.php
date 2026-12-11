<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

/** Banner promosi (N1). Tautan hanya path internal supaya banner tidak bisa jadi tautan phishing/XSS. */
class BannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'owner';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'judul' => is_string($this->input('judul')) ? trim($this->input('judul')) : $this->input('judul'),
            'tautan' => is_string($this->input('tautan')) && trim($this->input('tautan')) !== '' ? trim($this->input('tautan')) : null,
        ]);
    }

    public function rules(): array
    {
        $tambah = $this->route('banner') === null;

        return [
            'judul' => ['required', 'string', 'max:100'],
            // SVG ditolak (bisa berisi script); hanya PNG/JPG/WEBP
            'gambar' => [$tambah ? 'required' : 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'tautan' => ['nullable', 'string', 'max:255', 'regex:/^\/(?!\/)[^\s\\\\]*$/'],
            'urutan' => ['required', 'integer', 'between:1,99'],
            'aktif' => ['required', 'boolean'],
            'mulai_tayang' => ['required', 'date_format:Y-m-d'],
            'selesai_tayang' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:mulai_tayang'],
        ];
    }

    public function attributes(): array
    {
        return ['mulai_tayang' => 'tanggal mulai tayang', 'selesai_tayang' => 'tanggal selesai tayang'];
    }

    public function messages(): array
    {
        return [
            'gambar.required' => 'Pilih gambar banner.',
            'gambar.mimes' => 'Gambar harus PNG, JPG, atau WEBP.',
            'gambar.max' => 'Gambar maksimal 2 MB.',
            'tautan.regex' => 'Tautan harus halaman di toko ini, diawali "/" (mis. /produk).',
            'selesai_tayang.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
