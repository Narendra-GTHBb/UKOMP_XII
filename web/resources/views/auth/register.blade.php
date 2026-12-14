@extends('layouts.app')

@section('title', 'Daftar Akun')

@section('body')
<div class="flex min-h-screen flex-col bg-surface text-on-surface">
    <header class="border-b border-outline-variant/50 bg-white/90">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <x-brand-logo size="md" tagline="Your Journey, Made Better." />
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-on-surface-variant transition hover:text-primary">
                <span class="hidden sm:inline">Kembali ke Beranda</span>
                <span class="material-symbols-outlined text-xl sm:hidden">arrow_back</span>
            </a>
        </div>
    </header>

    <main class="flex flex-1 items-center bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-surface-container-low via-surface to-surface px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto grid w-full max-w-6xl items-start gap-8 md:grid-cols-12 lg:gap-12">
            <section class="md:col-span-7" aria-labelledby="register-title">
                <div class="rounded-2xl border border-outline-variant/50 bg-white p-6 shadow-xl sm:p-8 lg:p-10">
                    <div class="mb-5 inline-flex items-center gap-2 rounded-full bg-surface-container-low px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-primary">
                        <span class="material-symbols-outlined text-base">person_add</span>
                        Registrasi Tripwise
                    </div>
                    <h1 id="register-title" class="text-3xl font-extrabold leading-tight tracking-tight text-on-surface sm:text-4xl">Mulai petualangan bersama Tripwise</h1>
                    <p class="mt-2 text-sm leading-6 text-on-surface-variant">Buat akun untuk mendaftar perjalanan dan mengelola reservasi Anda.</p>

                    @if($errors->any())
                        <div class="mt-5 flex gap-2 rounded-xl border border-error/20 bg-error-container/40 p-3 text-sm font-medium text-error" role="alert" aria-live="polite">
                            <span class="material-symbols-outlined text-lg">error</span>
                            <div class="space-y-1">
                                @foreach($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <a href="{{ route('auth.google', ['action' => 'register']) }}" class="mt-6 inline-flex h-12 w-full items-center justify-center gap-3 rounded-xl border border-outline-variant bg-white text-sm font-bold text-on-surface transition hover:bg-surface-container-low">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v2.94h3.86c2.26-2.09 3.56-5.17 3.56-8.76Z"/>
                            <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-2.94c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.04C3.515 21.27 7.565 24 12.255 24Z"/>
                            <path fill="#FBBC05" d="M5.525 14.35c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.73h-3.98a11.86 11.86 0 0 0 0 10.64l3.98-3.02Z"/>
                            <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.73-10.73 6.73l3.98 3.04c.95-2.85 3.6-4.96 6.73-4.96h.02Z"/>
                        </svg>
                        Daftar dengan Google
                    </a>

                    <div class="relative my-6 flex items-center justify-center">
                        <span class="h-px w-full bg-outline-variant/70"></span>
                        <span class="absolute bg-white px-3 text-xs font-medium text-on-surface-variant">atau isi formulir pendaftaran</span>
                    </div>

                    <form action="{{ route('register.post') }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="first_name" class="mb-1.5 block text-sm font-semibold text-on-surface">Nama depan</label>
                                <div class="relative">
                                    <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-lg text-outline">person</span>
                                    <input type="text" name="first_name" id="first_name" value="{{ old('first_name') }}" required autofocus autocomplete="given-name" maxlength="120"
                                        class="h-12 w-full rounded-xl border border-outline-variant/70 bg-surface-container-low pl-11 pr-4 text-sm text-on-surface placeholder:text-outline focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        placeholder="Nama depan">
                                </div>
                            </div>
                            <div>
                                <label for="last_name" class="mb-1.5 block text-sm font-semibold text-on-surface">Nama belakang <span class="font-normal text-outline">(opsional)</span></label>
                                <div class="relative">
                                    <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-lg text-outline">badge</span>
                                    <input type="text" name="last_name" id="last_name" value="{{ old('last_name') }}" autocomplete="family-name" maxlength="120"
                                        class="h-12 w-full rounded-xl border border-outline-variant/70 bg-surface-container-low pl-11 pr-4 text-sm text-on-surface placeholder:text-outline focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        placeholder="Nama belakang">
                                </div>
                            </div>
                        </div>
                        <p class="-mt-1 text-xs text-on-surface-variant">Nama belakang boleh dikosongkan jika nama Anda hanya satu kata.</p>

                        <div>
                            <label for="email" class="mb-1.5 block text-sm font-semibold text-on-surface">Alamat email aktif</label>
                            <div class="relative">
                                <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-lg text-outline">mail</span>
                                <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="email"
                                    class="h-12 w-full rounded-xl border border-outline-variant/70 bg-surface-container-low pl-11 pr-4 text-sm text-on-surface placeholder:text-outline focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                                    placeholder="nama@email.com">
                            </div>
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-semibold text-on-surface">Kata sandi</label>
                            <div class="relative">
                                <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-lg text-outline">lock</span>
                                <input type="password" name="password" id="password" required autocomplete="new-password"
                                    class="h-12 w-full rounded-xl border border-outline-variant/70 bg-surface-container-low pl-11 pr-12 text-sm text-on-surface placeholder:text-outline focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                                    placeholder="Min. 8 karakter, huruf besar & kecil, angka, simbol">
                                <button type="button" data-password-toggle="password" aria-label="Tampilkan kata sandi" aria-pressed="false"
                                    class="absolute right-2 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-outline transition hover:bg-surface-container hover:text-on-surface">
                                    <span class="material-symbols-outlined text-lg" data-password-icon>visibility</span>
                                </button>
                            </div>
                            <p class="mt-1.5 text-xs text-on-surface-variant">Minimal 8 karakter dan harus memuat huruf besar, huruf kecil, angka, serta simbol.</p>
                        </div>

                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-on-surface">Konfirmasi kata sandi</label>
                            <div class="relative">
                                <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-lg text-outline">lock_reset</span>
                                <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password"
                                    class="h-12 w-full rounded-xl border border-outline-variant/70 bg-surface-container-low pl-11 pr-12 text-sm text-on-surface placeholder:text-outline focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                                    placeholder="Ulangi kata sandi">
                                <button type="button" data-password-toggle="password_confirmation" aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false"
                                    class="absolute right-2 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-outline transition hover:bg-surface-container hover:text-on-surface">
                                    <span class="material-symbols-outlined text-lg" data-password-icon>visibility</span>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-white shadow-sm transition hover:bg-primary-container focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                            Daftar akun
                            <span class="material-symbols-outlined text-lg">arrow_forward</span>
                        </button>
                    </form>

                    <p class="mt-4 text-center text-xs leading-5 text-on-surface-variant">Setelah mendaftar, masukkan kode OTP yang dikirim ke email untuk mengaktifkan akun.</p>
                    <div class="mt-5 rounded-xl bg-surface-container-low px-4 py-3 text-center text-sm text-on-surface-variant">
                        Sudah memiliki akun?
                        <a href="{{ route('login') }}" class="font-bold text-primary hover:underline">Masuk di sini</a>
                    </div>
                </div>
            </section>

            <aside class="relative hidden min-h-[620px] overflow-hidden rounded-2xl bg-primary p-8 text-white shadow-xl md:col-span-5 md:flex md:flex-col md:justify-between lg:p-10">
                <div aria-hidden="true" class="absolute -right-24 -top-20 h-80 w-80 rounded-full border-[40px] border-white/10"></div>
                <div aria-hidden="true" class="absolute -bottom-36 -left-20 h-96 w-96 rounded-full border-[48px] border-secondary/40"></div>
                <div class="relative z-10 flex items-center gap-2 rounded-full bg-white/15 px-3 py-1.5 text-xs font-bold self-start">
                    <span class="material-symbols-outlined text-base">explore</span>
                    Mulai dari sini
                </div>

                <div class="relative z-10 py-8">
                    <img src="{{ asset('images/tripwise-mark.svg') }}?v=2" alt="" class="h-20 w-20 brightness-0 invert">
                    <h2 class="mt-5 text-3xl font-extrabold leading-tight tracking-tight lg:text-4xl">Rencanakan perjalanan dengan lebih mudah.</h2>
                    <p class="mt-4 text-sm leading-6 text-white/80">Akun Tripwise membantu Anda melanjutkan proses pendaftaran dan melihat informasi reservasi dalam satu tempat.</p>
                </div>

                <div class="relative z-10 space-y-3">
                    <div class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 p-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15 text-sm font-extrabold">1</span>
                        <span class="text-sm font-semibold">Buat akun dengan email</span>
                    </div>
                    <div class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 p-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15 text-sm font-extrabold">2</span>
                        <span class="text-sm font-semibold">Verifikasi kode OTP</span>
                    </div>
                    <div class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 p-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15 text-sm font-extrabold">3</span>
                        <span class="text-sm font-semibold">Jelajahi dan daftar trip</span>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <footer class="border-t border-outline-variant/50 bg-white px-4 py-4 text-center text-xs text-on-surface-variant">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 sm:flex-row">
            <span>© {{ date('Y') }} Tripwise Indonesia</span>
            <div class="flex items-center gap-4">
                <a href="{{ route('home') }}" class="hover:text-primary">Beranda</a>
                <a href="{{ route('admin.login') }}" class="hover:text-primary">Portal Admin</a>
            </div>
        </div>
    </footer>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            const icon = button.querySelector('[data-password-icon]');
            const isVisible = input.type === 'text';

            input.type = isVisible ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!isVisible));
            button.setAttribute('aria-label', isVisible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
            icon.textContent = isVisible ? 'visibility' : 'visibility_off';
        });
    });
</script>
@endpush
