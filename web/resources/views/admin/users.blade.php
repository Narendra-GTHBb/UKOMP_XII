@extends('layouts.admin', ['title' => 'User / Penyewa'])

@section('content')
    <x-page-header title="User / Penyewa" description="Daftar semua pengguna terdaftar"/>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Nama</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Email</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Role</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Bergabung</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $user->name }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $user->email }}</td>
                        <td class="px-4 py-3"><x-status-badge status="available" class="text-xs"/></td>
                        <td class="px-4 py-3 text-slate-700">{{ $user->created_at->isoFormat('D MMM YYYY') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-4 py-12 text-center text-slate-500">Belum ada user terdaftar</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection