@props(['href' => '#', 'active' => false, 'icon' => null])

<a href="{{ $href }}"
   @class([
       'flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium transition-colors',
       'text-slate-600 hover:text-slate-900 hover:bg-slate-50' => !$active,
       'text-primary-700 bg-primary-50' => $active,
   ])>
    @if($icon)
    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
    </svg>
    @endif
    {{ $slot }}
</a>
