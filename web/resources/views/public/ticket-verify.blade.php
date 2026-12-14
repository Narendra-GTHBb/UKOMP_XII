<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#005da6">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi E-Tiket — {{ $registration->registration_code }}</title>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 400 800;
            font-display: swap;
            src: url('{{ asset('fonts/plus_jakarta_sans_regular.ttf') }}') format('truetype');
        }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 p-4 text-slate-800 sm:p-8">
@php
    $trip = $registration->tripPackage;
    $status = $registration->status;
    $statusMeta = match ($status) {
        'terdaftar' => ['label' => 'Tiket Valid — Peserta Terdaftar', 'tone' => 'emerald', 'icon' => 'verified', 'note' => 'Pembayaran sudah lunas. Peserta boleh mengikuti trip ini.'],
        'menunggu_bayar' => ['label' => 'Belum Lunas', 'tone' => 'amber', 'icon' => 'schedule', 'note' => 'Pembayaran belum diterima. Arahkan peserta untuk menyelesaikan pembayaran.'],
        'dibatalkan' => ['label' => 'Tiket Dibatalkan', 'tone' => 'rose', 'icon' => 'cancel', 'note' => 'Pendaftaran ini sudah dibatalkan sehingga tidak berlaku.'],
        default => ['label' => 'Tiket Kedaluwarsa', 'tone' => 'slate', 'icon' => 'timer_off', 'note' => 'Batas waktu pembayaran sudah lewat sehingga tiket tidak berlaku.'],
    };
@endphp

<main class="mx-auto w-full max-w-xl space-y-4">
    <header class="flex items-center gap-3">
        <x-brand-logo href="{{ route('home') }}" label="Tripwise" size="md" />
        <span class="rounded-full bg-white px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-500 shadow-sm">Verifikasi Tiket</span>
    </header>

    {{-- Kartu status utama --}}
    <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
        <div class="bg-{{ $statusMeta['tone'] }}-50 p-6 text-center">
            <span class="material-symbols-outlined text-4xl text-{{ $statusMeta['tone'] }}-600">{{ $statusMeta['icon'] }}</span>
            <p class="mt-2 text-base font-extrabold text-{{ $statusMeta['tone'] }}-900">{{ $statusMeta['label'] }}</p>
            <p class="mx-auto mt-1 max-w-sm text-xs leading-5 text-{{ $statusMeta['tone'] }}-800">{{ $statusMeta['note'] }}</p>
        </div>

        <div class="space-y-4 p-6">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Kode reservasi</p>
                <p class="mt-1 break-all font-mono text-lg font-extrabold tracking-wide text-[#005da6]">{{ $registration->registration_code }}</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Nama peserta utama</p>
                    <p class="mt-1 text-sm font-extrabold text-slate-900">{{ $registration->participant_name }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">{{ $registration->pax_count }} peserta</p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Paket trip</p>
                    <p class="mt-1 text-sm font-extrabold leading-snug text-slate-900">{{ $trip->title }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">{{ $trip->destination }}</p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Keberangkatan</p>
                    <p class="mt-1 text-sm font-extrabold text-slate-900">{{ $trip->departure_date?->format('d M Y') ?? '-' }}</p>
                    @if($trip->departure_time)
                        <p class="mt-1 text-[11px] text-slate-500">Pukul {{ substr($trip->departure_time, 0, 5) }} WIB</p>
                    @endif
                </div>
                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Titik kumpul</p>
                    <p class="mt-1 text-sm font-extrabold leading-snug text-slate-900">{{ $trip->meeting_point ?: 'Belum ditentukan' }}</p>
                    @if($trip->meeting_time)
                        <p class="mt-1 text-[11px] text-slate-500">Pukul {{ substr($trip->meeting_time, 0, 5) }}</p>
                    @endif
                </div>
            </div>

            @php
                $guideName = $trip->tourGuide?->name ?? $trip->pic_name;
                $guidePhone = $trip->tourGuide?->phone ?? $trip->pic_phone;
            @endphp
            @if($guideName || $guidePhone)
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200 p-4">
                    <span class="material-symbols-outlined text-xl text-[#005da6]">support_agent</span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Koordinator lapangan</p>
                        <p class="text-sm font-bold text-slate-900">{{ $guideName ?: 'Koordinator Trip' }}</p>
                        @if($guidePhone)
                            <p class="text-[11px] text-slate-500">{{ $guidePhone }}</p>
                        @endif
                    </div>
                </div>
            @endif

            <p class="rounded-2xl bg-sky-50 p-4 text-[11px] leading-5 text-slate-600">
                <span class="font-bold text-[#005da6]">Catatan keamanan:</span>
                halaman ini hanya menampilkan data yang diperlukan untuk verifikasi di lapangan.
                NIK dan kontak darurat peserta tidak ditampilkan.
            </p>
        </div>
    </section>

    <p class="text-center text-[11px] text-slate-400">
        Dipindai {{ now()->format('d M Y H:i') }} WIB · {{ config('app.name') }}
    </p>
</main>
</body>
</html>
