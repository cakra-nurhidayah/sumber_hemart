<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kasir\MemberRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Pilih member di POS (E8): cari lewat nomor HP, atau daftarkan member walk-in. */
class MemberController extends Controller
{
    public function cari(Request $request): JsonResponse
    {
        $angka = preg_replace('/\D/', '', (string) $request->query('no_hp', ''));
        if (str_starts_with($angka, '62')) {
            $angka = '0'.substr($angka, 2);
        }
        if (strlen($angka) < 4 || strlen($angka) > 15) {
            return response()->json([]);
        }

        $member = User::where('peran', User::PERAN_PELANGGAN)
            ->where('aktif', true)
            ->where('no_hp', 'like', '%'.$angka.'%')
            ->orderBy('nama')
            ->limit(5)
            ->get(['id', 'nama', 'no_hp', 'saldo_poin']);

        return response()->json($member->map(fn (User $u) => $this->data($u))->values());
    }

    public function store(MemberRequest $request): JsonResponse
    {
        $member = new User($request->validated());
        $member->forceFill(['peran' => User::PERAN_PELANGGAN, 'aktif' => true, 'password' => null])->save();

        return response()->json($this->data($member->refresh()), 201);
    }

    private function data(User $u): array
    {
        return ['id' => $u->id, 'nama' => $u->nama, 'no_hp' => $u->no_hp, 'saldo_poin' => (int) $u->saldo_poin];
    }
}
