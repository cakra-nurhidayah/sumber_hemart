<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\Pengaturan\OngkirRequest;
use App\Http\Requests\Owner\Pengaturan\PembayaranRequest;
use App\Http\Requests\Owner\Pengaturan\PengantarRequest;
use App\Http\Requests\Owner\Pengaturan\PoinRequest;
use App\Http\Requests\Owner\Pengaturan\StafRequest;
use App\Http\Requests\Owner\Pengaturan\TokoRequest;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Pengaturan Toko (M1–M3) + Akun Staf (A4). Setiap kartu = form sendiri, redirect balik ke #kartu.
 * Perubahan tarif tidak mengubah riwayat: penjualan & setoran menyimpan snapshot nilainya sendiri.
 */
class PengaturanController extends Controller
{
    private const RUPIAH = ['tarif_ongkir_per_km', 'tarif_ongkir_per_kg', 'minimal_order', 'tarif_minyak_per_kg', 'nilai_poin_rupiah'];

    private const ANGKA = ['jarak_maks_km', 'minimal_tukar_poin'];

    public function index(Request $request): View
    {
        $pengaturan = Pengaturan::semua();

        // Validasi gagal → tampilkan isian terakhir, bukan nilai lama dari database
        foreach ($request->old() as $kunci => $nilai) {
            if (array_key_exists($kunci, $pengaturan) && is_string($nilai)) {
                $pengaturan[$kunci] = $nilai;
            }
        }
        foreach ([...self::RUPIAH, ...self::ANGKA] as $k) {
            $pengaturan[$k] = (int) preg_replace('/\D/', '', (string) ($pengaturan[$k] ?? 0));
        }
        $qris = $pengaturan['gambar_qris'] ?? null;
        $pengaturan['gambar_qris'] = $qris ?: null;

        return view('owner.pengaturan', [
            'pengaturan' => $pengaturan,
            'urlQris' => $qris ? Storage::disk('public')->url($qris) : null,
            'staf' => User::whereIn('peran', [User::PERAN_OWNER, User::PERAN_KASIR])
                ->orderByRaw("peran = 'owner' desc")->orderByDesc('aktif')->orderBy('nama')
                ->get(['id', 'nama', 'no_hp', 'peran', 'aktif'])
                ->map(fn (User $u) => ['id' => $u->id, 'nama' => $u->nama, 'no_hp' => $u->no_hp, 'peran' => $u->peran, 'aktif' => $u->aktif])
                ->all(),
            'penggunaLoginId' => $request->user()->id,
        ]);
    }

    public function toko(TokoRequest $request): RedirectResponse
    {
        Pengaturan::simpan($request->validated());

        return $this->kembali('info-toko', 'Info toko tersimpan.');
    }

    public function ongkir(OngkirRequest $request): RedirectResponse
    {
        Pengaturan::simpan($request->validated());

        return $this->kembali('ongkir', 'Pengaturan ongkir tersimpan. Pesanan yang sudah dibuat tidak berubah ongkirnya.');
    }

    /** Nama pengantar untuk dropdown di halaman Pesanan kasir. Pesanan lama menyimpan namanya sendiri, jadi tidak berubah. */
    public function pengantar(PengantarRequest $request): RedirectResponse
    {
        Pengaturan::simpan($request->validated());

        return $this->kembali('pengantar', 'Daftar pengantar tersimpan.');
    }

    public function pembayaran(PembayaranRequest $request): RedirectResponse
    {
        $qrisLama = Pengaturan::nilai('gambar_qris');
        $qrisBaru = $request->file('gambar_qris')->store('qris', 'public'); // nama acak

        try {
            Pengaturan::simpan(['gambar_qris' => $qrisBaru]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($qrisBaru);
            throw $e;
        }
        // File lama dihapus SETELAH pengaturan berhasil menunjuk file baru
        if ($qrisLama && $qrisLama !== $qrisBaru) {
            Storage::disk('public')->delete($qrisLama);
        }

        return $this->kembali('pembayaran', 'QRIS tersimpan dan langsung tampil di checkout pelanggan.');
    }

    public function poin(PoinRequest $request): RedirectResponse
    {
        Pengaturan::simpan($request->validated());

        return $this->kembali('minyak-poin', 'Pengaturan minyak & poin tersimpan. Setoran lama tetap memakai tarif saat itu.');
    }

    public function stafStore(StafRequest $request): RedirectResponse
    {
        $kasir = new User($request->safe()->only(['nama', 'no_hp', 'password']));
        $kasir->peran = User::PERAN_KASIR; // dipaksa server, bukan dari input
        $kasir->aktif = true;
        $kasir->save();

        return $this->kembali('akun-staf', "Akun kasir {$kasir->nama} dibuat. Login dengan nomor {$kasir->no_hp}.");
    }

    public function stafStatus(Request $request, User $pengguna): RedirectResponse
    {
        // Hanya akun kasir; owner tidak bisa menonaktifkan diri sendiri / owner lain lewat ubah id di URL.
        abort_unless($pengguna->peran === User::PERAN_KASIR && $pengguna->id !== $request->user()->id, 403, 'Hanya akun kasir yang bisa diubah statusnya.');

        DB::transaction(function () use ($pengguna) {
            $pengguna->aktif = ! $pengguna->aktif;
            $pengguna->save();
            if (! $pengguna->aktif) {
                // Putus sesi yang sedang login (driver session database)
                DB::table('sessions')->where('user_id', $pengguna->id)->delete();
            }
        });

        return $this->kembali('akun-staf', $pengguna->aktif ? "Akun {$pengguna->nama} aktif kembali." : "Akun {$pengguna->nama} dinonaktifkan dan langsung dikeluarkan.");
    }

    private function kembali(string $kartu, string $pesan): RedirectResponse
    {
        return redirect()->to(route('owner.pengaturan').'#'.$kartu)->with('sukses', $pesan);
    }
}
