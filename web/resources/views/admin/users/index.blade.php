@extends('layouts.admin')

@section('title', 'Kelola Pengguna')
@section('page_title', 'Manajemen Pengguna')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xl lg:text-2xl font-extrabold text-inverse-surface tracking-tight">Pengguna &amp; Traveler</span>
                <span class="px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-xs font-bold">Manajemen Akun</span>
            </div>
            <p class="text-xs text-on-surface-variant mt-1">
                Kelola akun peserta dan admin: lihat kontak, jumlah pendaftaran, serta aktifkan atau nonaktifkan akses masuk.
            </p>
        </div>

        <div class="rounded-2xl bg-surface-container-lowest px-4 py-2.5 shadow-xs border border-outline-variant/20 text-center">
            <p class="text-[10px] font-bold uppercase tracking-wider text-outline">Total Akun</p>
            <p class="text-lg font-extrabold text-primary">{{ number_format($users->total(), 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- Search & Filter -->
    <div class="rounded-2xl bg-surface-container-lowest p-4 shadow-xs border border-outline-variant/20">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[220px]">
                <label for="search" class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Cari Pengguna</label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-lg">search</span>
                    <input id="search" type="text" name="search" value="{{ request('search') }}"
                           placeholder="Nama, email, atau no HP..."
                           class="w-full pl-10 pr-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                </div>
            </div>

            <div class="min-w-[170px]">
                <label for="role" class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Peran</label>
                <select id="role" name="role"
                        class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                    <option value="">Semua Peran</option>
                    <option value="user" {{ request('role') == 'user' ? 'selected' : '' }}>User (Peserta)</option>
                    <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                </select>
            </div>

            <button type="submit"
                    class="px-4 py-2 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-md hover:bg-primary-container transition-all active:scale-95">Filter</button>

            @if(request()->hasAny(['search', 'role']))
                <a href="{{ route('admin.users.index') }}"
                   class="px-3 py-2 rounded-xl bg-surface-container-low text-outline hover:text-on-surface text-xs font-semibold">Reset</a>
            @endif
        </form>
    </div>

    <!-- Tabel User -->
    <div class="rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-surface-container-low text-outline text-[11px] uppercase tracking-wider">
                        <th class="py-3 px-4">Nama</th>
                        <th class="py-3 px-4">Email</th>
                        <th class="py-3 px-4">No. HP</th>
                        <th class="py-3 px-4 whitespace-nowrap">Peran</th>
                        <th class="py-3 px-4 whitespace-nowrap">Status Akun</th>
                        <th class="py-3 px-4 text-center">Total Pendaftaran</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/15">
                    @forelse($users as $user)
                        <tr class="hover:bg-surface-container-low/60 transition-colors">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2.5 min-w-0 max-w-[210px]">
                                    <div class="w-8 h-8 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-bold text-[11px] shrink-0">
                                        {{ substr($user->name, 0, 1) }}
                                    </div>
                                    <span class="text-xs font-bold text-inverse-surface truncate" title="{{ $user->name }}">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="block max-w-[200px] truncate text-[11px] font-medium text-on-surface-variant font-mono" title="{{ $user->email }}">{{ $user->email }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="block max-w-[130px] truncate text-[11px] font-medium text-on-surface-variant font-mono">{{ $user->phone ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-bold uppercase
                                    {{ $user->role === 'admin' ? 'bg-indigo-100 text-indigo-800' : 'bg-sky-100 text-sky-800' }}">
                                    {{ $user->role === 'admin' ? 'Admin' : 'Peserta' }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                @if($user->is_active)
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-outline">
                                        <span class="w-1.5 h-1.5 rounded-full bg-outline/40"></span> Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="text-xs font-bold text-on-surface tabular-nums">{{ $user->registrations_count }}</span>
                                <span class="text-[10px] text-outline ml-1">kali</span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                @if($user->id !== auth()->id())
                                    <form action="{{ route('admin.users.toggle', $user) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-[11px] font-bold transition-colors {{ $user->is_active ? 'bg-error-container/60 text-error hover:bg-error-container' : 'bg-surface-container-low text-primary hover:bg-surface-container' }}">
                                            <span class="material-symbols-outlined text-sm">{{ $user->is_active ? 'block' : 'check_circle' }}</span>
                                            <span>{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] font-semibold text-outline italic">Akun Anda</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-16 text-center">
                                <span class="material-symbols-outlined text-4xl text-outline/40">group_off</span>
                                <p class="mt-2 text-sm font-bold text-on-surface-variant">Tidak ada pengguna yang cocok</p>
                                <p class="text-xs text-outline mt-1">Coba ubah kata kunci atau filter peran.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($users->hasPages())
        <div>
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection
