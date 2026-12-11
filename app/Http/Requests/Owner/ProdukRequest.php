<?php

namespace App\Http\Requests\Owner;

use App\Models\Barcode;
use App\Models\Produk;
use App\Models\Varian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Tambah dan Edit Produk (B1, B2, B3, C1). Satu request = satu produk + semua variannya.
 * Saat edit, route punya {produk}; id varian/satuan wajib milik produk itu (cegah ubah id di form).
 * `stok` dan `harga_beli` tidak diterima di sini: stok hanya lewat StokService.
 */
class ProdukRequest extends FormRequest
{
    public const OPSI_SATUAN = ['eceran', 'rencengan', 'dus'];

    public function authorize(): bool
    {
        return $this->user()?->peran === 'owner';
    }

    protected function prepareForValidation(): void
    {
        $varian = $this->input('varian');
        if (! is_array($varian)) {
            return;
        }

        foreach ($varian as $v => $dataVarian) {
            if (! is_array($dataVarian)) {
                continue;
            }
            foreach (['ukuran', 'sku'] as $kolom) {
                if (isset($dataVarian[$kolom]) && is_string($dataVarian[$kolom])) {
                    $varian[$v][$kolom] = trim($dataVarian[$kolom]) ?: null;
                }
            }
            foreach ($dataVarian['satuan'] ?? [] as $s => $satuan) {
                if (! is_array($satuan)) {
                    continue;
                }
                // Input rupiah berformat "10.500" → 10500
                if (isset($satuan['harga']) && is_string($satuan['harga'])) {
                    $varian[$v]['satuan'][$s]['harga'] = preg_replace('/\D/', '', $satuan['harga']);
                }
                if (isset($satuan['barcode']) && is_string($satuan['barcode'])) {
                    $varian[$v]['satuan'][$s]['barcode'] = preg_replace('/\s+/', '', $satuan['barcode']) ?: null;
                }
                // Eceran = satuan terkecil, isinya selalu 1
                if (($satuan['nama'] ?? null) === 'eceran') {
                    $varian[$v]['satuan'][$s]['isi'] = 1;
                }
            }
        }

        $this->merge(['varian' => $varian]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:200'],
            'merek' => ['nullable', 'string', 'max:100'],
            'kategori_id' => ['required', 'integer', 'exists:kategori,id'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'aktif' => ['sometimes', 'boolean'],
            'hapus_foto' => ['sometimes', 'boolean'],

            'varian' => ['required', 'array', 'min:1', 'max:30'],
            'varian.*.id' => ['nullable', 'integer'],
            'varian.*.aktif' => ['nullable', 'boolean'],
            'varian.*.ukuran' => ['nullable', 'string', 'max:50'],
            'varian.*.sku' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'distinct:ignore_case'],
            'varian.*.stok_minimum' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'varian.*.berat_gram' => ['nullable', 'integer', 'min:0', 'max:1000000'],

            'varian.*.satuan' => ['required', 'array', 'min:1', 'max:5'],
            'varian.*.satuan.*.id' => ['nullable', 'integer'],
            'varian.*.satuan.*.aktif' => ['nullable', 'boolean'],
            'varian.*.satuan.*.utama' => ['required', 'boolean'],
            'varian.*.satuan.*.nama' => ['required', 'in:'.implode(',', self::OPSI_SATUAN)],
            'varian.*.satuan.*.isi' => ['required', 'integer', 'min:1', 'max:10000'],
            'varian.*.satuan.*.harga' => ['required', 'integer', 'min:1', 'max:100000000'],
            'varian.*.satuan.*.barcode' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9-]+$/', 'distinct'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return; // cek ke database hanya kalau bentuk data sudah benar
            }

            $produk = $this->route('produk');
            $tersimpan = $produk instanceof Produk ? $produk->varian()->with('satuan.barcode')->get()->keyBy('id') : collect();
            $varianInput = $this->input('varian');

            $this->cekKepemilikanDanSatuan($validator, $varianInput, $tersimpan);
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->cekSkuUnik($validator, $varianInput);
            $this->cekBarcodeUnik($validator, $varianInput, $tersimpan);

