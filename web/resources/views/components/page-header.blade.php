@props(['title' => '', 'description' => null, 'breadcrumbs' => null, 'actions' => null])

<div class="mb-8">
    @if($breadcrumbs)
    <nav class="mb-3">
        <ol class="flex items-center gap-2 text-sm text-slate-500">
            @foreach($breadcrumbs as $crumb)
                @if(!$loop->last)
                <li><a href="{{ $crumb['url'] ?? '#' }}" class="hover:text-primary-600 transition-colors">{{ $crumb['label'] }}</a></li>
                <li class="text-slate-300">/</li>
                @else
                <li class="text-slate-700 font-medium">{{ $crumb['label'] }}</li>
                @endif
            @endforeach
        </ol>
    </nav>
    @endif

    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900 tracking-tight">{{ $title }}</h1>
            @if($description)
            <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
            @endif
        </div>
        @if($actions)
        <div class="flex items-center gap-3 shrink-0">
            {{ $actions }}
        </div>
        @endif
    </div>
</div>
