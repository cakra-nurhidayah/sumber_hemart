<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\HargaMassalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/** Ubah Harga Massal: unggah → pratinjau → hasil. Hasil periksa disimpan di storage privat, session hanya memegang token. */
class HargaMassalController extends Controller
{
    private const TOKEN = 'harga_token';

    public function __construct(private HargaMassalService $harga) {}

    public function form(Request $request): View|RedirectResponse
    {
        $data = ['langkah' => 'unggah', 'ringkasan' => [], 'berubah' => [], 'bermasalah' => [], 'hasil' => []];

        if ($request->query('langkah') === 'pratinjau') {
            $periksa = $this->bacaHasilPeriksa($request);
            if (! $periksa) {
                return redirect()->route('owner.produk.harga');
            }
            $baris = collect($periksa['baris']);
            $data = array_merge($data, [
                'langkah' => 'pratinjau',
                'ringkasan' => $periksa['ringkasan'],
                // Yang berperingatan di atas supaya tidak terlewat di daftar panjang
                'berubah' => $baris->where('status', 'berubah')->sortBy(fn ($b) => [$b['peringatan'] === null, $b['baris']])->take(200)->values()->all(),
                'bermasalah' => $baris->where('status', 'bermasalah')->take(100)->values()->all(),
            ]);
        } elseif ($request->query('langkah') === 'hasil' && $request->session()->has('harga_hasil')) {
            $data = array_merge($data, ['langkah' => 'hasil', 'hasil' => $request->session()->get('harga_hasil')]);
        }

        return view('owner.produk-harga', $data);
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
            $hasil = $this->harga->periksa($file->getRealPath(), $file->getClientOriginalName());
        } catch (RuntimeException $e) {
            return back()->withErrors(['file_csv' => $e->getMessage()]);
        }

        $this->hapusHasilPeriksa($request);
        $token = Str::random(40);
        Storage::disk('local')->put("harga/{$token}.json", json_encode($hasil));
        $request->session()->put(self::TOKEN, $token);
        $request->session()->forget('harga_hasil');

        return redirect()->route('owner.produk.harga', ['langkah' => 'pratinjau']);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $periksa = $this->bacaHasilPeriksa($request);
        if (! $periksa) {
            return redirect()->route('owner.produk.harga')->withErrors(['file_csv' => 'Sesi ubah harga sudah habis. Unggah ulang file CSV.']);
        }
        if ($periksa['ringkasan']['berubah'] === 0) {
            return back()->withErrors(['file_csv' => 'Tidak ada harga yang berubah.']);
        }

        $hasil = $this->harga->simpan($periksa['baris'], $periksa['ringkasan']['nama_file']);
        $this->hapusHasilPeriksa($request); // sekali pakai: klik ganda tidak menyimpan dua kali
        $request->session()->put('harga_hasil', $hasil + ['bermasalah' => $periksa['ringkasan']['bermasalah'], 'tetap' => $periksa['ringkasan']['tetap']]);

        return redirect()->route('owner.produk.harga', ['langkah' => 'hasil']);
    }

    public function unduh(): Response
    {
        return response($this->harga->unduh(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="daftar-harga-'.today()->format('Y-m-d').'.csv"',
        ]);
    }

    private function bacaHasilPeriksa(Request $request): ?array
    {
        $token = $request->session()->get(self::TOKEN);
        if (! is_string($token) || ! ctype_alnum($token) || ! Storage::disk('local')->exists("harga/{$token}.json")) {
            return null;
        }

        return json_decode(Storage::disk('local')->get("harga/{$token}.json"), true);
    }

    private function hapusHasilPeriksa(Request $request): void
    {
        $token = $request->session()->pull(self::TOKEN);
        if (is_string($token) && ctype_alnum($token)) {
            Storage::disk('local')->delete("harga/{$token}.json");
        }
    }
}
