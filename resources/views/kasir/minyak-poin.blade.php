@extends('layouts.kasir')

{{--
    Minyak & Poin — kasir (K2 setoran minyak, J1 poin, J2b tukar poin tunai). Alur 5.6 dan 5.7.
    Tidak ada layar Stitch: dirakit dari pola owner (kartu form + panel riwayat) dan POS (cari member).
    Satu member dipilih di atas, dipakai bersama oleh tab Setoran Minyak dan Tukar Poin Tunai (?tab=setoran|tukar).
    Potongan belanja pakai poin (J2a) ada di halaman Kasir POS, bukan di sini.
--}}

@php
    // DUMMY: nanti diganti dari controller
    $hariIni = $hariIni ?? '2026-12-09';

    // DUMMY: tabel pengaturan (semua angka dari Pengaturan, bukan hardcode)
    $pengaturan = $pengaturan ?? ['tarif_minyak_per_kg' => 8000, 'nilai_poin_rupiah' => 1000, 'minimal_tukar_poin' => 8];

    // DUMMY: endpoint JSON cari member (no HP ≥ 4 digit). Sama dengan endpoint di Kasir POS.
    $memberCari = $memberCari ?? [
        ['id' => 21, 'nama' => 'Siti Aminah', 'no_hp' => '0812-3456-7890', 'saldo_poin' => 24],
        ['id' => 22, 'nama' => 'Rudi Hartono', 'no_hp' => '0857-2211-9087', 'saldo_poin' => 5],
        ['id' => 23, 'nama' => 'Dewi Kartika', 'no_hp' => '0813-2222-1010', 'saldo_poin' => 0],
    ];

    // DUMMY: setoran_minyak hari ini + pengguna (member) + kasir penerima
    $setoranHariIni = $setoranHariIni ?? [
        ['id' => 311, 'created_at' => '2026-12-09 08:15:00', 'pelanggan_nama' => 'Euis Komariah', 'berat_gram' => 2500, 'tarif_per_kg' => 8000, 'nilai' => 20000, 'poin' => 20, 'status' => 'diterima', 'alasan_tolak' => null],
        ['id' => 312, 'created_at' => '2026-12-09 09:40:00', 'pelanggan_nama' => 'Rudi Hartono', 'berat_gram' => 1200, 'tarif_per_kg' => 8000, 'nilai' => 0, 'poin' => 0, 'status' => 'ditolak', 'alasan_tolak' => 'Belum disaring, masih ada endapan'],
        ['id' => 313, 'created_at' => '2026-12-09 11:05:00', 'pelanggan_nama' => 'Siti Aminah', 'berat_gram' => 3000, 'tarif_per_kg' => 8000, 'nilai' => 24000, 'poin' => 24, 'status' => 'diterima', 'alasan_tolak' => null],
    ];

    // DUMMY: mutasi_poin jenis 'tarik' hari ini (tukar poin tunai)
    $tukarHariIni = $tukarHariIni ?? [
        ['id' => 901, 'created_at' => '2026-12-09 10:20:00', 'pelanggan_nama' => 'Yati Suryati', 'poin' => 16, 'nilai_rupiah' => 16000],
    ];

    $tabAktif = request('tab') === 'tukar' ? 'tukar' : 'setoran';

    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $kg = fn (int $gram): string => rtrim(rtrim(number_format($gram / 1000, 2, ',', '.'), '0'), ',') . ' kg';
    $jam = fn (string $t): string => \Illuminate\Support\Carbon::parse($t)->format('H.i');

    $diterima = array_filter($setoranHariIni, fn ($s) => $s['status'] === 'diterima');
    $ringkasHariIni = [
        'berat' => array_sum(array_column($diterima, 'berat_gram')),
        'poin' => array_sum(array_column($diterima, 'poin')),
        'ditolak' => count($setoranHariIni) - count($diterima),
        'tunai_keluar' => array_sum(array_column($tukarHariIni, 'nilai_rupiah')),
    ];

    // Gabungan aktivitas hari ini, terbaru di atas
    $aktivitas = array_merge(
        array_map(fn ($s) => $s + ['jenis' => 'setoran'], $setoranHariIni),
        array_map(fn ($t) => $t + ['jenis' => 'tukar'], $tukarHariIni),
    );
    usort($aktivitas, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));

    $poinPerKg = intdiv($pengaturan['tarif_minyak_per_kg'], max(1, $pengaturan['nilai_poin_rupiah']));
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    $kelasTab = 'flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded text-label-lg whitespace-nowrap transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary aria-selected:bg-primary aria-selected:text-white text-on-surface-variant hover:text-primary-dark';
    $alasanCepat = ['Belum disaring, masih ada endapan', 'Tercampur air', 'Bukan minyak goreng bekas'];
@endphp

@section('title', 'Minyak & Poin — Kasir Sumber Hemart')
@section('active_nav', 'minyak-poin')

@section('content')
    <div class="flex-1 p-4 lg:p-6 pb-6 flex flex-col gap-4">
        <header class="flex flex-col">
            <h1 class="font-display text-headline-lg text-primary-dark">Minyak & Poin</h1>
            <p class="text-body-sm text-on-surface-variant">Terima setoran minyak jelantah dan tukar poin jadi uang tunai.</p>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_24rem] gap-4 items-start">
            <div class="flex flex-col gap-4 min-w-0">
                {{-- ================= Member ================= --}}
                <section aria-labelledby="judul-member" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
                    <h2 id="judul-member" class="text-title-md text-primary-dark">Member</h2>
                    <div id="kotak-cari-member" class="flex flex-col gap-2">
                        <label class="flex flex-col gap-1">
                            <span class="text-label-md text-on-surface-variant">Nomor HP member</span>
                            <span class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[20px] text-on-surface-variant" aria-hidden="true">search</span>
                                <input type="tel" id="cari-member" inputmode="tel" autocomplete="off" autofocus placeholder="Ketik minimal 4 angka, mis. 0812…" class="{{ $input }} pl-10 tabular-nums">
                            </span>
                        </label>
                        <ul id="hasil-member" class="flex flex-col divide-y divide-outline-variant rounded-md border border-outline-variant empty:hidden"></ul>
                        <p id="member-kosong" class="hidden text-body-sm text-on-surface-variant">
                            Nomor belum terdaftar. Daftarkan dulu lewat tombol <strong>Pilih Member</strong> di halaman
                            <a href="{{ route('kasir.pos') }}" class="text-primary hover:underline">Kasir</a>.
                        </p>
                    </div>
                    {{-- hidden di pembungkus; kelas flex ada di dalam --}}
                    <div id="kotak-member-terpilih" class="hidden">
                        <div class="flex items-center gap-3 rounded-md bg-mint px-3 py-2.5">
                            <span class="w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">person</span>
                            </span>
                            <span class="flex-1 min-w-0 flex flex-col">
                                <span id="member-nama" class="text-title-md text-on-surface truncate"></span>
                                <span id="member-hp" class="text-body-sm text-on-surface-variant tabular-nums"></span>
                            </span>
                            <span class="flex flex-col items-end shrink-0">
                                <span class="text-label-sm text-on-surface-variant">Saldo poin</span>
                                <span id="member-saldo" class="font-display text-headline-md text-primary-dark tabular-nums"></span>
                            </span>
                            <button type="button" id="ganti-member" class="p-1 rounded-full text-on-surface-variant hover:bg-white" aria-label="Ganti member">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                            </button>
                        </div>
                    </div>
                </section>

                {{-- ================= Tab ================= --}}
                <section class="bg-white rounded-md shadow-card flex flex-col">
                    <div role="tablist" aria-label="Jenis transaksi" class="m-4 mb-0 p-1 rounded-md bg-mint flex gap-1">
                        <button type="button" role="tab" id="tab-setoran" data-tab="setoran" aria-controls="panel-setoran" aria-selected="{{ $tabAktif === 'setoran' ? 'true' : 'false' }}" class="{{ $kelasTab }}">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">water_drop</span>
                            Setoran Minyak
                        </button>
                        <button type="button" role="tab" id="tab-tukar" data-tab="tukar" aria-controls="panel-tukar" aria-selected="{{ $tabAktif === 'tukar' ? 'true' : 'false' }}" class="{{ $kelasTab }}">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">payments</span>
                            Tukar Poin Tunai
                        </button>
                    </div>

                    {{-- ---------- Panel Setoran (K2) ---------- --}}
                    <div id="panel-setoran" role="tabpanel" aria-labelledby="tab-setoran" @if ($tabAktif !== 'setoran') hidden @endif class="p-4 flex flex-col gap-4">
                        <p class="rounded-md bg-cream px-3 py-2 text-body-sm text-on-surface">
                            Tarif <strong>{{ $rupiah($pengaturan['tarif_minyak_per_kg']) }}/kg</strong> · 1 poin = {{ $rupiah($pengaturan['nilai_poin_rupiah']) }} · 1 kg = {{ $poinPerKg }} poin.
                        </p>

                        {{-- TODO backend: action="{{ route('kasir.setoran.store') }}" --}}
                        <form id="form-setoran" method="POST" action="#" class="flex flex-col gap-4" novalidate>
                            @csrf
                            <input type="hidden" name="pelanggan_id" class="input-pelanggan">
                            <input type="hidden" name="berat_gram" id="berat-gram">

                            <label class="flex items-start gap-3 rounded-md border border-outline-variant px-3 py-3 cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-mint transition-colors duration-state-change">
                                <input type="checkbox" id="sudah-disaring" name="sudah_disaring" value="1" class="mt-0.5 w-5 h-5 accent-primary shrink-0">
                                <span class="flex flex-col">
                                    <span class="text-label-lg text-on-surface">Minyak sudah disaring</span>
                                    <span class="text-body-sm text-on-surface-variant">Syarat wajib: tidak ada sisa makanan, endapan, atau air.</span>
                                </span>
                            </label>

                            <label class="flex flex-col gap-1">
                                <span class="text-label-md text-primary-dark">Berat hasil timbang <span class="text-danger">*</span></span>
                                <span class="relative">
                                    <input type="text" id="berat-kg" inputmode="decimal" autocomplete="off" placeholder="Contoh: 2,5" class="{{ $input }} pr-12 tabular-nums text-title-md">
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-body-md text-on-surface-variant">kg</span>
                                </span>
                                <span class="text-body-sm text-on-surface-variant">Pakai koma untuk desimal. Maksimal 2 angka di belakang koma (10 gram).</span>
                            </label>

                            <fieldset class="flex flex-col gap-2">
                                <legend class="text-label-md text-primary-dark mb-1">Hasil pemeriksaan <span class="text-danger">*</span></legend>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="flex items-center justify-center gap-2 rounded border-2 border-outline-variant px-3 py-2.5 cursor-pointer text-label-lg text-on-surface has-[:checked]:border-primary has-[:checked]:bg-mint has-[:checked]:text-primary-dark transition-colors duration-state-change">
                                        <input type="radio" name="status" value="diterima" class="input-status sr-only" checked>
                                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">check_circle</span>
                                        Diterima
                                    </label>
                                    <label class="flex items-center justify-center gap-2 rounded border-2 border-outline-variant px-3 py-2.5 cursor-pointer text-label-lg text-on-surface has-[:checked]:border-danger has-[:checked]:bg-danger-container has-[:checked]:text-danger transition-colors duration-state-change">
                                        <input type="radio" name="status" value="ditolak" class="input-status sr-only">
                                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">cancel</span>
                                        Ditolak
                                    </label>
                                </div>
                            </fieldset>

                            <div id="kotak-alasan" class="hidden">
                                <label class="flex flex-col gap-1">
                                    <span class="text-label-md text-primary-dark">Alasan ditolak <span class="text-danger">*</span></span>
                                    <textarea name="alasan_tolak" id="alasan-tolak" rows="2" maxlength="255" placeholder="Wajib diisi, akan terlihat oleh pelanggan" class="{{ $input }}"></textarea>
                                </label>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach ($alasanCepat as $a)
                                        <button type="button" class="alasan-cepat px-2.5 py-1 rounded-full border border-outline text-label-sm text-on-surface-variant hover:border-danger hover:text-danger">{{ $a }}</button>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Hitungan otomatis (server menghitung ulang dan menyimpan snapshot) --}}
                            <dl class="rounded-md bg-mint px-4 py-3 grid grid-cols-[1fr_auto] gap-x-3 gap-y-1 text-body-md">
                                <dt class="text-on-surface-variant">Nilai minyak</dt>
                                <dd id="hitung-nilai" class="text-right tabular-nums">Rp 0</dd>
                                <dt class="text-label-lg text-primary-dark">Poin didapat</dt>
                                <dd id="hitung-poin" class="text-right font-display text-headline-md text-primary-dark tabular-nums">0</dd>
                                <dt class="text-on-surface-variant">Saldo setelah setoran</dt>
                                <dd id="hitung-saldo" class="text-right tabular-nums">—</dd>
                            </dl>
                            <p id="catatan-pecahan" class="hidden -mt-2 text-body-sm text-on-surface-variant">Poin pecahan dibulatkan ke bawah [Asumsi, dibahas di backend].</p>

                            <p id="pesan-setoran" class="hidden text-body-sm text-danger" role="alert"></p>
                            <button type="submit" id="simpan-setoran" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-state-change">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">save</span>
                                Simpan Setoran
                            </button>
                        </form>
                    </div>

                    {{-- ---------- Panel Tukar Poin Tunai (J2b) ---------- --}}
                    <div id="panel-tukar" role="tabpanel" aria-labelledby="tab-tukar" @if ($tabAktif !== 'tukar') hidden @endif class="p-4 flex flex-col gap-4">
                        <p class="rounded-md bg-cream px-3 py-2 text-body-sm text-on-surface">
                            1 poin = <strong>{{ $rupiah($pengaturan['nilai_poin_rupiah']) }}</strong> · minimal tukar <strong>{{ $pengaturan['minimal_tukar_poin'] }} poin</strong>. Uang diambil dari laci kasir.
                        </p>

                        {{-- TODO backend: action="{{ route('kasir.poin.tarik') }}" --}}
                        <form id="form-tukar" method="POST" action="#" class="flex flex-col gap-4" novalidate>
                            @csrf
                            <input type="hidden" name="pelanggan_id" class="input-pelanggan">

                            <label class="flex flex-col gap-1">
                                <span class="text-label-md text-primary-dark">Jumlah poin ditukar <span class="text-danger">*</span></span>
                                <span class="flex items-center gap-2">
                                    <input type="number" name="poin" id="jumlah-tukar" min="{{ $pengaturan['minimal_tukar_poin'] }}" step="1" inputmode="numeric" class="{{ $input }} tabular-nums text-title-md">
                                    <button type="button" id="tukar-semua" class="shrink-0 px-3 py-2 rounded border border-outline text-label-md text-primary hover:bg-mint">Semua</button>
                                </span>
                            </label>

                            <dl class="rounded-md bg-mint px-4 py-3 grid grid-cols-[1fr_auto] gap-x-3 gap-y-1 text-body-md">
                                <dt class="text-label-lg text-primary-dark">Uang diserahkan</dt>
                                <dd id="tukar-rupiah" class="text-right font-display text-headline-md text-primary-dark tabular-nums">Rp 0</dd>
                                <dt class="text-on-surface-variant">Sisa saldo poin</dt>
                                <dd id="tukar-sisa" class="text-right tabular-nums">—</dd>
                            </dl>

                            <label class="flex items-start gap-2 text-body-md text-on-surface cursor-pointer">
                                <input type="checkbox" id="uang-diserahkan" name="uang_diserahkan" value="1" class="mt-0.5 w-4 h-4 accent-primary shrink-0">
                                <span>Uang tunai <strong id="tukar-rupiah-cek">Rp 0</strong> sudah saya serahkan ke pelanggan.</span>
                            </label>

                            <p id="pesan-tukar" class="hidden text-body-sm text-danger" role="alert"></p>
                            <button type="submit" id="simpan-tukar" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-state-change">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">payments</span>
                                Catat Penukaran
                            </button>
                        </form>
                    </div>
                </section>
            </div>

            {{-- ================= Aktivitas hari ini ================= --}}
            <aside aria-labelledby="judul-hari-ini" class="bg-white rounded-md shadow-card flex flex-col lg:sticky lg:top-6">
                <header class="px-4 pt-4 pb-3 flex flex-col gap-3 border-b border-outline-variant">
                    <h2 id="judul-hari-ini" class="text-title-md text-primary-dark">Hari Ini</h2>
                    <dl class="grid grid-cols-2 gap-2 text-center">
                        <div class="rounded-md bg-mint px-2 py-2">
                            <dt class="text-label-sm text-on-surface-variant">Minyak diterima</dt>
                            <dd class="font-display text-title-md text-primary-dark tabular-nums">{{ $kg($ringkasHariIni['berat']) }}</dd>
                        </div>
                        <div class="rounded-md bg-mint px-2 py-2">
                            <dt class="text-label-sm text-on-surface-variant">Poin diberikan</dt>
                            <dd class="font-display text-title-md text-primary-dark tabular-nums">{{ $ringkasHariIni['poin'] }}</dd>
                        </div>
                        <div class="rounded-md bg-mint px-2 py-2">
                            <dt class="text-label-sm text-on-surface-variant">Setoran ditolak</dt>
                            <dd class="font-display text-title-md text-primary-dark tabular-nums">{{ $ringkasHariIni['ditolak'] }}</dd>
                        </div>
                        <div class="rounded-md bg-cream px-2 py-2">
                            <dt class="text-label-sm text-on-surface-variant">Tunai keluar</dt>
                            <dd class="font-display text-title-md text-primary-dark tabular-nums">{{ $rupiah($ringkasHariIni['tunai_keluar']) }}</dd>
                        </div>
                    </dl>
                </header>
                @if (count($aktivitas) === 0)
                    <p class="px-4 py-8 text-center text-body-md text-on-surface-variant">Belum ada setoran atau penukaran hari ini.</p>
                @else
                    <ul class="divide-y divide-outline-variant">
                        @foreach ($aktivitas as $a)
                            <li class="px-4 py-3 flex items-start gap-3">
                                @if ($a['jenis'] === 'setoran')
                                    <span class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 {{ $a['status'] === 'diterima' ? 'bg-mint text-primary' : 'bg-danger-container text-danger' }}">
                                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">water_drop</span>
                                    </span>
                                    <span class="flex-1 min-w-0 flex flex-col">
                                        <span class="text-label-lg text-on-surface truncate">{{ $a['pelanggan_nama'] }}</span>
                                        <span class="text-body-sm text-on-surface-variant tabular-nums">{{ $jam($a['created_at']) }} · Setoran {{ $kg($a['berat_gram']) }}</span>
                                        @if ($a['status'] === 'ditolak')
                                            <span class="text-body-sm text-danger">{{ $a['alasan_tolak'] }}</span>
                                        @endif
                                    </span>
                                    @if ($a['status'] === 'diterima')
                                        <span class="text-label-lg text-primary-dark tabular-nums shrink-0">+{{ $a['poin'] }} poin</span>
                                    @else
                                        <x-owner.status-badge variant="danger">Ditolak</x-owner.status-badge>
                                    @endif
                                @else
                                    <span class="w-9 h-9 rounded-full bg-cream text-primary-dark flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">payments</span>
                                    </span>
                                    <span class="flex-1 min-w-0 flex flex-col">
                                        <span class="text-label-lg text-on-surface truncate">{{ $a['pelanggan_nama'] }}</span>
                                        <span class="text-body-sm text-on-surface-variant tabular-nums">{{ $jam($a['created_at']) }} · Tukar tunai {{ $rupiah($a['nilai_rupiah']) }}</span>
                                    </span>
                                    <span class="text-label-lg text-danger tabular-nums shrink-0">−{{ $a['poin'] }} poin</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </aside>
        </div>
    </div>

    {{-- ================= Modal konfirmasi ================= --}}
    <div id="modal-konfirmasi" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi">
        <div class="w-full sm:max-w-md bg-white rounded-t-lg sm:rounded-md p-5 shadow-header flex flex-col gap-4">
            <h2 id="judul-konfirmasi" class="font-display text-headline-md text-primary-dark"></h2>
            <dl id="isi-konfirmasi" class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-body-md"></dl>
            <p class="text-body-sm text-on-surface-variant">Setelah disimpan, kasir tidak bisa mengubah atau menghapusnya. Kesalahan dikoreksi owner lewat penyesuaian poin.</p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" id="batal-konfirmasi" class="px-3 py-2.5 rounded border border-outline text-label-lg text-on-surface hover:bg-mint">Periksa Lagi</button>
                <button type="button" id="ya-konfirmasi" class="px-3 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">Ya, Simpan</button>
            </div>
        </div>
    </div>
@endsection

@php
    // Disiapkan di blok PHP supaya aman dipakai di atribut / JS (hindari @json dengan array inline)
    $dataHalaman = [
        'member' => $memberCari,
        'tarif' => $pengaturan['tarif_minyak_per_kg'],
        'nilaiPoin' => $pengaturan['nilai_poin_rupiah'],
        'minTukar' => $pengaturan['minimal_tukar_poin'],
    ];
@endphp

@push('scripts')
    <script id="data-halaman" type="application/json">{!! json_encode($dataHalaman, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);
            const D = JSON.parse($('data-halaman').textContent);
            const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
            const digit = (s) => String(s).replace(/\D/g, '');
            let member = null;

            // ---------- Tab ----------
            const tabs = document.querySelectorAll('[role="tab"]');
            function pilihTab(nama) {
                tabs.forEach((t) => {
                    const aktif = t.dataset.tab === nama;
                    t.setAttribute('aria-selected', aktif ? 'true' : 'false');
                    $('panel-' + t.dataset.tab).hidden = !aktif;
                });
                const url = new URL(location.href);
                url.searchParams.set('tab', nama);
                history.replaceState(null, '', url);
                perbarui();
            }
            tabs.forEach((t) => t.addEventListener('click', () => pilihTab(t.dataset.tab)));

            // ---------- Member ----------
            // TODO backend: ganti filter lokal dengan fetch GET /kasir/member/cari?no_hp= (endpoint sama dengan POS)
            $('cari-member').addEventListener('input', function () {
                const q = digit(this.value);
                const ul = $('hasil-member');
                ul.innerHTML = '';
                $('member-kosong').classList.add('hidden');
                if (q.length < 4) return;
                const hasil = D.member.filter((m) => digit(m.no_hp).includes(q)).slice(0, 5);
                if (!hasil.length) { $('member-kosong').classList.remove('hidden'); return; }
                hasil.forEach((m) => {
                    const li = document.createElement('li');
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'w-full flex items-center justify-between gap-2 px-3 py-2.5 text-left hover:bg-mint';
                    b.innerHTML = '<span class="flex flex-col"><span class="text-label-lg text-on-surface"></span><span class="text-body-sm text-on-surface-variant tabular-nums"></span></span><span class="text-label-md text-primary-dark tabular-nums shrink-0"></span>';
                    b.querySelector('.text-label-lg').textContent = m.nama;
                    b.querySelector('.text-body-sm').textContent = m.no_hp;
                    b.querySelector('.text-label-md').textContent = m.saldo_poin + ' poin';
                    b.addEventListener('click', () => pilihMember(m));
                    li.appendChild(b);
                    ul.appendChild(li);
                });
            });
            $('cari-member').addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); $('hasil-member').querySelector('button')?.click(); }
            });

            function pilihMember(m) {
                member = m;
                $('member-nama').textContent = m.nama;
                $('member-hp').textContent = m.no_hp;
                $('member-saldo').textContent = m.saldo_poin;
                $('kotak-cari-member').classList.add('hidden');
                $('kotak-member-terpilih').classList.remove('hidden');
                document.querySelectorAll('.input-pelanggan').forEach((i) => { i.value = m.id; });
                $('jumlah-tukar').max = m.saldo_poin;
                perbarui();
                ($('panel-setoran').hidden ? $('jumlah-tukar') : $('berat-kg')).focus();
            }
            $('ganti-member').addEventListener('click', function () {
                member = null;
                $('kotak-member-terpilih').classList.add('hidden');
                $('kotak-cari-member').classList.remove('hidden');
                document.querySelectorAll('.input-pelanggan').forEach((i) => { i.value = ''; });
                $('cari-member').value = '';
                $('hasil-member').innerHTML = '';
                perbarui();
                $('cari-member').focus();
            });

            // ---------- Setoran ----------
            // Berat diketik dalam kg (koma desimal), dikirim dalam gram (integer)
            function beratGram() {
                const v = $('berat-kg').value.trim().replace(/\./g, '').replace(',', '.');
                if (!/^\d+(\.\d{1,2})?$/.test(v)) return null;
                return Math.round(parseFloat(v) * 1000);
            }
            const statusSetoran = () => document.querySelector('.input-status:checked').value;

            function hitungSetoran() {
                const g = beratGram();
                const diterima = statusSetoran() === 'diterima';
                // Rumus sama dengan backend: nilai = berat_kg × tarif; poin = nilai ÷ nilai 1 poin (pecahan dibulatkan ke bawah, [Asumsi])
                const nilai = g && diterima ? Math.round((g * D.tarif) / 1000) : 0;
                const poin = Math.floor(nilai / D.nilaiPoin);
                $('hitung-nilai').textContent = rupiah(nilai);
                $('hitung-poin').textContent = poin;
                $('hitung-saldo').textContent = member ? (member.saldo_poin + poin) + ' poin' : '—';
                $('catatan-pecahan').classList.toggle('hidden', !(nilai % D.nilaiPoin));
                $('berat-gram').value = g ?? '';
                return { g, nilai, poin, diterima };
            }

            function cekSetoran() {
                const h = hitungSetoran();
                if (!member) return 'Pilih member dulu.';
                if (h.diterima && !$('sudah-disaring').checked) return 'Centang "Minyak sudah disaring". Minyak yang belum disaring harus ditolak.';
                if (h.g === null) return 'Isi berat dalam kg, mis. 2,5.';
                if (h.g < 100) return 'Berat minimal 0,1 kg.';
                if (h.g > 50000) return 'Berat lebih dari 50 kg. Periksa lagi hasil timbangan.';
                if (!h.diterima && $('alasan-tolak').value.trim().length < 5) return 'Isi alasan ditolak (minimal 5 huruf).';
                return '';
            }

            document.querySelectorAll('.input-status').forEach((r) => r.addEventListener('change', function () {
                $('kotak-alasan').classList.toggle('hidden', statusSetoran() !== 'ditolak');
                if (statusSetoran() === 'ditolak') $('alasan-tolak').focus();
                perbarui();
            }));
            document.querySelectorAll('.alasan-cepat').forEach((b) => b.addEventListener('click', function () {
                $('alasan-tolak').value = b.textContent.trim();
                perbarui();
            }));
            ['berat-kg', 'alasan-tolak'].forEach((id) => $(id).addEventListener('input', perbarui));
            $('sudah-disaring').addEventListener('change', perbarui);

            // ---------- Tukar tunai ----------
            function hitungTukar() {
                const p = parseInt($('jumlah-tukar').value, 10) || 0;
                const rp = p * D.nilaiPoin;
                $('tukar-rupiah').textContent = rupiah(rp);
                $('tukar-rupiah-cek').textContent = rupiah(rp);
                $('tukar-sisa').textContent = member ? Math.max(0, member.saldo_poin - p) + ' poin' : '—';
                return { p, rp };
            }
            function cekTukar() {
                const t = hitungTukar();
                if (!member) return 'Pilih member dulu.';
                if (member.saldo_poin < D.minTukar) return 'Saldo poin ' + member.nama + ' (' + member.saldo_poin + ') belum mencapai minimal tukar ' + D.minTukar + ' poin.';
                if (t.p < D.minTukar) return 'Minimal tukar ' + D.minTukar + ' poin.';
                if (t.p > member.saldo_poin) return 'Melebihi saldo (' + member.saldo_poin + ' poin).';
                if (!$('uang-diserahkan').checked) return 'Centang konfirmasi setelah uang diserahkan.';
                return '';
            }
            $('jumlah-tukar').addEventListener('input', perbarui);
            $('uang-diserahkan').addEventListener('change', perbarui);
            $('tukar-semua').addEventListener('click', function () {
                if (member) { $('jumlah-tukar').value = member.saldo_poin; perbarui(); }
            });

            // Pesan error hanya muncul setelah kasir mulai mengisi, tombol mati selama belum valid
            function perbarui() {
                const eS = cekSetoran();
                $('simpan-setoran').disabled = !!eS;
                tampilPesan('pesan-setoran', member && ($('berat-kg').value || $('sudah-disaring').checked) ? eS : '');
                const eT = cekTukar();
                $('simpan-tukar').disabled = !!eT;
                tampilPesan('pesan-tukar', member && ($('jumlah-tukar').value || member.saldo_poin < D.minTukar) ? eT : '');
            }
            function tampilPesan(id, teks) {
                $(id).textContent = teks;
                $(id).classList.toggle('hidden', !teks);
            }

            // ---------- Konfirmasi + kirim ----------
            const modal = $('modal-konfirmasi');
            let formAktif = null;
            function bukaKonfirmasi(form, judul, baris, tombol) {
                formAktif = form;
                $('judul-konfirmasi').textContent = judul;
                const dl = $('isi-konfirmasi');
                dl.innerHTML = '';
                baris.forEach(([k, v]) => {
                    const dt = document.createElement('dt'); dt.className = 'text-on-surface-variant'; dt.textContent = k;
                    const dd = document.createElement('dd'); dd.className = 'text-right text-label-lg text-on-surface tabular-nums'; dd.textContent = v;
                    dl.append(dt, dd);
                });
                $('ya-konfirmasi').textContent = tombol;
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                $('ya-konfirmasi').focus();
            }
            function tutupKonfirmasi() {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
            $('batal-konfirmasi').addEventListener('click', tutupKonfirmasi);
            modal.addEventListener('click', (e) => { if (e.target === modal) tutupKonfirmasi(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) tutupKonfirmasi(); });

            $('form-setoran').addEventListener('submit', function (e) {
                e.preventDefault();
                if (cekSetoran()) { perbarui(); return; }
                const h = hitungSetoran();
                const kgTeks = (h.g / 1000).toLocaleString('id-ID') + ' kg';
                bukaKonfirmasi(this, h.diterima ? 'Simpan Setoran?' : 'Tolak Setoran?', h.diterima
                    ? [['Member', member.nama], ['Berat', kgTeks], ['Nilai', rupiah(h.nilai)], ['Poin didapat', '+' + h.poin + ' poin']]
                    : [['Member', member.nama], ['Berat', kgTeks], ['Status', 'Ditolak (0 poin)'], ['Alasan', $('alasan-tolak').value.trim()]],
                    h.diterima ? 'Ya, Simpan' : 'Ya, Tolak');
            });
            $('form-tukar').addEventListener('submit', function (e) {
                e.preventDefault();
                if (cekTukar()) { perbarui(); return; }
                const t = hitungTukar();
                bukaKonfirmasi(this, 'Catat Penukaran?', [['Member', member.nama], ['Poin ditukar', t.p + ' poin'], ['Uang tunai', rupiah(t.rp)], ['Sisa saldo', (member.saldo_poin - t.p) + ' poin']], 'Ya, Catat');
            });
            $('ya-konfirmasi').addEventListener('click', function () {
                if (!formAktif) return;
                if (formAktif.getAttribute('action') === '#') {
                    tutupKonfirmasi();
                    alert('Tampilan saja: penyimpanan setoran dan penukaran poin dibuat di MODE BACKEND.');
                    return;
                }
                this.disabled = true; // cegah klik ganda
                formAktif.submit();
            });

            perbarui();
        });
    </script>
@endpush
