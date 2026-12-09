{{--
    Satu baris satuan jual (B3) di dalam kartu varian.
    $v / $s = indeks varian / satuan; berupa placeholder '__V__' / '__S__' saat dipakai di <template>.
    Barcode per satuan (C1): satu kode per baris; kode wajib unik (divalidasi di server).
    Edit Produk: satuan yang sudah tersimpan punya 'id' → tidak dihapus, tapi dinonaktifkan (riwayat penjualan merujuk satuan_id).
--}}
@props([
    'v' => 0,
    's' => 0,
    'satuan' => [],
    'opsiSatuan' => ['eceran', 'rencengan'],
    'removable' => true,
])

@php
    $nama = $satuan['nama'] ?? 'eceran';
    $isEceran = $nama === 'eceran';
    $prefix = "varian[{$v}][satuan][{$s}]";
    $input = 'w-full rounded border border-outline bg-white px-2 py-1.5 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    $mobileLabel = 'sm:sr-only text-label-sm text-on-surface-variant';
    $tersimpan = !empty($satuan['id']);
    $aktif = (int) ($satuan['aktif'] ?? 1) === 1;
@endphp

<div data-aktif="{{ $aktif ? '1' : '0' }}" class="satuan-row data-[aktif=0]:opacity-50 grid grid-cols-2 sm:grid-cols-[minmax(7rem,1fr)_6rem_9rem_minmax(10rem,1.5fr)_2rem] gap-2 sm:gap-3 items-end py-3 sm:py-2">
    {{-- Satuan pertama = satuan utama (harganya tampil di daftar produk) --}}
    <input type="hidden" name="{{ $prefix }}[utama]" value="{{ $s === 0 ? 1 : 0 }}" class="satuan-utama">
    @if ($tersimpan)
        <input type="hidden" name="{{ $prefix }}[id]" value="{{ $satuan['id'] }}">
        <input type="hidden" name="{{ $prefix }}[aktif]" value="{{ $aktif ? 1 : 0 }}" class="satuan-aktif">
    @endif

    <label class="flex flex-col gap-1">
        <span class="{{ $mobileLabel }}">Satuan</span>
        <select name="{{ $prefix }}[nama]" aria-label="Nama satuan" class="satuan-nama {{ $input }}">
            @foreach ($opsiSatuan as $opsi)
                <option value="{{ $opsi }}" @selected($opsi === $nama)>{{ ucfirst($opsi) }}</option>
            @endforeach
        </select>
    </label>

    <label class="flex flex-col gap-1">
        <span class="{{ $mobileLabel }}">Isi (pcs)</span>
        {{-- Eceran = satuan terkecil, isinya selalu 1 (stok disimpan dalam satuan terkecil, D1) --}}
        <input
            type="number"
            name="{{ $prefix }}[isi]"
            min="1"
            required
            value="{{ $satuan['isi'] ?? 1 }}"
            @if ($isEceran) readonly @endif
            aria-label="Isi per satuan"
            class="satuan-isi {{ $input }} tabular-nums read-only:bg-mint read-only:text-on-surface-variant"
        >
    </label>

    <label class="flex flex-col gap-1">
        <span class="{{ $mobileLabel }}">Harga (Rp)</span>
        {{-- Catatan backend: nilai berformat "10.500"; buang titik sebelum validasi integer --}}
        <input
            type="text"
            name="{{ $prefix }}[harga]"
            inputmode="numeric"
            required
            value="{{ isset($satuan['harga']) ? number_format($satuan['harga'], 0, ',', '.') : '' }}"
            placeholder="10.500"
            @if ($tersimpan) data-awal="{{ $satuan['harga'] }}" @endif
            aria-label="Harga jual"
            class="input-rupiah {{ $input }} text-primary-dark tabular-nums"
        >
    </label>

    <label class="flex flex-col gap-1 col-span-2 sm:col-span-1">
        <span class="{{ $mobileLabel }}">Barcode</span>
        <span class="flex items-center gap-1">
            <input
                type="text"
                name="{{ $prefix }}[barcode]"
                value="{{ $satuan['barcode'] ?? '' }}"
                placeholder="8992753101195"
                aria-label="Barcode"
                class="satuan-barcode {{ $input }} font-mono text-mono-sm"
            >
            {{-- Pemindai USB bekerja seperti keyboard: tombol ini memfokuskan kolom lalu pemindai "mengetik" kodenya --}}
            <button
                type="button"
                title="Klik, lalu pindai barcode dengan pemindai"
                aria-label="Pindai barcode"
                class="scan-barcode-btn p-1 rounded bg-white border border-outline text-primary hover:bg-cream shrink-0 transition-colors duration-state-change"
            >
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">qr_code_scanner</span>
            </button>
        </span>
    </label>

    <div class="col-span-2 sm:col-span-1 flex justify-end sm:justify-center">
        @if ($removable && $tersimpan)
            <button
                type="button"
                class="toggle-aktif-satuan inline-flex items-center gap-1 p-1 rounded text-label-md text-on-surface-variant hover:bg-white transition-colors duration-state-change"
                title="Satuan yang sudah tersimpan dinonaktifkan, tidak dihapus"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $aktif ? 'block' : 'undo' }}</span>
                <span class="label-toggle sm:sr-only">{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}</span>
            </button>
        @elseif ($removable)
            <button
                type="button"
                aria-label="Hapus satuan"
                class="remove-satuan-btn inline-flex items-center gap-1 p-1 rounded text-danger hover:bg-danger-container transition-colors duration-state-change"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
                <span class="sm:hidden text-label-md">Hapus satuan</span>
            </button>
        @endif
    </div>
</div>
