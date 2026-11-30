@props(['status' => 'pending'])

@php
$config = [
    'menunggu_verifikasi' => ['dot' => 'bg-warning-500', 'text' => 'text-warning-700', 'bg' => 'bg-warning-50', 'label' => 'Menunggu Verifikasi'],
    'terverifikasi'       => ['dot' => 'bg-info-500', 'text' => 'text-info-700', 'bg' => 'bg-info-50', 'label' => 'Terverifikasi'],
    'ditolak'             => ['dot' => 'bg-danger-500', 'text' => 'text-danger-700', 'bg' => 'bg-danger-50', 'label' => 'Ditolak'],
    'dibayar'             => ['dot' => 'bg-success-500', 'text' => 'text-success-700', 'bg' => 'bg-success-50', 'label' => 'Dibayar'],
    'sedang_disewa'       => ['dot' => 'bg-info-500 animate-pulse', 'text' => 'text-info-700', 'bg' => 'bg-info-50', 'label' => 'Sedang Disewa'],
    'selesai'             => ['dot' => 'bg-slate-400', 'text' => 'text-slate-600', 'bg' => 'bg-slate-100', 'label' => 'Selesai'],
    'dibatalkan'          => ['dot' => 'bg-danger-500', 'text' => 'text-danger-700', 'bg' => 'bg-danger-50', 'label' => 'Dibatalkan'],
    'available'           => ['dot' => 'bg-success-500', 'text' => 'text-success-700', 'bg' => 'bg-success-50', 'label' => 'Tersedia'],
    'inactive'            => ['dot' => 'bg-slate-400', 'text' => 'text-slate-600', 'bg' => 'bg-slate-100', 'label' => 'Nonaktif'],
];
$c = $config[$status] ?? ['dot' => 'bg-slate-300', 'text' => 'text-slate-600', 'bg' => 'bg-slate-100', 'label' => $status];
@endphp

<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium {{ $c['bg'] }} {{ $c['text'] }}">
    <span class="w-1.5 h-1.5 rounded-full {{ $c['dot'] }}"></span>
    {{ $c['label'] }}
</span>
