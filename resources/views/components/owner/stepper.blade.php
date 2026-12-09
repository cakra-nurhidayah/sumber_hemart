{{--
    Stepper wizard. $langkah = [['judul' => '...', 'keterangan' => '...'], ...], $aktif = nomor langkah aktif (mulai 1).
--}}
@props([
    'langkah' => [],
    'aktif' => 1,
    'label' => 'Tahapan',
])

<section aria-label="{{ $label }}" {{ $attributes->merge(['class' => 'bg-white rounded-md p-3 sm:p-4 shadow-card']) }}>
    <ol class="grid gap-2 sm:gap-3 items-start" style="grid-template-columns: repeat({{ count($langkah) }}, minmax(0, 1fr));">
        @foreach ($langkah as $i => $item)
            @php
                $nomor = $i + 1;
                $status = $nomor < $aktif ? 'selesai' : ($nomor === $aktif ? 'aktif' : 'berikutnya');
            @endphp
            <li @if ($status === 'aktif') aria-current="step" @endif class="flex flex-col sm:flex-row items-center sm:items-center gap-1 sm:gap-2 text-center sm:text-left min-w-0">
                @if ($status === 'selesai')
                    <span class="w-8 h-8 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check</span>
                        <span class="sr-only">Selesai:</span>
                    </span>
                @elseif ($status === 'aktif')
                    <span class="w-8 h-8 rounded-full bg-primary text-white text-label-md flex items-center justify-center shrink-0 tabular-nums">{{ $nomor }}</span>
                @else
                    <span class="w-8 h-8 rounded-full bg-mint text-on-surface-variant border border-outline text-label-md flex items-center justify-center shrink-0 tabular-nums">{{ $nomor }}</span>
                @endif

                <div class="flex flex-col min-w-0">
                    <span class="{{ $status === 'aktif' ? 'text-label-lg text-primary-dark' : ($status === 'selesai' ? 'text-label-md text-primary-dark' : 'text-label-md text-on-surface-variant') }}">
                        {{ $nomor }}. {{ $item['judul'] }}
                    </span>
                    <span class="hidden sm:block text-body-sm {{ $status === 'aktif' ? 'text-primary-dark' : 'text-on-surface-variant' }}">{{ $item['keterangan'] }}</span>
                </div>
            </li>
        @endforeach
    </ol>
</section>
