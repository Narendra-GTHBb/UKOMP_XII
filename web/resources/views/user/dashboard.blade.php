@extends('layouts.user', ['title' => 'Dashboard'])

@section('content')
@php
    $registrationStatusLabels = [
        'menunggu_bayar' => 'Menunggu pembayaran',
        'terdaftar' => 'Terdaftar & lunas',
        'dibatalkan' => 'Dibatalkan',
        'kadaluarsa' => 'Kedaluwarsa',
    ];
    $registrationStatusColors = [
        'menunggu_bayar' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'terdaftar' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'dibatalkan' => 'bg-rose-50 text-rose-800 ring-rose-200',
        'kadaluarsa' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
@endphp

<div class="space-y-8">
    <section class="relative overflow-hidden rounded-[1.75rem] bg-gradient-to-br from-[#005da6] via-[#087bb8] to-[#11a7c7] p-6 text-white shadow-lg shadow-sky-900/10 sm:p-9">
        <div class="absolute -right-16 -top-20 h-72 w-72 rounded-full border-[32px] border-white/10"></div>
        <div class="absolute -bottom-24 right-24 h-52 w-52 rounded-full bg-white/10 blur-2xl"></div>
        <div class="relative z-10 max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-sky-100">Dashboard Tripwise</p>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-4xl">Halo, {{ Auth::user()->name }}</h1>
            <p class="mt-3 max-w-xl text-sm leading-6 text-white/85 sm:text-base">
                Pantau reservasi Anda dan temukan perjalanan berikutnya.
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="#trips" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#005da6] transition hover:bg-sky-50">
                    <span class="material-symbols-outlined text-lg">explore</span>
                    Jelajahi trip
                </a>
                <a href="{{ route('user.bookings') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/35 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/20">
                    <span class="material-symbols-outlined text-lg">confirmation_number</span>
                    Reservasi saya
                </a>
            </div>
        </div>
        <img src="{{ asset('images/tripwise-mark.svg') }}?v=2" alt="" class="absolute bottom-1 right-4 hidden h-40 w-40 brightness-0 invert opacity-10 sm:block">
    </section>

    <section aria-label="Ringkasan akun" class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
        @foreach([
            ['label' => 'Trip ditemukan', 'value' => $tripCount, 'icon' => 'luggage', 'color' => 'text-[#005da6]', 'bg' => 'bg-sky-50'],
            ['label' => 'Total reservasi', 'value' => $myRegistrations, 'icon' => 'confirmation_number', 'color' => 'text-indigo-600', 'bg' => 'bg-indigo-50'],
            ['label' => 'Menunggu bayar', 'value' => $pendingPayments, 'icon' => 'schedule', 'color' => 'text-amber-600', 'bg' => 'bg-amber-50'],
            ['label' => 'Terdaftar & lunas', 'value' => $confirmedTrips, 'icon' => 'task_alt', 'color' => 'text-emerald-600', 'bg' => 'bg-emerald-50'],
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

    <section class="grid gap-5 lg:grid-cols-[1.4fr_0.9fr]">
        <article class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Rencana perjalanan</p>
                    <h2 class="mt-1 text-lg font-extrabold text-slate-900">Trip terdekat Anda</h2>
                </div>
                <span class="material-symbols-outlined text-2xl text-sky-600">near_me</span>
            </div>
            @if($upcomingRegistration && $upcomingRegistration->tripPackage)
                @php($upcomingTrip = $upcomingRegistration->tripPackage)
                <div class="grid sm:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
                    <div class="relative min-h-48 bg-slate-100 sm:min-h-60">
                        @if($upcomingTrip->cover_image)
                            <img src="{{ Str::startsWith($upcomingTrip->cover_image, ['http://', 'https://']) ? $upcomingTrip->cover_image : asset('storage/' . $upcomingTrip->cover_image) }}"
                                 alt="{{ $upcomingTrip->title }}" class="absolute inset-0 h-full w-full object-cover">
                        @else
                            <div class="absolute inset-0 flex items-center justify-center text-slate-300">
                                <span class="material-symbols-outlined text-6xl">landscape</span>
                            </div>
                        @endif
                        <span class="absolute left-4 top-4 inline-flex rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset {{ $registrationStatusColors[$upcomingRegistration->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                            {{ $registrationStatusLabels[$upcomingRegistration->status] ?? $upcomingRegistration->status }}
                        </span>
                    </div>
                    <div class="flex flex-col justify-between p-5 sm:p-6">
                        <div>
                            <p class="text-xs font-semibold text-slate-500">{{ $upcomingTrip->destination }}</p>
                            <h3 class="mt-1 text-xl font-extrabold leading-snug text-slate-900">{{ $upcomingTrip->title }}</h3>
                            <div class="mt-4 space-y-3 text-sm text-slate-600">
                                <p class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-lg text-[#005da6]">calendar_month</span>
                                    <span>{{ $upcomingTrip->departure_date?->format('d M Y') ?? '-' }}{{ $upcomingTrip->return_date ? ' — ' . $upcomingTrip->return_date->format('d M Y') : '' }}</span>
                                </p>
                                <p class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-lg text-[#005da6]">confirmation_number</span>
                                    <span class="font-mono text-xs">{{ $upcomingRegistration->registration_code }}</span>
                                </p>
                            </div>
                        </div>
                        <div class="mt-5 flex flex-wrap gap-2">
                            <a href="{{ route('user.bookings.show', $upcomingRegistration) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#005da6] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#004882]">
                                {{ $upcomingRegistration->status === 'menunggu_bayar' ? 'Lihat detail & bayar' : 'Lihat reservasi' }}
                                <span class="material-symbols-outlined text-base">arrow_forward</span>
                            </a>
                            @if($upcomingRegistration->status === 'terdaftar')
                                <a href="{{ route('user.bookings.ticket', $upcomingRegistration) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                                    <span class="material-symbols-outlined text-base">confirmation_number</span>
                                    E-tiket
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="px-6 py-10 text-center">
                    <span class="material-symbols-outlined text-4xl text-slate-300">explore</span>
                    <h3 class="mt-2 font-bold text-slate-800">Belum ada trip mendatang</h3>
                    <p class="mt-1 text-sm text-slate-500">Pilih perjalanan yang cocok dan reservasi dari katalog.</p>
                    <a href="#trips" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-[#005da6] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#004882]">
                        Jelajahi trip
                        <span class="material-symbols-outlined text-base">arrow_downward</span>
                    </a>
                </div>
            @endif
        </article>

        <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Aktivitas akun</p>
                    <h2 class="mt-1 text-lg font-extrabold text-slate-900">Reservasi terbaru</h2>
                </div>
                <a href="{{ route('user.bookings') }}" class="text-xs font-bold text-[#005da6] hover:underline">Lihat semua</a>
            </div>
            @forelse($recentRegistrations as $registration)
                <a href="{{ route('user.bookings.show', $registration) }}" class="mt-4 flex items-start gap-3 border-b border-slate-100 pb-4 last:border-0 last:pb-0">
                    <span class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $registration->status === 'terdaftar' ? 'bg-emerald-50 text-emerald-600' : ($registration->status === 'menunggu_bayar' ? 'bg-amber-50 text-amber-600' : 'bg-slate-100 text-slate-500') }}">
                        <span class="material-symbols-outlined text-lg">{{ $registration->status === 'terdaftar' ? 'task_alt' : ($registration->status === 'menunggu_bayar' ? 'schedule' : 'receipt_long') }}</span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-bold text-slate-800">{{ $registration->tripPackage?->title ?? 'Trip' }}</span>
                        <span class="mt-1 block text-xs text-slate-500">{{ $registrationStatusLabels[$registration->status] ?? $registration->status }}</span>
                    </span>
                    <span class="material-symbols-outlined text-lg text-slate-400">chevron_right</span>
                </a>
            @empty
                <div class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">
                    Reservasi Anda akan muncul di sini setelah mendaftar trip.
                </div>
            @endforelse
        </article>
    </section>

    <section id="trips" class="scroll-mt-24 space-y-5">
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#005da6]">Temukan perjalanan</p>
                <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Jelajahi open trip</h2>
                <p class="mt-1 text-sm text-slate-500">Pilih destinasi dan jadwal yang sesuai dengan rencana Anda.</p>
            </div>
            <form action="{{ route('user.dashboard') }}" method="GET" class="flex w-full items-center gap-2 md:max-w-md">
                @if(request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <label for="trip-search" class="sr-only">Cari destinasi atau nama trip</label>
                <div class="relative min-w-0 flex-1">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-lg text-slate-400">search</span>
                    <input id="trip-search" type="search" name="search" value="{{ request('search') }}"
                           placeholder="Cari destinasi atau nama trip"
                           class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#005da6] focus:outline-none focus:ring-2 focus:ring-[#005da6]/15">
                </div>
                <button type="submit" class="rounded-xl bg-[#005da6] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#004882]">Cari</button>
                @if(request()->filled('search'))
                    <a href="{{ route('user.dashboard', request()->except('search')) }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200" aria-label="Hapus pencarian">
                        <span class="material-symbols-outlined">close</span>
                    </a>
                @endif
            </form>
        </div>

        <nav aria-label="Filter kategori trip" class="flex gap-2 overflow-x-auto border-b border-slate-200 pb-3">
            <a href="{{ route('user.dashboard', request()->except('category')) }}"
               class="shrink-0 rounded-full px-4 py-2 text-xs font-bold transition {{ !request('category') ? 'bg-[#005da6] text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                Semua kategori
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('user.dashboard', array_merge(request()->all(), ['category' => $cat->slug])) }}"
                   class="shrink-0 rounded-full px-4 py-2 text-xs font-bold transition {{ request('category') === $cat->slug ? 'bg-[#005da6] text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    {{ $cat->name }}
                </a>
            @endforeach
        </nav>

        <div class="flex items-center justify-between text-xs text-slate-500">
            <span><strong class="text-slate-800">{{ $tripCount }}</strong> trip ditemukan</span>
            @if(request()->filled('search') || request()->filled('category'))
                <a href="{{ route('user.dashboard') }}" class="font-bold text-[#005da6] hover:underline">Hapus filter</a>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
            @forelse($trips as $trip)
                <article class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                    <a href="{{ route('user.trip.detail', $trip->slug) }}" class="relative block h-48 overflow-hidden bg-slate-100">
                        @if($trip->cover_image)
                            <img src="{{ Str::startsWith($trip->cover_image, ['http://', 'https://']) ? $trip->cover_image : asset('storage/' . $trip->cover_image) }}"
                                 alt="{{ $trip->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        @else
                            <div class="flex h-full items-center justify-center text-slate-300">
                                <span class="material-symbols-outlined text-6xl">landscape</span>
                            </div>
                        @endif
                        @if($trip->category)
                            <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-slate-700 shadow-sm">{{ $trip->category->name }}</span>
                        @endif
                        <span class="absolute right-3 top-3 rounded-full bg-slate-900/75 px-3 py-1 text-xs font-bold text-white">
                            Sisa {{ $trip->available_slots ?? $trip->quota }} kursi
                        </span>
                    </a>
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-center gap-1.5 text-xs font-medium text-slate-500">
                            <span class="material-symbols-outlined text-base text-[#005da6]">location_on</span>
                            <span class="truncate">{{ $trip->destination }}</span>
                            <span class="ml-auto shrink-0 rounded-md bg-sky-50 px-2 py-1 font-bold text-[#005da6]">{{ $trip->duration }}</span>
                        </div>
                        <h3 class="mt-2 line-clamp-2 text-lg font-extrabold leading-snug text-slate-900 transition group-hover:text-[#005da6]">{{ $trip->title }}</h3>
                        <p class="mt-3 flex items-center gap-2 text-xs text-slate-500">
                            <span class="material-symbols-outlined text-base">calendar_month</span>
                            {{ $trip->departure_date?->format('d M Y') ?? '-' }} — {{ $trip->return_date?->format('d M Y') ?? '-' }}
                        </p>
                        <div class="mt-auto flex items-end justify-between gap-3 border-t border-slate-100 pt-4 mt-5">
                            <div>
                                <span class="text-xs text-slate-500">Biaya per orang</span>
                                <p class="mt-0.5 text-lg font-extrabold text-[#005da6]">Rp {{ number_format($trip->price, 0, ',', '.') }}</p>
                            </div>
                            <a href="{{ route('user.trip.detail', $trip->slug) }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-[#005da6] px-3.5 py-2.5 text-xs font-bold text-white transition hover:bg-[#004882]">
                                Lihat trip
                                <span class="material-symbols-outlined text-base">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                    <span class="material-symbols-outlined text-5xl text-slate-300">travel_explore</span>
                    <h3 class="mt-3 font-bold text-slate-800">Trip tidak ditemukan</h3>
                    <p class="mt-1 text-sm text-slate-500">Coba ubah kata pencarian atau pilih kategori lain.</p>
                    <a href="{{ route('user.dashboard') }}" class="mt-4 inline-flex rounded-xl bg-[#005da6] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#004882]">Lihat semua trip</a>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
