@props([
    'trip',
    'tripImage' => null,
    'heightClass' => 'h-64 sm:h-[380px] lg:h-[440px]',
])

@php
    $galleryUrls = collect([$tripImage])
        ->merge(
            $trip->images->map(
                fn ($image) => \Illuminate\Support\Str::startsWith($image->path, ['http://', 'https://'])
                    ? $image->path
                    : asset('storage/' . $image->path)
            )
        )
        ->filter()
        ->unique()
        ->values();

    $heroImage = $galleryUrls->first();
@endphp

<div
    class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm"
    x-data="{ active: @js($heroImage) }"
>
    @if($heroImage)
        <div class="relative">
            <img
                :src="active"
                src="{{ $heroImage }}"
                alt="{{ $trip->title }}"
                class="{{ $heightClass }} w-full object-cover"
            >

            @if($galleryUrls->count() > 1)
                <div class="absolute bottom-3 right-3 rounded-full bg-black/60 px-2.5 py-1 text-[11px] font-bold text-white">
                    {{ $galleryUrls->count() }} foto
                </div>
            @endif
        </div>

        @if($galleryUrls->count() > 1)
            <div class="flex gap-2 overflow-x-auto p-3">
                @foreach($galleryUrls as $url)
                    <button
                        type="button"
                        @click="active = @js($url)"
                        class="h-16 w-24 shrink-0 overflow-hidden rounded-lg border-2 transition"
                        :class="active === @js($url) ? 'border-[#005da6]' : 'border-transparent hover:border-slate-300'"
                        aria-label="Lihat foto {{ $loop->iteration }}"
                    >
                        <img src="{{ $url }}" alt="Foto {{ $loop->iteration }}" class="h-full w-full object-cover">
                    </button>
                @endforeach
            </div>
        @endif
    @else
        <div class="flex {{ $heightClass }} items-center justify-center bg-sky-50 text-sky-200">
            <span class="material-symbols-outlined text-8xl">landscape</span>
        </div>
    @endif
</div>
