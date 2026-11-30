@extends('layouts.admin')

@section('title', 'Dashboard Utama')
@section('page_title', 'Dashboard Utama')

@section('content')
<div class="space-y-6">
    <!-- 1. Welcome Banner Section -->
    <section class="relative overflow-hidden rounded-2xl bg-surface-container-low p-6 lg:p-8 shadow-xs border border-outline-variant/20">
        <div class="absolute -right-20 -top-20 w-80 h-80 rounded-full bg-primary/10 blur-3xl pointer-events-none"></div>
        <div class="absolute right-40 -bottom-24 w-60 h-60 rounded-full bg-tertiary/10 blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-6">
            <!-- Left Content -->
            <div class="max-w-2xl flex flex-col gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-surface-container-lowest text-primary text-xs font-bold w-fit shadow-xs">
                        <span class="material-symbols-outlined text-sm text-emerald-600">verified</span>
                        <span>Sistem Operasional Realtime &amp; Sinkron</span>
                    </div>
                    <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-lowest text-outline hover:text-primary text-[11px] font-semibold w-fit shadow-xs border border-outline-variant/30 transition-all">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Live: {{ now()->format('H:i') }} WIB</span>
                        <span class="material-symbols-outlined text-xs">sync</span>
                    </a>
                </div>
                <h1 class="text-2xl lg:text-3xl font-extrabold text-inverse-surface tracking-tight">
                    Selamat Datang, {{ auth()->user()->name ?? 'Admin Tripwise' }}! ☀️
                </h1>
                <p class="text-sm text-on-surface-variant max-w-xl leading-relaxed">
                    Kelola paket trip, pantau pendaftaran peserta, dan ciptakan pengalaman traveling Indonesia yang berkesan bersama ribuan petualang nusantara.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <a href="{{ route('admin.trips.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary text-on-primary text-xs font-bold hover:bg-primary-container transition-all shadow-sm active:scale-95">
                        <span class="material-symbols-outlined text-sm">add_circle</span>
                        <span>+ Buat Open Trip Baru</span>
                    </a>
                    <a href="{{ route('admin.registrations.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-surface-container-lowest text-on-surface text-xs font-bold hover:bg-surface-bright transition-all shadow-xs border border-outline-variant/20">
                        <span class="material-symbols-outlined text-sm text-outline">confirmation_number</span>
                        <span>Kelola Pemesanan</span>
                    </a>
                </div>
            </div>

            <!-- Right Spotlight Widget -->
            <div class="flex-shrink-0 xl:w-80 p-5 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-outline">Destinasi Terpopuler</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-[11px] font-bold">
                        Top #1
                    </span>
                </div>
                @if($topTrip)
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl bg-secondary-fixed flex items-center justify-center text-primary flex-shrink-0">
                            <span class="material-symbols-outlined text-2xl">sailing</span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-sm font-bold text-inverse-surface truncate block">{{ $topTrip->title }}</span>
                            <span class="text-xs text-on-surface-variant truncate block">{{ $topTrip->destination }}</span>
                        </div>
                    </div>
                    <div class="flex flex-col gap-1.5 pt-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-on-surface-variant font-medium">Status Kuota</span>
                            <span class="font-bold text-tertiary">
                                {{ $topTrip->booked_slots }} / {{ $topTrip->quota }} Pax Terisi
                            </span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-surface-container overflow-hidden">
                            <div class="h-full bg-tertiary rounded-full transition-all duration-500" style="width: {{ $topTrip->occupancy_percent }}%;"></div>
                        </div>
                        @if($topTrip->held_slots > 0)
                            <p class="text-[11px] text-outline">
                                + {{ $topTrip->held_slots }} slot ditahan (belum bayar)
                            </p>
                        @endif
                    </div>
                @else
                    <div class="py-6 text-center text-xs text-outline">
                        Belum ada data paket trip aktif.
                    </div>
                @endif
            </div>
        </div>
    </section>

    <!-- 2. Stat Cards Grid (4 KPI Cards) -->
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Card 1: Total Open Trip -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 flex flex-col justify-between gap-4 transition-transform hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-outline uppercase tracking-wider">Total Open Trip</span>
                <div class="w-10 h-10 rounded-xl bg-surface-container-high flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-xl">explore</span>
                </div>
            </div>
            <div>
                <div class="text-3xl font-extrabold text-inverse-surface">{{ \App\Models\TripPackage::count() }} Paket</div>
                <div class="flex items-center gap-2 mt-1">
                    <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-[11px] font-bold">
                        <span class="material-symbols-outlined text-xs">trending_up</span>Aktif
                    </span>
                    <span class="text-xs text-on-surface-variant">{{ $upcomingTripsCount }} trip sedang dibuka</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Peserta Aktif -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 flex flex-col justify-between gap-4 transition-transform hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-outline uppercase tracking-wider">Peserta Terdaftar</span>
                <div class="w-10 h-10 rounded-xl bg-tertiary-fixed flex items-center justify-center text-tertiary">
                    <span class="material-symbols-outlined text-xl">groups</span>
                </div>
            </div>
            <div>
                <div class="text-3xl font-extrabold text-inverse-surface">{{ $totalRegisteredParticipants }}</div>
                <div class="flex items-center gap-2 mt-1">
                    <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-[11px] font-bold">
                        <span class="material-symbols-outlined text-xs">verified</span>Terverifikasi
                    </span>
                    <span class="text-xs text-on-surface-variant">Lunas di sistem</span>
                </div>
            </div>
        </div>

        <!-- Card 3: Total Reservasi / Pendaftaran -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 flex flex-col justify-between gap-4 transition-transform hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-outline uppercase tracking-wider">Total Reservasi</span>
                <div class="w-10 h-10 rounded-xl bg-secondary-fixed flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-xl">confirmation_number</span>
                </div>
            </div>
            <div>
                <div class="text-3xl font-extrabold text-inverse-surface">{{ $totalReservations }} Order</div>
                <div class="flex items-center gap-2 mt-1">
                    <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full bg-surface-container-high text-on-secondary-container text-[11px] font-bold">
                        <span class="material-symbols-outlined text-xs">schedule</span>{{ $pendingOrders }} Menunggu
                    </span>
                    <span class="text-xs text-on-surface-variant">Pembayaran</span>
                </div>
            </div>
        </div>

        <!-- Card 4: Total Pendapatan Bersih -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 flex flex-col justify-between gap-4 transition-transform hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-outline uppercase tracking-wider">Pendapatan Bersih</span>
                <div class="w-10 h-10 rounded-xl bg-primary/10 flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-xl">payments</span>
                </div>
            </div>
            <div>
                <div class="text-2xl lg:text-3xl font-extrabold text-inverse-surface tabular-nums">
                    Rp{{ number_format($netTotalRevenue > 0 ? $netTotalRevenue : $netMonthlyRevenue, 0, ',', '.') }}
                </div>
                <div class="flex items-center gap-2 mt-1">
                    <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-[11px] font-bold">
                        {{ $netMonthlyRevenue > 0 ? 'Bulan Ini' : 'Total Lunas' }}
                    </span>
                    <span class="text-xs text-on-surface-variant">Settlement realtime</span>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Two Column Operational Grid: Pendaftar Terbaru & Okupansi Kuota -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Pendaftar & Reservasi Terbaru (Col 1-2) -->
        <div class="lg:col-span-2 bg-surface-container-lowest rounded-2xl border border-outline-variant/20 shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-5 border-b border-outline-variant/20 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-inverse-surface">Reservasi Peserta Terbaru</h2>
                        <p class="text-xs text-on-surface-variant">Daftar transaksi dan registrasi traveler terkini</p>
                    </div>
                    <a href="{{ route('admin.registrations.index') }}" class="text-xs font-bold text-primary hover:text-primary-container inline-flex items-center gap-1">
                        <span>Lihat Semua</span>
                        <span class="material-symbols-outlined text-xs">arrow_forward</span>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-surface-container-low text-outline text-xs uppercase tracking-wider border-b border-outline-variant/20">
                                <th class="py-3 px-4">Kode Booking</th>
                                <th class="py-3 px-4">Peserta</th>
                                <th class="py-3 px-4">Paket Trip</th>
                                <th class="py-3 px-4">Nominal</th>
                                <th class="py-3 px-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/10">
                            @forelse($recentRegistrations as $reg)
                                <tr class="hover:bg-surface-container-low/60 transition-colors">
                                    <td class="py-3 px-4 font-mono text-xs font-bold text-primary">
                                        <a href="{{ route('admin.registrations.show', $reg) }}" class="hover:underline">
                                            {{ $reg->registration_code }}
                                        </a>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="font-bold text-inverse-surface block text-xs">{{ $reg->participant_name }}</span>
                                        <span class="text-[11px] text-outline font-mono">{{ $reg->phone }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-xs text-on-surface-variant max-w-[180px] truncate">
                                        {{ $reg->tripPackage->title ?? '-' }}
                                    </td>
                                    <td class="py-3 px-4 font-bold text-inverse-surface text-xs tabular-nums">
                                        Rp{{ number_format($reg->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($reg->status === 'terdaftar')
                                            <span class="inline-flex px-2 py-0.5 text-[11px] font-bold rounded-full bg-tertiary-fixed text-on-tertiary-fixed">Terdaftar</span>
                                        @elseif($reg->status === 'menunggu_bayar')
                                            <span class="inline-flex px-2 py-0.5 text-[11px] font-bold rounded-full bg-[#FFF8E7] text-[#B28514]">Menunggu Bayar</span>
                                        @elseif($reg->status === 'dibatalkan')
                                            <span class="inline-flex px-2 py-0.5 text-[11px] font-bold rounded-full bg-error-container text-on-error-container">Dibatalkan</span>
                                        @else
                                            <span class="inline-flex px-2 py-0.5 text-[11px] font-bold rounded-full bg-surface-container text-outline">Kadaluarsa</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-outline text-xs">Belum ada aktivitas pendaftaran.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Peringatan Kuota & Trip Hampir Penuh (Col 3) -->
        <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/20 shadow-xs p-5 space-y-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <h2 class="text-base font-bold text-inverse-surface">Peringatan Kuota</h2>
                    <span class="px-2 py-0.5 rounded-full bg-error-container text-on-error-container text-[11px] font-bold">
                        {{ $almostFullTrips->count() }} Perlu Dipantau
                    </span>
                </div>
                <p class="text-xs text-on-surface-variant mb-4">Trip dengan okupansi &ge; 80% kuota</p>

                <div class="space-y-3">
                    @forelse($almostFullTrips as $trip)
                        <div class="p-3.5 rounded-xl border border-outline-variant/30 bg-surface-container-low space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="text-xs font-bold text-inverse-surface truncate">{{ $trip->title }}</h3>
                                    <p class="text-[11px] text-outline">{{ $trip->departure_date->format('d M Y') }}</p>
                                </div>
                                <span class="px-2 py-0.5 text-[11px] font-extrabold rounded-md bg-error text-on-error shrink-0">
                                    Sisa {{ $trip->available_slots }}
                                </span>
                            </div>
                            <div class="w-full bg-surface-container rounded-full h-1.5 overflow-hidden">
                                @php
                                    $percent = min(100, round((($trip->quota - $trip->available_slots) / max(1, $trip->quota)) * 100));
                                @endphp
                                <div class="bg-error h-1.5 rounded-full" style="width: {{ $percent }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center text-outline text-xs">
                            <span class="material-symbols-outlined text-3xl mb-1 text-tertiary block">check_circle</span>
                            Semua kuota trip masih dalam batas aman.
                        </div>
                    @endforelse
                </div>
            </div>

            <a href="{{ route('admin.trips.index') }}" class="w-full py-2.5 rounded-xl bg-surface-container-low text-primary text-xs font-bold text-center block hover:bg-surface-container transition-colors">
                Kelola Semua Kuota Trip &rarr;
            </a>
        </div>
    </div>
</div>
@endsection
