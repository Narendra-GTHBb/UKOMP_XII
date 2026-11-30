<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <title>Tripwise — Jelajahi Wisata dan Petualangan Indonesia</title>

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface font-sans text-on-surface antialiased selection:bg-primary/20 selection:text-primary">
    <header class="sticky top-0 z-40 border-b border-outline-variant/50 bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <x-brand-logo size="md" />

            <nav class="hidden items-center gap-7 md:flex" aria-label="Navigasi utama">
                <a href="#katalog" class="text-sm font-semibold text-on-surface transition hover:text-primary">Jelajah Trip</a>
                <a href="#tentang-tripwise" class="text-sm font-semibold text-on-surface-variant transition hover:text-primary">Tentang Tripwise</a>
            </nav>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                @auth
                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex h-10 items-center gap-2 rounded-lg bg-primary px-3 sm:px-4 text-sm font-bold text-white transition hover:bg-primary-container">
                            <span class="material-symbols-outlined text-lg">dashboard</span>
                            <span class="hidden sm:inline">Dashboard Admin</span>
                        </a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <input type="hidden" name="switch_to_user" value="1">
                            <button type="submit" class="inline-flex h-10 items-center rounded-lg border border-primary px-3 text-xs font-bold text-primary transition hover:bg-surface-container-low sm:px-4 sm:text-sm">
                                Ganti akun
                            </button>
                        </form>
                    @else
                        <a href="{{ route('user.dashboard') }}" class="inline-flex h-10 items-center gap-2 rounded-lg bg-primary px-3 sm:px-4 text-sm font-bold text-white transition hover:bg-primary-container">
                            <span class="material-symbols-outlined text-lg">person</span>
                            <span>Portal Saya</span>
                        </a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <input type="hidden" name="switch_to_admin" value="1">
                            <button type="submit" class="inline-flex h-10 items-center rounded-lg border border-primary px-3 text-xs font-bold text-primary transition hover:bg-surface-container-low sm:px-4 sm:text-sm">
                                Ganti akun
                            </button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="inline-flex h-10 items-center rounded-lg border border-primary px-3 sm:px-4 text-sm font-bold text-primary transition hover:bg-surface-container-low">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex h-10 items-center rounded-lg bg-primary px-3 sm:px-4 text-sm font-bold text-white transition hover:bg-primary-container">
                        Daftar
                    </a>
                @endauth
            </div>
        </div>
    </header>

    @if(session('success'))
        <div class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800" role="status">
                <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @php
        $featuredTrip = $trips->first();
        $featuredImage = $featuredTrip?->cover_image
            ? (Str::startsWith($featuredTrip->cover_image, ['http://', 'https://']) ? $featuredTrip->cover_image : asset('storage/' . $featuredTrip->cover_image))
            : null;
    @endphp

    <main>
        <section class="overflow-hidden bg-surface-container-low">
            <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-12 lg:px-8 lg:py-20">
                <div class="lg:col-span-7">
                    <span class="mb-5 inline-flex items-center gap-2 rounded-full bg-secondary-fixed px-3 py-1.5 text-xs font-bold uppercase tracking-wide text-on-secondary-fixed-variant">
                        <span class="material-symbols-outlined text-base">explore</span>
                        Temukan perjalanan berikutnya
                    </span>
                    <h1 class="max-w-3xl text-4xl font-extrabold leading-tight tracking-tight text-on-surface sm:text-5xl lg:text-[3.5rem]">
                        Jelajahi Pesona <span class="text-primary">Nusantara</span> dengan Rasa Aman &amp; Terpercaya.
                    </h1>
                    <p class="mt-5 max-w-2xl text-base leading-7 text-on-surface-variant sm:text-lg">
                        Temukan open trip pilihan, lihat informasi perjalanan dengan jelas, lalu daftar melalui web atau aplikasi Tripwise.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="#katalog" class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-primary px-5 text-sm font-bold text-white shadow-sm transition hover:bg-primary-container">
                            <span class="material-symbols-outlined text-lg">travel_explore</span>
                            Jelajahi Trip
                        </a>
                        <a href="#download-app" class="inline-flex h-12 items-center justify-center gap-2 rounded-xl border border-outline-variant bg-white px-5 text-sm font-bold text-on-surface transition hover:bg-surface-container-low">
                            <span class="material-symbols-outlined text-lg">phone_android</span>
                            Unduh Aplikasi
                        </a>
                    </div>
                    <div class="mt-8 flex flex-wrap gap-x-6 gap-y-3 border-t border-outline-variant/60 pt-5 text-xs font-semibold text-on-surface-variant sm:text-sm">
                        <span class="inline-flex items-center gap-2"><span class="material-symbols-outlined text-base text-primary">calendar_month</span>Jadwal perjalanan jelas</span>
                        <span class="inline-flex items-center gap-2"><span class="material-symbols-outlined text-base text-primary">payments</span>Pembayaran terintegrasi</span>
                        <span class="inline-flex items-center gap-2"><span class="material-symbols-outlined text-base text-primary">confirmation_number</span>Reservasi tercatat</span>
                    </div>
                </div>

                <div class="relative lg:col-span-5">
                    <div class="relative overflow-hidden rounded-2xl border border-outline-variant/50 bg-surface-container shadow-xl">
                        @if($featuredImage)
                            <img src="{{ $featuredImage }}" alt="{{ $featuredTrip->title }}" class="h-72 w-full object-cover sm:h-[390px]">
                        @else
                            <div class="flex h-72 items-center justify-center bg-primary-fixed text-primary sm:h-[390px]">
                                <span class="material-symbols-outlined text-8xl">landscape</span>
                            </div>
                        @endif
                        @if($featuredTrip)
                            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-on-surface/90 via-on-surface/45 to-transparent p-5 pt-20 text-white sm:p-6 sm:pt-24">
                                <p class="text-xs font-bold uppercase tracking-wider text-white/75">Pilihan perjalanan</p>
                                <h2 class="mt-1 line-clamp-2 text-xl font-bold sm:text-2xl">{{ $featuredTrip->title }}</h2>
                                <p class="mt-2 flex items-center gap-1.5 text-sm text-white/85">
                                    <span class="material-symbols-outlined text-base">location_on</span>
                                    {{ $featuredTrip->destination }}
                                </p>
                                <a href="{{ route('trips.detail', $featuredTrip->slug) }}" class="mt-4 inline-flex h-10 items-center gap-2 rounded-lg bg-white px-4 text-sm font-bold text-primary transition hover:bg-surface-container-low">
                                    Lihat detail
                                    <span class="material-symbols-outlined text-base">arrow_forward</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section id="katalog" class="mx-auto max-w-7xl scroll-mt-20 px-4 py-14 sm:px-6 sm:py-16 lg:px-8">
            <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-primary">Pilih perjalanan</p>
                    <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-on-surface sm:text-3xl">Open trip pilihan</h2>
                    <p class="mt-2 max-w-xl text-sm leading-6 text-on-surface-variant">Jelajahi jadwal yang tersedia dan buka detail trip untuk melihat informasi lengkapnya.</p>
                </div>
                <span class="inline-flex items-center gap-2 self-start rounded-lg bg-surface-container px-3 py-2 text-xs font-semibold text-on-surface-variant sm:self-auto">
                    <span class="material-symbols-outlined text-base text-primary">event_available</span>
                    Jadwal dan ketersediaan ditampilkan per trip
                </span>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                @forelse($trips as $trip)
                    @php
                        $tripImage = $trip->cover_image
                            ? (Str::startsWith($trip->cover_image, ['http://', 'https://']) ? $trip->cover_image : asset('storage/' . $trip->cover_image))
                            : null;
                        $sisaKursi = app(\App\Services\TripService::class)->getAvailableSlots($trip);
                    @endphp
                    <article class="group flex flex-col overflow-hidden rounded-2xl border border-outline-variant/60 bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                        <a href="{{ route('trips.detail', $trip->slug) }}" class="relative block h-56 overflow-hidden bg-surface-container" aria-label="Lihat {{ $trip->title }}">
                            @if($tripImage)
                                <img src="{{ $tripImage }}" alt="{{ $trip->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @else
                                <div class="flex h-full items-center justify-center text-outline">
                                    <span class="material-symbols-outlined text-6xl">landscape</span>
                                </div>
                            @endif
                            @if($trip->category)
                                <span class="absolute left-3 top-3 rounded-lg bg-white/95 px-3 py-1.5 text-xs font-bold text-primary shadow-sm">{{ $trip->category->name }}</span>
                            @endif
                            <span class="absolute right-3 top-3 rounded-lg bg-white/95 px-3 py-1.5 text-xs font-bold shadow-sm {{ $sisaKursi <= 3 ? 'text-rose-700' : 'text-on-surface' }}">
                                {{ $sisaKursi }} slot tersedia
                            </span>
                        </a>

                        <div class="flex flex-1 flex-col p-5">
                            <p class="flex items-center gap-1.5 text-xs font-semibold text-on-surface-variant">
                                <span class="material-symbols-outlined text-base text-primary">location_on</span>
                                {{ $trip->destination }}
                            </p>
                            <h3 class="mt-2 line-clamp-2 min-h-14 text-lg font-bold leading-7 text-on-surface transition group-hover:text-primary">
                                <a href="{{ route('trips.detail', $trip->slug) }}">{{ $trip->title }}</a>
                            </h3>
                            <div class="mt-4 flex items-center gap-2 rounded-lg bg-surface-container-low px-3 py-2.5 text-xs font-medium text-on-surface-variant">
                                <span class="material-symbols-outlined text-base text-primary">calendar_month</span>
                                <span>{{ $trip->departure_date?->format('d M Y') ?? '-' }} — {{ $trip->return_date?->format('d M Y') ?? '-' }}</span>
                            </div>
                            <div class="mt-auto flex items-end justify-between gap-3 border-t border-outline-variant/50 pt-4 mt-5">
                                <div>
                                    <p class="text-xs text-on-surface-variant">Harga per orang</p>
                                    <p class="mt-0.5 text-lg font-extrabold text-primary">Rp {{ number_format($trip->price, 0, ',', '.') }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ route('trips.detail', $trip->slug) }}" class="inline-flex h-10 items-center gap-1 rounded-lg bg-surface-container-low px-3 text-xs font-bold text-primary transition hover:bg-surface-container">
                                        Detail
                                    </a>
                                    <a href="{{ auth()->check() ? route('user.trip.detail', $trip->slug) : route('login') }}" class="inline-flex h-10 items-center gap-1 rounded-lg bg-primary px-3 text-xs font-bold text-white transition hover:bg-primary-container">
                                        Daftar
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-outline-variant bg-white px-6 py-16 text-center">
                        <span class="material-symbols-outlined text-5xl text-outline">luggage</span>
                        <h3 class="mt-3 text-lg font-bold text-on-surface">Belum ada trip yang tersedia</h3>
                        <p class="mt-1 text-sm text-on-surface-variant">Silakan kunjungi kembali nanti untuk melihat jadwal terbaru.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section id="tentang-tripwise" class="bg-surface-container-low py-14 sm:py-16">
            <div class="mx-auto grid max-w-7xl items-center gap-8 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
                <div class="lg:col-span-7">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-primary">Perjalanan lebih terarah</p>
                    <h2 class="mt-2 max-w-2xl text-2xl font-extrabold tracking-tight text-on-surface sm:text-3xl">Temukan trip, pahami detailnya, lalu pilih cara mendaftar.</h2>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-on-surface-variant">
                        Informasi tanggal, harga, kuota, titik kumpul, dan rencana perjalanan tersedia pada halaman detail setiap trip.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3 lg:col-span-5 lg:justify-end">
                    <a href="#katalog" class="inline-flex h-11 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-bold text-white transition hover:bg-primary-container">
                        <span class="material-symbols-outlined text-lg">explore</span>
                        Lihat trip
                    </a>
                    @auth
                        @if(Auth::user()->isAdmin())
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <input type="hidden" name="switch_to_user" value="1">
                                <button type="submit" class="inline-flex h-11 items-center gap-2 rounded-lg border border-primary bg-white px-4 text-sm font-bold text-primary transition hover:bg-surface-container-low">
                                    <span class="material-symbols-outlined text-lg">person</span>
                                    Masuk sebagai pengguna
                                </button>
                            </form>
                        @else
                            <a href="{{ route('user.dashboard') }}" class="inline-flex h-11 items-center gap-2 rounded-lg border border-primary bg-white px-4 text-sm font-bold text-primary transition hover:bg-surface-container-low">
                                <span class="material-symbols-outlined text-lg">person</span>
                                Portal saya
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="inline-flex h-11 items-center gap-2 rounded-lg border border-primary bg-white px-4 text-sm font-bold text-primary transition hover:bg-surface-container-low">
                            <span class="material-symbols-outlined text-lg">person</span>
                            Masuk ke akun
                        </a>
                    @endauth
                </div>
            </div>
        </section>

        <section id="download-app" class="px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <div class="mx-auto max-w-7xl overflow-hidden rounded-2xl bg-primary px-6 py-9 text-white shadow-lg sm:px-10 sm:py-12">
                <div class="flex flex-col gap-7 sm:flex-row sm:items-center sm:justify-between">
                    <div class="max-w-2xl">
                        <p class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-bold">
                            <span class="material-symbols-outlined text-base">phone_android</span>
                            APK demo Android (debug)
                        </p>
                        <h2 class="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">Lanjutkan perjalanan lewat aplikasi.</h2>
                        <p class="mt-3 text-sm leading-6 text-white/80">APK ini untuk demo/development, bukan rilis production. Build ini menunjuk emulator (<span class="font-semibold">10.0.2.2</span>); untuk HP fisik, build ulang dengan IP LAN sesuai <span class="font-semibold">apk/README.md</span>.</p>
                    </div>
                    <a href="{{ asset('app-debug.apk') }}" download class="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-extrabold text-primary transition hover:bg-surface-container-low">
                        <span class="material-symbols-outlined">download</span>
                        Unduh APK demo
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-outline-variant/50 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-6 text-center sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:text-left lg:px-8">
            <div class="flex items-center justify-center gap-3 sm:justify-start">
                <x-brand-logo size="sm" />
                <span class="text-xs text-on-surface-variant">© {{ date('Y') }}. UKK SMK RPL.</span>
            </div>
            <div class="flex items-center justify-center gap-4 text-xs font-semibold text-on-surface-variant sm:justify-end">
                @auth
                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="transition hover:text-primary">Dashboard Admin</a>
                    @else
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <input type="hidden" name="switch_to_admin" value="1">
                            <button type="submit" class="transition hover:text-primary">Masuk sebagai Admin</button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('admin.login') }}" class="transition hover:text-primary">Portal Admin</a>
                    <a href="{{ route('register') }}" class="transition hover:text-primary">Buat akun</a>
                @endauth
            </div>
        </div>
    </footer>
</body>
</html>
