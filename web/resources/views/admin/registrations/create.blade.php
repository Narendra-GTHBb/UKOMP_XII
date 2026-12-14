@extends('layouts.admin')

@section('title', 'Tambah Peserta Manual')
@section('page_title', 'Tambah Peserta Manual')

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm">
        <h2 class="text-base font-bold text-stone-900">Peserta Offline / DP</h2>
        <p class="text-xs text-stone-500 mt-1">
            Untuk peserta yang mendaftar langsung (transfer manual, DP, atau pendaftaran di lapangan).
            Peserta tanpa akun akan dibuatkan akun offline yang tidak bisa login.
        </p>
    </div>

    <form action="{{ route('admin.registrations.store') }}" method="POST" class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm space-y-5">
        @csrf

        <div>
            <label for="trip_package_id" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Paket Trip *</label>
            <select name="trip_package_id" id="trip_package_id" required
                    class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                <option value="">-- Pilih trip --</option>
                @foreach($trips as $tripOption)
                    <option value="{{ $tripOption->id }}"
                            data-price="{{ (int) $tripOption->price }}"
                            {{ (int) old('trip_package_id', $selectedTripId) === $tripOption->id ? 'selected' : '' }}>
                        {{ $tripOption->title }} — {{ $tripOption->departure_date->format('d M Y') }} (kuota {{ $tripOption->quota }})
                    </option>
                @endforeach
            </select>
            @error('trip_package_id') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="participant_name" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Nama Peserta *</label>
                <input type="text" name="participant_name" id="participant_name" required maxlength="255" value="{{ old('participant_name') }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('participant_name') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="nik" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">NIK (16 digit) *</label>
                <input type="text" name="nik" id="nik" required inputmode="numeric" maxlength="16" value="{{ old('nik') }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('nik') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">No. WhatsApp Peserta *</label>
                <input type="text" name="phone" id="phone" required maxlength="20" value="{{ old('phone') }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('phone') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="amount" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Nominal Dibayar (Rp) *</label>
                <input type="number" name="amount" id="amount" required min="0" step="1000" value="{{ old('amount') }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('amount') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="emergency_name" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Nama Kontak Darurat *</label>
                <input type="text" name="emergency_name" id="emergency_name" required maxlength="255" value="{{ old('emergency_name') }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('emergency_name') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="emergency_phone" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">No. HP Kontak Darurat *</label>
                <input type="text" name="emergency_phone" id="emergency_phone" required maxlength="20" value="{{ old('emergency_phone') }}"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                @error('emergency_phone') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="status" class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1">Status Pembayaran *</label>
            <select name="status" id="status" required
                    class="w-full px-3.5 py-2.5 rounded-lg border border-stone-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                <option value="terdaftar" {{ old('status', 'terdaftar') === 'terdaftar' ? 'selected' : '' }}>Terdaftar / Lunas (DP atau bayar penuh)</option>
                <option value="menunggu_bayar" {{ old('status') === 'menunggu_bayar' ? 'selected' : '' }}>Menunggu Pembayaran (60 menit)</option>
            </select>
            @error('status') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('admin.registrations.index') }}" class="px-4 py-2.5 rounded-lg bg-stone-100 text-stone-700 text-xs font-bold hover:bg-stone-200 transition">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold shadow-sm transition">
                Simpan Peserta
            </button>
        </div>
    </form>
</div>

<script>
    (function () {
        const tripSelect = document.getElementById('trip_package_id');
        const amountInput = document.getElementById('amount');
        if (!tripSelect || !amountInput) return;

        function fillPrice() {
            const option = tripSelect.options[tripSelect.selectedIndex];
            const price = option ? option.getAttribute('data-price') : null;
            if (price && !amountInput.value) amountInput.value = price;
        }

        tripSelect.addEventListener('change', function () {
            amountInput.value = '';
            fillPrice();
        });

        fillPrice();
    })();
</script>
@endsection
