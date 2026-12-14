@extends('layouts.user', ['title' => 'Detail Reservasi'])

@section('content')
@php
    $trip = $registration->tripPackage;
    $transaction = $registration->transactions->sortByDesc('id')->first();
    $guide = $trip->tourGuide;
    $guideName = $guide?->name ?? $trip->pic_name ?? 'Koordinator Trip';
    $guidePhone = $guide?->phone ?? $trip->pic_phone;
    $guideWa = preg_replace('/[^0-9]/', '', $guidePhone ?? '');
    $paymentAt = $registration->paid_at ?? $transaction?->paid_at;
    $tripImage = $trip->cover_image
        ? (Str::startsWith($trip->cover_image, ['http://', 'https://']) ? $trip->cover_image : asset('storage/' . $trip->cover_image))
        : null;
    $statusLabels = [
        'menunggu_bayar' => 'Menunggu pembayaran',
        'terdaftar' => 'Lunas & terdaftar',
        'dibatalkan' => 'Dibatalkan',
        'kadaluarsa' => 'Kedaluwarsa',
    ];
    $statusColors = [
        'menunggu_bayar' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'terdaftar' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'dibatalkan' => 'bg-rose-50 text-rose-800 ring-rose-200',
        'kadaluarsa' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
    $paymentMethodLabels = [
        'va_bca' => 'BCA Virtual Account',
        'va_bni' => 'BNI Virtual Account',
        'credit_card' => 'Kartu kredit',
        'qris' => 'QRIS',
        'gopay' => 'GoPay / ShopeePay',
        'qris_sandbox' => 'QRIS (Sandbox)',
    ];
    $paymentMethod = $transaction?->payment_method
        ? ($paymentMethodLabels[$transaction->payment_method] ?? Str::headline(str_replace('_', ' ', $transaction->payment_method)))
        : null;
@endphp

<div class="space-y-6">
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-500">
        <a href="{{ route('user.dashboard') }}" class="hover:text-[#005da6]">Portal pengguna</a>
        <span class="material-symbols-outlined text-base">chevron_right</span>
        <a href="{{ route('user.bookings') }}" class="hover:text-[#005da6]">Reservasi saya</a>
        <span class="material-symbols-outlined text-base">chevron_right</span>
        <span class="font-mono text-[#005da6]">{{ $registration->registration_code }}</span>
    </nav>

    @if(session('success'))
        <div role="status" class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
            <span class="material-symbols-outlined text-emerald-600">check_circle</span>
            {{ session('success') }}
        </div>
    @endif
    @if(session('status_sync'))
        <div role="status" class="flex items-center gap-3 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-semibold text-sky-800">
            <span class="material-symbols-outlined text-sky-600">info</span>
            {{ session('status_sync') }}
        </div>
    @endif
    @if($errors->has('payment'))
        <div role="alert" class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">
            <span class="material-symbols-outlined text-amber-600">warning</span>
            {{ $errors->first('payment') }}
        </div>
    @endif

    @if($trip->status === 'dibatalkan' || $registration->refund_status)
        <section class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-5 text-rose-900">
            <span class="material-symbols-outlined text-rose-600">error</span>
            <div class="text-sm">
                <h2 class="font-extrabold">Informasi pembatalan trip</h2>
                <p class="mt-1 leading-relaxed">
                    @if($registration->refund_status === 'perlu_refund')
                        Dana sebesar Rp {{ number_format($registration->amount, 0, ',', '.') }} sedang dalam antrean pengembalian.
                    @elseif($registration->refund_status === 'sudah_refund')
                        Dana sebesar Rp {{ number_format($registration->amount, 0, ',', '.') }} telah dikembalikan
                        {{ $registration->refunded_at?->format('d M Y H:i') ? 'pada ' . $registration->refunded_at->format('d M Y H:i') : '' }}.
                    @else
                        Jadwal trip ini dibatalkan oleh penyelenggara. Silakan hubungi koordinator bila membutuhkan informasi lanjutan.
                    @endif
                </p>
            </div>
        </section>
    @endif

    <header class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset {{ $statusColors[$registration->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                        <span class="material-symbols-outlined text-sm">{{ $registration->status === 'terdaftar' ? 'verified' : ($registration->status === 'menunggu_bayar' ? 'schedule' : 'info') }}</span>
                        {{ $statusLabels[$registration->status] ?? $registration->status }}
                    </span>
                    <span class="font-mono text-xs font-bold tracking-wide text-slate-500">{{ $registration->registration_code }}</span>
                </div>
                <h1 class="mt-3 text-xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-2xl">{{ $trip->title }}</h1>
                <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base">event</span>
                        Dipesan {{ $registration->created_at?->format('d M Y, H:i') ?? '-' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base">location_on</span>
                        {{ $trip->destination }}
                    </span>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($registration->status === 'menunggu_bayar')
                    <form action="{{ route('user.bookings.sync', $registration) }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 text-xs font-bold text-slate-700 transition hover:bg-slate-100">
                            <span class="material-symbols-outlined text-base">sync</span>
                            Cek status
                        </button>
                    </form>
                @endif
                @if($guidePhone)
                    <a href="https://wa.me/{{ $guideWa }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-10 items-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-3 text-xs font-bold text-[#005da6] transition hover:bg-sky-100">
                        <span class="material-symbols-outlined text-base">chat</span>
                        Hubungi pemandu
                    </a>
                @endif
                @if($registration->status === 'terdaftar')
                    <a href="{{ route('user.bookings.ticket', $registration) }}" target="_blank" rel="noopener" class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#005da6] px-4 text-xs font-bold text-white shadow-sm transition hover:bg-[#004882]">
                        <span class="material-symbols-outlined text-base">confirmation_number</span>
                        Lihat e-tiket
                    </a>
                @endif
            </div>
        </div>
    </header>

    <div class="grid items-start gap-5 lg:grid-cols-12 lg:gap-6">
        <div class="space-y-5 lg:col-span-8">
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="grid md:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
                    <div class="relative min-h-56 bg-slate-100 md:min-h-full">
                        @if($tripImage)
                            <img src="{{ $tripImage }}" alt="{{ $trip->title }}" class="absolute inset-0 h-full w-full object-cover">
                        @else
                            <div class="absolute inset-0 flex items-center justify-center text-slate-300">
                                <span class="material-symbols-outlined text-7xl">landscape</span>
                            </div>
                        @endif
                        @if($trip->category)
                            <span class="absolute left-4 top-4 rounded-full bg-white/95 px-3 py-1.5 text-xs font-bold text-slate-700 shadow-sm">{{ $trip->category->name }}</span>
                        @endif
                    </div>
                    <div class="p-5 sm:p-6">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Ringkasan perjalanan</p>
                        <h2 class="mt-1 text-xl font-extrabold leading-snug text-slate-900">{{ $trip->title }}</h2>
                        <p class="mt-1 flex items-center gap-1 text-sm text-slate-500">
                            <span class="material-symbols-outlined text-base">location_on</span>
                            {{ $trip->destination }}
                        </p>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-xl bg-sky-50 p-3.5">
                                <p class="flex items-center gap-1.5 text-xs font-bold text-slate-500">
                                    <span class="material-symbols-outlined text-base text-[#005da6]">calendar_month</span>
                                    Jadwal perjalanan
                                </p>
                                <p class="mt-1 text-sm font-extrabold text-slate-800">
                                    {{ $trip->departure_date?->format('d M Y') ?? '-' }}@if($trip->departure_time) · {{ substr($trip->departure_time, 0, 5) }}@endif
                                    —
                                    {{ $trip->return_date?->format('d M Y') ?? '-' }}@if($trip->return_time) · {{ substr($trip->return_time, 0, 5) }}@endif
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $trip->duration }}</p>
                                <div class="mt-2">
                                    <x-trip-timeline-badge :trip="$trip" />
                                </div>
                            </div>
                            <div class="rounded-xl bg-sky-50 p-3.5">
                                <p class="flex items-center gap-1.5 text-xs font-bold text-slate-500">
                                    <span class="material-symbols-outlined text-base text-[#005da6]">pin_drop</span>
                                    Titik kumpul
                                </p>
                                <p class="mt-1 text-sm font-extrabold text-slate-800">{{ $trip->meeting_point ?: 'Informasi belum tersedia' }}</p>
                                @if($trip->meeting_time)
                                    <p class="mt-0.5 text-xs text-slate-500">Pukul {{ substr($trip->meeting_time, 0, 5) }}</p>
                                @endif
                            </div>
                        </div>
                        @if($guide || $trip->pic_name)
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-sky-100 text-[#005da6]">
                                        <span class="material-symbols-outlined">badge</span>
                                    </span>
                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Pemandu / PIC trip</p>
                                        <p class="text-sm font-bold text-slate-800">{{ $guideName }}</p>
                                        @if($guide?->license_number)
                                            <p class="text-xs text-slate-500">{{ $guide->license_number }}</p>
                                        @endif
                                    </div>
                                </div>
                                @if($guidePhone)
                                    <a href="https://wa.me/{{ $guideWa }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700 hover:bg-emerald-100">
                                        <span class="material-symbols-outlined text-base">chat</span>
                                        WhatsApp
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-[#005da6]">
                        <span class="material-symbols-outlined">person</span>
                    </span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Data reservasi</p>
                        <h2 class="text-lg font-extrabold text-slate-900">Data peserta</h2>
                    </div>
                </div>
                <div class="space-y-2">
                    @foreach($registration->passengerList() as $index => $passenger)
                        <div class="flex flex-col gap-1 rounded-xl border border-slate-100 bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Peserta {{ $index + 1 }}{{ $passenger['is_lead'] ? ' (utama)' : '' }}</p>
                                <p class="text-sm font-semibold text-slate-800">{{ $passenger['name'] }}</p>
                            </div>
                            <div class="text-xs text-slate-500 sm:text-right">
                                <p class="font-mono">NIK ••••••••{{ substr($passenger['nik'], -4) }}</p>
                                <p>{{ $passenger['phone'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4 rounded-xl border border-amber-100 bg-amber-50 px-4 py-3">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Kontak darurat</p>
                    <p class="mt-1 text-sm font-semibold text-amber-900">{{ $registration->emergency_name }} · {{ $registration->emergency_phone }}</p>
                </div>
            </section>

            @if($trip->description)
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-3 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-[#005da6]">
                            <span class="material-symbols-outlined">info</span>
                        </span>
                        <h2 class="text-lg font-extrabold text-slate-900">Tentang perjalanan</h2>
                    </div>
                    <div class="whitespace-pre-line text-sm leading-7 text-slate-600">{{ $trip->description }}</div>
                </section>
            @endif

            @if($trip->itinerary)
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-[#005da6]">
                            <span class="material-symbols-outlined">map</span>
                        </span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Jadwal perjalanan</p>
                            <h2 class="text-lg font-extrabold text-slate-900">Rencana perjalanan</h2>
                        </div>
                    </div>
                    <div class="whitespace-pre-line rounded-xl bg-slate-50 p-4 text-sm leading-7 text-slate-600">{{ $trip->itinerary }}</div>
                </section>
            @endif

            @if($trip->bring_list)
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-3 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-[#005da6]">
                            <span class="material-symbols-outlined">backpack</span>
                        </span>
                        <h2 class="text-lg font-extrabold text-slate-900">Perlengkapan yang perlu dibawa</h2>
                    </div>
                    <div class="whitespace-pre-line text-sm leading-7 text-slate-600">{{ $trip->bring_list }}</div>
                </section>
            @endif

            @if($registration->status === 'menunggu_bayar')
                <section class="rounded-2xl border border-rose-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Batalkan reservasi?</h2>
                            <p class="mt-1 text-xs text-slate-500">Reservasi yang masih menunggu pembayaran dapat dibatalkan.</p>
                        </div>
                        <form action="{{ route('user.bookings.cancel', $registration) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan reservasi ini?')">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-rose-200 px-4 py-2.5 text-xs font-bold text-rose-700 transition hover:bg-rose-50">
                                <span class="material-symbols-outlined text-base">cancel</span>
                                Batalkan reservasi
                            </button>
                        </form>
                    </div>
                </section>
            @endif
        </div>

        <aside class="space-y-5 lg:sticky lg:top-20 lg:col-span-4">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[#005da6]">receipt_long</span>
                        <h2 class="font-extrabold text-slate-900">Rincian pembayaran</h2>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide {{ $registration->status === 'terdaftar' ? 'bg-emerald-50 text-emerald-700' : ($registration->status === 'menunggu_bayar' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                        {{ $registration->status === 'terdaftar' ? 'Lunas' : ($registration->status === 'menunggu_bayar' ? 'Belum lunas' : ($statusLabels[$registration->status] ?? $registration->status)) }}
                    </span>
                </div>

                @if($transaction || $paymentAt)
                    <dl class="mt-4 space-y-3 text-xs">
                        @if($paymentMethod)
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-500">Metode pembayaran</dt>
                                <dd class="text-right font-bold text-slate-800">{{ $paymentMethod }}</dd>
                            </div>
                        @endif
                        @if($transaction?->midtrans_order_id)
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-500">ID order pembayaran</dt>
                                <dd class="break-all text-right font-mono text-[11px] font-semibold text-slate-700">{{ $transaction->midtrans_order_id }}</dd>
                            </div>
                        @endif
                        @if($paymentAt)
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-500">Waktu pembayaran</dt>
                                <dd class="text-right font-semibold text-slate-800">{{ $paymentAt->format('d M Y, H:i') }}</dd>
                            </div>
                        @endif
                    </dl>
                @elseif($registration->status === 'menunggu_bayar')
                    <p class="mt-4 text-xs leading-5 text-slate-500">Pembayaran belum tercatat. Pilih metode pembayaran di bawah untuk melanjutkan.</p>
                @endif

                <div class="mt-5 border-t border-slate-100 pt-4">
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Total reservasi</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $trip->title }}</p>
                        </div>
                        <p class="text-xl font-extrabold text-[#005da6]">Rp {{ number_format($registration->amount, 0, ',', '.') }}</p>
                    </div>
                </div>

                @if($registration->status === 'terdaftar')
                    <div class="mt-5 rounded-xl bg-emerald-50 p-4">
                        <p class="flex items-center gap-2 text-sm font-bold text-emerald-800">
                            <span class="material-symbols-outlined">task_alt</span>
                            Pembayaran terkonfirmasi
                        </p>
                        @if($paymentAt)
                            <p class="mt-1 text-xs text-emerald-700">Dibayar {{ $paymentAt->format('d M Y, H:i') }}</p>
                        @endif
                        <a href="{{ route('user.bookings.ticket', $registration) }}" target="_blank" rel="noopener" class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#005da6] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#004882]">
                            <span class="material-symbols-outlined text-lg">confirmation_number</span>
                            Buka e-tiket
                        </a>
                    </div>
                @elseif($registration->status === 'menunggu_bayar')
                    <div class="mt-5 space-y-4" x-data="paymentPanel()">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wide text-slate-700">Pilih metode pembayaran</p>
                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <button type="button" @click="selectedPayment='qris'" :class="selectedPayment==='qris' ? 'border-[#005da6] bg-sky-50 text-[#005da6]' : 'border-slate-200 bg-white text-slate-700'" class="rounded-xl border-2 p-3 text-xs font-bold">QRIS</button>
                                <button type="button" @click="selectedPayment='va_bca'" :class="selectedPayment==='va_bca' ? 'border-[#005da6] bg-sky-50 text-[#005da6]' : 'border-slate-200 bg-white text-slate-700'" class="rounded-xl border-2 p-3 text-xs font-bold">BCA VA</button>
                                <button type="button" @click="selectedPayment='va_bni'" :class="selectedPayment==='va_bni' ? 'border-[#005da6] bg-sky-50 text-[#005da6]' : 'border-slate-200 bg-white text-slate-700'" class="rounded-xl border-2 p-3 text-xs font-bold">BNI VA</button>
                                <button type="button" @click="selectedPayment='gopay'" :class="selectedPayment==='gopay' ? 'border-[#005da6] bg-sky-50 text-[#005da6]' : 'border-slate-200 bg-white text-slate-700'" class="rounded-xl border-2 p-3 text-xs font-bold">GoPay / ShopeePay</button>
                                <button type="button" @click="selectedPayment='credit_card'" :class="selectedPayment==='credit_card' ? 'border-[#005da6] bg-sky-50 text-[#005da6]' : 'border-slate-200 bg-white text-slate-700'" class="col-span-2 rounded-xl border-2 p-3 text-xs font-bold">Kartu kredit</button>
                            </div>
                        </div>

                        <button type="button" @click="payWithMidtransSnap()" :disabled="paying" class="flex w-full items-center justify-between gap-3 rounded-xl bg-[#005da6] px-4 py-3 text-left text-white transition hover:bg-[#004882] disabled:cursor-wait disabled:opacity-70">
                            <span>
                                <span class="block text-sm font-extrabold">Lanjutkan pembayaran</span>
                                <span class="mt-0.5 block text-xs text-white/80">Pembayaran diproses melalui Midtrans</span>
                            </span>
                            <span class="material-symbols-outlined">arrow_forward</span>
                        </button>

                        @if(config('payment.simulation_enabled') && !app()->isProduction())
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                                <p class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wide text-amber-800">
                                    <span class="material-symbols-outlined text-base">science</span>
                                    Mode simulasi lokal
                                </p>
                                <p class="mt-1 text-[11px] leading-relaxed text-amber-700">
                                    Tandai pembayaran lunas tanpa Midtrans. Hanya tersedia di environment lokal/demo dan tidak aktif di production.
                                </p>
                                <form method="POST" action="{{ route('user.bookings.simulate-pay', $registration) }}" class="mt-3">
                                    @csrf
                                    <input type="hidden" name="payment_method" :value="selectedPayment">
                                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-amber-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-amber-700">
                                        <span class="material-symbols-outlined text-base">bolt</span>
                                        Simulasi pembayaran lunas
                                    </button>
                                </form>
                            </div>
                        @endif

                        <div id="snap-container" x-show="snapEmbedded" x-cloak class="min-h-[560px] w-full border-t border-slate-200 pt-4"></div>
                        <p class="flex items-center gap-1.5 text-[11px] text-slate-500">
                            <span class="material-symbols-outlined text-sm">lock</span>
                            Pembayaran aman melalui Midtrans.
                        </p>
                    </div>
                @endif
            </section>

            @if($registration->status === 'terdaftar' && $trip->whatsapp_group_link)
                <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-emerald-700">groups</span>
                        <div>
                            <h2 class="font-extrabold text-emerald-900">Grup koordinasi trip</h2>
                            <p class="mt-1 text-xs leading-5 text-emerald-800">Bergabung untuk menerima koordinasi keberangkatan.</p>
                        </div>
                    </div>
                    <a href="{{ $trip->whatsapp_group_link }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                        Buka grup WhatsApp
                        <span class="material-symbols-outlined text-base">open_in_new</span>
                    </a>
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection

@push('scripts')
@if($registration->status === 'menunggu_bayar')
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ $clientKey }}"></script>

<script>
    function paymentPanel() {
        return {
            paying: false,
            snapEmbedded: false,
            statusChecking: false,
            selectedPayment: 'qris',

            async payWithMidtransSnap() {
                this.paying = true;
                try {
                    const res = await fetch("{{ route('user.bookings.pay', $registration) }}", {
                        method: 'POST',
                        body: JSON.stringify({ payment_method: this.selectedPayment }),
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        }
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        this.paying = false;
                        alert(data.message || 'Gagal memulai koneksi Midtrans.');
                        return;
                    }

                    if (typeof snap === 'undefined') {
                        this.paying = false;
                        alert('Script Midtrans Snap belum selesai dimuat.');
                        return;
                    }

                    this.snapEmbedded = true;
                    snap.embed(data.snap_token, {
                        embedId: 'snap-container',
                        onSuccess: async () => this.startStatusCheck(),
                        onPending: () => {
                            this.paying = false;
                            this.startStatusCheck();
                        },
                        onError: () => {
                            this.paying = false;
                            alert('Pembayaran gagal di Midtrans.');
                        },
                        onClose: () => {
                            this.paying = false;
                        }
                    });
                } catch (e) {
                    this.paying = false;
                    alert('Gagal menghubungi server Midtrans.');
                }
            },

            startStatusCheck() {
                if (this.statusChecking) return;
                this.statusChecking = true;
                this.checkPaymentStatus();
            },

            async checkPaymentStatus(attempt = 0) {
                try {
                    const res = await fetch("{{ route('user.bookings.sync', $registration) }}", {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        }
                    });
                    const data = await res.json();

                    if (res.ok && data.success && data.status === 'terdaftar') {
                        window.location.reload();
                        return;
                    }
                    if (attempt < 20) {
                        setTimeout(() => this.checkPaymentStatus(attempt + 1), 2000);
                        return;
                    }

                    this.statusChecking = false;
                    this.paying = false;
                    alert('Midtrans masih memproses pembayaran. Tekan "Cek status" setelah pembayaran selesai.');
                } catch (e) {
                    this.statusChecking = false;
                    this.paying = false;
                    alert('Pembayaran berhasil di Midtrans, tetapi status belum dapat dicek.');
                }
            }
        };
    }
</script>
@endif
@endpush
