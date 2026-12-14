@extends('layouts.app')

@section('title', 'Lupa Password')

@section('body')
<div class="flex min-h-screen flex-col bg-surface text-on-surface">
    <header class="border-b border-outline-variant/50 bg-white/90">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <x-brand-logo size="md" tagline="Your Journey, Made Better." />
            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-on-surface-variant transition hover:text-primary">
                <span class="material-symbols-outlined text-xl">arrow_back</span>
                Kembali ke Masuk
            </a>
        </div>
    </header>

    <main class="flex flex-1 items-center bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-surface-container-low via-surface to-surface px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-lg">
            <div class="rounded-2xl border border-outline-variant/50 bg-white p-6 shadow-xl sm:p-8">
                <div class="mb-5 inline-flex items-center gap-2 rounded-full bg-surface-container-low px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-secondary">
                    <span class="material-symbols-outlined text-base">lock_reset</span>
                    Langkah {{ $step }} dari 3
                </div>

                @if(session('success') || session('status') || $errors->any())
                    <div class="mb-5 space-y-2" aria-live="polite">
                        @if(session('success'))
                            <div class="flex gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-medium text-emerald-800">
                                <span class="material-symbols-outlined text-lg">check_circle</span>
                                <span>{{ session('success') }}</span>
                            </div>
                        @endif
                        @if($errors->any())
                            <div class="flex gap-2 rounded-xl border border-error/20 bg-error-container/40 p-3 text-sm font-medium text-error" role="alert">
                                <span class="material-symbols-outlined text-lg">error</span>
                                <div class="space-y-1">
                                    @foreach($errors->all() as $error)
                                        <p>{{ $error }}</p>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                @if($step === 1)
                    <h1 class="text-3xl font-extrabold tracking-tight">Lupa password?</h1>
                    <p class="mt-2 text-sm leading-6 text-on-surface-variant">Masukkan email akun. Kami akan mengirim kode OTP 6 digit untuk membuat password baru.</p>

                    <form action="{{ route('password.forgot.send') }}" method="POST" class="mt-6 space-y-4">
                        @csrf
                        <div>
                            <label for="email" class="mb-1.5 block text-sm font-semibold text-on-surface">Alamat email</label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                                class="h-12 w-full rounded-xl border border-outline-variant/70 bg-surface-container-low px-4 text-sm text-on-surface placeholder:text-outline focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                                placeholder="nama@email.com">
                        </div>
                        <p class="rounded-xl bg-surface-container-low p-3 text-xs leading-5 text-on-surface-variant">
                            Kode OTP berlaku 10 menit dan hanya dapat dipakai satu kali.
                        </p>
                        <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-xl bg-primary text-sm font-bold text-white transition hover:bg-primary/90">
                            Kirim Kode OTP
                        </button>
                    </form>
                @elseif($step === 2)
                    <h1 class="text-3xl font-extrabold tracking-tight">Masukkan kode OTP</h1>
                    <p class="mt-2 text-sm leading-6 text-on-surface-variant">Kode dikirim ke <span class="font-semibold text-on-surface">{{ $email }}</span>. Cek kotak masuk atau folder spam.</p>

                    <form action="{{ route('password.forgot.verify') }}" method="POST" class="mt-6 space-y-4">
                        @csrf
                        <div>
                            <label for="code" class="mb-1.5 block text-sm font-semibold text-on-surface">Kode OTP</label>
                            <input type="text" name="code" id="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code"
                                class="h-12 w-full rounded-xl border border-outline-variant/70 bg-surface-container-low px-4 text-center text-lg font-bold tracking-[0.4em] text-on-surface focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                                placeholder="000000">
                        </div>
                        <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-xl bg-primary text-sm font-bold text-white transition hover:bg-primary/90">
                            Verifikasi Kode
                        </button>
                    </form>

                    <form action="{{ route('password.forgot.send') }}" method="POST" class="mt-2">
                        @csrf
                        <input type="hidden" name="email" value="{{ $email }}">
                        <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-xl text-sm font-semibold text-primary transition hover:bg-surface-container-low">
                            Kirim ulang kode OTP
                        </button>
                    </form>
                @else
                    <h1 class="text-3xl font-extrabold tracking-tight">Buat password baru</h1>
                    <p class="mt-2 text-sm leading-6 text-on-surface-variant">Password minimal 8 karakter, memuat huruf besar, huruf kecil, angka, dan simbol.</p>

                    <form action="{{ route('password.forgot.reset') }}" method="POST" class="mt-6 space-y-4">
                        @csrf
                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-semibold text-on-surface">Password baru</label>
                            <input type="password" name="password" id="password" required autofocus autocomplete="new-password"
                                class="h-12 w-full rounded-xl border border-outline-variant/70 bg-surface-container-low px-4 text-sm text-on-surface focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                                placeholder="Buat password baru">
                        </div>
                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-on-surface">Konfirmasi password baru</label>
                            <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password"
                                class="h-12 w-full rounded-xl border border-outline-variant/70 bg-surface-container-low px-4 text-sm text-on-surface focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                                placeholder="Ulangi password baru">
                        </div>
                        <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-xl bg-primary text-sm font-bold text-white transition hover:bg-primary/90">
                            Simpan Password &amp; Masuk
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </main>
</div>
@endsection
