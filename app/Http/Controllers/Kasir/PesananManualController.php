<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kasir\PesananManualRequest;
use App\Models\Penjualan;
use App\Services\PenjualanService;
use App\Support\TokenForm;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

/** Pesanan dari WA/telepon yang dicatat kasir (F8). Setelah tersimpan diproses di halaman Pesanan seperti pesanan online. */
class PesananManualController extends Controller
{
    public function __construct(private PenjualanService $service) {}

    public function create(): View
    {
        return view('kasir.pesanan-tambah', [
            'pengaturan' => Toko::pengaturan(),
            'metodeTersedia' => Toko::metodeOnline(),
            'tokenForm' => TokenForm::buat(),
        ]);
    }

    public function store(PesananManualRequest $request): RedirectResponse
    {
        $token = $request->validated('token_form');
        if (! TokenForm::pakai($token)) {
            return redirect()->route('kasir.pesanan')->withErrors(['token_form' => 'Pesanan ini sudah tersimpan sebelumnya. Cek daftar pesanan.']);
        }

        try {
            $p = $this->service->buatManual($request->dataPesanan(), $request->user()->id);
        } catch (Throwable $e) {
            TokenForm::lepas($token); // gagal → form yang sama boleh dikirim lagi setelah diperbaiki
            throw $e;
        }

        return redirect()->route('kasir.pesanan', ['tab' => $p->status === 'baru' ? 'baru' : 'menunggu', 'detail' => $p->id])
            ->with('status', "Pesanan {$p->no_faktur} dicatat.");
    }

    /** Bukti QRIS yang dikirim pelanggan lewat WA. Hanya pesanan manual; sesudahnya tetap dicek di tab Cek Pembayaran. */
    public function bukti(Request $request, Penjualan $penjualan): RedirectResponse
    {
        abort_unless($penjualan->kanal === 'manual', 404);
        $request->validate(
            ['bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
            ['bukti.required' => 'Pilih foto bukti bayar.', 'bukti.mimes' => 'Bukti harus gambar JPG, PNG, atau WEBP.', 'bukti.max' => 'Ukuran bukti maksimal 2 MB.']
        );

        // Sama dengan unggahan pelanggan: disk privat, nama file acak
        $path = $request->file('bukti')->store('bukti-bayar', 'local');
        try {
            $this->service->unggahBukti($penjualan, $path);
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()->route('kasir.pesanan', ['tab' => 'cek', 'detail' => $penjualan->id])
            ->with('status', 'Bukti tersimpan. Cek uangnya sudah masuk, lalu terima pembayarannya.');
    }
}
