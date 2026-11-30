@extends('layouts.admin')

@section('title', 'Kategori Trip')
@section('page_title', 'Kategori Paket Trip')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    {{-- Form Tambah Kategori Baru --}}
    <div class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm h-fit">
        <h2 class="text-base font-bold text-stone-900 mb-1">Tambah Kategori</h2>
        <p class="text-xs text-stone-500 mb-4">Buat kategori destinasi open trip baru</p>

        <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Nama Kategori</label>
                <input type="text" name="name" id="name" required value="{{ old('name') }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 transition"
                       placeholder="Contoh: Ekspedisi Pulau">
                @error('name')
                    <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full py-2.5 px-4 bg-primary-600 hover:bg-primary-700 text-white font-semibold text-sm rounded-lg shadow-sm transition">
                Simpan Kategori
            </button>
        </form>
    </div>

    {{-- Tabel Daftar Kategori --}}
    <div class="lg:col-span-2 bg-white rounded-xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-stone-100 flex items-center justify-between">
            <h2 class="text-base font-bold text-stone-900">Daftar Kategori Tersedia</h2>
            <span class="text-xs text-stone-500">Total: {{ $categories->count() }} Kategori</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-stone-50 text-stone-500 text-xs uppercase tracking-wider border-b border-stone-100">
                        <th class="py-3 px-4">Nama</th>
                        <th class="py-3 px-4">Slug</th>
                        <th class="py-3 px-4 text-center">Jumlah Trip</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($categories as $category)
                        <tr class="hover:bg-stone-50/60 transition">
                            <td class="py-3.5 px-4 font-semibold text-stone-900">{{ $category->name }}</td>
                            <td class="py-3.5 px-4 font-mono text-xs text-stone-500">{{ $category->slug }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-stone-100 text-stone-700">
                                    {{ $category->trip_packages_count }} paket
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right space-x-2">
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-danger-600 hover:text-danger-800 transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-stone-400 text-xs">Belum ada kategori yang ditambahkan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
