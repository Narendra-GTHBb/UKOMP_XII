@props([
    'size' => 'md',
    'href' => null,
    'tagline' => 'Your Journey, Made Better.',
    'label' => 'Tripwise, beranda',
])

@php
    $sizes = [
        'sm' => ['mark' => 'h-8 w-8', 'text' => 'text-lg'],
        'md' => ['mark' => 'h-10 w-10', 'text' => 'text-xl'],
        'lg' => ['mark' => 'h-14 w-14', 'text' => 'text-3xl'],
    ];
    $scale = $sizes[$size] ?? $sizes['md'];
@endphp

<a href="{{ $href ?? route('home') }}" {{ $attributes->class(['inline-flex', 'shrink-0', 'items-center', 'gap-1.5']) }} aria-label="{{ $label }}">
    <img src="{{ asset('images/tripwise-mark.svg') }}?v=2" alt="" class="{{ $scale['mark'] }} object-contain">
    <span class="flex flex-col">
        <span class="{{ $scale['text'] }} font-extrabold leading-none tracking-[-0.025em] text-[#0B1B3A]">Tr<span>i</span>pw<span class="relative inline-block">ı<span class="absolute left-1/2 top-[0.12em] h-[0.12em] w-[0.12em] -translate-x-1/2 rounded-full bg-[#3B82F6]" aria-hidden="true"></span></span>se</span>
        @if($tagline)
            <span class="mt-1 text-[7px] font-semibold tracking-wide text-slate-500">{{ $tagline }}</span>
        @endif
    </span>
</a>
