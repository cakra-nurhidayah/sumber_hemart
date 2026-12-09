<div
    id="reject-modal"
    class="hidden fixed inset-0 z-50 bg-black/50 flex items-end lg:items-center justify-center lg:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="reject-modal-title"
>
    <div class="w-full max-w-2xl lg:max-w-md bg-white rounded-t-lg lg:rounded-md max-h-[85vh] overflow-y-auto p-5 lg:p-6 shadow-2xl flex flex-col gap-4">
        <div class="flex items-start justify-between gap-3">
            <div class="flex flex-col gap-0.5 min-w-0">
                <h2 id="reject-modal-title" class="font-display text-headline-md font-bold text-primary-dark">
                    Tolak Bukti Pembayaran
                </h2>
                <p id="reject-modal-subtitle" class="text-body-sm text-on-surface-variant truncate">
                    -
                </p>
            </div>
            <button
                type="button"
                id="reject-modal-close"
                aria-label="Tutup dialog penolakan"
                class="inline-flex items-center justify-center w-8 h-8 rounded-full text-on-surface-variant hover:bg-mint hover:text-primary-dark transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary shrink-0"
            >
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
        </div>

        {{-- TODO backend: route verifikasi tolak --}}
        <form id="reject-modal-form" method="POST" action="#" class="flex flex-col gap-4">
            @csrf
            <input type="hidden" name="pembayaran_id" id="reject-pembayaran-id" value="">

            <div class="flex flex-col gap-1.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="reject-alasan-tolak" class="text-label-md font-semibold text-primary-dark">
                        Alasan penolakan <span class="text-danger">*</span>
                    </label>
                    <span id="reject-char-count" class="text-label-sm text-on-surface-variant tabular-nums">0/255</span>
                </div>
                <textarea
                    id="reject-alasan-tolak"
                    name="alasan_tolak"
                    rows="3"
                    maxlength="255"
                    required
                    placeholder="Contoh: Nominal transfer tidak sesuai total tagihan"
                    class="w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                ></textarea>
                <p id="reject-error-msg" class="hidden text-body-sm text-danger font-medium">
                    Alasan penolakan wajib diisi.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <button
                    type="button"
                    id="reject-modal-cancel"
                    class="px-3 py-2 rounded bg-white text-on-surface border border-outline text-label-lg font-semibold transition-colors duration-state-change hover:bg-mint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    id="reject-submit-btn"
                    disabled
                    class="px-3 py-2 rounded bg-danger text-white text-label-lg font-semibold transition-opacity duration-state-change hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    Konfirmasi Tolak
                </button>
            </div>
        </form>
    </div>
</div>
