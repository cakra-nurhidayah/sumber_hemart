<?php

namespace App\Http\Controllers\Owner;

use App\Exceptions\StokTidakCukupException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StokKeluarRequest;
use App\Models\Pemasok;
use App\Models\StokKeluar;
use App\Models\Varian;
use App\Services\StokService;
use App\Support\TokenForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StokKeluarController extends Controller
{
    public function __construct(private StokService $stok) {}

    public function index(Request $request): View
    {
        $jenis = in_array($request->query('jenis'), ['rusak', 'hilang', 'retur'], true) ? $request->query('jenis') : null;

        $paginasi = StokKeluar::with(['pemasok:id,nama', 'pembuat:id,nama', 'detail.varian.produk:id,nama'])
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
            ->latest('tanggal')->latest('id')
            ->paginate(10)->withQueryString();

        return view('owner.stok-keluar', [
            'pemasok' => Pemasok::where('aktif', true)->orderBy('nama')->orderBy('kontak')->get(['id', 'nama', 'kontak'])->toArray(),
            'varianCari' => [],
            'barisAwal' => $this->barisDariOld(),
            'tokenForm' => TokenForm::buat(),
            'hariIni' => today()->toDateString(),
            'paginasiRiwayat' => $paginasi,
            'riwayatStokKeluar' => $paginasi->getCollection()->map(fn (StokKeluar $sk) => [
                'id' => $sk->id,
                'tanggal' => $sk->tanggal->toDateString(),
                'jenis' => $sk->jenis,
                'pemasok_nama' => $sk->pemasok?->nama,
                'dibuat_oleh_nama' => $sk->pembuat?->nama ?? '-',
                'alasan' => $sk->alasan,
                'detail' => $sk->detail->map(fn ($d) => [
                    'nama' => $d->varian->produk->nama,
                    'ukuran' => $d->varian->ukuran ?? '',
                    'jumlah' => $d->jumlah,
                    'harga_beli' => $d->harga_beli,
                ])->all(),
            ])->all(),
        ]);
    }

    public function store(StokKeluarRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if (! TokenForm::pakai($data['token_form'])) {
            return redirect()->route('owner.stok-keluar')->withErrors(['token_form' => 'Stok keluar ini sudah tersimpan (form terkirim dua kali).']);
        }

        try {
            DB::transaction(function () use ($data, $request) {
                $sk = StokKeluar::create([
                    'jenis' => $data['jenis'],
                    'pemasok_id' => $data['pemasok_id'] ?? null,
                    'dibuat_oleh' => $request->user()->id,
                    'tanggal' => $data['tanggal'],
                    'alasan' => $data['alasan'],
                ]);

                // Kurangi stok dulu (mengunci varian & menolak kalau kurang), baru snapshot harga beli dari baris terkunci.
                $varian = $this->stok->ubah(
                    array_map(fn ($j) => -$j, array_column($data['detail'], 'jumlah', 'varian_id')),
                    $data['jenis'],
                    $request->user()->id,
                    'stok_keluar',
                    $sk->id,
                    $data['alasan'],
                );

                $sk->detail()->createMany(array_map(fn ($d) => [
                    'varian_id' => $d['varian_id'],
                    'jumlah' => $d['jumlah'],
                    'harga_beli' => $varian[$d['varian_id']]->harga_beli,
                ], $data['detail']));
            });
        } catch (StokTidakCukupException $e) {
            TokenForm::lepas($data['token_form']);

            return back()->withInput()->withErrors(['detail' => $e->getMessage().' Stok bisa berubah karena kasir sedang berjualan; periksa lagi jumlahnya.']);
        } catch (\Throwable $e) {
            TokenForm::lepas($data['token_form']);
            throw $e;
        }

        $totalPcs = array_sum(array_column($data['detail'], 'jumlah'));

        return redirect()->route('owner.stok-keluar')
            ->with('sukses', 'Stok keluar tersimpan: '.number_format($totalPcs, 0, ',', '.').' pcs dari '.count($data['detail']).' produk.');
    }

    private function barisDariOld(): array
    {
        $old = old('detail');
        if (! is_array($old)) {
            return [];
        }
        $varian = Varian::with('produk:id,nama', 'barcode')->whereIn('id', array_filter(array_map(fn ($d) => (int) ($d['varian_id'] ?? 0), $old)))->get()->keyBy('id');

        return collect($old)->map(function ($d) use ($varian) {
            $v = $varian->get((int) ($d['varian_id'] ?? 0));

            return $v ? [
                'id' => $v->id, 'nama' => $v->produk->nama, 'ukuran' => $v->ukuran ?? '', 'sku' => $v->sku,
                'barcode' => $v->barcode->pluck('kode')->all(), 'stok' => $v->stok, 'harga_beli' => $v->harga_beli,
                'jumlah' => (int) ($d['jumlah'] ?? 1),
            ] : null;
        })->filter()->values()->all();
    }
}
