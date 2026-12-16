{{--
    Modal "Atur Password" (dipakai Pelanggan + Akun Staf di Pengaturan).
    Tombol pembuka: class "tombol-password" dengan data-id, data-nama, data-hp, data-url.
    Password acak dibuat di browser, dikirim sekali, disimpan sebagai hash. Server tidak pernah menampilkannya lagi.
--}}
@php $errorPassword = $errors->getBag('aturPassword')->first(); @endphp
<div id="modal-password" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-password" data-buka="{{ $errorPassword ? old('pengguna_id') : '' }}">
    <form id="form-password" method="POST" action="" class="w-full sm:max-w-md max-h-[92dvh] overflow-y-auto bg-white rounded-t-lg sm:rounded-md p-5 shadow-header flex flex-col gap-4">
        @csrf
        @method('PUT')
        {{-- Hanya untuk membuka lagi modal kalau validasi gagal; server memakai id dari URL --}}
        <input type="hidden" name="pengguna_id" id="password-id">
        <div class="flex items-start justify-between gap-2">
            <div class="flex flex-col gap-0.5 min-w-0">
                <h2 id="judul-password" class="font-display text-headline-md text-primary-dark">Atur Password</h2>
                <p class="text-body-md text-on-surface break-words"><span id="password-nama" class="font-medium"></span> · <span id="password-hp" class="tabular-nums whitespace-nowrap"></span></p>
            </div>
            <button type="button" data-tutup-password class="p-1 rounded-full text-on-surface-variant hover:bg-mint" aria-label="Tutup">
                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="flex flex-col gap-1">
            <label for="password-baru" class="text-label-md text-primary-dark">Password baru</label>
            <div class="flex gap-2">
                <input id="password-baru" type="text" name="password" required minlength="8" maxlength="72" autocomplete="off" autocapitalize="none" spellcheck="false" class="flex-1 min-w-0 rounded border border-outline bg-white px-3 py-2 font-mono text-body-md text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                <button type="button" id="password-acak" class="p-2 rounded border border-outline text-primary hover:bg-mint" aria-label="Buat password acak lain" title="Buat password acak lain">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">refresh</span>
                </button>
                <button type="button" id="password-salin" class="inline-flex items-center gap-1 px-3 py-2 rounded border border-outline text-label-md text-primary hover:bg-mint">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">content_copy</span><span id="password-salin-teks">Salin</span>
                </button>
            </div>
            <span class="text-body-sm text-on-surface-variant">Minimal 8 karakter. Salin dulu, setelah disimpan password ini tidak bisa dilihat lagi.</span>
            @if ($errorPassword)
                <p class="text-body-sm text-danger" role="alert">{{ $errorPassword }}</p>
            @endif
        </div>

        <p class="rounded-md bg-cream px-3 py-2 text-body-sm text-on-surface">
            Pastikan yang meminta memang pemilik akun, lalu kirim password <strong>hanya ke nomor di atas</strong>. Akun ini akan keluar dari semua perangkat.
        </p>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
            <button type="button" data-tutup-password class="px-4 py-2.5 rounded border border-outline text-label-lg text-on-surface hover:bg-mint">Batal</button>
            <button type="submit" id="password-simpan" class="px-6 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark disabled:opacity-60">Simpan Password</button>
        </div>
    </form>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);
            const modal = $('modal-password');
            let pembuka = null;

            // Tanpa huruf/angka yang mirip (i, l, o, 0, 1) supaya mudah diketik ulang
            function acak() {
                const huruf = 'abcdefghjkmnpqrstuvwxyz23456789';
                let hasil = '';
                while (hasil.length < 10) {
                    const n = crypto.getRandomValues(new Uint8Array(1))[0];
                    if (n < 248) hasil += huruf[n % 31]; // 248 = 31 × 8, supaya peluang tiap huruf sama
                }
                $('password-baru').value = hasil;
            }
            function buka(tombol) {
                pembuka = tombol;
                $('form-password').action = tombol.dataset.url;
                $('password-id').value = tombol.dataset.id;
                $('password-nama').textContent = tombol.dataset.nama;
                $('password-hp').textContent = tombol.dataset.hp;
                acak();
                modal.classList.remove('hidden');
                $('password-salin').focus();
            }
            function tutup() {
                modal.classList.add('hidden');
                $('password-baru').value = '';
                pembuka?.focus();
            }

            document.querySelectorAll('.tombol-password').forEach((b) => b.addEventListener('click', () => buka(b)));
            modal.querySelectorAll('[data-tutup-password]').forEach((b) => b.addEventListener('click', tutup));
            modal.addEventListener('click', (e) => { if (e.target === modal) tutup(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) tutup(); });
            $('password-acak').addEventListener('click', acak);
            $('password-salin').addEventListener('click', async function () {
                const input = $('password-baru');
                let ok = true;
                // clipboard hanya ada di https/localhost; cadangannya pilih teks lalu salin cara lama
                try { await navigator.clipboard.writeText(input.value); }
                catch (e) { input.select(); ok = document.execCommand('copy'); }
                $('password-salin-teks').textContent = ok ? 'Tersalin' : 'Salin manual';
                setTimeout(() => { $('password-salin-teks').textContent = 'Salin'; }, 2000);
            });
            $('form-password').addEventListener('submit', () => { $('password-simpan').disabled = true; });

            const lama = modal.dataset.buka && document.querySelector('.tombol-password[data-id="' + CSS.escape(modal.dataset.buka) + '"]');
            if (lama) buka(lama);
        });
    </script>
@endpush
