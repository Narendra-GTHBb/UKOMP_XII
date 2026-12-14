@extends('layouts.app')

@section('title', $title ?? 'Dashboard Admin')

@php
$currentRoute = request()->route() ? request()->route()->getName() : '';
$pendingCount = \App\Models\TripRegistration::where('status', 'menunggu_bayar')->count();

$navItems = [
    [
        'label' => 'Dashboard Utama',
        'url' => route('admin.dashboard'),
        'active' => $currentRoute === 'admin.dashboard',
        'icon' => 'dashboard'
    ],
    [
        'label' => 'Manajemen Open Trip',
        'url' => route('admin.trips.index'),
        'active' => str_starts_with($currentRoute, 'admin.trips'),
        'icon' => 'explore'
    ],
    [
        'label' => 'Kategori Wisata',
        'url' => route('admin.categories.index'),
        'active' => str_starts_with($currentRoute, 'admin.categories'),
        'icon' => 'category'
    ],
    [
        'label' => 'Pemesanan',
        'url' => route('admin.registrations.index'),
        'active' => str_starts_with($currentRoute, 'admin.registrations'),
        'icon' => 'confirmation_number',
        'badge' => $pendingCount > 0 ? $pendingCount : null
    ],
    [
        'label' => 'Tour Guide Lapangan',
        'url' => route('admin.guides.index'),
        'active' => str_starts_with($currentRoute, 'admin.guides'),
        'icon' => 'badge'
    ],
    [
        'label' => 'Pengguna & Traveler',
        'url' => route('admin.users.index'),
        'active' => str_starts_with($currentRoute, 'admin.users'),
        'icon' => 'groups'
    ],
    [
        'label' => 'Laporan Pendapatan',
        'url' => route('admin.reports.index'),
        'active' => str_starts_with($currentRoute, 'admin.reports'),
        'icon' => 'monitoring'
    ],
    [
        'label' => 'Log Aktivitas',
        'url' => route('admin.activity.index'),
        'active' => str_starts_with($currentRoute, 'admin.activity'),
        'icon' => 'history'
    ],
    [
        'label' => 'Demo SQL (Penilaian)',
        'url' => route('admin.sql-demo.index'),
        'active' => str_starts_with($currentRoute, 'admin.sql-demo'),
        'icon' => 'database'
    ],
];
@endphp

