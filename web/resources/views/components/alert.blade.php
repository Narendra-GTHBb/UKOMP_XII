@props(['type' => 'info', 'title' => null, 'dismissible' => false])

@php
$variants = [
    'info'    => 'bg-info-50 border-info-200 text-info-800',
    'success' => 'bg-success-50 border-success-200 text-success-800',
    'warning' => 'bg-warning-50 border-warning-200 text-warning-800',
    'danger'  => 'bg-danger-50 border-danger-200 text-danger-800',
];
$icons = [
    'info' => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    'success' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
    'warning' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4.5c-.77-.833-2.694-.833-3.464 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z',
    'danger' => 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
];
@endphp

<div data-alert class="flex gap-3 p-4 border rounded-lg {{ $variants[$type] }}">
    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icons[$type] }}"/>
    </svg>
    <div class="flex-1 text-sm">
        @if($title)
        <p class="font-semibold mb-0.5">{{ $title }}</p>
        @endif
        {{ $slot }}
    </div>
    @if($dismissible)
    <button x-on:click="$el.closest('[data-alert]').remove()"
            class="shrink-0 opacity-60 hover:opacity-100 transition-opacity">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
    @endif
</div>
