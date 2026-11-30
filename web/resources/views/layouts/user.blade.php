@extends('layouts.app')

@section('title', $title ?? 'Dashboard')

@section('body')
<div class="min-h-screen flex flex-col bg-slate-50">
    {{-- Top Nav --}}
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-6">
                <x-brand-logo size="sm" class="gap-2" />
                <nav class="hidden md:flex items-center gap-1">
                    <a href="{{ route('user.dashboard') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('user.dashboard') ? 'bg-[#005da6]/10 text-[#005da6]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-800' }} transition-all flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-lg">explore</span>
                        Dashboard
                    </a>
                    <a href="{{ route('user.bookings') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('user.bookings*') ? 'bg-[#005da6]/10 text-[#005da6]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-800' }} transition-all flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-lg">confirmation_number</span>
                        Reservasi Saya
                    </a>
                    <a href="{{ route('user.profile') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('user.profile') ? 'bg-[#005da6]/10 text-[#005da6]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-800' }} transition-all flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-lg">person</span>
                        Profil
                    </a>
                </nav>
            </div>
            <div class="flex items-center gap-3">
                @auth
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="flex items-center gap-2 text-sm font-semibold text-slate-700 hover:text-slate-900 transition-colors">
                        @if(Auth::user()->avatar)
                            <img src="{{ Auth::user()->avatar }}" alt="" class="w-8 h-8 rounded-full border-2 border-slate-200 object-cover">
                        @else
                            <div class="w-8 h-8 rounded-full bg-[#005da6] flex items-center justify-center text-white text-xs font-bold">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                        @endif
                        <span class="hidden sm:inline">{{ Auth::user()->name }}</span>
                        <span class="material-symbols-outlined text-sm text-slate-400">expand_more</span>
                    </button>
                    <div x-show="open" @click.outside="open = false" x-cloak x-transition
                         class="absolute right-0 mt-2 w-52 bg-white rounded-2xl shadow-xl border border-slate-200 py-2 z-50">
                        <div class="px-4 py-2 border-b border-slate-100">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ Auth::user()->name }}</p>
                            <p class="text-[11px] text-slate-400 truncate">{{ Auth::user()->email }}</p>
                        </div>
                        <a href="{{ route('user.profile') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition-colors">
                            <span class="material-symbols-outlined text-lg text-slate-400">person</span>
                            Profil Saya
                        </a>
                        <a href="{{ route('user.bookings') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition-colors">
                            <span class="material-symbols-outlined text-lg text-slate-400">confirmation_number</span>
                            Reservasi Saya
                        </a>
                        <hr class="my-1 border-slate-100">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-rose-600 hover:bg-rose-50 transition-colors">
                                <span class="material-symbols-outlined text-lg">logout</span>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
                @endauth
                {{-- Mobile menu --}}
                <div x-data="{ mobileMenu: false }" class="md:hidden">
                    <button @click="mobileMenu = !mobileMenu" class="p-2 text-slate-500 hover:text-slate-700 rounded-lg hover:bg-slate-100">
                        <span class="material-symbols-outlined">menu</span>
                    </button>
                    <div x-show="mobileMenu" @click.outside="mobileMenu = false" x-cloak x-transition
                         class="absolute top-full left-0 right-0 bg-white border-b border-slate-200 shadow-lg z-50 p-4 flex flex-col gap-1">
                        <a href="{{ route('user.dashboard') }}" class="px-4 py-3 rounded-xl text-sm font-semibold {{ request()->routeIs('user.dashboard') ? 'bg-[#005da6]/10 text-[#005da6]' : 'text-slate-600 hover:bg-slate-100' }} flex items-center gap-2">
                            <span class="material-symbols-outlined text-lg">explore</span> Dashboard
                        </a>
                        <a href="{{ route('user.bookings') }}" class="px-4 py-3 rounded-xl text-sm font-semibold {{ request()->routeIs('user.bookings*') ? 'bg-[#005da6]/10 text-[#005da6]' : 'text-slate-600 hover:bg-slate-100' }} flex items-center gap-2">
                            <span class="material-symbols-outlined text-lg">confirmation_number</span> Reservasi Saya
                        </a>
                        <a href="{{ route('user.profile') }}" class="px-4 py-3 rounded-xl text-sm font-semibold {{ request()->routeIs('user.profile') ? 'bg-[#005da6]/10 text-[#005da6]' : 'text-slate-600 hover:bg-slate-100' }} flex items-center gap-2">
                            <span class="material-symbols-outlined text-lg">person</span> Profil
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- Flash --}}
    @if(session('success'))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold rounded-2xl flex items-center gap-3">
            <span class="material-symbols-outlined text-emerald-600">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
    </div>
    @endif

    {{-- Page Content --}}
    <main class="flex-1">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            @yield('content')
        </div>
    </main>

    {{-- Footer --}}
    <footer class="bg-white border-t border-slate-200/80 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <div class="flex items-center gap-2">
                <x-brand-logo size="sm" />
                <span>&copy; {{ date('Y') }} UKK SMK RPL</span>
            </div>
            <span>Web User Portal</span>
        </div>
    </footer>
</div>
@endsection
