@props(['booking' => null])

@php
$booking = $booking ?? (object)[
    'field' => (object)['name' => 'Lapangan Futsal A', 'sport_type_label' => 'Futsal'],
    'status' => 'paid',
    'booking_date' => now(),
    'start_time_formatted' => '14:00',
    'end_time_formatted' => '16:00',
    'duration_hours' => 2,
    'booking_code' => 'SPR-20260720-0042',
    'total_price' => 150000,
];
$statusColors = [
    'pending_payment' => 'bg-warning-500',
    'paid' => 'bg-success-500',
    'checked_in' => 'bg-info-500',
    'completed' => 'bg-slate-400',
    'cancelled' => 'bg-danger-500',
    'no_show' => 'bg-danger-700',
];
$barColor = $statusColors[$booking->status] ?? 'bg-slate-300';
@endphp

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-md transition-shadow">
    <div class="h-1 w-full {{ $barColor }}"></div>

    <div class="p-5">
        <div class="flex items-start justify-between gap-3 mb-4">
            <div>
                <h3 class="font-semibold text-slate-900">{{ $booking->field->name }}</h3>
                <p class="text-sm text-slate-500 mt-0.5">{{ $booking->field->sport_type_label }}</p>
            </div>
            <x-status-badge :status="$booking->status"/>
        </div>

        <div class="flex items-center gap-2 text-sm text-slate-600 mb-2">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            {{ $booking->booking_date->isoFormat('dddd, D MMMM YYYY') }}
        </div>
        <div class="flex items-center gap-2 text-sm text-slate-600 mb-4">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ $booking->start_time_formatted }} – {{ $booking->end_time_formatted }}
            <span class="text-slate-400">({{ $booking->duration_hours }} jam)</span>
        </div>

        <div class="flex items-center justify-between py-3 px-3 bg-slate-50 rounded-lg mb-4">
            <span class="text-xs text-slate-500">Kode Booking</span>
            <code class="font-mono text-sm font-medium text-slate-800">{{ $booking->booking_code }}</code>
        </div>

        @if($booking->status === 'paid')
        <div class="text-center py-3 bg-primary-50 rounded-lg mb-4">
            <p class="text-xs text-primary-600 font-medium mb-1">Dimulai dalam</p>
            <p class="text-2xl font-bold text-primary-700 font-mono tabular-nums" data-countdown="">--:--:--</p>
        </div>
        @endif

        @if($booking->status === 'checked_in')
        <div class="text-center py-3 bg-info-50 rounded-lg mb-4">
            <p class="text-xs text-info-600 font-medium mb-1">Sisa Waktu Bermain</p>
            <p class="text-2xl font-bold text-info-700 font-mono tabular-nums" data-session-timer="">--:--:--</p>
        </div>
        @endif

        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-slate-500">Total</p>
                <p class="font-semibold text-slate-900">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
            </div>
            <a href="#" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium text-primary-700 bg-primary-50 hover:bg-primary-100 rounded-lg transition-colors">
                Detail
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
    </div>
</div>
