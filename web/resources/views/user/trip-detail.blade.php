@extends('layouts.user', ['title' => $trip->title])

@section('content')
@php
    $tripImage = $trip->cover_image
        ? (Str::startsWith($trip->cover_image, ['http://', 'https://']) ? $trip->cover_image : asset('storage/' . $trip->cover_image))
        : null;
    $guide = $trip->tourGuide;
    $guideName = $guide?->name ?? $trip->pic_name;
    $guidePhone = $guide?->phone ?? $trip->pic_phone;
    $guideWa = preg_replace('/[^0-9]/', '', $guidePhone ?? '');
@endphp

<div class="space-y-6">
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-500">
        <a href="{{ route('user.dashboard') }}" class="transition hover:text-[#005da6]">Dashboard</a>
        <span class="material-symbols-outlined text-base">chevron_right</span>
        <a href="{{ route('user.dashboard') }}#trips" class="transition hover:text-[#005da6]">Jelajah trip</a>
        @if($trip->category)
            <span class="material-symbols-outlined text-base">chevron_right</span>
            <span>{{ $trip->category->name }}</span>
        @endif
        <span class="material-symbols-outlined text-base">chevron_right</span>
        <span class="max-w-[min(60vw,28rem)] truncate text-slate-800">{{ $trip->title }}</span>
    </nav>

    <section class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0">
            <div class="mb-3 flex flex-wrap gap-2">
                @if($trip->category)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-100 px-3 py-1.5 text-xs font-bold text-[#005da6]">
                        <span class="material-symbols-outlined text-base">category</span>
                        {{ $trip->category->name }}
                    </span>
                @endif
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800">
                    <span class="material-symbols-outlined text-base">schedule</span>
                    {{ $trip->duration }}
                </span>
                <x-trip-timeline-badge :trip="$trip" />
            </div>
            <h1 class="text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-3xl lg:text-4xl">{{ $trip->title }}</h1>
            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-500">
                <span class="inline-flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base text-[#005da6]">location_on</span>
                    {{ $trip->destination }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base text-[#005da6]">calendar_month</span>
                    {{ $trip->departure_date?->format('d M Y') ?? '-' }} — {{ $trip->return_date?->format('d M Y') ?? '-' }}
                </span>
            </div>
        </div>
        <a href="{{ route('user.dashboard') }}#trips" class="inline-flex h-10 shrink-0 items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-bold text-slate-700 transition hover:border-[#005da6] hover:text-[#005da6] lg:self-auto">
            <span class="material-symbols-outlined text-lg">arrow_back</span>
            Kembali jelajah
        </a>
    </section>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        @if($tripImage)
            <img src="{{ $tripImage }}" alt="{{ $trip->title }}" class="h-64 w-full object-cover sm:h-[380px] lg:h-[440px]">
        @else
            <div class="flex h-64 items-center justify-center bg-sky-50 text-sky-200 sm:h-[380px] lg:h-[440px]">
                <span class="material-symbols-outlined text-8xl">landscape</span>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8">
        <div class="space-y-5 lg:col-span-8">
            @if($trip->description)
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-7">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-[#005da6]">
                            <span class="material-symbols-outlined">info</span>
                        </span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Kenali perjalanan</p>
                            <h2 class="mt-0.5 text-lg font-extrabold text-slate-900">Tentang trip ini</h2>
                        </div>
                    </div>
                    <div class="whitespace-pre-line text-sm leading-7 text-slate-600">{{ $trip->description }}</div>
                </section>
            @endif

            @if($trip->itinerary)
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-7">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-[#005da6]">
                            <span class="material-symbols-outlined">route</span>
                        </span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Susunan kegiatan</p>
                            <h2 class="mt-0.5 text-lg font-extrabold text-slate-900">Rencana perjalanan</h2>
                        </div>
                    </div>
                    <div class="whitespace-pre-line rounded-xl bg-slate-50 p-4 text-sm leading-7 text-slate-600">{{ $trip->itinerary }}</div>
                </section>
            @endif

            @if($trip->bring_list)
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-7">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                            <span class="material-symbols-outlined">backpack</span>
                        </span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Persiapan</p>
                            <h2 class="mt-0.5 text-lg font-extrabold text-slate-900">Perlengkapan yang perlu dibawa</h2>
                        </div>
                    </div>
                    <div class="whitespace-pre-line text-sm leading-7 text-slate-600">{{ $trip->bring_list }}</div>
                </section>
            @endif

            @if($guide || $trip->pic_name || $trip->pic_phone)
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-sky-50 text-[#005da6]">
                            <span class="material-symbols-outlined text-2xl">support_agent</span>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Koordinator perjalanan</p>
                            <h2 class="mt-1 text-lg font-extrabold text-slate-900">{{ $guideName ?: 'Informasi pemandu belum tersedia' }}</h2>
                            @if($guide?->specialist_area)
                                <p class="mt-1 text-sm text-slate-500">Spesialisasi: {{ $guide->specialist_area }}</p>
                            @endif
                            @if($guide?->license_number)
                                <p class="mt-1 text-xs text-slate-500">Lisensi: {{ $guide->license_number }}</p>
                            @endif
                        </div>
                        @if($guidePhone)
                            <a href="https://wa.me/{{ $guideWa }}" target="_blank" rel="noopener noreferrer" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">
                                <span class="material-symbols-outlined text-lg">chat</span>
                                Hubungi pemandu
                            </a>
                        @endif
                    </div>
                </section>
            @endif
        </div>

        <aside class="lg:col-span-4">
            <section class="space-y-5 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-lg shadow-slate-900/5 lg:sticky lg:top-24 sm:p-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Harga per peserta</p>
                    <p class="mt-1 text-3xl font-extrabold tracking-tight text-[#005da6]">Rp {{ number_format($trip->price, 0, ',', '.') }}</p>
                </div>

                <div class="space-y-3 border-y border-slate-100 py-4 text-sm">
                    <div class="flex items-start justify-between gap-4">
                        <span class="flex items-center gap-2 text-slate-500"><span class="material-symbols-outlined text-base text-[#005da6]">event</span>Berangkat</span>
                        <span class="text-right font-bold text-slate-800">
                            {{ $trip->departure_date?->format('d M Y') ?? '-' }}
                            @if($trip->departure_time)
                                <span class="block text-xs font-semibold text-slate-500">Pukul {{ substr($trip->departure_time, 0, 5) }}</span>
                            @endif
                        </span>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <span class="flex items-center gap-2 text-slate-500"><span class="material-symbols-outlined text-base text-[#005da6]">event_available</span>Kembali</span>
                        <span class="text-right font-bold text-slate-800">
                            {{ $trip->return_date?->format('d M Y') ?? '-' }}
                            @if($trip->return_time)
                                <span class="block text-xs font-semibold text-slate-500">Pukul {{ substr($trip->return_time, 0, 5) }}</span>
                            @endif
                        </span>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <span class="flex items-center gap-2 text-slate-500"><span class="material-symbols-outlined text-base text-[#005da6]">schedule</span>Durasi</span>
                        <span class="text-right font-bold text-slate-800">{{ $trip->duration }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <span class="flex items-center gap-2 text-slate-500"><span class="material-symbols-outlined text-base text-[#005da6]">event_seat</span>Sisa kuota</span>
                        <span class="text-right font-bold {{ $availableSlots <= 3 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $availableSlots }} dari {{ $trip->quota }} kursi</span>
                    </div>
                    @if($trip->meeting_point)
                        <div class="flex items-start justify-between gap-4">
                            <span class="flex items-center gap-2 text-slate-500"><span class="material-symbols-outlined text-base text-[#005da6]">pin_drop</span>Titik kumpul</span>
                            <span class="max-w-[58%] text-right font-bold text-slate-800">{{ $trip->meeting_point }}</span>
                        </div>
                    @endif
                    @if($trip->meeting_time)
                        <div class="flex items-start justify-between gap-4">
                            <span class="flex items-center gap-2 text-slate-500"><span class="material-symbols-outlined text-base text-[#005da6]">schedule</span>Waktu kumpul</span>
                            <span class="text-right font-bold text-slate-800">{{ substr($trip->meeting_time, 0, 5) }}</span>
                        </div>
                    @endif
                </div>

                @if($existingRegistration)
                    <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4 text-center">
                        <span class="material-symbols-outlined text-2xl text-[#005da6]">confirmation_number</span>
                        <p class="mt-1 text-sm font-extrabold text-slate-900">Anda sudah punya reservasi aktif</p>
                        <p class="mt-1 font-mono text-xs text-slate-600">{{ $existingRegistration->registration_code }}</p>
                        <a href="{{ route('user.bookings.show', $existingRegistration) }}" class="mt-3 inline-flex items-center gap-2 rounded-xl bg-[#005da6] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#004882]">
                            Lihat reservasi
                            <span class="material-symbols-outlined text-base">arrow_forward</span>
                        </a>
                    </div>
                @elseif($availableSlots > 0)
                    <a href="{{ route('user.trip.register', $trip->slug) }}" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#005da6] px-4 py-3 text-sm font-extrabold text-white shadow-sm transition hover:bg-[#004882]">
                        Daftar trip ini
                        <span class="material-symbols-outlined text-lg">arrow_forward</span>
                    </a>
                @else
                    <div class="rounded-xl bg-slate-100 px-4 py-3 text-center text-sm font-bold text-slate-500">Kuota trip penuh</div>
                @endif

                <p class="text-center text-xs leading-5 text-slate-500">Satu reservasi mencatat satu peserta. Pembayaran dilanjutkan setelah reservasi berhasil dibuat.</p>
            </section>
        </aside>
    </div>
</div>
@endsection
