@props(['trip'])

@php
    $status = $trip->timeline_status;
    $config = [
        'akan_berangkat' => [
            'class' => 'bg-sky-50 text-sky-700 ring-sky-200',
            'icon' => 'schedule',
            'label' => 'Akan berangkat',
        ],
        'berlangsung' => [
            'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'icon' => 'explore',
            'label' => 'Sedang berlangsung',
        ],
        'selesai' => [
            'class' => 'bg-slate-100 text-slate-600 ring-slate-200',
            'icon' => 'check_circle',
            'label' => 'Selesai',
        ],
        'dibatalkan' => [
            'class' => 'bg-rose-50 text-rose-700 ring-rose-200',
            'icon' => 'cancel',
            'label' => 'Dibatalkan',
        ],
        'belum_dijadwalkan' => [
            'class' => 'bg-slate-100 text-slate-600 ring-slate-200',
            'icon' => 'event_busy',
            'label' => 'Jadwal belum tersedia',
        ],
    ];
    $badge = $config[$status] ?? $config['belum_dijadwalkan'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold ring-1 '.$badge['class']]) }}>
    <span class="material-symbols-outlined text-base">{{ $badge['icon'] }}</span>
    {{ $badge['label'] }}
</span>
