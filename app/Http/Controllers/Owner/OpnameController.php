<?php

namespace App\Http\Controllers\Owner;

use App\Exceptions\StokTidakCukupException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\OpnameUpdateRequest;
use App\Models\Kategori;
use App\Models\Opname;
use App\Models\OpnameDetail;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Stock Opname (D4). Maksimal satu sesi draf.
 * stok_sistem difoto saat sesi dimulai; saat disetujui yang diterapkan adalah SELISIH (fisik − sistem),
 * bukan stok = fisik, supaya penjualan selama opname tidak terhapus.
 */
class OpnameController extends Controller
{
    public function __construct(private StokService $stok) {}

    public function index(): View
    {
        $sesi = Opname::with(['kategori:id,nama', 'pembuat:id,nama'])->where('status', 'draf')->latest('id')->first();

        $detail = $sesi
            ? OpnameDetail::with(['varian.produk:id,nama,kategori_id', 'varian.barcode'])
                ->where('opname_id', $sesi->id)
                ->get()
                ->sortBy(fn ($d) => mb_strtolower($d->varian->produk->nama.' '.$d->varian->ukuran))
                ->values()
            : collect();

        $riwayat = Opname::with(['kategori:id,nama', 'pembuat:id,nama', 'penyetuju:id,nama',
            'detail' => fn ($q) => $q->whereNotNull('stok_fisik')->whereColumn('stok_fisik', '!=', 'stok_sistem'),
            'detail.varian.produk:id,nama'])
            ->withCount('detail')
            ->where('status', '!=', 'draf')
            ->latest('id')->limit(10)->get();

        return view('owner.opname', [
            'kategori' => Kategori::orderBy('nama')->get(['id', 'nama'])->toArray(),
            // false (bukan null) supaya fallback dummy di view tidak aktif
            'sesiAktif' => $sesi ? [
                'id' => $sesi->id,
                'kategori_id' => $sesi->kategori_id,
                'kategori_nama' => $sesi->kategori?->nama,
                'status' => $sesi->status,
                'dibuat_oleh_nama' => $sesi->pembuat?->nama ?? '-',
                'catatan' => $sesi->catatan,
                'created_at' => $sesi->created_at->toDateTimeString(),
            ] : false,
            'detailOpname' => $detail->map(fn (OpnameDetail $d) => [
                'id' => $d->id,
                'varian_id' => $d->varian_id,
                'nama' => $d->varian->produk->nama,
                'ukuran' => $d->varian->ukuran ?? '',
                'sku' => $d->varian->sku,
                'barcode' => $d->varian->barcode->pluck('kode')->all(),
                'kategori_id' => $d->varian->produk->kategori_id,
                'stok_sistem' => $d->stok_sistem,
                'stok_fisik' => $d->stok_fisik,
                'alasan' => $d->alasan,
            ])->all(),
            'riwayatOpname' => $riwayat->map(fn (Opname $o) => [
                'id' => $o->id,
                'kategori_nama' => $o->kategori?->nama,
                'status' => $o->status,
                'catatan' => $o->catatan,
                'dibuat_oleh_nama' => $o->pembuat?->nama ?? '-',
                'created_at' => $o->created_at->toDateTimeString(),
                'disetujui_oleh_nama' => $o->penyetuju?->nama,
                'disetujui_pada' => $o->disetujui_pada?->toDateTimeString(),
                'jumlah_item' => $o->detail_count,
                'selisih' => $o->detail->map(fn ($d) => [
                    'nama' => $d->varian->produk->nama,
                    'ukuran' => $d->varian->ukuran ?? '',
                    'stok_sistem' => $d->stok_sistem,
                    'stok_fisik' => $d->stok_fisik,
                    'alasan' => $d->alasan,
                ])->all(),
            ])->all(),
        ]);
    }

