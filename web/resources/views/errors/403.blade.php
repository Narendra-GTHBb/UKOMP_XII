<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <title>403 — Akses Ditolak | Tripwise</title>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-50 min-h-screen flex flex-col">

    {{-- Navbar sederhana --}}
    <header class="bg-white border-b border-slate-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center">
            <x-brand-logo size="sm" />
        </div>
    </header>

    {{-- Konten utama --}}
    <main class="flex-1 flex items-center justify-center px-4 py-16">
        <div class="text-center max-w-md w-full">

            {{-- Ilustrasi / ikon besar --}}
            <div class="relative inline-flex items-center justify-center mb-8">
                <div class="w-36 h-36 rounded-3xl bg-red-50 border-2 border-red-100 flex items-center justify-center shadow-xl shadow-red-100/60">
                    <span class="material-symbols-outlined text-7xl text-red-400" style="font-variation-settings:'FILL' 0,'wght' 300">lock</span>
                </div>
                <div class="absolute -top-3 -right-3 w-12 h-12 rounded-2xl bg-[#005da6] flex items-center justify-center shadow-lg shadow-[#005da6]/30">
                    <span class="text-white font-black text-sm">403</span>
                </div>
            </div>

            {{-- Teks --}}
            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Akses Ditolak</h1>
            <p class="mt-3 text-slate-500 text-sm leading-relaxed">
                Halaman ini hanya bisa diakses oleh pengguna yang memiliki izin.<br>
                Pastikan Anda sudah login dengan akun yang tepat.
            </p>

            {{-- Kartu info --}}
            <div class="mt-6 p-4 bg-amber-50 border border-amber-200 rounded-2xl text-left flex gap-3">
                <span class="material-symbols-outlined text-amber-500 text-xl shrink-0 mt-0.5">info</span>
                <p class="text-xs text-amber-700 leading-relaxed">
                    Jika Anda adalah <strong>Admin</strong>, silakan login melalui halaman admin.<br>
                    Jika Anda adalah <strong>Peserta</strong>, gunakan halaman login pengguna.
                </p>
            </div>

            {{-- Tombol aksi --}}
            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ route('home') }}"
                   class="inline-flex items-center gap-2 px-6 py-3 bg-[#005da6] hover:bg-[#004882] text-white font-bold text-sm rounded-xl shadow-lg shadow-[#005da6]/20 transition-all active:scale-95">
                    <span class="material-symbols-outlined text-lg">home</span>
                    Kembali ke Beranda
                </a>
                <a href="{{ route('admin.login') }}"
                   class="inline-flex items-center gap-2 px-6 py-3 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-sm rounded-xl border border-slate-200 transition-all active:scale-95">
                    <span class="material-symbols-outlined text-lg">admin_panel_settings</span>
                    Login Admin
                </a>
            </div>

            {{-- Footer hint --}}
            <p class="mt-10 text-xs text-slate-400">
                Butuh bantuan? Hubungi pengelola sistem Tripwise.
            </p>
        </div>
    </main>

</body>
</html>
