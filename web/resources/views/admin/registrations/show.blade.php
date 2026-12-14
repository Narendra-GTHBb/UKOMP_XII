@extends('layouts.admin')

@section('title', 'Detail Pendaftaran ' . $registration->registration_code)
@section('page_title', 'Pendaftaran #' . $registration->registration_code)

@section('content')
<div class="space-y-6 max-w-5xl">
    {{-- Header Banner Status --}}
    <div class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-mono text-stone-400">Kode: {{ $registration->registration_code }}</span>
                <span class="text-xs text-stone-400">&bull;</span>
                <span class="text-xs text-stone-500">Dibuat {{ $registration->created_at->format('d M Y, H:i') }} WIB</span>
            </div>
            <h2 class="text-xl font-bold text-stone-900">{{ $registration->participant_name }}</h2>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.registrations.edit', $registration) }}"
               class="px-3.5 py-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold rounded-lg transition">
                Edit Data Peserta
            </a>
            @if($registration->status === 'terdaftar')
                <span class="px-3 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800">
                    &bull; Terdaftar (Lunas)
                </span>
            @elseif($registration->status === 'menunggu_bayar')
                <span class="px-3 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-800">
                    &bull; Menunggu Pembayaran
                </span>
            @elseif($registration->status === 'dibatalkan')
                <span class="px-3 py-1 text-xs font-bold rounded-full bg-rose-100 text-rose-800">
                    &bull; Dibatalkan
                </span>
            @else
                <span class="px-3 py-1 text-xs font-bold rounded-full bg-stone-200 text-stone-700">
                    &bull; Kedaluwarsa
                </span>
            @endif

            @if($registration->refund_status === 'perlu_refund')
                <form action="{{ route('admin.registrations.refund', $registration) }}" method="POST" onsubmit="return confirm('Tandai bahwa uang pendaftaran peserta ini sudah ditransfer kembali?')">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-lg shadow-sm transition">
                        Catat Sudah Refund
                    </button>
                </form>
            @elseif($registration->refund_status === 'sudah_refund')
                <span class="px-2.5 py-1 text-xs font-semibold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Dana Sudah Ditransfer
                </span>
            @endif
        </div>
    </div>

    {{-- QR Verifikasi Tiket (untuk koordinator lapangan) --}}
    @php
        $adminQrSvg = app(\App\Services\TicketQrService::class)->svgForRegistration($registration, 180);
        $adminQrUrl = app(\App\Services\TicketQrService::class)->verificationUrl($registration);
    @endphp
    @if($adminQrSvg !== '')
        <div class="bg-white p-5 rounded-xl border border-stone-200 shadow-sm flex flex-col sm:flex-row items-center gap-5">
            <div class="w-36 shrink-0 [&>svg]:h-auto [&>svg]:w-full">{!! $adminQrSvg !!}</div>
            <div class="min-w-0 text-center sm:text-left">
                <h3 class="text-sm font-bold text-stone-900">QR Verifikasi Tiket</h3>
                <p class="mt-1 text-xs leading-5 text-stone-600">
                    Koordinator di titik kumpul dapat memindai QR ini untuk memastikan tiket asli dan status pembayarannya,
                    tanpa perlu login admin.
                </p>
                <a href="{{ $adminQrUrl }}" target="_blank" rel="noopener"
                   class="mt-3 inline-flex items-center gap-1.5 text-xs font-bold text-primary-600 hover:underline break-all">
                    <span class="material-symbols-outlined text-sm">open_in_new</span>
                    <span>Buka halaman verifikasi</span>
                </a>
            </div>
        </div>
    @endif

    {{-- Detail Dua Kolom: Identitas Peserta & Rincian Trip/Bayar --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        {{-- Data Peserta & NIK --}}
        <div class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-stone-900 border-b border-stone-100 pb-2">Identitas Manifest Peserta ({{ $registration->pax_count }} pax)</h3>

            <div class="space-y-3 text-sm">
                @foreach($registration->passengerList() as $index => $passenger)
                    <div class="rounded-lg border border-stone-100 bg-stone-50 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase text-stone-400">Peserta {{ $index + 1 }}{{ $passenger['is_lead'] ? ' (utama)' : '' }}</span>
                            <span class="font-mono text-[11px] text-stone-500">{{ $passenger['nik'] }}</span>
                        </div>
                        <p class="mt-1 font-semibold text-stone-900">{{ $passenger['name'] }}</p>
                        <p class="font-mono text-xs text-stone-600">{{ $passenger['phone'] }}</p>
                    </div>
                @endforeach

                <div class="pt-2 border-t border-stone-100">
                    <span class="block text-xs font-semibold text-stone-400 uppercase">Kontak Darurat</span>
                    <span class="font-medium text-stone-900">{{ $registration->emergency_name }}</span>
                    <span class="block font-mono text-xs text-stone-600">{{ $registration->emergency_phone }}</span>
                </div>
            </div>
        </div>

        {{-- Paket Trip & Info Pembayaran --}}
        <div class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-stone-900 border-b border-stone-100 pb-2">Paket Trip & Transaksi</h3>

            <div class="space-y-3 text-sm">
                <div>
                    <span class="block text-xs font-semibold text-stone-400 uppercase">Paket Trip</span>
                    <a href="{{ route('admin.trips.edit', $registration->tripPackage) }}" class="font-semibold text-primary-600 hover:underline">
                        {{ $registration->tripPackage->title }}
                    </a>
                </div>

                <div>
                    <span class="block text-xs font-semibold text-stone-400 uppercase">Jadwal Keberangkatan</span>
                    <span class="text-stone-800">{{ $registration->tripPackage->departure_date->format('d M Y') }} - {{ $registration->tripPackage->return_date->format('d M Y') }}</span>
                </div>

                <div>
                    <span class="block text-xs font-semibold text-stone-400 uppercase">Total Tagihan</span>
                    <span class="text-lg font-bold text-stone-900 tabular-nums">Rp{{ number_format($registration->amount, 0, ',', '.') }}</span>
                </div>

                @if($registration->paid_at)
                    <div>
                        <span class="block text-xs font-semibold text-stone-400 uppercase">Waktu Pembayaran Lunas</span>
                        <span class="text-stone-700 font-mono text-xs">{{ $registration->paid_at->format('d M Y, H:i:s') }} WIB</span>
                    </div>
                @endif
            </div>

            {{-- Riwayat Transaksi Midtrans --}}
            <div class="pt-4 border-t border-stone-100">
                <h4 class="text-xs font-bold text-stone-600 uppercase mb-2">Riwayat Transaksi Midtrans</h4>
                <div class="space-y-2">
                    @forelse($registration->transactions as $tx)
                        <div class="p-2.5 rounded-lg bg-stone-50 border border-stone-100 text-xs flex items-center justify-between">
                            <div>
                                <span class="font-mono text-stone-700 font-medium">{{ $tx->midtrans_order_id }}</span>
                                <span class="block text-[10px] text-stone-400">{{ $tx->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                {{ $tx->status === 'settlement' ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600' }}">
                                {{ $tx->status }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-stone-400">Belum ada percobaan transaksi Snap.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
