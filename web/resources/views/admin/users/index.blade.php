@extends('layouts.admin')

@section('title', 'Kelola Pengguna')
@section('page_title', 'Manajemen Pengguna')

@section('content')
<div class="space-y-6">
    {{-- Search & Filter --}}
    <div class="bg-white p-4 rounded-xl border border-stone-200 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, email, no HP..."
                   class="px-3.5 py-2 text-sm rounded-lg border border-stone-300 focus:outline-none focus:ring-2 focus:ring-primary-500 w-full sm:w-64">

            <select name="role" class="px-3.5 py-2 text-sm rounded-lg border border-stone-300 focus:outline-none focus:ring-2 focus:ring-primary-500 bg-white">
                <option value="">Semua Peran</option>
                <option value="user" {{ request('role') == 'user' ? 'selected' : '' }}>User (Peserta)</option>
                <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
            </select>

            <button type="submit" class="px-4 py-2 bg-stone-800 hover:bg-stone-900 text-white rounded-lg text-sm font-semibold transition">
                Filter
            </button>
        </form>
    </div>

    {{-- Tabel User --}}
    <div class="bg-white rounded-xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-stone-50 text-stone-500 text-xs uppercase tracking-wider border-b border-stone-100">
                        <th class="py-3.5 px-4">Nama</th>
                        <th class="py-3.5 px-4">Email</th>
                        <th class="py-3.5 px-4">No. HP</th>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Status Akun</th>
                        <th class="py-3.5 px-4 text-center">Total Pendaftaran</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($users as $user)
                        <tr class="hover:bg-stone-50/60 transition">
                            <td class="py-3.5 px-4 font-semibold text-stone-900">{{ $user->name }}</td>
                            <td class="py-3.5 px-4 text-stone-600 text-xs font-mono">{{ $user->email }}</td>
                            <td class="py-3.5 px-4 text-stone-600 text-xs font-mono">{{ $user->phone ?? '-' }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase
                                    {{ $user->role === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                    {{ $user->role }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($user->is_active)
                                    <span class="inline-flex items-center gap-1.5 text-xs text-emerald-700 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs text-stone-400 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-stone-300"></span> Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center text-xs font-semibold text-stone-700">
                                {{ $user->registrations_count }} kali
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @if($user->id !== auth()->id())
                                    <form action="{{ route('admin.users.toggle', $user) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold {{ $user->is_active ? 'text-danger-600 hover:text-danger-800' : 'text-primary-600 hover:text-primary-800' }}">
                                            {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-stone-400 italic">Akun Anda</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-stone-400 text-xs">
                                Tidak ada data pengguna.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $users->links() }}
    </div>
</div>
@endsection
