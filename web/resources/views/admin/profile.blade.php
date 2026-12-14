@extends('layouts.admin')

@section('title', 'Profil Admin')
@section('page_title', 'Profil Admin')

@section('content')
<div class="space-y-6 max-w-4xl">
    <!-- Header -->
    <div>
        <div class="flex items-center gap-2">
            <span class="text-xl lg:text-2xl font-extrabold text-inverse-surface tracking-tight">Akun Administrator</span>
            <span class="px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-xs font-bold">Role Admin</span>
        </div>
        <p class="text-xs text-on-surface-variant mt-1">
            Ubah nama dan nomor HP yang tampil di panel admin, serta ganti password akun Anda.
            Email dipakai sebagai identitas login sehingga tidak dapat diubah dari halaman ini.
        </p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <!-- Kartu Data Admin -->
        <div class="rounded-2xl bg-surface-container-lowest p-5 shadow-xs border border-outline-variant/20">
            <div class="flex items-center gap-3 pb-4 mb-4 border-b border-outline-variant/10">
                <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-bold text-sm shrink-0">
                    {{ substr($admin->name ?? 'A', 0, 1) }}
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-inverse-surface truncate">{{ $admin->name }}</p>
                    <p class="text-[11px] text-outline truncate">{{ $admin->email }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Lengkap *</label>
                    <input id="name" type="text" name="name" required value="{{ old('name', $admin->name) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6] @error('name') border-error @enderror">
                    @error('name')
                        <p class="mt-1 text-[11px] font-semibold text-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email_display" class="block text-xs font-bold text-slate-700 uppercase mb-1">Email (tidak dapat diubah)</label>
                    <input id="email_display" type="email" value="{{ $admin->email }}" readonly disabled
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-surface-container-low text-xs font-semibold text-on-surface-variant cursor-not-allowed">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-700 uppercase mb-1">Nomor HP / WhatsApp</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone', $admin->phone) }}"
                           placeholder="misal: 081234567890"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6] @error('phone') border-error @enderror">
                    @error('phone')
                        <p class="mt-1 text-[11px] font-semibold text-error">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-md hover:bg-primary-container transition-all active:scale-95">
                    <span class="material-symbols-outlined text-sm">save</span>
                    <span>Simpan Profil</span>
                </button>
            </form>
        </div>

        <!-- Kartu Ganti Password -->
        <div class="rounded-2xl bg-surface-container-lowest p-5 shadow-xs border border-outline-variant/20">
            <div class="flex items-center gap-2 pb-4 mb-4 border-b border-outline-variant/10">
                <span class="material-symbols-outlined text-primary text-xl">lock</span>
                <div>
                    <p class="text-sm font-bold text-inverse-surface">Ganti Password</p>
                    <p class="text-[11px] text-outline">Minimal 8 karakter, kombinasi huruf besar/kecil, angka, dan simbol.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.profile.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-xs font-bold text-slate-700 uppercase mb-1">Password Saat Ini *</label>
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6] @error('current_password') border-error @enderror">
                    @error('current_password')
                        <p class="mt-1 text-[11px] font-semibold text-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase mb-1">Password Baru *</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6] @error('password') border-error @enderror">
                    @error('password')
                        <p class="mt-1 text-[11px] font-semibold text-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase mb-1">Konfirmasi Password Baru *</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                </div>

                <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#005da6] text-white text-xs font-bold shadow-md hover:bg-[#004882] transition-all active:scale-95">
                    <span class="material-symbols-outlined text-sm">key</span>
                    <span>Ganti Password</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