            if ($produk && $this->boolean('aktif') && ! collect($varianInput)->contains(fn ($v) => (int) ($v['aktif'] ?? 1) === 1)) {
                $validator->errors()->add('varian', 'Produk aktif harus punya minimal satu varian aktif.');
            }
        }];
    }

    private function cekKepemilikanDanSatuan(Validator $validator, array $varianInput, $tersimpan): void
    {
        foreach ($varianInput as $v => $varian) {
            $nomor = $this->nomorVarian($v, $varian);
            $varianLama = null;

            if (! empty($varian['id'])) {
                $varianLama = $tersimpan->get((int) $varian['id']);
                if (! $varianLama) {
                    $validator->errors()->add("varian.$v.id", "Varian {$nomor} bukan milik produk ini.");

                    continue;
                }
            }

            $satuan = collect($varian['satuan']);
            if ($satuan->filter(fn ($s) => (int) $s['utama'] === 1)->count() !== 1) {
                $validator->errors()->add("varian.$v.satuan", "Varian {$nomor}: harus ada tepat satu satuan utama.");
            }

            $utama = $satuan->first(fn ($s) => (int) $s['utama'] === 1);
            if ($utama && (int) $utama['isi'] !== 1) {
                $validator->errors()->add("varian.$v.satuan", "Varian {$nomor}: satuan utama harus berisi 1 (satuan terkecil).");
            }
            if ($utama && (int) ($varian['aktif'] ?? 1) === 1 && (int) ($utama['aktif'] ?? 1) === 0) {
                $validator->errors()->add("varian.$v.satuan", "Varian {$nomor}: satuan utama tidak boleh nonaktif selama variannya aktif.");
            }

            $dobel = $satuan->pluck('nama')->duplicates();
            if ($dobel->isNotEmpty()) {
                $validator->errors()->add("varian.$v.satuan", "Varian {$nomor}: satuan \"{$dobel->first()}\" dobel.");
            }

            foreach ($varian['satuan'] as $s => $dataSatuan) {
                if (! empty($dataSatuan['id']) && ! $varianLama?->satuan->contains('id', (int) $dataSatuan['id'])) {
                    $validator->errors()->add("varian.$v.satuan.$s.id", "Varian {$nomor}: satuan bukan milik varian ini.");
                }
            }
        }
    }

    private function cekSkuUnik(Validator $validator, array $varianInput): void
    {
        $sku = collect($varianInput)->pluck('sku')->filter()->values();
        if ($sku->isEmpty()) {
            return;
        }

        $dipakai = Varian::whereIn('sku', $sku)->pluck('id', 'sku')->mapWithKeys(fn ($id, $k) => [strtolower($k) => $id]);
        foreach ($varianInput as $v => $varian) {
            $pemilik = $varian['sku'] ? $dipakai->get(strtolower($varian['sku'])) : null;
            if ($pemilik && $pemilik !== (int) ($varian['id'] ?? 0)) {
                $validator->errors()->add("varian.$v.sku", "SKU {$varian['sku']} sudah dipakai produk lain.");
            }
        }
    }

    private function cekBarcodeUnik(Validator $validator, array $varianInput, $tersimpan): void
    {
        $kode = collect($varianInput)->flatMap(fn ($v) => collect($v['satuan'])->pluck('barcode'))->filter()->values();
        if ($kode->isEmpty()) {
            return;
        }

        $dipakai = Barcode::whereIn('kode', $kode)->pluck('satuan_id', 'kode');
        foreach ($varianInput as $v => $varian) {
            foreach ($varian['satuan'] as $s => $satuan) {
                $pemilik = $satuan['barcode'] ? $dipakai->get($satuan['barcode']) : null;
                if ($pemilik && $pemilik !== (int) ($satuan['id'] ?? 0)) {
                    $validator->errors()->add("varian.$v.satuan.$s.barcode", "Barcode {$satuan['barcode']} sudah dipakai barang lain.");
                }
            }
        }
    }

    private function nomorVarian(int|string $v, array $varian): string
    {
        return filled($varian['ukuran'] ?? null) ? '"'.$varian['ukuran'].'"' : '#'.((int) $v + 1);
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama produk',
            'kategori_id' => 'kategori',
            'varian.*.ukuran' => 'ukuran',
            'varian.*.sku' => 'SKU',
            'varian.*.stok_minimum' => 'stok minimum',
            'varian.*.berat_gram' => 'berat',
            'varian.*.satuan' => 'satuan',
            'varian.*.satuan.*.nama' => 'nama satuan',
            'varian.*.satuan.*.isi' => 'isi satuan',
            'varian.*.satuan.*.harga' => 'harga',
            'varian.*.satuan.*.barcode' => 'barcode',
        ];
    }

    public function messages(): array
    {
        return [
            'varian.required' => 'Minimal satu varian.',
            'varian.*.satuan.required' => 'Setiap varian minimal punya satu satuan.',
            'varian.*.sku.distinct' => 'SKU :input dobel di form ini.',
            'varian.*.sku.regex' => 'SKU hanya boleh huruf, angka, titik, minus, dan garis bawah.',
            'varian.*.satuan.*.barcode.distinct' => 'Barcode :input dobel di form ini.',
            'varian.*.satuan.*.barcode.regex' => 'Barcode hanya boleh huruf, angka, dan minus.',
            'varian.*.satuan.*.harga.min' => 'Harga minimal Rp1.',
            'foto.max' => 'Foto maksimal 2 MB.',
            'foto.mimes' => 'Foto harus PNG atau JPG.',
        ];
    }
}
