<div
    id="proof-lightbox"
    class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="proof-lightbox-title"
>
    <div class="relative w-full max-w-2xl bg-white rounded-md p-3 lg:p-4 shadow-2xl flex flex-col gap-3 max-h-[92vh]">
        <div class="flex items-center justify-between gap-3">
            <h2 id="proof-lightbox-title" class="text-label-lg font-semibold text-primary-dark truncate">
                Pratinjau Bukti Pembayaran
            </h2>
            <button
                type="button"
                id="proof-lightbox-close"
                aria-label="Tutup pratinjau bukti pembayaran"
                class="inline-flex items-center justify-center w-9 h-9 rounded-full text-on-surface-variant hover:bg-mint hover:text-primary-dark transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary shrink-0"
            >
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="flex-1 min-h-0 flex items-center justify-center bg-mint rounded p-2 overflow-hidden">
            <img
                id="proof-lightbox-img"
                src=""
                alt="Pratinjau bukti pembayaran"
                class="max-w-full max-h-[75vh] w-auto object-contain rounded-sm"
            >
        </div>
    </div>
</div>
