<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#005da6">
    <title>E-Tiket Tripwise — {{ $registration->registration_code }}</title>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 400;
            font-display: swap;
            src: url('{{ asset('fonts/plus_jakarta_sans_regular.ttf') }}') format('truetype');
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 500;
            font-display: swap;
            src: url('{{ asset('fonts/plus_jakarta_sans_medium.ttf') }}') format('truetype');
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 600;
            font-display: swap;
            src: url('{{ asset('fonts/plus_jakarta_sans_semibold.ttf') }}') format('truetype');
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 700;
            font-display: swap;
            src: url('{{ asset('fonts/plus_jakarta_sans_bold.ttf') }}') format('truetype');
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        @page { margin: 12mm; }
        @media print {
            body { background: #fff !important; padding: 0 !important; }
            .no-print { display: none !important; }
            .ticket-card { box-shadow: none !important; border-color: #cbd5e1 !important; }
            .print-break-inside-avoid { break-inside: avoid; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 p-4 text-slate-800 sm:p-8">
@php
    $trip = $registration->tripPackage;
    $guide = $trip->tourGuide;
    $guideName = $guide?->name ?? $trip->pic_name ?? 'Koordinator Trip';
    $guidePhone = $guide?->phone ?? $trip->pic_phone;
    $guideWa = preg_replace('/[^0-9]/', '', $guidePhone ?? '');
    $tripImage = $trip->cover_image
        ? (Str::startsWith($trip->cover_image, ['http://', 'https://']) ? $trip->cover_image : asset('storage/' . $trip->cover_image))
        : null;
    $transaction = $registration->latestTransaction;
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

<header class="no-print -mx-4 -mt-4 mb-6 border-b border-slate-200 bg-white/95 shadow-sm backdrop-blur sm:-mx-8 sm:-mt-8">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-8">
        <x-brand-logo href="{{ route('user.dashboard') }}" label="Tripwise, dashboard pengguna" size="sm" />
        <nav aria-label="Navigasi portal pengguna" class="hidden items-center gap-1 md:flex">
            <a href="{{ route('user.dashboard') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-[#005da6]">Dashboard</a>
            <a href="{{ route('user.dashboard') }}#trips" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-[#005da6]">Jelajah trip</a>
            <a href="{{ route('user.bookings') }}" class="rounded-lg bg-sky-50 px-3 py-2 text-sm font-bold text-[#005da6]">Reservasi saya</a>
            <a href="{{ route('user.profile') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-[#005da6]">Profil</a>
        </nav>
        <a href="{{ route('user.profile') }}" class="flex min-w-0 items-center gap-2 rounded-full p-1.5 pr-2 transition hover:bg-slate-100">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#005da6] text-sm font-bold text-white">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
            <span class="hidden max-w-36 truncate text-xs font-bold text-slate-700 sm:inline">{{ Auth::user()->name }}</span>
        </a>
    </div>
</header>

<div class="mx-auto w-full max-w-5xl">
    <div class="no-print mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('user.bookings.show', $registration) }}" class="inline-flex items-center gap-2 self-start rounded-xl px-2 py-2 text-sm font-bold text-slate-600 transition hover:bg-white hover:text-[#005da6]">
            <span class="material-symbols-outlined">arrow_back</span>
            Kembali ke detail reservasi
        </a>
        <button type="button" onclick="window.print()" class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#005da6] px-5 text-sm font-bold text-white shadow-sm transition hover:bg-[#004882]">
            <span class="material-symbols-outlined">print</span>
            Cetak / Simpan PDF
        </button>
    </div>

    <article class="ticket-card overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
        <div class="h-2 bg-gradient-to-r from-[#005da6] via-sky-500 to-cyan-400"></div>
        <header class="flex flex-col gap-5 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-8">
            <div class="flex items-start gap-3">
                <img src="{{ asset('images/tripwise-mark.svg') }}?v=2" alt="" class="h-12 w-12 shrink-0 object-contain">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-[#005da6]">Tripwise</p>
                    <h1 class="mt-1 text-xl font-extrabold leading-tight text-slate-900 sm:text-2xl">E-Tiket Reservasi</h1>
                    <p class="mt-1 text-xs text-slate-500">Simpan tiket ini untuk referensi perjalanan Anda.</p>
                </div>
            </div>
            <div class="flex items-center gap-3 self-start rounded-2xl bg-emerald-50 px-4 py-3 sm:self-auto">
                <span class="material-symbols-outlined text-emerald-700">task_alt</span>
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-wide text-emerald-800">Lunas & terdaftar</p>
                    <p class="mt-0.5 text-[11px] text-emerald-700">Status reservasi</p>
                </div>
            </div>
        </header>

        <section class="grid md:grid-cols-[minmax(0,1.15fr)_minmax(260px,0.85fr)]">
            <div class="p-5 sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        @if($trip->category)
                            <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">{{ $trip->category->name }}</p>
                        @endif
                        <h2 class="mt-1 text-2xl font-extrabold leading-tight text-slate-900">{{ $trip->title }}</h2>
                        <p class="mt-2 flex items-center gap-1.5 text-sm text-slate-500">
                            <span class="material-symbols-outlined text-base text-[#005da6]">location_on</span>
                            {{ $trip->destination }}
                        </p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800">Terkonfirmasi</span>
                </div>

                @if($tripImage)
                    <img src="{{ $tripImage }}" alt="{{ $trip->title }}" class="mt-5 h-48 w-full rounded-2xl object-cover sm:h-60">
                @endif

                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl bg-sky-50 p-4">
                        <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-500">
                            <span class="material-symbols-outlined text-base text-[#005da6]">calendar_month</span>
                            Jadwal perjalanan
                        </p>
                        <p class="mt-2 text-sm font-extrabold text-slate-900">{{ $trip->departure_date?->format('d M Y') ?? '-' }} — {{ $trip->return_date?->format('d M Y') ?? '-' }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $trip->duration }}</p>
                    </div>
                    <div class="rounded-2xl bg-sky-50 p-4">
                        <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-500">
                            <span class="material-symbols-outlined text-base text-[#005da6]">pin_drop</span>
                            Titik kumpul
                        </p>
                        <p class="mt-2 text-sm font-extrabold text-slate-900">{{ $trip->meeting_point ?: 'Informasi belum tersedia' }}</p>
                        @if($trip->meeting_time)
                            <p class="mt-1 text-xs text-slate-500">Pukul {{ substr($trip->meeting_time, 0, 5) }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <aside class="flex flex-col justify-center border-t border-slate-100 bg-slate-50 p-5 sm:p-8 md:border-l md:border-t-0">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Kode reservasi</p>
                <div class="mt-3 rounded-2xl border border-slate-200 bg-white p-5 text-center shadow-sm">
                    <span class="material-symbols-outlined text-3xl text-[#005da6]">confirmation_number</span>
                    <p class="mt-2 break-all font-mono text-xl font-extrabold tracking-wide text-[#005da6]">{{ $registration->registration_code }}</p>
                    <p class="mt-2 text-xs leading-5 text-slate-500">Gunakan kode ini saat menghubungi penyelenggara mengenai reservasi.</p>
                </div>

                @php $qrSvg = app(\App\Services\TicketQrService::class)->svgForRegistration($registration, 220); @endphp
                @if($qrSvg !== '')
                    <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 text-center">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">QR check-in peserta</p>
                        <div class="mx-auto mt-3 w-44 max-w-full [&>svg]:h-auto [&>svg]:w-full">
                            {!! $qrSvg !!}
                        </div>
                        <p class="mt-3 text-xs leading-5 text-slate-500">
                            Tunjukkan QR ini ke koordinator di titik kumpul. Hasil pindai membuka halaman verifikasi resmi tiket Anda.
                        </p>
                    </div>
                @endif
                <div class="mt-4 rounded-2xl bg-white p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Daftar peserta ({{ $registration->pax_count }} pax)</p>
                    <div class="mt-2 space-y-2">
                        @foreach($registration->passengerList() as $index => $passenger)
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2 last:border-0 last:pb-0">
                                <div>
                                    <p class="text-sm font-extrabold text-slate-900">{{ $index + 1 }}. {{ $passenger['name'] }}</p>
                                    <p class="text-xs text-slate-500">{{ $passenger['phone'] }}</p>
                                </div>
                                <p class="font-mono text-[11px] text-slate-500">••••{{ substr($passenger['nik'], -4) }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </aside>
        </section>

        <section class="grid gap-5 border-t border-slate-100 p-5 sm:grid-cols-2 sm:p-8">
            <div class="print-break-inside-avoid">
                <div class="mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[#005da6]">receipt_long</span>
                    <h2 class="font-extrabold text-slate-900">Pembayaran</h2>
                </div>
                <dl class="space-y-2.5 rounded-2xl bg-slate-50 p-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Total</dt>
                        <dd class="text-right font-extrabold text-slate-900">Rp {{ number_format($registration->amount, 0, ',', '.') }}</dd>
                    </div>
                    @if($paymentMethod)
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Metode</dt>
                            <dd class="text-right font-semibold text-slate-800">{{ $paymentMethod }}</dd>
                        </div>
                    @endif
                    @if($registration->paid_at)
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Dibayar pada</dt>
                            <dd class="text-right font-semibold text-slate-800">{{ $registration->paid_at->format('d M Y, H:i') }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="print-break-inside-avoid">
                <div class="mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[#005da6]">support_agent</span>
                    <h2 class="font-extrabold text-slate-900">Kontak pemandu / PIC</h2>
                </div>
                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="text-sm font-extrabold text-slate-900">{{ $guideName }}</p>
                    @if($guide?->license_number)
                        <p class="mt-1 text-xs text-slate-500">{{ $guide->license_number }}</p>
                    @endif
                    @if($guidePhone)
                        <a href="https://wa.me/{{ $guideWa }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:underline">
                            <span class="material-symbols-outlined text-base">chat</span>
                            {{ $guidePhone }}
                        </a>
                    @else
                        <p class="mt-1 text-xs text-slate-500">Kontak pemandu belum tersedia.</p>
                    @endif
                </div>
            </div>
        </section>

        @if($trip->itinerary || $trip->bring_list)
            <section class="grid gap-5 border-t border-slate-100 p-5 sm:grid-cols-2 sm:p-8">
                @if($trip->itinerary)
                    <div class="print-break-inside-avoid">
                        <div class="mb-3 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[#005da6]">map</span>
                            <h2 class="font-extrabold text-slate-900">Rencana perjalanan</h2>
                        </div>
                        <div class="whitespace-pre-line rounded-2xl bg-slate-50 p-4 text-sm leading-6 text-slate-600">{{ $trip->itinerary }}</div>
                    </div>
                @endif
                @if($trip->bring_list)
                    <div class="print-break-inside-avoid">
                        <div class="mb-3 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[#005da6]">backpack</span>
                            <h2 class="font-extrabold text-slate-900">Perlengkapan</h2>
                        </div>
                        <div class="whitespace-pre-line rounded-2xl bg-slate-50 p-4 text-sm leading-6 text-slate-600">{{ $trip->bring_list }}</div>
                    </div>
                @endif
            </section>
        @endif

        <footer class="border-t border-slate-100 bg-sky-50 px-5 py-5 text-center sm:px-8">
            <p class="text-sm font-bold text-slate-800">Tunjukkan e-tiket ini kepada penyelenggara saat check-in.</p>
            <p class="mt-1 text-xs text-slate-500">E-tiket untuk reservasi {{ $registration->registration_code }} · Dibayar {{ $registration->paid_at?->format('d M Y') ?? '-' }}</p>
        </footer>
    </article>

    <p class="no-print mt-4 text-center text-xs text-slate-500">Gunakan tombol “Cetak / Simpan PDF” untuk mencetak atau menyimpan salinan tiket.</p>
</div>
</body>
</html>
