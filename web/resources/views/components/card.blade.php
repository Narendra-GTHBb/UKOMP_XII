@props(['header' => null, 'subheader' => null, 'headerAction' => null, 'padding' => 'p-6', 'footer' => null])

<div {{ $attributes->merge(['class' => 'bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden']) }}>
    @if($header)
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <div>
            <h3 class="text-base font-semibold text-slate-900">{{ $header }}</h3>
            @if($subheader)
            <p class="text-sm text-slate-500 mt-0.5">{{ $subheader }}</p>
            @endif
        </div>
        @if($headerAction)
        <div>{{ $headerAction }}</div>
        @endif
    </div>
    @endif
    <div class="{{ $padding }}">
        {{ $slot }}
    </div>
    @if($footer)
    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
        {{ $footer }}
    </div>
    @endif
</div>
