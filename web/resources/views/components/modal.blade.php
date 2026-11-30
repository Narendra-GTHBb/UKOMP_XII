@props(['name' => '', 'title' => '', 'subtitle' => null, 'maxWidth' => 'max-w-lg', 'footer' => null])

<div x-data="{ open: false }"
     x-on:open-modal.window="if($event.detail === '{{ $name }}') open = true"
     x-on:close-modal.window="open = false"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4">

    <div x-show="open"
         x-transition:enter="transition-opacity ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-150"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-900/50"
         x-on:click="open = false">
    </div>

    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-1"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         class="relative bg-white rounded-xl shadow-xl w-full {{ $maxWidth }} z-10">

        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
            <div>
                <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
                @if($subtitle)
                <p class="text-sm text-slate-500 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            <button x-on:click="open = false"
                    class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="px-6 py-5">
            {{ $slot }}
        </div>

        @if($footer)
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3 rounded-b-xl">
            {{ $footer }}
        </div>
        @endif
    </div>
</div>
