{{--
    Kartu satu varian ukuran (B2) beserta satuan jualnya (B3).
    Dipakai di Tambah Produk dan Edit Produk.
    $v = indeks varian; '__V__' saat dipakai di <template>.
    Edit Produk: varian tersimpan punya 'id' → tombol Hapus diganti Nonaktifkan, stok tampil read-only
    (stok hanya berubah lewat Barang Masuk / Opname / transaksi, D2).
--}}
@props([
    'v' => 0,
    'nomor' => 1,
    'varian' => [],
    'opsiSatuan' => ['eceran', 'rencengan'],
])

@php
    $prefix = "varian[{$v}]";
    $satuanList = $varian['satuan'] ?? [['nama' => 'eceran', 'isi' => 1]];
    $label = 'text-label-md text-primary-dark';
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    $tersimpan = !empty($varian['id']);
    $aktif = (int) ($varian['aktif'] ?? 1) === 1;
@endphp

<article
    @if ($tersimpan) id="varian-{{ $varian['id'] }}" @endif
    class="variant-card scroll-mt-6 bg-white rounded-md p-4 sm:p-6 shadow-card border border-outline-variant flex flex-col gap-4 target:border-primary target:ring-2 target:ring-primary-container"
    data-v="{{ $v }}"
    data-aktif="{{ $aktif ? '1' : '0' }}"
