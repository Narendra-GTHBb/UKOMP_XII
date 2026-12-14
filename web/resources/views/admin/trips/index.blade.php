@extends('layouts.admin')

@section('title', 'Manajemen Paket Open Trip')
@section('page_title', 'Manajemen Paket Open Trip')

@section('content')
<div class="space-y-6">
    <!-- Header Title & Action Buttons -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xl lg:text-2xl font-extrabold text-inverse-surface tracking-tight">Katalog Paket Wisata</span>
                <span class="px-2.5 py-0.5 rounded-full bg-surface-container-high text-primary text-xs font-bold">Live Editor</span>
            </div>
            <p class="text-xs text-on-surface-variant mt-1">
                Kelola seluruh penawaran paket wisata bersama, kuota peserta, jadwal, dan penetapan harga.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.trips.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-md hover:bg-primary-container transition-all active:scale-95">
                <span class="material-symbols-outlined text-sm">add_circle</span>
                <span>+ Tambah Paket Trip Baru</span>
            </a>
        </div>
    </div>

    <!-- Operational Filter, Counters & Toolbar Card -->
    <div class="flex flex-col rounded-2xl bg-surface-container-lowest p-5 shadow-xs border border-outline-variant/20 gap-4">
        <!-- Top Quick Status Counters -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-outline-variant/10">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.trips.index') }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ !request('status') ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' }}">
                    <span>Semua Paket</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ !request('status') ? 'bg-on-primary text-primary' : 'bg-surface-container text-on-surface' }}">
                        {{ \App\Models\TripPackage::count() }}
                    </span>
                </a>

                <a href="{{ route('admin.trips.index', ['status' => 'dibuka']) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ request('status') === 'dibuka' ? 'bg-tertiary-fixed text-on-tertiary-fixed' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                    <span>Dibuka</span>
                    <span class="text-xs font-semibold">{{ \App\Models\TripPackage::where('status', 'dibuka')->count() }}</span>
                </a>

                <a href="{{ route('admin.trips.index', ['status' => 'berlangsung']) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ request('status') === 'berlangsung' ? 'bg-secondary-fixed text-on-secondary-fixed' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="w-2 h-2 rounded-full bg-secondary"></span>
                    <span>Berlangsung</span>
                    <span class="text-xs font-semibold">{{ \App\Models\TripPackage::where('status', 'berlangsung')->count() }}</span>
                </a>

                <a href="{{ route('admin.trips.index', ['status' => 'selesai']) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ request('status') === 'selesai' ? 'bg-surface-container-high text-on-surface' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="w-2 h-2 rounded-full bg-outline"></span>
                    <span>Selesai</span>
                    <span class="text-xs font-semibold">{{ \App\Models\TripPackage::where('status', 'selesai')->count() }}</span>
                </a>
            </div>

            <div class="text-xs text-outline font-semibold">
                Menampilkan {{ $trips->total() }} total destinasi
            </div>
        </div>

        <!-- Search & Filter Controls -->
        <form method="GET" action="{{ route('admin.trips.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 pt-1">
            <!-- Search Input -->
            <div class="md:col-span-5 relative flex items-center">
                <span class="material-symbols-outlined absolute left-3.5 text-outline text-lg">search</span>
                <input name="search" value="{{ request('search') }}"
                       class="w-full pl-10 pr-4 py-2 bg-surface-container-low rounded-xl text-xs font-medium text-on-surface placeholder-outline focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all"
                       placeholder="Cari nama paket, destinasi, atau kode..." type="text"/>
            </div>

            <!-- Category Filter -->
            <div class="md:col-span-4 relative">
                <select name="category_id"
                        class="w-full appearance-none pl-3.5 pr-8 py-2 bg-surface-container-low rounded-xl text-xs font-semibold text-on-surface focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all">
                    <option value="">Semua Kategori Wisata</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <span class="material-symbols-outlined absolute right-2.5 top-2.5 text-outline pointer-events-none text-base">expand_more</span>
            </div>

            <div class="md:col-span-3 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-4 rounded-xl bg-primary text-on-primary text-xs font-bold hover:bg-primary-container transition-all">
                    Terapkan Filter
                </button>
                @if(request()->hasAny(['search', 'category_id', 'status']))
                    <a href="{{ route('admin.trips.index') }}" class="px-3 py-2 rounded-xl bg-surface-container-low text-outline hover:text-on-surface text-xs font-semibold">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Trips Catalog Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($trips as $trip)
            <div class="flex flex-col bg-surface-container-lowest rounded-2xl overflow-hidden shadow-xs border border-outline-variant/20 hover:shadow-md transition-shadow group">
                <!-- Cover Image & Badges -->
                <div class="relative h-48 w-full overflow-hidden bg-surface-container">
                    @if($trip->cover_image)
                        <img src="{{ str_starts_with($trip->cover_image, 'http') ? $trip->cover_image : asset('storage/' . $trip->cover_image) }}"
                             alt="{{ $trip->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-outline">
                            <span class="material-symbols-outlined text-4xl">landscape</span>
                        </div>
                    @endif

                    <div class="absolute inset-0 bg-gradient-to-t from-inverse-surface/80 via-inverse-surface/20 to-transparent"></div>

                    <!-- Category Badge -->
                    <div class="absolute top-3 left-3">
                        <span class="px-2.5 py-1 rounded-full bg-surface-container-lowest/90 backdrop-blur-md text-primary text-[11px] font-bold shadow-xs">
                            {{ $trip->category->name ?? 'Wisata' }}
                        </span>
                    </div>

                    <!-- Status Pill -->
                    <div class="absolute top-3 right-3 flex flex-col items-end gap-1">
                        @if($trip->status === 'dibuka')
                            <span class="px-2.5 py-1 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-[11px] font-bold shadow-xs">
                                Dibuka
                            </span>
                        @elseif($trip->status === 'berlangsung')
                            <span class="px-2.5 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed text-[11px] font-bold shadow-xs">
                                Berlangsung
                            </span>
                        @elseif($trip->status === 'selesai')
                            <span class="px-2.5 py-1 rounded-full bg-surface-container-highest text-on-surface text-[11px] font-bold shadow-xs">
                                Selesai
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full bg-error-container text-on-error-container text-[11px] font-bold shadow-xs">
                                Dibatalkan
                            </span>
                        @endif

                        @unless($trip->is_published)
                            <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold shadow-xs"
                                  title="Belum tampil di katalog web maupun aplikasi">
                                Draf / Belum Tayang
                            </span>
                        @endunless
                    </div>

                    <!-- Bottom Destination & Schedule info on Image -->
                    <div class="absolute bottom-3 left-3 right-3 text-white">
                        <span class="text-xs font-semibold flex items-center gap-1 text-white/90 truncate">
                            <span class="material-symbols-outlined text-sm">location_on</span>
                            {{ $trip->destination }}
                        </span>
                        <div class="text-[11px] text-white/75 mt-0.5 font-medium flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs">calendar_today</span>
                            {{ $trip->departure_date->format('d M Y') }}@if($trip->departure_time) {{ substr($trip->departure_time, 0, 5) }}@endif
                            s/d {{ $trip->return_date->format('d M Y') }}@if($trip->return_time) {{ substr($trip->return_time, 0, 5) }}@endif
                        </div>
                    </div>
                </div>

                <!-- Body Content -->
                <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                    <div>
                        <h3 class="text-base font-extrabold text-inverse-surface line-clamp-1 group-hover:text-primary transition-colors">
                            {{ $trip->title }}
                        </h3>

                        <!-- Kuota / Slots Bar -->
                        <div class="mt-3 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-on-surface-variant font-medium">Sisa Slot Kuota</span>
                                @if($trip->available_slots <= 0)
                                    <span class="font-bold text-error">Habis / Penuh</span>
                                @elseif($trip->available_slots <= round($trip->quota * 0.2))
                                    <span class="font-bold text-error">Hampir Penuh ({{ $trip->available_slots }} slot)</span>
                                @else
                                    <span class="font-bold text-tertiary">{{ $trip->available_slots }} dari {{ $trip->quota }} slot</span>
                                @endif
                            </div>
                            <div class="w-full bg-surface-container rounded-full h-1.5 overflow-hidden">
                                @php
                                    $percent = min(100, round((($trip->quota - $trip->available_slots) / max(1, $trip->quota)) * 100));
                                @endphp
                                <div class="h-1.5 rounded-full {{ $trip->available_slots <= round($trip->quota * 0.2) ? 'bg-error' : 'bg-primary' }}" style="width: {{ $percent }}%"></div>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[11px] text-outline">
                                <span>{{ $trip->paid_slots }} pax terisi</span>
                                @if($trip->held_slots > 0)
                                    <span class="text-amber-700 font-medium">{{ $trip->held_slots }} slot ditahan</span>
                                @endif
                            </div>
                        </div>

                        <!-- Price Tag -->
                        <div class="mt-4 pt-3 border-t border-outline-variant/15 flex items-baseline justify-between">
                            <span class="text-xs text-outline font-semibold uppercase">Biaya / Pax:</span>
                            <span class="text-base font-extrabold text-inverse-surface tabular-nums">
                                Rp{{ number_format($trip->price, 0, ',', '.') }}
                            </span>
                        </div>

                        <!-- Tour Guide Info -->
                        @if($trip->tourGuide)
                        <div class="mt-2.5 flex items-center gap-2 text-xs bg-surface-container px-3 py-2 rounded-xl">
                            <span class="material-symbols-outlined text-sm text-primary">badge</span>
                            <div class="min-w-0">
                                <span class="font-bold text-inverse-surface truncate block">{{ $trip->tourGuide->name }}</span>
                                <span class="text-outline font-mono text-[10px]">{{ $trip->tourGuide->license_number }}</span>
                            </div>
                            <span class="ml-auto shrink-0 px-1.5 py-0.5 rounded-full text-[10px] font-bold
                                {{ $trip->tourGuide->status === 'bertugas' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $trip->tourGuide->status === 'bertugas' ? 'Bertugas' : 'Siap' }}
                            </span>
                        </div>
                        @endif
                    </div>

                    <!-- Operational Buttons Footer -->
                    <div class="pt-3 border-t border-outline-variant/15 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('admin.trips.registrations', $trip) }}"
                               class="px-3 py-1.5 rounded-lg bg-surface-container-low text-primary text-xs font-bold hover:bg-surface-container transition-colors inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">groups</span>
                                <span>Peserta</span>
                            </a>
                            <a href="{{ route('admin.trips.announcements.index', $trip) }}"
                               class="px-3 py-1.5 rounded-lg bg-surface-container-low text-on-surface-variant text-xs font-bold hover:bg-surface-container transition-colors inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">campaign</span>
                                <span>Info</span>
                            </a>
                        </div>

                        <div class="flex items-center gap-1">
                            <a href="{{ route('admin.trips.duplicate', $trip) }}"
                               class="px-2.5 py-1.5 rounded-lg bg-tertiary-fixed text-on-tertiary-fixed text-xs font-bold hover:bg-tertiary-fixed-dim transition-colors inline-flex items-center gap-1 shadow-2xs"
                               title="Buka jadwal keberangkatan / batch baru dari paket ini">
                                <span class="material-symbols-outlined text-sm">event_repeat</span>
                                <span>+ Batch</span>
                            </a>
                            <a href="{{ route('admin.trips.edit', $trip) }}"
                               class="p-2 rounded-lg text-outline hover:text-primary hover:bg-primary/10 transition-colors" title="Ubah Paket">
                                <span class="material-symbols-outlined text-lg">edit</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center bg-surface-container-lowest rounded-2xl border border-outline-variant/20 text-outline">
                <span class="material-symbols-outlined text-4xl mb-2 text-outline">search_off</span>
                <p class="text-sm font-semibold">Tidak ada paket trip yang cocok dengan filter Anda.</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $trips->links() }}
    </div>
</div>
@endsection
