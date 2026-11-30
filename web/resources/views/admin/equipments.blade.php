@extends('layouts.admin', ['title' => 'Daftar Alat'])

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">Kelola Alat</h1>
            <p class="text-sm text-stone-600 mt-1">Kelola katalog alat outdoor & adventure</p>
        </div>
        <a href="{{ route('admin.equipments.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-primary-500 hover:bg-primary-600 text-white font-semibold rounded-lg transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Alat
        </a>
    </div>

    @if(session('success'))
    <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
    @endif

    {{-- Filter & Search Bar --}}
    <div class="bg-white border border-stone-200 rounded-lg shadow-sm p-4 mb-6">
        <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center justify-between">
            <div class="flex flex-col sm:flex-row gap-3">
                {{-- Category Filter --}}
                <select class="px-4 py-2 border border-stone-300 rounded-lg text-sm font-medium text-stone-700 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    <option>Semua Kategori</option>
                    <option>Camping</option>
                    <option>Mendaki</option>
                    <option>Dokumentasi Perjalanan</option>
                </select>

                {{-- Status Filter --}}
                <select class="px-4 py-2 border border-stone-300 rounded-lg text-sm font-medium text-stone-700 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    <option>Semua Status</option>
                    <option>Aktif</option>
                    <option>Nonaktif</option>
                </select>
            </div>

            {{-- Search --}}
            <div class="relative w-full sm:w-auto">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input
                    type="search"
                    placeholder="Cari nama alat..."
                    class="w-full sm:w-64 pl-9 pr-4 py-2 border border-stone-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                >
            </div>
        </div>
    </div>

    {{-- Equipment Grid Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @forelse($equipments as $equipment)
        <div class="bg-white border border-stone-200 rounded-lg shadow-sm overflow-hidden hover:shadow-md transition-shadow group">
            {{-- Equipment Image --}}
            <div class="aspect-[4/3] bg-stone-100 relative overflow-hidden">
                @if($equipment->image)
                    <img src="{{ Storage::url($equipment->image) }}" alt="{{ $equipment->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                @else
                    <div class="w-full h-full flex items-center justify-center">
                        <svg class="w-16 h-16 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                @endif

                {{-- Status Badge Overlay --}}
                <div class="absolute top-3 right-3">
                    @if($equipment->is_active)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-success-100 text-success-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-success-500"></span>
                            Tersedia
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-stone-100 text-stone-600">
                            <span class="w-1.5 h-1.5 rounded-full bg-stone-400"></span>
                            Nonaktif
                        </span>
                    @endif
                </div>

                {{-- Stock Badge --}}
                <div class="absolute bottom-3 left-3">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-white/90 backdrop-blur-sm text-stone-700 border border-stone-200">
                        Stok: {{ $equipment->stock }}
                    </span>
                </div>
            </div>

            {{-- Equipment Info --}}
            <div class="p-4">
                {{-- Category Badge --}}
                <div class="mb-2">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-accent-100 text-accent-700">
                        {{ $equipment->category->name }}
                    </span>
                </div>

                {{-- Equipment Name --}}
                <h3 class="text-base font-semibold text-stone-900 mb-2 line-clamp-2 min-h-[3rem]">
                    {{ $equipment->name }}
                </h3>

                {{-- Pricing --}}
                <div class="flex items-baseline gap-1 mb-3">
                    <span class="text-lg font-bold text-primary-600">Rp{{ number_format($equipment->price_per_day, 0, ',', '.') }}</span>
                    <span class="text-xs text-stone-500">/hari</span>
                </div>

                {{-- Additional Info --}}
                <div class="flex items-center justify-between text-xs text-stone-500 mb-4 pb-4 border-b border-stone-100">
                    <div class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Deposit: Rp{{ number_format($equipment->deposit_amount, 0, ',', '.') }}</span>
                    </div>
                </div>

                {{-- Booking Count --}}
                <div class="flex items-center gap-2 text-xs text-stone-600 mb-4">
                    <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>{{ $equipment->bookings_count }} booking</span>
                </div>

                {{-- Actions --}}
                <div class="flex gap-2">
                    <a href="{{ route('admin.equipments.edit', $equipment->id) }}" class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-white border border-stone-300 hover:bg-stone-50 text-stone-700 font-medium text-sm rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Edit
                    </a>
                    <button
                        type="button"
                        onclick="if(confirm('Yakin ingin menghapus alat ini?')) { document.getElementById('delete-{{ $equipment->id }}').submit(); }"
                        class="px-3 py-2 bg-white border border-danger-300 hover:bg-danger-50 text-danger-600 font-medium text-sm rounded-lg transition-colors"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                    <form id="delete-{{ $equipment->id }}" action="{{ route('admin.equipments.destroy', $equipment->id) }}" method="POST" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-full">
            <div class="bg-white border border-stone-200 rounded-lg p-12 text-center">
                <svg class="w-16 h-16 text-stone-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                </svg>
                <p class="text-stone-500 font-medium mb-4">Belum ada alat</p>
                <a href="{{ route('admin.equipments.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-primary-500 hover:bg-primary-600 text-white font-semibold rounded-lg transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Alat Pertama
                </a>
            </div>
        </div>
        @endforelse
    </div>
@endsection
