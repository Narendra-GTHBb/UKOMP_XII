@extends('layouts.admin')

@section('title', 'Laporan Pendapatan')
@section('page_title', 'Laporan Pendapatan')

@section('content')
@php
    $formatRupiah = fn ($value) => 'Rp'.number_format((int) $value, 0, ',', '.');
    $maxMonthly = max(1, $monthly->max('gross'));
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xl lg:text-2xl font-extrabold text-inverse-surface tracking-tight">Laporan Pendapatan</span>
                <span class="px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-xs font-bold">Rekap Keuangan</span>
            </div>
            <p class="text-xs text-on-surface-variant mt-1">
                Dihitung dari pendaftaran berstatus <span class="font-bold">terdaftar</span> pada tanggal pembayaran,
                dikurangi refund yang sudah benar-benar dikembalikan.
            </p>
        </div>

        <a href="{{ route('admin.reports.export', request()->query()) }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-md hover:bg-primary-container transition-all active:scale-95 self-start md:self-auto">
            <span class="material-symbols-outlined text-sm">download</span>
            <span>Export CSV</span>
        </a>
    </div>

    <!-- Filter -->
    <div class="rounded-2xl bg-surface-container-lowest p-4 shadow-xs border border-outline-variant/20 space-y-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-outline mr-1">Periode cepat:</span>
            @foreach(['bulan_ini' => 'Bulan Ini', 'bulan_lalu' => 'Bulan Lalu', 'tahun_ini' => 'Tahun Ini'] as $key => $label)
                <a href="{{ route('admin.reports.index', array_filter(['preset' => $key, 'trip_id' => $tripId])) }}"
                   class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ $preset === $key ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="from" class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Dari Tanggal</label>
                <input id="from" type="date" name="from" value="{{ $from }}"
                       class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
            </div>

            <div>
                <label for="to" class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Sampai Tanggal</label>
                <input id="to" type="date" name="to" value="{{ $to }}"
                       class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
            </div>

            <div class="min-w-[220px]">
                <label for="trip_id" class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Paket Trip</label>
                <select id="trip_id" name="trip_id"
                        class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                    <option value="">Semua Trip</option>
                    @foreach($trips as $trip)
                        <option value="{{ $trip->id }}" {{ (int) $tripId === $trip->id ? 'selected' : '' }}>{{ $trip->title }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit"
                    class="px-4 py-2 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-md hover:bg-primary-container transition-all active:scale-95">Terapkan</button>

            @if($tripId || $preset)
                <a href="{{ route('admin.reports.index') }}"
                   class="px-3 py-2 rounded-xl bg-surface-container-low text-outline hover:text-on-surface text-xs font-semibold">Reset</a>
            @endif
        </form>
    </div>

    <!-- Kartu Ringkasan -->
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl bg-surface-container-lowest p-5 shadow-xs border border-outline-variant/20">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-wider text-outline">Pendapatan Kotor</p>
                <span class="material-symbols-outlined text-primary text-xl">payments</span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-inverse-surface">{{ $formatRupiah($summary['gross']) }}</p>
            <p class="mt-1 text-[11px] text-outline">{{ $summary['participants'] }} pendaftaran lunas</p>
        </div>

        <div class="rounded-2xl bg-surface-container-lowest p-5 shadow-xs border border-outline-variant/20">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-wider text-outline">Refund</p>
                <span class="material-symbols-outlined text-error text-xl">undo</span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-error">{{ $formatRupiah($summary['refund']) }}</p>
            <p class="mt-1 text-[11px] text-outline">Sudah dikembalikan pada periode ini</p>
        </div>

        <div class="rounded-2xl bg-primary p-5 shadow-md">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-wider text-white/70">Pendapatan Bersih</p>
                <span class="material-symbols-outlined text-white text-xl">savings</span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-white">{{ $formatRupiah($summary['net']) }}</p>
            <p class="mt-1 text-[11px] text-white/70">Rata-rata {{ $formatRupiah($summary['average_per_pax']) }} / peserta</p>
        </div>

        <div class="rounded-2xl bg-surface-container-lowest p-5 shadow-xs border border-outline-variant/20">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-wider text-outline">Okupansi</p>
                <span class="material-symbols-outlined text-primary text-xl">event_seat</span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-inverse-surface">{{ $summary['occupancy'] }}%</p>
            <p class="mt-1 text-[11px] text-outline">{{ $summary['pax'] }} peserta dari {{ $summary['quota'] }} kuota</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Tren 6 Bulan -->
        <div class="rounded-2xl bg-surface-container-lowest p-5 shadow-xs border border-outline-variant/20 lg:col-span-1">
            <p class="text-sm font-bold text-inverse-surface">Tren 6 Bulan</p>
            <p class="text-[11px] text-outline mb-4">Pendapatan kotor per bulan (Rp)</p>

            <div class="flex items-end justify-between gap-2 h-40">
                @foreach($monthly as $month)
                    @php
                        $hasValue = $month['gross'] > 0;
                        $height = $hasValue ? max(8, (int) round(($month['gross'] / $maxMonthly) * 100)) : 2;
                    @endphp
                    <div class="flex-1 flex flex-col items-center justify-end gap-1.5 h-full">
                        <span class="text-[9px] font-bold {{ $hasValue ? 'text-on-surface-variant' : 'text-outline/60' }} text-center leading-tight">
                            {{ $hasValue ? number_format($month['gross'] / 1000, 0, ',', '.') . 'k' : '-' }}
                        </span>
                        <div class="w-full rounded-t-lg transition-colors {{ $hasValue ? 'bg-primary/80 hover:bg-primary' : 'bg-surface-container' }}"
                             style="height: {{ $height }}%"
                             title="{{ $month['label'] }}: {{ $formatRupiah($month['gross']) }}"></div>
                        <span class="text-[9px] font-semibold text-outline whitespace-nowrap">{{ $month['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Tabel Per Trip -->
        <div class="rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 overflow-hidden lg:col-span-2">
            <div class="px-5 py-4 border-b border-outline-variant/15 flex items-center justify-between">
                <div>
                    <p class="text-sm font-bold text-inverse-surface">Rekap Per Paket Trip</p>
                    <p class="text-[11px] text-outline">{{ $summary['trip_count'] }} trip dengan transaksi pada periode ini</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-surface-container-low text-outline text-[11px] uppercase tracking-wider">
                            <th class="py-3 px-4">Paket Trip</th>
                            <th class="py-3 px-4 text-center whitespace-nowrap">Peserta</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap">Kotor</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap">Refund</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap">Bersih</th>
                            <th class="py-3 px-4 text-center whitespace-nowrap">Okupansi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/15">
                        @forelse($perTrip as $row)
                            <tr class="hover:bg-surface-container-low/60 transition">
                                <td class="py-3 px-4">
                                    <a href="{{ route('admin.registrations.index', ['trip_package_id' => $row->id]) }}"
                                       class="text-xs font-bold text-inverse-surface hover:text-primary">{{ $row->title }}</a>
                                    <span class="block text-[10px] text-outline">
                                        {{ $row->category_name }}
                                        @if($row->departure_date) · berangkat {{ $row->departure_date->format('d M Y') }} @endif
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center text-xs font-bold text-on-surface">{{ $row->pax }}</td>
                                <td class="py-3 px-4 text-right text-xs font-semibold text-on-surface">{{ $formatRupiah($row->gross) }}</td>
                                <td class="py-3 px-4 text-right text-xs font-semibold {{ $row->refund > 0 ? 'text-error' : 'text-outline' }}">
                                    {{ $row->refund > 0 ? '-'.$formatRupiah($row->refund) : '-' }}
                                </td>
                                <td class="py-3 px-4 text-right text-xs font-extrabold text-primary">{{ $formatRupiah($row->net) }}</td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2 justify-center">
                                        <div class="w-14 h-1.5 rounded-full bg-surface-container overflow-hidden">
                                            <div class="h-full rounded-full bg-primary" style="width: {{ $row->occupancy }}%"></div>
                                        </div>
                                        <span class="text-[10px] font-bold text-on-surface-variant">{{ $row->occupancy }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-16 text-center">
                                    <span class="material-symbols-outlined text-4xl text-outline/40">bar_chart</span>
                                    <p class="mt-2 text-sm font-bold text-on-surface-variant">Belum ada pendapatan pada periode ini</p>
                                    <p class="text-xs text-outline mt-1">Coba ubah rentang tanggal atau pilih "Tahun Ini".</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    @if($perTrip->isNotEmpty())
                        <tfoot>
                            <tr class="bg-surface-container-low/70 font-bold text-inverse-surface">
                                <td class="py-3 px-4 text-xs uppercase tracking-wider">Total</td>
                                <td class="py-3 px-4 text-center text-xs">{{ $summary['pax'] }}</td>
                                <td class="py-3 px-4 text-right text-xs">{{ $formatRupiah($summary['gross']) }}</td>
                                <td class="py-3 px-4 text-right text-xs {{ $summary['refund'] > 0 ? 'text-error' : '' }}">
                                    {{ $summary['refund'] > 0 ? '-'.$formatRupiah($summary['refund']) : '-' }}
                                </td>
                                <td class="py-3 px-4 text-right text-xs text-primary">{{ $formatRupiah($summary['net']) }}</td>
                                <td class="py-3 px-4 text-center text-xs">{{ $summary['occupancy'] }}%</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