>
    @if ($tersimpan)
        <input type="hidden" name="{{ $prefix }}[id]" value="{{ $varian['id'] }}">
        <input type="hidden" name="{{ $prefix }}[aktif]" value="{{ $aktif ? 1 : 0 }}" class="varian-aktif">
    @endif
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant pb-3">
        <div class="flex items-center gap-3 min-w-0">
            <span class="px-3 py-1 rounded-md bg-accent text-on-accent font-display text-title-md truncate">
                Ukuran: <span class="variant-size-badge">{{ ($varian['ukuran'] ?? '') ?: 'Ukuran baru' }}</span>
            </span>
            <span class="variant-number text-label-md text-on-surface-variant shrink-0">Varian #{{ $nomor }}</span>
            @if ($tersimpan)
                {{-- Dibungkus span: class hidden tidak boleh digabung dengan inline-flex milik badge --}}
                <span class="badge-nonaktif {{ $aktif ? 'hidden' : '' }}"><x-owner.status-badge variant="cream">Nonaktif</x-owner.status-badge></span>
            @endif
        </div>
        @if ($tersimpan)
            <button
                type="button"
                class="toggle-aktif-varian inline-flex items-center gap-1 px-2 py-1 rounded text-label-md text-on-surface-variant hover:bg-mint transition-colors duration-state-change"
                title="Varian yang sudah tersimpan dinonaktifkan, tidak dihapus (riwayat transaksi tetap ada)"
            >
                <span class="ikon-toggle material-symbols-outlined text-[18px]" aria-hidden="true">{{ $aktif ? 'block' : 'undo' }}</span>
                <span class="label-toggle">{{ $aktif ? 'Nonaktifkan' : 'Aktifkan lagi' }}</span>
            </button>
        @else
        <button
            type="button"
            class="remove-variant-btn inline-flex items-center gap-1 px-2 py-1 rounded text-label-md text-danger hover:bg-danger-container transition-colors duration-state-change disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent"
            aria-label="Hapus varian"
        >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
            Hapus
        </button>
        @endif
    </header>

    @if ($tersimpan)
        {{-- Info read-only: stok tidak diubah dari form ini --}}
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-md bg-mint px-3 py-2 text-body-sm text-on-surface-variant">
            <span>Stok sekarang: <strong class="font-semibold tabular-nums {{ ($varian['stok'] ?? 0) <= 0 ? 'text-danger' : 'text-on-surface' }}">{{ number_format($varian['stok'] ?? 0, 0, ',', '.') }} pcs</strong></span>
            <span>Harga beli terakhir: <strong class="font-semibold text-on-surface tabular-nums">{{ isset($varian['harga_beli']) ? 'Rp ' . number_format($varian['harga_beli'], 0, ',', '.') . '/pcs' : 'belum ada' }}</strong></span>
            <span class="basis-full sm:basis-auto">Ubah stok lewat <a href="{{ route('owner.barang-masuk') }}" class="font-semibold text-primary hover:underline">Barang Masuk</a> atau <a href="{{ route('owner.opname') }}" class="font-semibold text-primary hover:underline">Opname</a>.</span>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="flex flex-col gap-1">
            <label for="varian-{{ $v }}-ukuran" class="{{ $label }}">Ukuran <span class="text-danger">*</span></label>
            <input
                id="varian-{{ $v }}-ukuran"
                type="text"
                name="{{ $prefix }}[ukuran]"
                required
                value="{{ $varian['ukuran'] ?? '' }}"
                placeholder="500 ml"
                class="variant-size-input {{ $input }} bg-cream text-label-lg text-primary-dark"
            >
        </div>
        <div class="flex flex-col gap-1">
            <label for="varian-{{ $v }}-sku" class="{{ $label }}">SKU <span class="text-danger">*</span></label>
            <input
                id="varian-{{ $v }}-sku"
                type="text"
                name="{{ $prefix }}[sku]"
                required
                value="{{ $varian['sku'] ?? '' }}"
                placeholder="SH-SMB-0011"
                class="{{ $input }} font-mono text-mono-sm uppercase"
            >
        </div>
        <div class="flex flex-col gap-1">
            <label for="varian-{{ $v }}-stok-minimum" class="{{ $label }}">Stok Minimum</label>
            <input
                id="varian-{{ $v }}-stok-minimum"
                type="number"
                name="{{ $prefix }}[stok_minimum]"
                min="0"
                value="{{ $varian['stok_minimum'] ?? '' }}"
                placeholder="10"
                class="{{ $input }} tabular-nums"
            >
        </div>
        <div class="flex flex-col gap-1">
            <label for="varian-{{ $v }}-berat" class="{{ $label }}">Berat (gram)</label>
            <input
                id="varian-{{ $v }}-berat"
                type="number"
                name="{{ $prefix }}[berat_gram]"
                min="0"
                value="{{ $varian['berat_gram'] ?? '' }}"
                placeholder="520"
                class="{{ $input }} tabular-nums"
            >
        </div>
    </div>

    {{-- Satuan Jual --}}
    <div class="flex flex-col gap-2 bg-mint rounded-md p-3 border border-outline-variant">
        <h3 class="text-label-lg text-primary-dark">Satuan Jual</h3>

        <div class="hidden sm:grid sm:grid-cols-[minmax(7rem,1fr)_6rem_9rem_minmax(10rem,1.5fr)_2rem] gap-3 border-b border-outline-variant pb-1" aria-hidden="true">
            <span class="text-label-sm text-on-surface-variant">Satuan</span>
            <span class="text-label-sm text-on-surface-variant">Isi (pcs)</span>
            <span class="text-label-sm text-on-surface-variant">Harga (Rp)</span>
            <span class="text-label-sm text-on-surface-variant">Barcode</span>
            <span></span>
        </div>

        <div class="satuan-list divide-y divide-outline-variant" data-next-s="{{ count($satuanList) }}">
            @foreach ($satuanList as $s => $satuan)
                <x-owner.satuan-form-row
                    :v="$v"
                    :s="$s"
                    :satuan="$satuan"
                    :opsi-satuan="$opsiSatuan"
                    :removable="$s > 0"
                />
            @endforeach
        </div>

        <div>
            <button
                type="button"
                class="add-satuan-btn inline-flex items-center gap-1 px-3 py-1 rounded bg-white border border-primary text-primary text-label-md hover:bg-cream transition-colors duration-state-change"
            >
                + Tambah Satuan
            </button>
        </div>
    </div>
</article>
