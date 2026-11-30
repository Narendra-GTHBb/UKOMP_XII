@extends('layouts.app')

@section('title', 'Verifikasi OTP')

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

    <main class="flex flex-1 items-center justify-center bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-surface-container-low via-surface to-surface px-4 py-10 sm:px-6">
        <section class="w-full max-w-xl rounded-2xl border border-outline-variant/50 bg-white p-6 shadow-xl sm:p-9" aria-labelledby="otp-title">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-surface-container-low text-primary">
                <span class="material-symbols-outlined text-4xl">shield_person</span>
            </div>
            <div class="mt-5 text-center">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-surface-container-low px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-secondary">
                    <span class="material-symbols-outlined text-sm">lock</span>
                    Verifikasi dua langkah
                </span>
                <h1 id="otp-title" class="mt-3 text-2xl font-extrabold tracking-tight text-on-surface sm:text-3xl">
                    {{ ($action ?? 'login') === 'register' ? 'Verifikasi akun Anda' : 'Konfirmasi masuk Anda' }}
                </h1>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-on-surface-variant">
                    Kami mengirim kode verifikasi 6 digit ke alamat email berikut.
                </p>
                <div class="mx-auto mt-4 inline-flex max-w-full items-center gap-2 rounded-xl bg-surface-container-low px-4 py-2.5 text-sm font-semibold text-primary">
                    <span class="material-symbols-outlined text-lg">mail</span>
                    <span class="truncate">{{ $email }}</span>
                </div>
            </div>

            @if(session('success') || session('status') || $errors->any())
                <div class="mt-5 space-y-2" aria-live="polite">
                    @if(session('success'))
                        <div class="flex gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-medium text-emerald-800">
                            <span class="material-symbols-outlined text-lg">check_circle</span>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif
                    @if(session('status'))
                        <div class="flex gap-2 rounded-xl border border-blue-200 bg-blue-50 p-3 text-sm font-medium text-blue-800">
                            <span class="material-symbols-outlined text-lg">info</span>
                            <span>{{ session('status') }}</span>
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

            <form action="{{ route('otp.verify') }}" method="POST" class="mt-7" id="otp-form">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <input type="hidden" name="code" id="otp-code">

                <fieldset>
                    <legend class="mb-3 text-center text-sm font-bold text-on-surface">Masukkan kode OTP</legend>
                    <div class="flex justify-center gap-1.5 sm:gap-3" id="otp-digits">
                        @for($index = 0; $index < 6; $index++)
                            <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                autocomplete="{{ $index === 0 ? 'one-time-code' : 'off' }}"
                                aria-label="Digit {{ $index + 1 }} dari 6"
                                class="h-12 w-9 rounded-xl border border-outline-variant/70 bg-surface-container-low text-center text-xl font-extrabold text-primary outline-none transition focus:border-primary focus:bg-white focus:ring-2 focus:ring-primary/20 sm:h-14 sm:w-14 sm:text-2xl"
                                data-otp-digit>
                        @endfor
                    </div>
                    <p class="mt-3 text-center text-xs text-on-surface-variant">Masukkan 6 angka yang dikirim ke email Anda.</p>
                    <p class="mt-2 hidden text-center text-xs font-semibold text-error" id="otp-client-error" role="alert">Masukkan semua 6 digit kode OTP.</p>
                </fieldset>

                <button type="submit" class="mt-6 inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-white shadow-sm transition hover:bg-primary-container focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                    Verifikasi &amp; lanjutkan
                    <span class="material-symbols-outlined text-lg">arrow_forward</span>
                </button>
            </form>

            <div class="mt-5 flex flex-col items-center justify-between gap-3 border-t border-outline-variant/50 pt-4 text-sm sm:flex-row">
                <form action="{{ route('otp.send') }}" method="POST">
                    @csrf
                    <input type="hidden" name="email" value="{{ $email }}">
                    <input type="hidden" name="action" value="{{ $action ?? 'login' }}">
                    <button type="submit" class="inline-flex items-center gap-1.5 font-bold text-primary hover:underline">
                        <span class="material-symbols-outlined text-lg">replay</span>
                        Kirim ulang kode
                    </button>
                </form>
                <form action="{{ route('otp.reset') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 font-semibold text-on-surface-variant hover:text-on-surface">
                        <span class="material-symbols-outlined text-lg">edit</span>
                        Ganti akun
                    </button>
                </form>
            </div>

            <div class="mt-6 flex items-start gap-3 rounded-xl bg-surface-container-low p-4">
                <span class="material-symbols-outlined mt-0.5 text-xl text-secondary">security</span>
                <div>
                    <p class="text-sm font-bold text-on-surface">Jaga keamanan akun</p>
                    <p class="mt-1 text-xs leading-5 text-on-surface-variant">Jangan bagikan kode OTP kepada siapa pun. Kode ini digunakan untuk memverifikasi akses ke akun Anda.</p>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-outline-variant/50 bg-white px-4 py-4 text-center text-xs text-on-surface-variant">
        © {{ date('Y') }} Tripwise Indonesia
    </footer>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('otp-form');
        const fields = Array.from(document.querySelectorAll('[data-otp-digit]'));
        const hiddenCode = document.getElementById('otp-code');
        const clientError = document.getElementById('otp-client-error');

        if (!form || fields.length !== 6 || !hiddenCode) return;

        const syncCode = () => {
            hiddenCode.value = fields.map((field) => field.value).join('');
            clientError.classList.toggle('hidden', hiddenCode.value.length === 6);
        };

        const fillFrom = (startIndex, value) => {
            const digits = value.replace(/\D/g, '').slice(0, fields.length - startIndex);
            [...digits].forEach((digit, offset) => {
                fields[startIndex + offset].value = digit;
            });
            syncCode();
            const nextEmpty = fields.find((field) => !field.value);
            (nextEmpty || fields[fields.length - 1]).focus();
        };

        fields.forEach((field, index) => {
            field.addEventListener('input', () => {
                const digits = field.value.replace(/\D/g, '');
                field.value = digits.slice(-1);
                if (digits.length > 1) {
                    fillFrom(index, digits);
                } else {
                    syncCode();
                    if (field.value && index < fields.length - 1) fields[index + 1].focus();
                }
            });

            field.addEventListener('keydown', (event) => {
                if (event.key === 'Backspace' && !field.value && index > 0) {
                    fields[index - 1].focus();
                } else if (event.key === 'ArrowLeft' && index > 0) {
                    fields[index - 1].focus();
                } else if (event.key === 'ArrowRight' && index < fields.length - 1) {
                    fields[index + 1].focus();
                }
            });

            field.addEventListener('paste', (event) => {
                event.preventDefault();
                fillFrom(0, event.clipboardData.getData('text'));
            });
        });

        form.addEventListener('submit', (event) => {
            syncCode();
            if (hiddenCode.value.length !== fields.length) {
                event.preventDefault();
                clientError.classList.remove('hidden');
                fields.find((field) => !field.value)?.focus();
            }
        });

        fields[0].focus();
    })();
</script>
@endpush