    /** Mulai sesi: buat opname draf + snapshot stok semua varian aktif dalam cakupan. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cakupan' => ['required', 'in:semua,kategori'],
            'kategori_id' => ['nullable', 'required_if:cakupan,kategori', 'integer', 'exists:kategori,id'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], ['kategori_id.required_if' => 'Pilih kategori yang akan dihitung.']);
        $kategoriId = $data['cakupan'] === 'kategori' ? (int) $data['kategori_id'] : null;

        $opname = DB::transaction(function () use ($kategoriId, $data, $request) {
            // Kunci baris draf yang ada supaya dua klik "Mulai" tidak membuat dua sesi
            if (Opname::where('status', 'draf')->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['cakupan' => 'Masih ada sesi opname draf. Selesaikan atau batalkan dulu.']);
            }

            $opname = Opname::create([
                'kategori_id' => $kategoriId,
                'status' => 'draf',
                'dibuat_oleh' => $request->user()->id,
                'catatan' => $data['catatan'] ?? null,
            ]);

            $varian = DB::table('varian')
                ->join('produk', 'produk.id', '=', 'varian.produk_id')
                ->where('varian.aktif', true)->where('produk.aktif', true)
                ->when($kategoriId, fn ($q) => $q->where('produk.kategori_id', $kategoriId))
                ->selectRaw('? as opname_id, varian.id as varian_id, varian.stok as stok_sistem, ? as created_at, ? as updated_at', [$opname->id, now(), now()]);

            $jumlah = DB::table('opname_detail')->insertUsing(['opname_id', 'varian_id', 'stok_sistem', 'created_at', 'updated_at'], $varian);
            if ($jumlah === 0) {
                throw ValidationException::withMessages(['cakupan' => 'Tidak ada produk aktif dalam cakupan ini.']);
            }

            return $opname;
        });

        return redirect()->route('owner.opname')->with('sukses', "Sesi {$opname->kode} dimulai. Hitung barang lalu simpan draf secara berkala.");
    }

    public function update(OpnameUpdateRequest $request, Opname $opname): RedirectResponse
    {
        $data = $request->validated();

        // 1) Simpan hasil hitung (draf) dulu, supaya isian tidak hilang walau persetujuan ditolak.
        DB::transaction(function () use ($opname, $data) {
            $this->kunciDraf($opname);

            $milikSesi = OpnameDetail::where('opname_id', $opname->id)->whereIn('id', array_keys($data['detail']))->pluck('id')->all();
            if (count($milikSesi) !== count($data['detail'])) {
                abort(422, 'Data opname tidak cocok dengan sesi ini. Muat ulang halaman.');
            }
            foreach ($data['detail'] as $id => $d) {
                OpnameDetail::whereKey($id)->update([
                    'stok_fisik' => $d['stok_fisik'] === null ? null : (int) $d['stok_fisik'],
                    'alasan' => $d['alasan'],
                ]);
            }
        });

        if ($data['aksi'] === 'draf') {
            return redirect()->route('owner.opname')->with('sukses', 'Draf opname tersimpan.');
        }

        // 2) Setujui: terapkan selisih lewat StokService.
        try {
            DB::transaction(function () use ($opname, $request) {
                $this->kunciDraf($opname);
                $detail = OpnameDetail::with('varian.produk:id,nama')->where('opname_id', $opname->id)->whereNotNull('stok_fisik')->get();

                if ($detail->isEmpty()) {
                    throw ValidationException::withMessages(['detail' => 'Belum ada barang yang dihitung.']);
                }
                $tanpaAlasan = $detail->filter(fn ($d) => $d->stok_fisik !== $d->stok_sistem && ! $d->alasan);
                if ($tanpaAlasan->isNotEmpty()) {
                    throw ValidationException::withMessages(['detail' => 'Isi alasan untuk barang yang selisih: '
                        .$tanpaAlasan->take(5)->map(fn ($d) => $d->varian->nama_lengkap)->implode(', ').($tanpaAlasan->count() > 5 ? ', dll.' : '.')]);
                }

                $this->stok->ubah(
                    $detail->mapWithKeys(fn ($d) => [$d->varian_id => $d->stok_fisik - $d->stok_sistem])->all(),
                    'opname',
                    $request->user()->id,
                    'opname',
                    $opname->id,
                    "Stock opname {$opname->kode}",
                );

                $opname->update(['status' => 'disetujui', 'disetujui_oleh' => $request->user()->id, 'disetujui_pada' => now()]);
            });
        } catch (StokTidakCukupException $e) {
            return redirect()->route('owner.opname')->withErrors(['detail' => 'Penyesuaian membuat stok minus (ada penjualan saat opname berjalan): '
                .implode('; ', $e->kekurangan).'. Hitung ulang barang tersebut.']);
        }

        $jumlahSelisih = $opname->detail()->whereNotNull('stok_fisik')->whereColumn('stok_fisik', '!=', 'stok_sistem')->count();

        return redirect()->route('owner.opname')->with('sukses', "Opname {$opname->kode} disetujui. {$jumlahSelisih} barang disesuaikan dan tercatat di kartu stok.");
    }

    public function batal(Opname $opname): RedirectResponse
    {
        DB::transaction(function () use ($opname) {
            $this->kunciDraf($opname);
            $opname->update(['status' => 'batal']);
        });

        return redirect()->route('owner.opname')->with('sukses', "Sesi {$opname->kode} dibatalkan. Stok tidak diubah.");
    }

    /** Kunci baris opname dan pastikan masih draf (cegah setujui/batal dua kali dari dua tab). */
    private function kunciDraf(Opname $opname): void
    {
        $status = Opname::whereKey($opname->id)->lockForUpdate()->value('status');
        if ($status !== 'draf') {
            throw ValidationException::withMessages(['detail' => 'Sesi opname ini sudah '.($status === 'disetujui' ? 'disetujui' : 'dibatalkan').'.']);
        }
    }
}
