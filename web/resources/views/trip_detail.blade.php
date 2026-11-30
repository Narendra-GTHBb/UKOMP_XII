@extends('layouts.app')

@section('title', $trip->title)

@section('body')
@php
    $tripImage = $trip->cover_image
        ? (Str::startsWith($trip->cover_image, ['http://', 'https://']) ? $trip->cover_image : asset('storage/' . $trip->cover_image))
        : null;
    $availableSlots = $trip->available_slots ?? 0;
@endphp

<div class="min-h-screen bg-surface font-sans text-on-surface antialiased">
    <header class="sticky top-0 z-40 border-b border-outline-variant/50 bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <x-brand-logo size="md" />

            <nav class="hidden items-center gap-7 md:flex" aria-label="Navigasi utama">
                <a href="{{ route('home') }}#katalog" class="text-sm font-semibold text-on-surface transition hover:text-primary">Jelajah Trip</a>
                <a href="{{ route('home') }}#tentang-tripwise" class="text-sm font-semibold text-on-surface-variant transition hover:text-primary">Tentang Tripwise</a>
            </nav>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                @auth
                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex h-10 items-center gap-2 rounded-lg bg-primary px-3 sm:px-4 text-sm font-bold text-white transition hover:bg-primary-container">
                            <span class="material-symbols-outlined text-lg">dashboard</span>
                            <span class="hidden sm:inline">Admin Panel</span>
                        </a>
                    @else
                        <a href="{{ route('user.dashboard') }}" class="inline-flex h-10 items-center gap-2 rounded-lg bg-primary px-3 sm:px-4 text-sm font-bold text-white transition hover:bg-primary-container">
                            <span class="material-symbols-outlined text-lg">person</span>
                            <span>Portal Saya</span>
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="inline-flex h-10 items-center rounded-lg border border-primary px-3 sm:px-4 text-sm font-bold text-primary transition hover:bg-surface-container-low">Masuk</a>
                    <a href="{{ route('register') }}" class="inline-flex h-10 items-center rounded-lg bg-primary px-3 sm:px-4 text-sm font-bold text-white transition hover:bg-primary-container">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 pb-14 pt-6 sm:px-6 sm:pt-8 lg:px-8">
        <nav aria-label="Breadcrumb" class="mb-5 flex flex-wrap items-center gap-2 text-xs font-semibold text-on-surface-variant">
            <a href="{{ route('home') }}" class="transition hover:text-primary">Beranda</a>
            <span class="material-symbols-outlined text-base text-outline">chevron_right</span>
            <a href="{{ route('home') }}#katalog" class="transition hover:text-primary">Jelajah Trip</a>
            <span class="material-symbols-outlined text-base text-outline">chevron_right</span>
            <span class="max-w-[min(60vw,28rem)] truncate text-on-surface">{{ $trip->title }}</span>
        </nav>

        <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <div class="mb-3 flex flex-wrap gap-2">
                    @if($trip->category)
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-secondary-fixed px-3 py-1.5 text-xs font-bold text-on-secondary-fixed-variant">
                            <span class="material-symbols-outlined text-base">category</span>
                            {{ $trip->category->name }}
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container px-3 py-1.5 text-xs font-semibold text-on-surface-variant">
                        <span class="material-symbols-outlined text-base">location_on</span>
                        {{ $trip->destination }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container px-3 py-1.5 text-xs font-semibold text-on-surface-variant">
                        <span class="material-symbols-outlined text-base">schedule</span>
                        {{ $trip->duration }}
                    </span>
                    <x-trip-timeline-badge :trip="$trip" />
                </div>
                <h1 class="max-w-4xl text-2xl font-extrabold leading-tight tracking-tight text-on-surface sm:text-3xl lg:text-4xl">{{ $trip->title }}</h1>
                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-on-surface-variant">
                    @if($trip->meeting_point)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base text-primary">pin_drop</span>
                            {{ $trip->meeting_point }}
                        </span>
                    @endif
                    @if($trip->meeting_time)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-base text-primary">schedule</span>
                            {{ $trip->meeting_time }}
                        </span>
                    @endif
                </div>
            </div>
            <a href="{{ route('home') }}#katalog" class="inline-flex h-10 shrink-0 items-center gap-2 self-start rounded-lg border border-outline-variant bg-white px-3.5 text-sm font-bold text-on-surface transition hover:border-primary hover:text-primary lg:self-auto">
                <span class="material-symbols-outlined text-lg">arrow_back</span>
                Kembali ke trip
            </a>
        </div>

        <div class="mb-8 overflow-hidden rounded-2xl border border-outline-variant/50 bg-surface-container shadow-sm">
            @if($tripImage)
                <img src="{{ $tripImage }}" alt="{{ $trip->title }}" class="h-64 w-full object-cover sm:h-[420px] lg:h-[500px]">
            @else
                <div class="flex h-64 items-center justify-center bg-primary-fixed text-primary sm:h-[420px] lg:h-[500px]">
                    <span class="material-symbols-outlined text-8xl">landscape</span>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8">
            <div class="space-y-5 lg:col-span-8">
                @if($trip->description)
                    <section class="rounded-2xl border border-outline-variant/60 bg-white p-5 shadow-sm sm:p-7">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined flex h-10 w-10 items-center justify-center rounded-xl bg-primary-fixed text-xl text-primary">info</span>
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-primary">Tentang perjalanan</p>
                                <h2 class="mt-0.5 text-lg font-extrabold text-on-surface">Ikhtisar trip</h2>
                            </div>
                        </div>
                        <div class="whitespace-pre-line text-sm leading-7 text-on-surface-variant">{{ $trip->description }}</div>
                    </section>
                @endif

                @if($trip->itinerary)
                    <section class="rounded-2xl border border-outline-variant/60 bg-white p-5 shadow-sm sm:p-7">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined flex h-10 w-10 items-center justify-center rounded-xl bg-secondary-fixed text-xl text-secondary">route</span>
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-secondary">Jadwal perjalanan</p>
                                <h2 class="mt-0.5 text-lg font-extrabold text-on-surface">Rencana perjalanan</h2>
                            </div>
                        </div>
                        <div class="whitespace-pre-line text-sm leading-7 text-on-surface-variant">{{ $trip->itinerary }}</div>
                    </section>
                @endif

                @if($trip->bring_list)
                    <section class="rounded-2xl border border-outline-variant/60 bg-white p-5 shadow-sm sm:p-7">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined flex h-10 w-10 items-center justify-center rounded-xl bg-tertiary-fixed text-xl text-tertiary">backpack</span>
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-tertiary">Persiapan</p>
                                <h2 class="mt-0.5 text-lg font-extrabold text-on-surface">Perlengkapan yang perlu dibawa</h2>
                            </div>
                        </div>
                        <div class="whitespace-pre-line text-sm leading-7 text-on-surface-variant">{{ $trip->bring_list }}</div>
                    </section>
                @endif
            </div>

            <aside class="lg:col-span-4">
                <section class="rounded-2xl border border-outline-variant/60 bg-white p-5 shadow-sm lg:sticky lg:top-24 sm:p-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">Harga per peserta</p>
                    <p class="mt-1 text-3xl font-extrabold tracking-tight text-primary">Rp {{ number_format($trip->price, 0, ',', '.') }}</p>

                    <div class="my-5 space-y-3 border-y border-outline-variant/50 py-5 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <span class="flex items-center gap-2 text-on-surface-variant"><span class="material-symbols-outlined text-base text-primary">event</span>Berangkat</span>
                            <span class="text-right font-bold text-on-surface">
                                {{ $trip->departure_date?->format('d M Y') ?? '-' }}
                                @if($trip->departure_time)
                                    <span class="block text-xs font-semibold text-on-surface-variant">Pukul {{ substr($trip->departure_time, 0, 5) }}</span>
                                @endif
                            </span>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <span class="flex items-center gap-2 text-on-surface-variant"><span class="material-symbols-outlined text-base text-primary">event_available</span>Kembali</span>
                            <span class="text-right font-bold text-on-surface">
                                {{ $trip->return_date?->format('d M Y') ?? '-' }}
                                @if($trip->return_time)
                                    <span class="block text-xs font-semibold text-on-surface-variant">Pukul {{ substr($trip->return_time, 0, 5) }}</span>
                                @endif
                            </span>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <span class="flex items-center gap-2 text-on-surface-variant"><span class="material-symbols-outlined text-base text-primary">schedule</span>Durasi</span>
                            <span class="text-right font-bold text-on-surface">{{ $trip->duration }}</span>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <span class="flex items-center gap-2 text-on-surface-variant"><span class="material-symbols-outlined text-base text-primary">groups</span>Kuota trip</span>
                            <span class="text-right font-bold text-on-surface">{{ $trip->quota }} orang</span>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <span class="flex items-center gap-2 text-on-surface-variant"><span class="material-symbols-outlined text-base text-primary">event_seat</span>Sisa slot</span>
                            <span class="text-right font-bold {{ $availableSlots <= 3 ? 'text-rose-700' : 'text-tertiary' }}">{{ $availableSlots }} tersedia</span>
                        </div>
                        @if($trip->meeting_point)
                            <div class="flex items-start justify-between gap-4">
                                <span class="flex items-center gap-2 text-on-surface-variant"><span class="material-symbols-outlined text-base text-primary">pin_drop</span>Titik kumpul</span>
                                <span class="max-w-[58%] text-right font-bold text-on-surface">{{ $trip->meeting_point }}</span>
                            </div>
                        @endif
                        @if($trip->meeting_time)
                            <div class="flex items-start justify-between gap-4">
                                <span class="flex items-center gap-2 text-on-surface-variant"><span class="material-symbols-outlined text-base text-primary">schedule</span>Waktu kumpul</span>
                                <span class="text-right font-bold text-on-surface">{{ $trip->meeting_time }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-3">
                        <a href="{{ auth()->check() ? route('user.trip.register', $trip->slug) : route('login') }}" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-white shadow-sm transition hover:bg-primary-container">
                            <span class="material-symbols-outlined text-lg">how_to_reg</span>
                            Daftar trip sekarang
                        </a>
                        <a href="{{ asset('app-debug.apk') }}" download title="APK demo emulator; HP fisik perlu build ulang dengan IP LAN" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-outline-variant bg-surface-container-low px-4 text-sm font-bold text-on-surface transition hover:bg-surface-container">
                            <span class="material-symbols-outlined text-lg">phone_android</span>
                            Unduh APK demo (debug)
                        </a>
                    </div>
                    <p class="mt-4 text-center text-xs leading-5 text-on-surface-variant">Lanjutkan pendaftaran melalui akun Tripwise Anda.</p>
                </section>
            </aside>
        </div>
    </main>

    <footer class="border-t border-outline-variant/50 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-6 text-center sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:text-left lg:px-8">
            <x-brand-logo size="sm" />
            <a href="{{ route('admin.login') }}" class="text-xs font-semibold text-on-surface-variant transition hover:text-primary">Portal Admin</a>
        </div>
    </footer>
</div>
@endsection
