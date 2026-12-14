@extends('layouts.admin')

@section('title', 'Edit Peserta ' . $registration->registration_code)
@section('page_title', 'Edit Peserta Manual')

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-stone-900">{{ $registration->tripPackage->title }}</h2>
            <p class="text-xs text-stone-500 mt-1">
                Kode: <span class="font-mono font-semibold text-primary-700">{{ $registration->registration_code }}</span>
                &bull; {{ $registration->tripPackage->departure_date->format('d M Y') }}
            </p>
        </div>
        <a href="{{ route('admin.registrations.show', $registration) }}" class="text-xs font-semibold text-primary-600 hover:underline">Lihat Detail</a>
    </div>

    <form action="{{ route('admin.registrations.update', $registration) }}" method="POST" class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="participant_name" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Nama Peserta *</label>
                <input type="text" name="participant_name" id="participant_name" required maxlength="255" value="{{ old('participant_name', $registration->participant_name) }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('participant_name') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="nik" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">NIK (16 digit) *</label>
                <input type="text" name="nik" id="nik" required inputmode="numeric" maxlength="16" value="{{ old('nik', $registration->nik) }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('nik') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">No. WhatsApp Peserta *</label>
                <input type="text" name="phone" id="phone" required maxlength="20" value="{{ old('phone', $registration->phone) }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('phone') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="amount" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Nominal Dibayar (Rp) *</label>
                <input type="number" name="amount" id="amount" required min="0" step="1000" value="{{ old('amount', (int) $registration->amount) }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('amount') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="emergency_name" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Nama Kontak Darurat *</label>
                <input type="text" name="emergency_name" id="emergency_name" required maxlength="255" value="{{ old('emergency_name', $registration->emergency_name) }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('emergency_name') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="emergency_phone" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">No. HP Kontak Darurat *</label>
                <input type="text" name="emergency_phone" id="emergency_phone" required maxlength="20" value="{{ old('emergency_phone', $registration->emergency_phone) }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('emergency_phone') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="status" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Status *</label>
            <select name="status" id="status" required
                    class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                @foreach(['terdaftar' => 'Terdaftar / Lunas', 'menunggu_bayar' => 'Menunggu Pembayaran', 'dibatalkan' => 'Dibatalkan'] as $value => $label)
                    <option value="{{ $value }}" {{ old('status', $registration->status) === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            @error('status') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            <p class="mt-1 text-[11px] text-stone-400">
                Mengubah status menjadi Terdaftar akan mengisi tanggal lunas otomatis bila belum ada.
            </p>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('admin.registrations.show', $registration) }}" class="px-4 py-2.5 rounded-lg bg-stone-100 text-stone-700 text-xs font-bold hover:bg-stone-200 transition">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold shadow-sm transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
