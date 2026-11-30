@props(['booking' => null, 'qrImageUrl' => ''])

@php
$booking = $booking ?? (object)[
    'booking_code' => 'SPR-20260720-0042',
    'field' => (object)['name' => 'Lapangan Futsal A'],
    'start_time_formatted' => '14:00',
    'end_time_formatted' => '16:00',
    'booking_date' => now(),
    'status' => 'paid',
];
@endphp

<div class="flex flex-col items-center">
    <div class="bg-white p-6 rounded-2xl shadow-lg border-2 border-slate-200 inline-block">
        <img src="{{ $qrImageUrl }}"
             alt="QR Code Booking {{ $booking->booking_code }}"
             class="w-48 h-48 sm:w-56 sm:h-56"
             width="224" height="224">
    </div>

    <div class="mt-4 text-center">
        <code class="font-mono text-lg font-bold text-slate-800 tracking-widest">
            {{ $booking->booking_code }}
        </code>
        <p class="text-sm text-slate-500 mt-1">
            {{ $booking->field->name }} · {{ $booking->start_time_formatted }}–{{ $booking->end_time_formatted }}
        </p>
        <p class="text-sm text-slate-500">
            {{ $booking->booking_date->isoFormat('D MMMM YYYY') }}
        </p>
    </div>

    <div class="mt-3">
        <x-status-badge :status="$booking->status"/>
    </div>

    <a href="#"
       class="mt-4 inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Unduh QR Code
    </a>
</div>
