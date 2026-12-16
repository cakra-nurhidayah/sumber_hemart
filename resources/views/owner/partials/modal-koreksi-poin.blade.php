{{--
    Modal "Koreksi Poin" (halaman Pelanggan owner). Mencatat mutasi jenis penyesuaian, catatan lama tidak diubah.
    Tombol pembuka: class "tombol-koreksi" dengan data-id, data-nama, data-saldo, data-url.
--}}
@php $errorKoreksi = $errors->getBag('koreksiPoin')->first(); @endphp
<div id="modal-koreksi" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-koreksi" data-buka="{{ $errorKoreksi ? old('pelanggan_id') : '' }}">
    <form id="form-koreksi" method="POST" action="" class="w-full sm:max-w-md max-h-[92dvh] overflow-y-auto bg-white rounded-t-lg sm:rounded-md p-5 shadow-header flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token_form" value="{{ $tokenForm }}">
        {{-- Hanya untuk membuka lagi modal kalau validasi gagal; server memakai id dari URL --}}
        <input type="hidden" name="pelanggan_id" id="koreksi-id">
        <div class="flex items-start justify-between gap-2">
            <div class="flex flex-col gap-0.5 min-w-0">
                <h2 id="judul-koreksi" class="font-display text-headline-md text-primary-dark">Koreksi Poin</h2>
                <p id="koreksi-nama" class="text-body-md text-on-surface break-words"></p>
            </div>
            <button type="button" data-tutup-koreksi class="p-1 rounded-full text-on-surface-variant hover:bg-mint" aria-label="Tutup">
                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">close</span>
            </button>
        </div>

        <fieldset class="grid grid-cols-2 gap-2">
            <legend class="text-label-md text-primary-dark pb-1">Jenis koreksi</legend>
            @foreach (['tambah' => ['Tambah', 'add'], 'kurangi' => ['Kurangi', 'remove']] as $nilai => [$teks, $ikon])
                <label class="flex items-center justify-center gap-1 rounded border border-outline px-3 py-2.5 text-label-lg text-on-surface cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-mint has-[:checked]:text-primary-dark has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary">
                    <input type="radio" name="arah" value="{{ $nilai }}" class="sr-only" required @checked(old('arah') === $nilai)>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $ikon }}</span>{{ $teks }}
                </label>
            @endforeach
        </fieldset>

        <div class="flex flex-col gap-1">
            <label for="koreksi-poin" class="text-label-md text-primary-dark">Jumlah poin</label>
            <input id="koreksi-poin" type="number" inputmode="numeric" name="poin" min="1" max="100000" step="1" required value="{{ old('poin') }}" class="w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface tabular-nums focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
        </div>

        <div class="flex flex-col gap-1">
            <label for="koreksi-alasan" class="text-label-md text-primary-dark">Alasan</label>
            <input id="koreksi-alasan" type="text" name="alasan" minlength="5" maxlength="200" required value="{{ old('alasan') }}" placeholder="Contoh: salah timbang, harusnya 2 kg" class="w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
            <span class="text-body-sm text-on-surface-variant">Pelanggan bisa membaca alasan ini di riwayat poinnya.</span>
        </div>

        <div class="rounded-md bg-mint px-3 py-2.5 flex items-center justify-between gap-3 text-body-md text-on-surface">
            <span>Saldo <span id="koreksi-awal" class="tabular-nums"></span> menjadi</span>
            <span id="koreksi-akhir" class="font-display text-title-md text-primary-dark tabular-nums" aria-live="polite"></span>
        </div>
        <p id="koreksi-galat" class="text-body-sm text-danger {{ $errorKoreksi ? '' : 'hidden' }}" role="alert">{{ $errorKoreksi }}</p>

        <p class="rounded-md bg-cream px-3 py-2 text-body-sm text-on-surface">Hanya poin yang berubah. Berat minyak di Laporan dan uang tunai yang sudah tercatat keluar di kasir tetap sama.</p>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
            <button type="button" data-tutup-koreksi class="px-4 py-2.5 rounded border border-outline text-label-lg text-on-surface hover:bg-mint">Batal</button>
            <button type="submit" id="koreksi-simpan" class="px-6 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark disabled:opacity-60">Simpan Koreksi</button>
        </div>
    </form>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);
            const modal = $('modal-koreksi');
            const form = $('form-koreksi');
            const angka = (n) => n.toLocaleString('id-ID') + ' poin';
            let pembuka = null;
            let saldo = 0;

            function hitung() {
                const poin = parseInt($('koreksi-poin').value, 10) || 0;
                const arah = form.querySelector('[name=arah]:checked')?.value;
                const akhir = arah ? saldo + (arah === 'tambah' ? poin : -poin) : saldo;
                const minus = akhir < 0;
                $('koreksi-akhir').textContent = minus ? 'Tidak cukup' : angka(akhir);
                $('koreksi-akhir').classList.toggle('text-danger', minus);
                $('koreksi-akhir').classList.toggle('text-primary-dark', !minus);
                $('koreksi-simpan').disabled = minus;
            }
            function buka(tombol, lanjut) {
                if (!lanjut) { form.reset(); form.querySelectorAll('[name=arah]').forEach((r) => { r.checked = false; }); $('koreksi-poin').value = ''; $('koreksi-alasan').value = ''; $('koreksi-galat').classList.add('hidden'); }
                pembuka = tombol;
                saldo = Number(tombol.dataset.saldo);
                form.action = tombol.dataset.url;
                $('koreksi-id').value = tombol.dataset.id;
                $('koreksi-nama').textContent = tombol.dataset.nama;
                $('koreksi-awal').textContent = angka(saldo);
                hitung();
                modal.classList.remove('hidden');
                $('koreksi-poin').focus();
            }
            function tutup() {
                modal.classList.add('hidden');
                pembuka?.focus();
            }

            document.querySelectorAll('.tombol-koreksi').forEach((b) => b.addEventListener('click', () => buka(b, false)));
            modal.querySelectorAll('[data-tutup-koreksi]').forEach((b) => b.addEventListener('click', tutup));
            modal.addEventListener('click', (e) => { if (e.target === modal) tutup(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) tutup(); });
            form.addEventListener('input', hitung);
            form.addEventListener('submit', () => { $('koreksi-simpan').disabled = true; });

            const lama = modal.dataset.buka && document.querySelector('.tombol-koreksi[data-id="' + CSS.escape(modal.dataset.buka) + '"]');
            if (lama) buka(lama, true);
        });
    </script>
@endpush
