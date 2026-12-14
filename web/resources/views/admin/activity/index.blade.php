@extends('layouts.admin')

@section('title', 'Log Aktivitas')
@section('page_title', 'Log Aktivitas Admin')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xl lg:text-2xl font-extrabold text-inverse-surface tracking-tight">Jejak Aktivitas</span>
                <span class="px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-xs font-bold">Audit Trail</span>
            </div>
            <p class="text-xs text-on-surface-variant mt-1">
                Catatan kronologis aksi admin dan perubahan status pembayaran. Berguna untuk menelusuri siapa mengubah data apa.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <div class="rounded-2xl bg-surface-container-lowest px-4 py-2.5 shadow-xs border border-outline-variant/20 text-center">
                <p class="text-[10px] font-bold uppercase tracking-wider text-outline">Hari Ini</p>
                <p class="text-lg font-extrabold text-primary">{{ number_format($totalToday, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-surface-container-lowest px-4 py-2.5 shadow-xs border border-outline-variant/20 text-center">
                <p class="text-[10px] font-bold uppercase tracking-wider text-outline">Total</p>
                <p class="text-lg font-extrabold text-inverse-surface">{{ number_format($totalAll, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="rounded-2xl bg-surface-container-lowest p-4 shadow-xs border border-outline-variant/20">
        <form method="GET" action="{{ route('admin.activity.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[200px]">
                <label for="search" class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Cari</label>
                <input id="search" name="search" value="{{ $search }}" placeholder="Deskripsi, nama admin, atau kode pendaftaran..."
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
            </div>

            <div class="min-w-[200px]">
                <label for="action" class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Jenis Aksi</label>
                <select id="action" name="action"
                        class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                    <option value="">Semua Aksi</option>
                    @foreach(\App\Services\ActivityLogService::ACTIONS as $key => $label)
                        <option value="{{ $key }}" {{ $action === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="from" class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Dari</label>
                <input id="from" type="date" name="from" value="{{ $from }}"
                       class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
            </div>

            <div>
                <label for="to" class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Sampai</label>
                <input id="to" type="date" name="to" value="{{ $to }}"
                       class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
            </div>

            <button type="submit"
                    class="px-4 py-2 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-md hover:bg-primary-container transition-all active:scale-95">Filter</button>

            @if($action || $search !== '' || $from || $to)
                <a href="{{ route('admin.activity.index') }}"
                   class="px-3 py-2 rounded-xl bg-surface-container-low text-outline hover:text-on-surface text-xs font-semibold">Reset</a>
            @endif
        </form>
    </div>

    <!-- Tabel Log -->
    <div class="rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-surface-container-low text-outline text-[11px] uppercase tracking-wider">
                        <th class="py-3 px-4 whitespace-nowrap">Waktu</th>
                        <th class="py-3 px-4 whitespace-nowrap">Pelaku</th>
                        <th class="py-3 px-4 whitespace-nowrap">Aksi</th>
                        <th class="py-3 px-4">Keterangan</th>
                        <th class="py-3 px-4 whitespace-nowrap">Pendaftaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/15">
                    @forelse($logs as $log)
                        @php
                            $group = \Illuminate\Support\Str::before($log->action, '.');
                            $badgeClass = match ($group) {
                                'trip' => 'bg-primary/10 text-primary',
                                'registration' => 'bg-emerald-100 text-emerald-800',
                                'category' => 'bg-indigo-100 text-indigo-800',
                                'announcement' => 'bg-amber-100 text-amber-800',
                                'guide' => 'bg-cyan-100 text-cyan-800',
                                'user' => 'bg-rose-100 text-rose-800',
                                'admin' => 'bg-surface-container text-on-surface-variant',
                                default => 'bg-surface-container text-on-surface-variant',
                            };
                        @endphp
                        <tr class="hover:bg-surface-container-low/60 transition align-top">
                            <td class="py-3 px-4 whitespace-nowrap text-xs font-semibold text-on-surface-variant">
                                {{ $log->created_at?->format('d M Y') }}
                                <span class="block text-[10px] text-outline">{{ $log->created_at?->format('H:i') }} WIB</span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if($log->user)
                                    <span class="text-xs font-bold text-inverse-surface">{{ $log->user->name }}</span>
                                    <span class="block text-[10px] text-outline">{{ $log->user->role === 'admin' ? 'Admin' : 'Peserta' }}</span>
                                @else
                                    <span class="text-xs font-semibold text-outline">Sistem</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-bold {{ $badgeClass }}">
                                    {{ \App\Services\ActivityLogService::label($log->action) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-xs text-on-surface">
                                {{ $log->description }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if($log->registration)
                                    <a href="{{ route('admin.registrations.show', $log->registration) }}"
                                       class="text-[11px] font-bold text-primary hover:underline font-mono">{{ $log->registration->registration_code }}</a>
                                @else
                                    <span class="text-[11px] text-outline">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-16 text-center">
                                <span class="material-symbols-outlined text-4xl text-outline/40">history_toggle_off</span>
                                <p class="mt-2 text-sm font-bold text-on-surface-variant">Belum ada aktivitas tercatat</p>
                                <p class="text-xs text-outline mt-1">Aktivitas admin akan muncul di sini secara otomatis.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-4 py-3 border-t border-outline-variant/15 bg-surface-container-low/40">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
