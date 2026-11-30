@props(['href' => '#', 'active' => false, 'icon' => null, 'badge' => null])

<a href="{{ $href }}"
   @class([
       'flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg mx-2 transition-all',
       'text-slate-400 hover:text-white hover:bg-slate-700/50' => !$active,
       'text-white bg-slate-700/50 font-medium border-l-2 border-primary-500 pl-[14px]' => $active,
   ])>
    @if($icon)
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
    </svg>
    @endif
    <span class="flex-1">{{ $slot }}</span>
    @if($badge)
    <span class="text-xs bg-primary-500 text-white px-1.5 py-0.5 rounded-full">{{ $badge }}</span>
    @endif
</a>
