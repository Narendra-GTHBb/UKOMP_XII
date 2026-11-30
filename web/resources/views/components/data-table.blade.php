@props(['title' => '', 'subtitle' => null, 'actions' => null, 'pagination' => null, 'paginationInfo' => null])

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="flex-1">
            <h3 class="font-semibold text-slate-900">{{ $title }}</h3>
            @if($subtitle)
            <p class="text-sm text-slate-500">{{ $subtitle }}</p>
            @endif
        </div>
        <div class="flex items-center gap-3">
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="search" class="input-base pl-9 w-56" placeholder="Cari...">
            </div>
            <button class="btn-secondary inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                Filter
            </button>
            @if($actions){{ $actions }}@endif
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200">
                    {{ $thead }}
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                {{ $tbody }}
            </tbody>
        </table>
    </div>

    @if($pagination)
    <div class="px-6 py-4 border-t border-slate-200 flex items-center justify-between">
        <p class="text-sm text-slate-500">{{ $paginationInfo }}</p>
        {{ $pagination }}
    </div>
    @endif
</div>
