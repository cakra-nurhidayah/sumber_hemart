@extends('layouts.owner')

{{--
    Pelanggan: cari akun pelanggan lalu atur password (lupa password, aktivasi member walk-in A5). Hanya owner.
    Tidak ada layar Stitch: dirakit dari pola Supplier. ?q= nama / nomor HP, ?status=belum = belum punya password.
--}}

@php
    // Dari PelangganController@index: $pelanggan, $paginator, $q, $belum, $hitung, $minimalTukar
    $inisial = fn (string $nama): string => collect(preg_split('/\s+/', trim($nama)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    $kelasTab = fn (bool $aktif): string => 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-label-md transition-colors duration-state-change '
        . ($aktif ? 'bg-primary border-primary text-white' : 'border-outline text-on-surface hover:bg-mint');
    $kelasAksi = 'inline-flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1 px-1 sm:px-3 py-2 rounded border text-label-sm sm:text-label-md text-center transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary';
@endphp

@section('title', 'Pelanggan — Sumber Hemart')
@section('active_nav', 'pelanggan')
@section('pending_verifications', $pendingVerificationCount ?? 0)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none">
        <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Pelanggan</h1>
        <p class="text-body-md text-mint lg:text-on-surface-variant">Bantu pelanggan yang lupa password, atau member toko yang belum bisa login.</p>
    </header>
@endsection

@section('content')
    <section aria-label="Daftar pelanggan" class="bg-white rounded-md shadow-card flex flex-col">
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-3 px-4 py-3 border-b border-outline-variant">
            <nav aria-label="Saring pelanggan" class="flex flex-wrap gap-2">
                <a href="{{ route('owner.pelanggan', array_filter(['q' => $q])) }}" @if (! $belum) aria-current="page" @endif class="{{ $kelasTab(! $belum) }}">Semua <span class="tabular-nums">{{ $hitung['semua'] }}</span></a>
                <a href="{{ route('owner.pelanggan', array_filter(['q' => $q, 'status' => 'belum'])) }}" @if ($belum) aria-current="page" @endif class="{{ $kelasTab($belum) }}">Belum bisa login <span class="tabular-nums">{{ $hitung['belum'] }}</span></a>
            </nav>
            <form method="GET" action="{{ route('owner.pelanggan') }}" role="search" class="flex gap-2 md:w-96">
                @if ($belum)
                    <input type="hidden" name="status" value="belum">
                @endif
                <label class="relative flex-1 min-w-0">
                    <span class="sr-only">Cari pelanggan</span>
                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
                    <input type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Cari nama atau nomor HP" class="w-full rounded border border-outline bg-white pl-10 pr-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                </label>
                <button type="submit" class="px-4 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">Cari</button>
            </form>
        </header>

        @if (count($pelanggan) === 0)
            <p class="px-4 py-10 text-center text-body-md text-on-surface-variant">
                @if ($q !== '')
                    Pelanggan "{{ $q }}" tidak ditemukan.
                    <a href="{{ route('owner.pelanggan') }}" class="text-label-lg text-primary hover:underline">Tampilkan semua</a>
                @else
                    {{ $belum ? 'Semua pelanggan sudah bisa login.' : 'Belum ada pelanggan.' }}
                @endif
            </p>
        @else
            <ul class="divide-y divide-outline-variant">
                @foreach ($pelanggan as $p)
                    <li class="px-4 py-3 flex flex-wrap items-center gap-x-3 gap-y-2">
                        <span class="w-10 h-10 rounded-full bg-mint text-primary-dark flex items-center justify-center text-label-md font-semibold shrink-0" aria-hidden="true">{{ $inisial($p['nama']) }}</span>
                        <div class="flex-1 min-w-48 flex flex-col gap-0.5">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="text-title-md text-on-surface break-words min-w-0">{{ $p['nama'] }}</span>
                                @unless ($p['punya_password'])
                                    <x-owner.status-badge variant="accent">Belum bisa login</x-owner.status-badge>
                                @endunless
                            </span>
                            <span class="text-body-sm text-on-surface-variant tabular-nums">{{ $p['no_hp'] }} · {{ number_format($p['saldo_poin'], 0, ',', '.') }} poin</span>
                        </div>
                        {{-- HP: tiga tombol sama lebar (ikon di atas teks). Tablet ke atas: sebaris di kanan. --}}
                        <div class="w-full sm:w-auto sm:ml-auto grid grid-cols-3 sm:flex gap-2">
                            {{-- Penukaran dicatat di halaman kasir yang sudah ada (mutasi poin), bukan di sini --}}
                            @if ($p['saldo_poin'] >= $minimalTukar)
                                <a href="{{ route('kasir.minyak-poin', ['tab' => 'tukar', 'member' => $p['id']]) }}" class="{{ $kelasAksi }} border-primary bg-primary text-white hover:bg-primary-dark">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">payments</span>
                                    Tukar Poin
                                </a>
                            @else
                                <button type="button" disabled title="Tukar mulai {{ $minimalTukar }} poin" class="{{ $kelasAksi }} border-outline-variant bg-outline-variant/40 text-on-surface-variant cursor-not-allowed">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">payments</span>
                                    Min. {{ $minimalTukar }} poin
                                </button>
                            @endif
                            <button type="button" class="tombol-koreksi {{ $kelasAksi }} border-primary text-primary hover:bg-cream" data-id="{{ $p['id'] }}" data-nama="{{ $p['nama'] }}" data-saldo="{{ $p['saldo_poin'] }}" data-url="{{ route('owner.pelanggan.poin', $p['id']) }}">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit_note</span>
                                Koreksi Poin
                            </button>
                            <button type="button" class="tombol-password {{ $kelasAksi }} border-primary text-primary hover:bg-cream" data-id="{{ $p['id'] }}" data-nama="{{ $p['nama'] }}" data-hp="{{ $p['no_hp'] }}" data-url="{{ route('owner.pengguna.password', $p['id']) }}">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">key</span>
                                Atur Password
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        <x-owner.paginasi :paginator="$paginator" satuan="pelanggan" />
    </section>

    @include('owner.partials.modal-koreksi-poin')
    @include('owner.partials.modal-password')
@endsection
