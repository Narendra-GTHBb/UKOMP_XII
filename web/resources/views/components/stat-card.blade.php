@props(['label' => '', 'value' => '', 'change' => null, 'changePositive' => true, 'icon' => null, 'iconBg' => 'bg-primary-50', 'iconColor' => 'text-primary-600'])

<div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
    <div class="flex items-start justify-between">
        <div>
            <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
            <p class="text-3xl font-bold text-slate-900 mt-1 tabular-nums">{{ $value }}</p>
            @if($change)
            <p class="flex items-center gap-1 text-sm mt-2 {{ $changePositive ? 'text-success-600' : 'text-danger-600' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    @if($changePositive)
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    @else
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0v-8m0 8l-8-8-4 4-6-6"/>
                    @endif
                </svg>
                {{ $change }}
                <span class="text-slate-400 font-normal">vs. kemarin</span>
            </p>
            @endif
        </div>
        @if($icon)
        <div class="w-12 h-12 rounded-xl flex items-center justify-center {{ $iconBg }}">
            <svg class="w-6 h-6 {{ $iconColor }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
            </svg>
        </div>
        @endif
    </div>
</div>
