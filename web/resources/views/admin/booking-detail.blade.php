@extends('layouts.admin', ['title' => 'Detail Booking'])

@section('content')
    {{-- Back Button & Header --}}
    <div class="mb-6">
        <a href="{{ route('admin.bookings') }}" class="inline-flex items-center gap-2 text-sm text-stone-600 hover:text-stone-900 mb-3">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Kembali ke Daftar Booking
        </a>
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-stone-900">Detail Booking</h1>
                <p class="text-sm text-stone-600 mt-1">Kode: <code class="font-mono font-medium">{{ $booking->booking_code }}</code></p>
            </div>
            <x-status-badge :status="$booking->status"/>
        </div>
    </div>

    @if(session('success'))
    <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
    @endif

    {{-- Step Progress Indicator --}}
    <x-booking-status-steps :currentStatus="$booking->status"/>

    {{-- Two Column Layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column: Main Information --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Data Penyewa & Detail Alat --}}
            <div class="bg-white border border-stone-200 rounded-lg shadow-sm">
                <div class="px-6 py-4 border-b border-stone-200">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <h2 class="text-lg font-semibold text-stone-900">Data Penyewa & Detail Alat</h2>
                    </div>
                </div>
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs font-medium text-stone-500 uppercase tracking-wide">Nama Lengkap</label>
                            <p class="mt-1 text-sm font-medium text-stone-900">{{ $booking->user->name }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-stone-500 uppercase tracking-wide">Email</label>
                            <p class="mt-1 text-sm text-stone-700">{{ $booking->user->email }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-stone-500 uppercase tracking-wide">No. HP</label>
                            <p class="mt-1 text-sm text-stone-700">{{ $booking->user->phone ?? '-' }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-stone-500 uppercase tracking-wide">Tanggal Booking</label>
                            <p class="mt-1 text-sm text-stone-700">{{ $booking->created_at->isoFormat('D MMM YYYY, HH:mm') }}</p>
                        </div>
                    </div>

                    <div class="border-t border-stone-200 pt-4 mt-4">
                        <label class="text-xs font-medium text-stone-500 uppercase tracking-wide">Alat yang Disewa</label>
                        <div class="mt-2 flex items-center gap-4">
                            @if($booking->equipment->image)
                                <img src="{{ Storage::url($booking->equipment->image) }}" alt="{{ $booking->equipment->name }}" class="w-16 h-16 rounded-lg object-cover border border-stone-200">
                            @endif
                            <div>
                                <p class="font-semibold text-stone-900">{{ $booking->equipment->name }}</p>
                                <p class="text-sm text-stone-600">{{ $booking->equipment->category->name }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-t border-stone-200 pt-4 mt-4">
                        <div>
                            <label class="text-xs font-medium text-stone-500 uppercase tracking-wide">Tanggal Mulai</label>
                            <p class="mt-1 text-sm font-medium text-stone-900">{{ $booking->start_date->isoFormat('D MMMM YYYY') }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-stone-500 uppercase tracking-wide">Tanggal Selesai</label>
                            <p class="mt-1 text-sm font-medium text-stone-900">{{ $booking->end_date->isoFormat('D MMMM YYYY') }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-stone-500 uppercase tracking-wide">Durasi Sewa</label>
                            <p class="mt-1 text-sm text-stone-700">{{ $booking->start_date->diffInDays($booking->end_date) }} hari</p>
                        </div>
                    </div>

                    {{-- Foto KTP --}}
                    <div class="border-t border-stone-200 pt-4 mt-4">
                        <label class="text-xs font-medium text-stone-500 uppercase tracking-wide">Foto KTP</label>
                        <div class="mt-2">
                            <img src="{{ route('admin.bookings.ktp', $booking->id) }}" alt="KTP {{ $booking->user->name }}" class="max-w-md rounded-lg border-2 border-stone-200 shadow-sm">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Layanan/Catatan Tambahan --}}
            @if($booking->rejection_reason || $booking->bookingReturn)
            <div class="bg-white border border-stone-200 rounded-lg shadow-sm">
                <div class="px-6 py-4 border-b border-stone-200">
                    <h2 class="text-lg font-semibold text-stone-900">Catatan Tambahan</h2>
                </div>
                <div class="p-6 space-y-4">
                    @if($booking->rejection_reason)
                        <div class="bg-danger-50 border border-danger-200 rounded-lg p-4">
                            <p class="text-xs font-medium text-danger-700 uppercase tracking-wide mb-1">Alasan Penolakan</p>
                            <p class="text-sm text-danger-900">{{ $booking->rejection_reason }}</p>
                        </div>
                    @endif

                    @if($booking->bookingReturn)
                        <div class="space-y-3">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs font-medium text-stone-500 uppercase tracking-wide">Kondisi Alat</label>
                                    <p class="mt-1 text-sm font-medium text-stone-900 capitalize">{{ str_replace('_', ' ', $booking->bookingReturn->condition) }}</p>
                                </div>
                                <div>
                                    <label class="text-xs font-medium text-stone-500 uppercase tracking-wide">Tanggal Dikembalikan</label>
                                    <p class="mt-1 text-sm text-stone-700">{{ \Carbon\Carbon::parse($booking->bookingReturn->returned_at)->isoFormat('D MMM YYYY') }}</p>
                                </div>
                            </div>
                            @if($booking->bookingReturn->late_days > 0)
                                <div class="bg-warning-50 border border-warning-200 rounded-lg p-3">
                                    <p class="text-xs font-medium text-warning-700 mb-1">Keterlambatan</p>
                                    <p class="text-sm text-warning-900">{{ $booking->bookingReturn->late_days }} hari (Denda: Rp{{ number_format($booking->bookingReturn->late_fee, 0, ',', '.') }})</p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Action Forms --}}
            @if($booking->status === 'menunggu_verifikasi')
            <div class="bg-white border border-stone-200 rounded-lg shadow-sm p-6">
                <h3 class="text-lg font-semibold text-stone-900 mb-4">Verifikasi Booking</h3>
                <div class="flex flex-col sm:flex-row gap-3">
                    <form method="POST" action="{{ route('admin.bookings.approve', $booking->id) }}" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2.5 bg-primary-500 hover:bg-primary-600 text-white font-semibold rounded-lg transition-colors">
                            Setujui Booking
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.bookings.reject', $booking->id) }}" class="flex-1" x-data="{ reason: '' }">
                        @csrf
                        <div class="space-y-2">
                            <input type="text" name="rejection_reason" x-model="reason" placeholder="Alasan penolakan" class="w-full rounded-lg border-stone-300 text-sm" required>
                            <button type="submit" class="w-full px-4 py-2.5 bg-danger-500 hover:bg-danger-600 text-white font-semibold rounded-lg transition-colors">
                                Tolak Booking
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @endif

            @if($booking->status === 'dibayar')
            <div class="bg-white border border-stone-200 rounded-lg shadow-sm p-6">
                <h3 class="text-lg font-semibold text-stone-900 mb-2">Serah Terima Alat</h3>
                <p class="text-sm text-stone-600 mb-4">Pastikan penyewa telah menyerahkan KTP asli sebagai jaminan sebelum mengklik tombol di bawah.</p>
                <form method="POST" action="{{ route('admin.bookings.hand-over', $booking->id) }}">
                    @csrf
                    <button type="submit" class="px-4 py-2.5 bg-primary-500 hover:bg-primary-600 text-white font-semibold rounded-lg transition-colors">
                        Serahkan Alat ke Penyewa
                    </button>
                </form>
            </div>
            @endif

            @if($booking->status === 'sedang_disewa')
            <div class="bg-white border border-stone-200 rounded-lg shadow-sm p-6">
                <h3 class="text-lg font-semibold text-stone-900 mb-4">Pencatatan Pengembalian Alat</h3>
                <form method="POST" action="{{ route('admin.bookings.return', $booking->id) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1">Tanggal Pengembalian</label>
                        <input type="date" name="returned_at" value="{{ date('Y-m-d') }}" class="w-full rounded-lg border-stone-300" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1">Kondisi Alat</label>
                        <select name="condition" class="w-full rounded-lg border-stone-300" required>
                            <option value="baik">Baik (Tidak ada kerusakan)</option>
                            <option value="rusak_ringan">Rusak Ringan (Goresan kecil, dll)</option>
                            <option value="rusak_berat">Rusak Berat (Perlu perbaikan)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1">Biaya Kerusakan (jika ada)</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-stone-500">Rp</span>
                            <input type="number" name="damage_cost" value="0" min="0" class="w-full rounded-lg border-stone-300 pl-10">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1">Metode Pengembalian Deposit</label>
                        <select name="refund_method" class="w-full rounded-lg border-stone-300" required>
                            <option value="tunai">Tunai</option>
                            <option value="transfer_manual">Transfer Manual</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full px-4 py-2.5 bg-primary-500 hover:bg-primary-600 text-white font-semibold rounded-lg transition-colors">
                        Selesaikan Pengembalian
                    </button>
                </form>
            </div>
            @endif
        </div>

        {{-- Right Column: Summary Panels --}}
        <div class="lg:col-span-1 space-y-6">
            {{-- Info Pembayaran --}}
            <div class="bg-white border border-stone-200 rounded-lg shadow-sm">
                <div class="px-6 py-4 border-b border-stone-200">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                        <h2 class="text-lg font-semibold text-stone-900">Info Pembayaran</h2>
                    </div>
                </div>
                <div class="p-6 space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-stone-600">Biaya Sewa</span>
                        <span class="text-sm font-medium text-stone-900">Rp{{ number_format($booking->rental_fee, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-stone-600">Deposit</span>
                        <span class="text-sm font-medium text-stone-900">Rp{{ number_format($booking->deposit_fee, 0, ',', '.') }}</span>
                    </div>
                    <div class="border-t border-stone-200 pt-3 mt-3">
                        <div class="flex justify-between items-center">
                            <span class="text-base font-semibold text-stone-900">Total Pembayaran</span>
                            <span class="text-lg font-bold text-primary-600">Rp{{ number_format($booking->total_payment, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if($booking->transaction)
                    <div class="border-t border-stone-200 pt-3 mt-3">
                        <div class="space-y-2">
                            <div class="flex justify-between items-center">
                                <span class="text-xs text-stone-500">Status Pembayaran</span>
                                <span class="text-xs font-medium text-stone-700 capitalize">{{ $booking->transaction->status }}</span>
                            </div>
                            @if($booking->transaction->payment_method)
                            <div class="flex justify-between items-center">
                                <span class="text-xs text-stone-500">Metode Pembayaran</span>
                                <span class="text-xs font-medium text-stone-700 uppercase">{{ $booking->transaction->payment_method }}</span>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif

                    @if($booking->bookingReturn)
                    <div class="border-t border-stone-200 pt-3 mt-3 bg-stone-50 -mx-6 -mb-6 px-6 py-4 rounded-b-lg">
                        <p class="text-xs font-medium text-stone-500 uppercase tracking-wide mb-2">Pengembalian Deposit</p>
                        @if($booking->bookingReturn->damage_cost > 0)
                        <div class="flex justify-between items-center text-xs mb-1">
                            <span class="text-danger-600">Biaya Kerusakan</span>
                            <span class="text-danger-700 font-medium">- Rp{{ number_format($booking->bookingReturn->damage_cost, 0, ',', '.') }}</span>
                        </div>
                        @endif
                        @if($booking->bookingReturn->late_fee > 0)
                        <div class="flex justify-between items-center text-xs mb-2">
                            <span class="text-warning-600">Denda Keterlambatan</span>
                            <span class="text-warning-700 font-medium">- Rp{{ number_format($booking->bookingReturn->late_fee, 0, ',', '.') }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between items-center pt-2 border-t border-stone-200">
                            <span class="text-sm font-semibold text-stone-900">Deposit Dikembalikan</span>
                            <span class="text-sm font-bold text-success-600">Rp{{ number_format($booking->bookingReturn->deposit_returned, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Quick Info --}}
            <div class="bg-primary-50 border border-primary-200 rounded-lg p-4">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 text-primary-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div class="text-xs text-primary-900">
                        <p class="font-semibold mb-1">Catatan Penting</p>
                        <p>Pastikan memeriksa kondisi KTP asli dan kondisi alat sebelum serah terima. Deposit akan otomatis dihitung berdasarkan kondisi pengembalian.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
