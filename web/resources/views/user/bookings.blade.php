@extends('layouts.user', ['title' => 'Pendaftaran Saya'])

@section('content')
@php
    $statusLabels = [
        'menunggu_bayar' => 'Menunggu pembayaran',
        'terdaftar' => 'Terdaftar & lunas',
        'dibatalkan' => 'Dibatalkan',
        'kadaluarsa' => 'Kedaluwarsa',
    ];
    $statusColors = [
        'menunggu_bayar' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'terdaftar' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'dibatalkan' => 'bg-rose-50 text-rose-800 ring-rose-200',
        'kadaluarsa' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
    $statusCounts = [
        'all' => $registrations->count(),
        'menunggu_bayar' => $registrations->where('status', 'menunggu_bayar')->count(),
        'terdaftar' => $registrations->where('status', 'terdaftar')->count(),
        'dibatalkan' => $registrations->where('status', 'dibatalkan')->count(),
        'kadaluarsa' => $registrations->where('status', 'kadaluarsa')->count(),
    ];
@endphp

<div class="space-y-7">
    <section class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-br from-[#005da6] via-[#087bb8] to-[#11a7c7] px-6 py-7 text-white shadow-lg shadow-sky-900/10 sm:px-8 sm:py-9">
        <div class="absolute -right-10 -top-20 h-64 w-64 rounded-full border-[28px] border-white/10"></div>
        <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-sky-100">Perjalanan Anda</p>
                <h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">Reservasi saya</h1>
                <p class="mt-2 max-w-xl text-sm leading-6 text-white/85">Lihat status pendaftaran dan buka detail untuk melanjutkan pembayaran atau mengakses e-tiket.</p>
            </div>
            <a href="{{ route('user.dashboard') }}#trips" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-bold text-[#005da6] transition hover:bg-sky-50">
                <span class="material-symbols-outlined text-lg">add</span>
                Cari trip
            </a>
        </div>
    </section>

    <section aria-label="Ringkasan reservasi" class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
        @foreach([
            ['label' => 'Total reservasi', 'value' => $statusCounts['all'], 'icon' => 'confirmation_number', 'color' => 'text-[#005da6]', 'bg' => 'bg-sky-50'],
            ['label' => 'Menunggu pembayaran', 'value' => $statusCounts['menunggu_bayar'], 'icon' => 'schedule', 'color' => 'text-amber-600', 'bg' => 'bg-amber-50'],
            ['label' => 'Terdaftar & lunas', 'value' => $statusCounts['terdaftar'], 'icon' => 'task_alt', 'color' => 'text-emerald-600', 'bg' => 'bg-emerald-50'],
            ['label' => 'Dibatalkan / kedaluwarsa', 'value' => $statusCounts['dibatalkan'] + $statusCounts['kadaluarsa'], 'icon' => 'info', 'color' => 'text-rose-600', 'bg' => 'bg-rose-50'],
        ] as $stat)
            <article class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl {{ $stat['bg'] }} {{ $stat['color'] }}">
                    <span class="material-symbols-outlined">{{ $stat['icon'] }}</span>
                </span>
                <p class="mt-4 text-2xl font-extrabold text-slate-900">{{ $stat['value'] }}</p>
                <p class="mt-1 text-xs font-medium text-slate-500">{{ $stat['label'] }}</p>
            </article>
        @endforeach
    </section>

    @if($registrations->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <span class="material-symbols-outlined text-5xl text-slate-300">confirmation_number</span>
            <h2 class="mt-3 text-lg font-extrabold text-slate-800">Belum ada reservasi</h2>
            <p class="mt-1 text-sm text-slate-500">Pilih perjalanan dari katalog untuk mulai merencanakan petualangan Anda.</p>
            <a href="{{ route('user.dashboard') }}#trips" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#005da6] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#004882]">
                Jelajahi trip
                <span class="material-symbols-outlined text-base">arrow_forward</span>
            </a>
        </section>
    @else
        <section class="space-y-5">
            <div class="flex flex-col gap-4">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900">Semua reservasi</h2>
                    <p class="mt-1 text-sm text-slate-500">Gunakan pencarian atau status untuk menemukan reservasi.</p>
                </div>
                <label class="relative block w-full md:max-w-md">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-lg text-slate-400">search</span>
                    <input id="booking-search" type="search" placeholder="Cari nama trip, tujuan, atau kode"
                           class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-4 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#005da6] focus:outline-none focus:ring-2 focus:ring-[#005da6]/15"
                           aria-label="Cari reservasi">
                </label>
            </div>

            <nav id="booking-filters" aria-label="Filter status reservasi" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                @foreach([
                    'all' => 'Semua',
                    'menunggu_bayar' => 'Menunggu pembayaran',
                    'terdaftar' => 'Terdaftar',
                    'dibatalkan' => 'Dibatalkan',
                    'kadaluarsa' => 'Kedaluwarsa',
                ] as $filter => $label)
                    <button type="button" data-filter="{{ $filter }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            class="booking-filter inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-xs font-bold transition {{ $loop->first ? 'border-[#005da6] bg-[#005da6] text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                        {{ $label }}
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $loop->first ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $statusCounts[$filter] }}</span>
                    </button>
                @endforeach
            </nav>

            <div id="booking-list" class="grid gap-4">
                @foreach($registrations as $reg)
                    @php
                        $trip = $reg->tripPackage;
                        $searchText = Str::lower(($reg->registration_code ?? '') . ' ' . ($trip->title ?? '') . ' ' . ($trip->destination ?? ''));
                    @endphp
                    <article data-booking-card data-status="{{ $reg->status }}" data-search="{{ $searchText }}"
                             class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition hover:shadow-md">
                        <div class="grid sm:grid-cols-[200px_minmax(0,1fr)]">
                            <div class="relative min-h-44 bg-slate-100 sm:min-h-full">
                                @if($trip?->cover_image)
                                    <img src="{{ Str::startsWith($trip->cover_image, ['http://', 'https://']) ? $trip->cover_image : asset('storage/' . $trip->cover_image) }}"
                                         alt="{{ $trip->title }}" class="absolute inset-0 h-full w-full object-cover">
                                @else
                                    <div class="absolute inset-0 flex items-center justify-center text-slate-300">
                                        <span class="material-symbols-outlined text-5xl">landscape</span>
                                    </div>
                                @endif
                                @if($trip?->category)
                                    <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-slate-700 shadow-sm">{{ $trip->category->name }}</span>
                                @endif
                            </div>
                            <div class="min-w-0 p-5 sm:p-6">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-mono text-xs font-bold tracking-wide text-[#005da6]">{{ $reg->registration_code }}</p>
                                        <h3 class="mt-1 text-lg font-extrabold leading-snug text-slate-900">{{ $trip->title ?? 'Trip' }}</h3>
                                        <p class="mt-1 flex items-center gap-1 text-sm text-slate-500">
                                            <span class="material-symbols-outlined text-base">location_on</span>
                                            {{ $trip->destination ?? '-' }}
                                        </p>
                                    </div>
                                    <span class="inline-flex shrink-0 rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset {{ $statusColors[$reg->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                        {{ $statusLabels[$reg->status] ?? $reg->status }}
                                    </span>
                                </div>

                                <div class="mt-4 grid gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-3">
                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Jadwal perjalanan</p>
                                        <p class="mt-1 font-semibold text-slate-700">{{ $trip?->departure_date?->format('d M Y') ?? '-' }}{{ $trip?->return_date ? ' — ' . $trip->return_date->format('d M Y') : '' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Total pembayaran</p>
                                        <p class="mt-1 font-extrabold text-slate-800">Rp {{ number_format($reg->amount, 0, ',', '.') }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Tanggal reservasi</p>
                                        <p class="mt-1 font-semibold text-slate-700">{{ $reg->created_at?->format('d M Y') ?? '-' }}</p>
                                    </div>
                                </div>

                                @if($reg->status === 'menunggu_bayar' && $reg->expires_at?->isFuture())
                                    <p class="mt-3 flex items-center gap-1.5 text-xs font-medium text-amber-700">
                                        <span class="material-symbols-outlined text-base">schedule</span>
                                        Batas pembayaran {{ $reg->expires_at->format('d M Y, H:i') }}
                                    </p>
                                @endif

                                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-xs text-slate-500">Detail pembayaran dan status lengkap tersedia di halaman reservasi.</p>
                                    <div class="flex flex-wrap gap-2">
                                        @if($reg->status === 'terdaftar')
                                            <a href="{{ route('user.bookings.ticket', $reg) }}" target="_blank" rel="noopener"
                                               class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                                                <span class="material-symbols-outlined text-base">confirmation_number</span>
                                                E-tiket
                                            </a>
                                        @endif
                                        <a href="{{ route('user.bookings.show', $reg) }}"
                                           class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#005da6] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#004882]">
                                            {{ $reg->status === 'menunggu_bayar' ? 'Lihat detail & bayar' : 'Detail reservasi' }}
                                            <span class="material-symbols-outlined text-base">arrow_forward</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div id="booking-no-results" hidden class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                <span class="material-symbols-outlined text-4xl text-slate-300">search_off</span>
                <h3 class="mt-2 font-bold text-slate-800">Tidak ada reservasi yang cocok</h3>
                <p class="mt-1 text-sm text-slate-500">Coba kata kunci atau status lain.</p>
            </div>
        </section>
    @endif
</div>

@if($registrations->isNotEmpty())
    <script>
        (() => {
            const searchInput = document.getElementById('booking-search');
            const cards = Array.from(document.querySelectorAll('[data-booking-card]'));
            const filters = Array.from(document.querySelectorAll('.booking-filter'));
            const noResults = document.getElementById('booking-no-results');
            let activeFilter = 'all';

            const updateBookings = () => {
                const search = searchInput.value.trim().toLocaleLowerCase();
                let visibleCount = 0;

                cards.forEach((card) => {
                    const matchesFilter = activeFilter === 'all' || card.dataset.status === activeFilter;
                    const matchesSearch = card.dataset.search.includes(search);
                    card.hidden = !matchesFilter || !matchesSearch;
                    if (!card.hidden) visibleCount += 1;
                });

                noResults.hidden = visibleCount > 0;
            };

            filters.forEach((button) => {
                button.addEventListener('click', () => {
                    activeFilter = button.dataset.filter;
                    filters.forEach((filter) => {
                        const selected = filter === button;
                        filter.setAttribute('aria-pressed', selected ? 'true' : 'false');
                        filter.classList.toggle('border-[#005da6]', selected);
                        filter.classList.toggle('bg-[#005da6]', selected);
                        filter.classList.toggle('text-white', selected);
                        filter.classList.toggle('border-slate-200', !selected);
                        filter.classList.toggle('bg-white', !selected);
                        filter.classList.toggle('text-slate-600', !selected);
                        const count = filter.querySelector('span');
                        count.classList.toggle('bg-white/20', selected);
                        count.classList.toggle('text-white', selected);
                        count.classList.toggle('bg-slate-100', !selected);
                        count.classList.toggle('text-slate-500', !selected);
                    });
                    updateBookings();
                });
            });

            searchInput.addEventListener('input', updateBookings);
        })();
    </script>
@endif
@endsection
