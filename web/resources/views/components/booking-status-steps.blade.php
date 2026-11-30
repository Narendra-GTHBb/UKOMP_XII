@props(['currentStatus'])

@php
$steps = [
    ['key' => 'menunggu_verifikasi', 'label' => 'Menunggu Verifikasi'],
    ['key' => 'terverifikasi', 'label' => 'Terverifikasi'],
    ['key' => 'dibayar', 'label' => 'Dibayar'],
    ['key' => 'sedang_disewa', 'label' => 'Sedang Disewa'],
    ['key' => 'selesai', 'label' => 'Selesai'],
];

$statusOrder = [
    'menunggu_verifikasi' => 0,
    'terverifikasi' => 1,
    'dibayar' => 2,
    'sedang_disewa' => 3,
    'selesai' => 4,
    'ditolak' => -1,
    'dibatalkan' => -1,
];

$currentIndex = $statusOrder[$currentStatus] ?? -1;
@endphp

<div class="bg-white border border-stone-200 rounded-lg p-6 mb-6">
    @if(in_array($currentStatus, ['ditolak', 'dibatalkan']))
        <div class="flex items-center justify-center gap-3">
            <div class="w-12 h-12 rounded-full bg-danger-100 flex items-center justify-center">
                <svg class="w-6 h-6 text-danger-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </div>
            <div>
                <p class="text-lg font-semibold text-stone-900">{{ $currentStatus === 'ditolak' ? 'Booking Ditolak' : 'Booking Dibatalkan' }}</p>
                <p class="text-sm text-stone-500">Booking ini tidak dapat dilanjutkan</p>
            </div>
        </div>
    @else
        <div class="flex items-center justify-between">
            @foreach($steps as $index => $step)
                <div class="flex-1 flex items-center {{ $index < count($steps) - 1 ? '' : '' }}">
                    {{-- Step Circle --}}
                    <div class="flex flex-col items-center {{ $index < count($steps) - 1 ? 'flex-1' : '' }}">
                        <div class="flex items-center w-full">
                            <div class="relative z-10">
                                @if($currentIndex >= $index)
                                    <div class="w-10 h-10 rounded-full bg-primary-500 flex items-center justify-center">
                                        @if($currentIndex > $index)
                                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        @else
                                            <span class="text-white font-semibold text-sm">{{ $index + 1 }}</span>
                                        @endif
                                    </div>
                                @else
                                    <div class="w-10 h-10 rounded-full bg-stone-200 flex items-center justify-center">
                                        <span class="text-stone-500 font-medium text-sm">{{ $index + 1 }}</span>
                                    </div>
                                @endif
                            </div>

                            {{-- Connector Line --}}
                            @if($index < count($steps) - 1)
                                <div class="flex-1 h-0.5 {{ $currentIndex > $index ? 'bg-primary-500' : 'bg-stone-200' }} mx-2"></div>
                            @endif
                        </div>

                        {{-- Label --}}
                        <div class="mt-2 text-center max-w-[120px]">
                            <p class="text-xs font-medium {{ $currentIndex >= $index ? 'text-stone-900' : 'text-stone-500' }}">
                                {{ $step['label'] }}
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
