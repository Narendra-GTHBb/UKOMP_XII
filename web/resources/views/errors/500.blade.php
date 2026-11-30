<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <title>500 — Terjadi Kesalahan | Tripwise</title>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-50 min-h-screen flex flex-col">

    <header class="bg-white border-b border-slate-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center">
            <x-brand-logo size="sm" />
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-16">
        <div class="text-center max-w-md w-full">

            <div class="relative inline-flex items-center justify-center mb-8">
                <div class="w-36 h-36 rounded-3xl bg-orange-50 border-2 border-orange-100 flex items-center justify-center shadow-xl shadow-orange-100/60">
                    <span class="material-symbols-outlined text-7xl text-orange-400" style="font-variation-settings:'FILL' 0,'wght' 300">error</span>
                </div>
                <div class="absolute -top-3 -right-3 w-12 h-12 rounded-2xl bg-orange-500 flex items-center justify-center shadow-lg shadow-orange-300/50">
                    <span class="text-white font-black text-sm">500</span>
                </div>
            </div>

            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Terjadi Kesalahan</h1>
            <p class="mt-3 text-slate-500 text-sm leading-relaxed">
                Server kami sedang mengalami gangguan sementara.<br>
                Silakan coba lagi dalam beberapa saat.
            </p>

            <div class="mt-6 p-4 bg-orange-50 border border-orange-200 rounded-2xl text-left flex gap-3">
                <span class="material-symbols-outlined text-orange-500 text-xl shrink-0 mt-0.5">build</span>
                <p class="text-xs text-orange-700 leading-relaxed">
                    Tim teknis kami sudah diberitahu dan sedang bekerja untuk memperbaikinya. Mohon maaf atas ketidaknyamanan ini.
                </p>
            </div>

            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ route('home') }}"
                   class="inline-flex items-center gap-2 px-6 py-3 bg-[#005da6] hover:bg-[#004882] text-white font-bold text-sm rounded-xl shadow-lg shadow-[#005da6]/20 transition-all active:scale-95">
                    <span class="material-symbols-outlined text-lg">home</span>
                    Kembali ke Beranda
                </a>
                <button onclick="window.location.reload()"
                        class="inline-flex items-center gap-2 px-6 py-3 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-sm rounded-xl border border-slate-200 transition-all active:scale-95">
                    <span class="material-symbols-outlined text-lg">refresh</span>
                    Coba Lagi
                </button>
            </div>

            <p class="mt-10 text-xs text-slate-400">
                Butuh bantuan? Hubungi pengelola sistem Tripwise.
            </p>
        </div>
    </main>

</body>
</html>
