@extends('layouts.admin')

@section('title', 'Pengumuman ' . $trip->title)
@section('page_title', 'Pengumuman Trip: ' . $trip->title)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    {{-- Form Buat Pengumuman Baru --}}
    <div class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm h-fit space-y-4">
        <div>
            <h2 class="text-base font-bold text-stone-900">Buat Pengumuman Baru</h2>
            <p class="text-xs text-stone-500 mt-0.5">Pengumuman akan langsung tampil di aplikasi Android peserta terdaftar.</p>
        </div>

        <form action="{{ route('admin.trips.announcements.store', $trip) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="title" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Judul Pengumuman *</label>
                <input type="text" name="title" id="title" required value="{{ old('title') }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 transition"
                       placeholder="Contoh: Perubahan Jam Kumpul Meeting Point">
                @error('title') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="body" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Isi Pesan *</label>
                <textarea name="body" id="body" rows="4" required
                          class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500"
                          placeholder="Tuliskan detail pengumuman yang wajib dibaca peserta...">{{ old('body') }}</textarea>
                @error('body') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="w-full py-2.5 px-4 bg-primary-600 hover:bg-primary-700 text-white font-semibold text-sm rounded-lg shadow-sm transition">
                Kirim Pengumuman
            </button>
        </form>
    </div>

    {{-- Daftar Pengumuman Yang Sudah Terbit --}}
    <div class="lg:col-span-2 space-y-4">
        <div class="bg-white p-4 rounded-xl border border-stone-200 shadow-sm flex items-center justify-between">
            <h2 class="text-base font-bold text-stone-900">Riwayat Pengumuman</h2>
            <span class="text-xs text-stone-500">{{ $announcements->count() }} Terbit</span>
        </div>

        <div class="space-y-4">
            @forelse($announcements as $ann)
                <div class="bg-white p-5 rounded-xl border border-stone-200 shadow-sm space-y-2">
                    <div class="flex items-start justify-between gap-4">
                        <h3 class="text-sm font-bold text-stone-900">{{ $ann->title }}</h3>
                        <form action="{{ route('admin.trips.announcements.destroy', [$trip, $ann]) }}" method="POST" onsubmit="return confirm('Hapus pengumuman ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-danger-600 hover:underline">Hapus</button>
                        </form>
                    </div>
                    <p class="text-xs text-stone-600 whitespace-pre-line leading-relaxed">{{ $ann->body }}</p>
                    <details class="pt-2 border-t border-stone-50">
                        <summary class="cursor-pointer text-xs font-semibold text-primary-600 hover:text-primary-800">Edit pengumuman</summary>
                        <form action="{{ route('admin.trips.announcements.update', [$trip, $ann]) }}" method="POST" class="mt-3 space-y-3 rounded-lg bg-stone-50 p-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700 uppercase tracking-wider mb-1">Judul</label>
                                <input type="text" name="title" required value="{{ $ann->title }}" maxlength="255"
                                       class="w-full px-3 py-2 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700 uppercase tracking-wider mb-1">Isi Pesan</label>
                                <textarea name="body" rows="4" required
                                          class="w-full px-3 py-2 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">{{ $ann->body }}</textarea>
                            </div>
                            <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                Simpan Perubahan
                            </button>
                        </form>
                    </details>
                    <p class="text-[11px] text-stone-400 pt-2 border-t border-stone-50">
                        Diterbitkan pada {{ $ann->created_at->format('d M Y, H:i') }} WIB
                    </p>
                </div>
            @empty
                <div class="bg-white p-12 text-center rounded-xl border border-stone-200 text-stone-400 text-xs">
                    Belum ada pengumuman yang dibuat untuk trip ini.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
