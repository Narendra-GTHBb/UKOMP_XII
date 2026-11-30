@extends('layouts.admin', ['title' => 'Semua Booking'])

@php
$allStatuses = [
    'menunggu_verifikasi' => 'Menunggu Verifikasi',
    'terverifikasi' => 'Terverifikasi',
    'ditolak' => 'Ditolak',
    'dibayar' => 'Dibayar',
    'sedang_disewa' => 'Sedang Disewa',
    'selesai' => 'Selesai',
    'dibatalkan' => 'Dibatalkan',
];
@endphp

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-stone-900">Semua Booking</h1>
        <p class="text-sm text-stone-600 mt-1">Kelola semua transaksi penyewaan alat</p>
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white border border-stone-200 rounded-lg shadow-sm p-4 mb-6" x-data="{
        showStatusDropdown: false,
        selectedStatuses: [],
        get statusLabel() {
            if (this.selectedStatuses.length === 0) return 'Semua Status';
            if (this.selectedStatuses.length === 1) return this.selectedStatuses[0];
            return this.selectedStatuses.length + ' Status Dipilih';
        }
    }">
        <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center justify-between">
            <div class="flex flex-col sm:flex-row gap-3 flex-1 w-full">
                {{-- Status Filter Dropdown --}}
                <div class="relative" x-on:click.away="showStatusDropdown = false">
                    <button
                        type="button"
                        x-on:click="showStatusDropdown = !showStatusDropdown"
                        class="inline-flex items-center justify-between gap-2 px-4 py-2 bg-white border border-stone-300 rounded-lg text-sm font-medium text-stone-700 hover:bg-stone-50 transition-colors min-w-[200px]"
                    >
                        <span x-text="statusLabel"></span>
                        <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    {{-- Dropdown Menu --}}
                    <div
                        x-show="showStatusDropdown"
                        x-transition
                        class="absolute top-full left-0 mt-2 w-64 bg-white border border-stone-200 rounded-lg shadow-lg z-50 py-2"
                    >
                        @foreach($allStatuses as $key => $label)
                        <label class="flex items-center gap-3 px-4 py-2 hover:bg-stone-50 cursor-pointer">
                            <input
                                type="checkbox"
                                value="{{ $label }}"
                                x-model="selectedStatuses"
                                class="rounded border-stone-300 text-primary-600 focus:ring-primary-500"
                            >
                            <span class="text-sm text-stone-700">{{ $label }}</span>
                            <span class="ml-auto text-xs text-stone-500 bg-stone-100 px-2 py-0.5 rounded-full">
                                {{ $bookings->where('status', $key)->count() }}
                            </span>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- Date Range --}}
                <div class="relative">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-stone-300 rounded-lg text-sm font-medium text-stone-700 hover:bg-stone-50 transition-colors"
                    >
                        <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Semua Tanggal</span>
                    </button>
                </div>
            </div>

            {{-- Search --}}
            <div class="relative w-full sm:w-auto">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input
                    type="search"
                    placeholder="Cari kode booking, nama penyewa..."
                    class="w-full sm:w-64 pl-9 pr-4 py-2 border border-stone-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                >
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-lg shadow-sm border border-stone-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-stone-100 border-b border-stone-200">
                        <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Kode Booking</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Penyewa</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Nama Alat</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Tanggal Mulai</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Tanggal Selesai</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-stone-600 uppercase tracking-wide">Total</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-stone-600 uppercase tracking-wide">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($bookings as $booking)
                    <tr class="hover:bg-stone-50 transition-colors">
                        <td class="px-4 py-3">
                            <code class="font-mono text-sm font-medium text-stone-800">{{ $booking->booking_code }}</code>
                        </td>
                        <td class="px-4 py-3">
                            <x-status-badge :status="$booking->status"/>
                        </td>
                        <td class="px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-stone-900">{{ $booking->user->name ?? '-' }}</p>
                                <p class="text-xs text-stone-500">{{ $booking->user->email ?? '-' }}</p>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @if($booking->equipment->image)
                                <img src="{{ Storage::url($booking->equipment->image) }}" alt="{{ $booking->equipment->name }}" class="w-10 h-10 rounded object-cover border border-stone-200">
                                @endif
                                <div>
                                    <p class="text-sm font-medium text-stone-900">{{ $booking->equipment->name }}</p>
                                    <p class="text-xs text-stone-500">{{ $booking->equipment->category->name }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm text-stone-700">
                            {{ \Carbon\Carbon::parse($booking->start_date)->isoFormat('D MMM YYYY') }}
                        </td>
                        <td class="px-4 py-3 text-sm text-stone-700">
                            {{ \Carbon\Carbon::parse($booking->end_date)->isoFormat('D MMM YYYY') }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <span class="text-sm font-semibold text-stone-900">Rp{{ number_format($booking->total_payment, 0, ',', '.') }}</span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('admin.bookings.detail', $booking->id) }}" class="inline-flex items-center gap-1 text-sm font-medium text-primary-600 hover:text-primary-700 hover:underline">
                                Detail
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center">
                            <div class="flex flex-col items-center gap-2">
                                <svg class="w-12 h-12 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <p class="text-stone-500 font-medium">Belum ada booking</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($bookings->hasPages())
        <div class="px-4 py-3 border-t border-stone-200">
            {{ $bookings->links() }}
        </div>
        @endif
    </div>
@endsection