@section('body')
<div class="min-h-screen flex bg-background text-on-surface antialiased font-sans">
    {{-- Sidebar Ocean Horizon Design --}}
    <aside class="hidden md:flex md:flex-col w-64 bg-surface-container-low border-r border-outline-variant/30 fixed inset-y-0 z-30">
        {{-- Brand / Logo --}}
        <div class="h-20 flex items-center justify-between px-6 border-b border-outline-variant/20">
            <x-brand-logo href="{{ route('admin.dashboard') }}" label="Tripwise, dashboard admin" size="md" />
        </div>

        {{-- Navigation Menu --}}
        <nav class="flex-1 overflow-y-auto px-4 py-6 space-y-1.5">
            <p class="px-3 text-[11px] font-bold tracking-wider text-outline uppercase mb-2">Navigasi Platform</p>
            @foreach($navItems as $item)
                @php $isActive = $item['active'] ?? false; @endphp
                <a href="{{ $item['url'] }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all {{ $isActive ? 'bg-primary text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container hover:text-inverse-surface' }}">
                    <span class="material-symbols-outlined text-xl {{ $isActive ? 'text-on-primary' : 'text-outline' }}">{{ $item['icon'] }}</span>
                    <span class="truncate flex-1">{{ $item['label'] }}</span>
                    @if(isset($item['badge']))
                        <span class="px-2 py-0.5 text-xs font-bold rounded-full {{ $isActive ? 'bg-on-primary text-primary' : 'bg-primary text-on-primary' }}">
                            {{ $item['badge'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- Admin Footer Profile --}}
        <div class="p-4 border-t border-outline-variant/20 bg-surface-container-lowest/70 m-3 rounded-2xl flex items-center justify-between shadow-xs">
            <a href="{{ route('admin.profile') }}" title="Buka profil admin"
               class="flex items-center gap-3 min-w-0 rounded-xl px-1 py-1 hover:bg-surface-container transition-colors">
                <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-bold text-sm shrink-0">
                    {{ substr(auth()->user()->name ?? 'A', 0, 1) }}
                </div>
                <div class="truncate">
                    <p class="text-xs font-bold text-inverse-surface truncate">{{ auth()->user()->name ?? 'Admin Tripwise' }}</p>
                    <p class="text-[10px] text-outline truncate">{{ auth()->user()->email ?? 'admin@opentrip.test' }}</p>
                </div>
            </a>
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" title="Keluar" class="p-1.5 text-outline hover:text-error hover:bg-error-container/40 rounded-lg transition-colors">
                    <span class="material-symbols-outlined text-lg">logout</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Workspace Container --}}
    {{-- min-w-0 wajib: tanpa ini tabel lebar membuat seluruh halaman melebar di layar HP --}}
    <div class="flex-1 min-w-0 md:pl-64 flex flex-col min-h-screen" x-data="{ mobileMenuOpen: false }">
        {{-- Mobile Sidebar Overlay --}}
        <div x-show="mobileMenuOpen" x-cloak
             class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm md:hidden"
             @click="mobileMenuOpen = false"></div>

        {{-- Mobile Sidebar Drawer --}}
        <aside x-show="mobileMenuOpen" x-cloak
               x-transition:enter="transition ease-out duration-200"
               x-transition:enter-start="-translate-x-full"
               x-transition:enter-end="translate-x-0"
               x-transition:leave="transition ease-in duration-150"
               x-transition:leave-start="translate-x-0"
               x-transition:leave-end="-translate-x-full"
               class="fixed inset-y-0 left-0 z-50 w-72 bg-surface-container-low border-r border-outline-variant/30 flex flex-col md:hidden">
            <div class="h-20 flex items-center justify-between px-6 border-b border-outline-variant/20">
                <x-brand-logo href="{{ route('admin.dashboard') }}" label="Tripwise, dashboard admin" size="md" />
                <button @click="mobileMenuOpen = false" class="p-1.5 rounded-lg text-outline hover:bg-surface-container">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <nav class="flex-1 overflow-y-auto px-4 py-6 space-y-1.5">
                <p class="px-3 text-[11px] font-bold tracking-wider text-outline uppercase mb-2">Navigasi Platform</p>
                @foreach($navItems as $item)
                    @php $isActive = $item['active'] ?? false; @endphp
                    <a href="{{ $item['url'] }}" @click="mobileMenuOpen = false"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all {{ $isActive ? 'bg-primary text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container hover:text-inverse-surface' }}">
                        <span class="material-symbols-outlined text-xl {{ $isActive ? 'text-on-primary' : 'text-outline' }}">{{ $item['icon'] }}</span>
                        <span class="truncate flex-1">{{ $item['label'] }}</span>
                        @if(isset($item['badge']))
                            <span class="px-2 py-0.5 text-xs font-bold rounded-full {{ $isActive ? 'bg-on-primary text-primary' : 'bg-primary text-on-primary' }}">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>
            <div class="p-4 border-t border-outline-variant/20 bg-surface-container-lowest/70 m-3 rounded-2xl flex items-center justify-between shadow-xs">
                <a href="{{ route('admin.profile') }}" @click="mobileMenuOpen = false" title="Buka profil admin"
                   class="flex items-center gap-3 min-w-0 rounded-xl px-1 py-1 hover:bg-surface-container transition-colors">
                    <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-bold text-sm shrink-0">
                        {{ substr(auth()->user()->name ?? 'A', 0, 1) }}
                    </div>
                    <div class="truncate">
                        <p class="text-xs font-bold text-inverse-surface truncate">{{ auth()->user()->name ?? 'Admin Tripwise' }}</p>
                        <p class="text-[10px] text-outline truncate">{{ auth()->user()->email ?? 'admin@opentrip.test' }}</p>
                    </div>
                </a>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="Keluar" class="p-1.5 text-outline hover:text-error hover:bg-error-container/40 rounded-lg transition-colors">
                        <span class="material-symbols-outlined text-lg">logout</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Sticky Top Header Bar --}}
        <header class="h-20 bg-surface-container-lowest/90 backdrop-blur-md border-b border-outline-variant/20 px-4 lg:px-8 flex items-center justify-between sticky top-0 z-20">
            <div class="flex items-center gap-3">
                {{-- Hamburger (Mobile Only) --}}
                <button @click="mobileMenuOpen = true"
                        class="md:hidden p-2 rounded-xl text-outline hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-xl">menu</span>
                </button>
                <div>
                    <span class="text-xs font-bold text-primary tracking-wider uppercase">Panel Operasional</span>
                    <h1 class="text-lg lg:text-xl font-bold text-inverse-surface">@yield('page_title', 'Dashboard')</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" target="_blank"
                   class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-surface-container text-on-surface-variant hover:bg-surface-container-high text-xs font-semibold transition-all">
                    <span class="material-symbols-outlined text-sm">visibility</span>
                    <span>Katalog Publik</span>
                </a>

                <a href="{{ route('admin.trips.create') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary text-on-primary hover:bg-primary-container text-xs font-bold shadow-sm transition-all active:scale-95">
                    <span class="material-symbols-outlined text-sm">add</span>
                    <span class="hidden sm:inline">+ Buat Trip Baru</span>
                    <span class="sm:hidden">+ Baru</span>
                </a>
            </div>
        </header>

        {{-- Main Page Content --}}
        <main class="flex-1 p-6 lg:p-8 space-y-6">
            {{-- Flash Alerts --}}
            @if(session('success'))
                <div class="p-4 rounded-xl bg-tertiary-fixed text-on-tertiary-fixed text-sm font-semibold flex items-center gap-3 shadow-xs">
                    <span class="material-symbols-outlined text-tertiary">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-error-container text-on-error-container text-sm font-semibold flex items-center gap-3 shadow-xs">
                    <span class="material-symbols-outlined text-error">error</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@endsection
