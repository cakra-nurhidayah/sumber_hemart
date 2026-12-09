<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\ImporProdukService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wizard impor CSV: unggah → pratinjau → hasil.
 * Hasil parsing disimpan di storage/app/private/impor/{token}.json (bisa ribuan baris);
 * session hanya menyimpan token supaya cookie/session tidak membengkak.
 */
class ImporProdukController extends Controller
{
    public function __construct(private ImporProdukService $impor) {}

    public function form(Request $request): View|RedirectResponse
    {
        $langkah = $request->query('langkah', 'unggah');
        $data = ['langkah' => 'unggah', 'kolomCsv' => $this->kolomCsv()];

        if ($langkah === 'pratinjau') {
            $hasilPeriksa = $this->bacaHasilPeriksa($request);
            if (! $hasilPeriksa) {
                return redirect()->route('owner.produk.impor');
            }
            $baris = collect($hasilPeriksa['baris'])->map(fn ($b) => [
                'baris' => $b['baris'],
                'nama_produk' => $b['nama_produk'] ?? '(tanpa nama)',
                'ukuran' => $b['ukuran'],
                'sku' => $b['sku'] ?? 'otomatis',
                'satuan' => is_string($b['satuan']) ? $b['satuan'] : '-',
                'harga' => is_int($b['harga']) ? $b['harga'] : 0,
                'barcode' => $b['barcode'],
                'valid' => $b['alasan'] === null,
                'alasan' => $b['alasan'],
            ]);
            $data = array_merge($data, [
                'langkah' => 'pratinjau',
                'ringkasan' => $hasilPeriksa['ringkasan'],
                'pratinjau' => $baris->take(10)->all(),
                'bermasalah' => $baris->where('valid', false)->take(100)->values()->all(),
            ]);
        } elseif ($langkah === 'hasil' && $request->session()->has('impor_hasil')) {
            $data = array_merge($data, ['langkah' => 'hasil', 'hasil' => $request->session()->get('impor_hasil')]);
            $data['ringkasan'] = ['nama_file' => $data['hasil']['nama_file'], 'total' => 0, 'valid' => 0, 'bermasalah' => 0];
        }

        return view('owner.produk-impor', $data + ['ringkasan' => [], 'pratinjau' => [], 'bermasalah' => [], 'hasil' => []]);
    }

    public function periksa(Request $request): RedirectResponse
    {
        $request->validate(
            ['file_csv' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv', 'max:5120']],
            [
                'file_csv.required' => 'Pilih file CSV dulu.',
                'file_csv.mimes' => 'File harus CSV.',
                'file_csv.extensions' => 'File harus berakhiran .csv.',
                'file_csv.max' => 'File maksimal 5 MB.',
            ],
        );

        $file = $request->file('file_csv');
        try {
            $hasil = $this->impor->periksa($file->getRealPath(), $file->getClientOriginalName());
        } catch (RuntimeException $e) {
            return back()->withErrors(['file_csv' => $e->getMessage()]);
        }

        $this->hapusHasilPeriksa($request);
        $token = Str::random(40);
        Storage::disk('local')->put("impor/{$token}.json", json_encode($hasil));
        $request->session()->put('impor_token', $token);
        $request->session()->forget('impor_hasil');

        return redirect()->route('owner.produk.impor', ['langkah' => 'pratinjau']);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $hasilPeriksa = $this->bacaHasilPeriksa($request);
        if (! $hasilPeriksa) {
            return redirect()->route('owner.produk.impor')->withErrors(['file_csv' => 'Sesi impor sudah habis. Unggah ulang file CSV.']);
        }
        if ($hasilPeriksa['ringkasan']['valid'] === 0) {
            return back()->withErrors(['file_csv' => 'Tidak ada baris valid untuk diimpor.']);
        }

        $hasil = $this->impor->impor($hasilPeriksa['baris'], $hasilPeriksa['ringkasan']['nama_file']);

        $this->hapusHasilPeriksa($request); // token sekali pakai: klik ganda tidak mengimpor dua kali
        $request->session()->put('impor_hasil', $hasil);

        return redirect()->route('owner.produk.impor', ['langkah' => 'hasil']);
    }

    public function template(): Response
    {
        return response($this->impor->template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-impor-produk.csv"',
        ]);
    }

    private function bacaHasilPeriksa(Request $request): ?array
    {
        $token = $request->session()->get('impor_token');
        if (! is_string($token) || ! ctype_alnum($token) || ! Storage::disk('local')->exists("impor/{$token}.json")) {
            return null;
        }

        return json_decode(Storage::disk('local')->get("impor/{$token}.json"), true);
    }

    private function hapusHasilPeriksa(Request $request): void
    {
        $token = $request->session()->pull('impor_token');
        if (is_string($token) && ctype_alnum($token)) {
            Storage::disk('local')->delete("impor/{$token}.json");
        }
    }

    private function kolomCsv(): array
    {
        $contoh = ['nama_produk' => 'Minyak Goreng Tropical', 'merek' => 'Tropical', 'kategori' => 'Bahan Masak', 'ukuran' => '1000 ml',
            'sku' => 'kosong = otomatis', 'satuan' => 'eceran', 'isi' => '1', 'harga' => '18500', 'harga_beli' => '16900',
            'barcode' => '8992753101201', 'berat_gram' => '1020', 'stok_minimum' => '8'];

        return array_map(fn ($k) => ['nama' => $k, 'wajib' => in_array($k, ImporProdukService::KOLOM_WAJIB, true), 'contoh' => $contoh[$k]], ImporProdukService::KOLOM);
    }
}
