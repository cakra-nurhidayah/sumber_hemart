{{--
    Kartu satu bagian pengaturan = satu form.
    - Desktop (lg+): field selalu bisa diedit, tombol Simpan selalu tampil (Stitch "Pengaturan Toko Desktop").
    - HP/tablet: field terkunci (readonly) sampai tombol "Edit" ditekan (Stitch "Pengaturan Toko mobile");
      tombol Batal + Simpan muncul saat mode edit. Logika kunci ada di script halaman pengaturan.
--}}
@props([
    'id',
    'judul',
    'ikon',
    'deskripsi' => null,
    'action' => '#',
    'method' => 'PUT',
    'multipart' => false,
])

<section id="{{ $id }}" aria-labelledby="{{ $id }}-judul" class="kartu-pengaturan scroll-mt-6 bg-white rounded-md shadow-card">
    <form
        method="POST"
        action="{{ $action }}"
        @if ($multipart) enctype="multipart/form-data" @endif
        class="form-pengaturan p-4 lg:p-6 flex flex-col gap-4"
    >
        @csrf
        @if (strtoupper($method) !== 'POST')
            @method($method)
        @endif

        <header class="flex items-start justify-between gap-3 border-b border-outline-variant pb-3">
            <div class="flex items-start gap-2 min-w-0">
                <span class="material-symbols-outlined text-[20px] text-primary mt-0.5 shrink-0" aria-hidden="true">{{ $ikon }}</span>
                <div class="flex flex-col gap-0.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="{{ $id }}-judul" class="font-display text-title-md lg:text-headline-md text-primary-dark">{{ $judul }}</h2>
                        <span class="tanda-ubah hidden"><x-owner.status-badge variant="accent">Belum disimpan</x-owner.status-badge></span>
                    </div>
                    @if ($deskripsi)
                        <p class="text-body-sm text-on-surface-variant">{{ $deskripsi }}</p>
                    @endif
                </div>
            </div>
            <button type="button" class="tombol-edit lg:hidden inline-flex items-center gap-1 px-3 py-2 rounded border border-primary text-label-md text-primary hover:bg-mint hover:text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary shrink-0" aria-label="Edit {{ $judul }}">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>
                Edit
            </button>
        </header>

        {{ $slot }}

        <footer class="footer-simpan hidden lg:flex items-center justify-end gap-2 pt-3 border-t border-outline-variant">
            <button type="button" class="tombol-batal lg:hidden flex-1 px-4 py-2.5 rounded bg-white text-on-surface border border-outline text-label-lg transition-colors duration-state-change hover:bg-mint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                Batal
            </button>
            <button type="submit" class="tombol-simpan flex-1 lg:flex-none inline-flex items-center justify-center gap-1.5 px-6 py-2.5 rounded bg-primary text-white text-label-lg transition-colors duration-state-change ease-state-change hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-40 disabled:cursor-not-allowed">
                Simpan
            </button>
        </footer>
    </form>
</section>
