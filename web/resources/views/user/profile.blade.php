@extends('layouts.user', ['title' => 'Profil & Keamanan'])

@section('content')
@php
    $user = Auth::user();
    $accountChecks = [
        [
            'label' => 'Alamat email',
            'value' => $user->email_verified_at ? 'Terverifikasi' : 'Belum terverifikasi',
            'complete' => (bool) $user->email_verified_at,
            'icon' => 'mail',
        ],
        [
            'label' => 'Nomor HP',
            'value' => $user->phone ? 'Sudah ditambahkan' : 'Belum ditambahkan',
            'complete' => (bool) $user->phone,
            'icon' => 'call',
        ],
        [
            'label' => 'Akun Google',
            'value' => $user->google_id ? 'Terhubung' : 'Tidak terhubung',
            'complete' => (bool) $user->google_id,
            'icon' => 'account_circle',
        ],
        [
            'label' => 'Kata sandi',
            'value' => $user->password ? 'Sudah diatur' : 'Perlu diatur',
            'complete' => (bool) $user->password,
            'icon' => 'lock',
        ],
    ];
@endphp

<div class="space-y-6">
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-500">
        <a href="{{ route('user.dashboard') }}" class="transition hover:text-[#005da6]">Portal pengguna</a>
        <span class="material-symbols-outlined text-base">chevron_right</span>
        <span class="text-[#005da6]">Profil &amp; keamanan</span>
    </nav>

    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#005da6]">Pengaturan akun</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Profil &amp; Keamanan Akun</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Perbarui informasi dasar akun dan kelola kata sandi dengan aman.</p>
        </div>
        <a href="{{ route('user.bookings') }}" class="inline-flex items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-700 transition hover:border-[#005da6] hover:text-[#005da6] sm:self-auto">
            <span class="material-symbols-outlined text-base">confirmation_number</span>
            Reservasi saya
        </a>
    </header>

    @if($errors->any())
        <div role="alert" class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800">
            <span class="material-symbols-outlined text-rose-600">error</span>
            <div>
                <p class="font-extrabold">Periksa kembali informasi berikut</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-12 lg:gap-6">
        <div class="space-y-5 lg:col-span-8">
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-col gap-4 border-b border-slate-100 bg-sky-50/70 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div class="flex min-w-0 items-center gap-4">
                        @if($user->avatar)
                            <img src="{{ $user->avatar }}" alt="Foto profil {{ $user->name }}" class="h-14 w-14 shrink-0 rounded-full border-2 border-white object-cover shadow-sm">
                        @else
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#005da6] text-lg font-extrabold text-white shadow-sm">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </span>
                        @endif
                        <div class="min-w-0">
                            <h2 class="truncate text-lg font-extrabold text-slate-900">{{ $user->name }}</h2>
                            <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
                            @if($user->google_id)
                                <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-800">
                                    <span class="material-symbols-outlined text-sm">check_circle</span>
                                    Google terhubung
                                </span>
                            @endif
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 self-start rounded-full bg-white px-3 py-1.5 text-xs font-bold text-slate-600 ring-1 ring-inset ring-slate-200 sm:self-center">
                        <span class="material-symbols-outlined text-base text-[#005da6]">person</span>
                        Profil pengguna
                    </span>
                </div>

                <div class="p-5 sm:p-6">
                    <div class="mb-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Informasi akun</p>
                        <h2 class="mt-1 text-lg font-extrabold text-slate-900">Data profil</h2>
                        <p class="mt-1 text-sm text-slate-500">Email akun digunakan untuk masuk dan menerima kode verifikasi.</p>
                    </div>

                    <form action="{{ route('user.profile.update') }}" method="POST" class="grid gap-4 sm:grid-cols-2">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="name" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Nama lengkap</label>
                            <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name"
                                   aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                                   class="w-full rounded-xl border {{ $errors->has('name') ? 'border-rose-300' : 'border-slate-200' }} bg-slate-50 px-4 py-3 text-sm text-slate-800 transition focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15">
                            @error('name')
                                <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="phone" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Nomor HP</label>
                            <input type="tel" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" maxlength="20" autocomplete="tel" inputmode="tel"
                                   aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                                   class="w-full rounded-xl border {{ $errors->has('phone') ? 'border-rose-300' : 'border-slate-200' }} bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15"
                                   placeholder="Tambahkan nomor HP">
                            @error('phone')
                                <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="email_display" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Alamat email</label>
                            <div class="relative">
                                <input type="email" id="email_display" value="{{ $user->email }}" readonly
                                       class="w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 pr-12 text-sm text-slate-600">
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-lg text-slate-400">lock</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Email tidak dapat diubah dari halaman profil.</p>
                        </div>

                        <div class="flex justify-end border-t border-slate-100 pt-4 sm:col-span-2">
                            <button type="submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#005da6] px-5 text-sm font-bold text-white shadow-sm transition hover:bg-[#004882]">
                                <span class="material-symbols-outlined text-lg">save</span>
                                Simpan perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-[#005da6]">
                        <span class="material-symbols-outlined text-2xl">lock_reset</span>
                    </span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Perlindungan akun</p>
                        <h2 class="mt-1 text-lg font-extrabold text-slate-900">{{ $user->password ? 'Ubah kata sandi' : 'Atur kata sandi' }}</h2>
                        <p class="mt-1 text-sm leading-5 text-slate-500">
                            @if($user->password)
                                Konfirmasi dengan kata sandi saat ini sebelum menyimpan kata sandi baru.
                            @else
                                Akun ini belum memiliki kata sandi. Verifikasi alamat email dengan OTP untuk membuatnya.
                            @endif
                        </p>
                    </div>
                </div>

                @unless($user->password)
                    <div class="mb-5 flex flex-col gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-2.5">
                            <span class="material-symbols-outlined mt-0.5 text-lg text-[#005da6]">mark_email_read</span>
                            <p class="text-xs leading-5 text-slate-600">Kode sekali pakai akan dikirim ke <strong class="text-slate-800">{{ $user->email }}</strong>.</p>
                        </div>
                        <form action="{{ route('user.profile.password.otp') }}" method="POST" class="shrink-0">
                            @csrf
                            <button type="submit" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-sky-200 bg-white px-4 text-xs font-bold text-[#005da6] transition hover:bg-sky-100">
                                <span class="material-symbols-outlined text-base">send</span>
                                Kirim OTP email
                            </button>
                        </form>
                    </div>
                @endunless

                <form action="{{ route('user.profile.password') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @if($user->password)
                        <div>
                            <label for="current_password" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Kata sandi saat ini</label>
                            <input type="password" name="current_password" id="current_password" required autocomplete="current-password"
                                   aria-invalid="{{ $errors->has('current_password') ? 'true' : 'false' }}"
                                   class="w-full rounded-xl border {{ $errors->has('current_password') ? 'border-rose-300' : 'border-slate-200' }} bg-slate-50 px-4 py-3 text-sm text-slate-800 transition focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15">
                            @error('current_password')
                                <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    @else
                        <div>
                            <label for="code" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Kode OTP email</label>
                            <input type="text" name="code" id="code" value="{{ old('code') }}" required inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code"
                                   aria-describedby="otp-help" aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                                   class="w-full rounded-xl border {{ $errors->has('code') ? 'border-rose-300' : 'border-slate-200' }} bg-slate-50 px-4 py-3 font-mono text-sm tracking-[0.35em] text-slate-800 placeholder:font-sans placeholder:tracking-normal placeholder:text-slate-400 transition focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15"
                                   placeholder="6 digit kode">
                            <p id="otp-help" class="mt-1 text-xs text-slate-500">Masukkan kode yang dikirim ke email akun Anda.</p>
                            @error('code')
                                <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="new_password" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Kata sandi baru</label>
                            <input type="password" name="password" id="new_password" required minlength="8" autocomplete="new-password"
                                   aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                   class="w-full rounded-xl border {{ $errors->has('password') ? 'border-rose-300' : 'border-slate-200' }} bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15"
                                   placeholder="Min. 8 karakter, huruf besar & kecil, angka, simbol">
                            @error('password')
                                <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="new_password_confirmation" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Konfirmasi kata sandi baru</label>
                            <input type="password" name="password_confirmation" id="new_password_confirmation" required minlength="8" autocomplete="new-password"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15"
                                   placeholder="Ulangi kata sandi baru">
                            <p class="mt-1 text-xs text-slate-500">Gunakan minimal 8 karakter dengan huruf besar, huruf kecil, angka, dan simbol.</p>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-4">
                        <button type="submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 text-sm font-bold text-white transition hover:bg-slate-800">
                            <span class="material-symbols-outlined text-lg">shield</span>
                            {{ $user->password ? 'Simpan kata sandi baru' : 'Verifikasi & atur kata sandi' }}
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <aside class="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-[#005da6]">
                        <span class="material-symbols-outlined">manage_accounts</span>
                    </span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Ringkasan</p>
                        <h2 class="font-extrabold text-slate-900">Status akun</h2>
                    </div>
                </div>

                <ul class="mt-5 divide-y divide-slate-100">
                    @foreach($accountChecks as $check)
                        <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $check['complete'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                <span class="material-symbols-outlined text-lg">{{ $check['icon'] }}</span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-xs font-semibold text-slate-500">{{ $check['label'] }}</span>
                                <span class="mt-0.5 block text-sm font-bold {{ $check['complete'] ? 'text-slate-800' : 'text-slate-600' }}">{{ $check['value'] }}</span>
                            </span>
                            <span class="material-symbols-outlined text-lg {{ $check['complete'] ? 'text-emerald-600' : 'text-slate-300' }}" aria-hidden="true">
                                {{ $check['complete'] ? 'check_circle' : 'radio_button_unchecked' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="rounded-2xl border border-sky-100 bg-sky-50 p-5 sm:p-6">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-xl text-[#005da6]">info</span>
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Jaga keamanan akun</h2>
                        <p class="mt-1 text-xs leading-5 text-slate-600">Jangan berikan kata sandi atau kode OTP kepada siapa pun. Kode OTP untuk pengaturan kata sandi dikirim ke email yang terdaftar.</p>
                    </div>
                </div>
                <a href="{{ route('user.bookings') }}" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-[#005da6] hover:underline">
                    Lihat reservasi Anda
                    <span class="material-symbols-outlined text-base">arrow_forward</span>
                </a>
            </section>
        </aside>
    </div>
</div>
@endsection
