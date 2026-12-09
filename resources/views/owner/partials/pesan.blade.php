{{-- Pesan sukses (session 'sukses') dan daftar error validasi untuk semua halaman owner. Dipasang di layouts.owner. --}}
@if (session('sukses'))
    <div role="status" class="flex items-start gap-2 rounded-md bg-primary-container text-on-primary-container px-4 py-3 text-body-md shadow-card">
        <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">check_circle</span>
        <span>{{ session('sukses') }}</span>
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="flex items-start gap-2 rounded-md bg-danger-container text-on-danger-container px-4 py-3 text-body-md shadow-card">
        <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">error</span>
        <div class="flex flex-col gap-1 min-w-0">
            <span class="font-semibold">Belum bisa disimpan. Periksa lagi:</span>
            <ul class="list-disc pl-5">
                @foreach (array_slice($errors->all(), 0, 8) as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
                @if (count($errors->all()) > 8)
                    <li>dan {{ count($errors->all()) - 8 }} masalah lain.</li>
                @endif
            </ul>
        </div>
    </div>
@endif
