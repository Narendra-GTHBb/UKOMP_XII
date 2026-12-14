@extends('layouts.app')

@section('title', 'Masuk Admin')

@section('body')
<div class="min-h-screen bg-background flex items-center justify-center p-4 antialiased font-sans">
    <div class="w-full max-w-md bg-surface-container-lowest rounded-3xl shadow-sm border border-outline-variant/20 p-8 lg:p-10 relative overflow-hidden">
        {{-- Decorative Blur Circles --}}
        <div class="absolute -right-20 -top-20 w-60 h-60 rounded-full bg-primary/10 blur-3xl pointer-events-none"></div>
        <div class="absolute -left-20 -bottom-20 w-60 h-60 rounded-full bg-tertiary/10 blur-3xl pointer-events-none"></div>

        <div class="relative z-10">
            {{-- Brand Logo --}}
            <div class="text-center mb-8">
                <x-brand-logo href="{{ route('admin.login') }}" label="Tripwise, login admin" size="lg" class="mx-auto mb-3" />
                <h2 class="text-lg font-extrabold text-inverse-surface tracking-tight">Portal Admin</h2>
                <p class="text-xs text-on-surface-variant mt-1">Platform Manajemen &amp; Operasional Penyelenggara</p>
            </div>

            {{-- Flash Alert --}}
            @if(session('success'))
                <div class="mb-4 p-3 bg-tertiary-fixed text-on-tertiary-fixed text-xs font-semibold rounded-xl">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Login Form --}}
            <form action="{{ route('admin.login.post') }}" method="POST" class="space-y-4">
                @csrf

                <div class="space-y-1.5">
                    <label for="email" class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Email Akun Admin</label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-outline text-lg">mail</span>
                        <input type="email" name="email" id="email" value="{{ old('email', 'admin@opentrip.test') }}" required autofocus
                               class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all @error('email') border border-error @enderror"
                               placeholder="admin@opentrip.test">
                    </div>
                    @error('email')
                        <p class="mt-1 text-xs text-error font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="password" class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Kata Sandi</label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-outline text-lg">lock</span>
                        <input type="password" name="password" id="password" required
                               class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all"
                               placeholder="••••••••">
                    </div>
                    @error('password')
                        <p class="mt-1 text-xs text-error font-medium">{{ $message }}</p>
                    @enderror
                </div>

                @if(config('services.turnstile.enabled') && config('services.turnstile.site_key'))
                    <div class="space-y-1.5 pt-1">
                        <div class="cf-turnstile"
                             data-sitekey="{{ config('services.turnstile.site_key') }}"
                             data-callback="adminTurnstileSuccess"
                             data-expired-callback="adminTurnstileExpired"
                             data-error-callback="adminTurnstileExpired"></div>
                        <input type="hidden" name="turnstile_token" id="turnstile_token" value="{{ old('turnstile_token') }}">
                        @error('turnstile_token')
                            <p class="text-xs text-error font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="flex items-center justify-between text-xs text-on-surface-variant pt-1">
                    <label class="flex items-center gap-2 cursor-pointer font-medium">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded text-primary focus:ring-primary/20 border-outline-variant">
                        <span>Ingat sesi masuk</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3 px-4 bg-primary hover:bg-primary-container text-on-primary font-bold text-sm rounded-xl shadow-md transition-all active:scale-95 mt-2">
                    Masuk ke Dashboard 🚀
                </button>
            </form>

            @if(config('services.turnstile.enabled') && config('services.turnstile.site_key'))
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                <script>
                    function adminTurnstileSuccess(token) {
                        var input = document.getElementById('turnstile_token');
                        if (input) input.value = token;
                    }
                    function adminTurnstileExpired() {
                        var input = document.getElementById('turnstile_token');
                        if (input) input.value = '';
                    }
                </script>
            @endif

            <div class="mt-8 pt-4 border-t border-outline-variant/15 text-center text-xs text-outline font-medium">
                Panel Terproteksi &bull; SMK RPL UKK
            </div>
        </div>
    </div>
</div>
@endsection
