@extends('layouts.user', ['title' => 'Pendaftaran: ' . $trip->title])

@section('content')
@php
    $tripImage = $trip->cover_image
        ? (Str::startsWith($trip->cover_image, ['http://', 'https://']) ? $trip->cover_image : asset('storage/' . $trip->cover_image))
        : null;
@endphp

<div class="space-y-6">
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-500">
        <a href="{{ route('user.dashboard') }}" class="transition hover:text-[#005da6]">Dashboard</a>
        <span class="material-symbols-outlined text-base">chevron_right</span>
        <a href="{{ route('user.dashboard') }}#trips" class="transition hover:text-[#005da6]">Jelajah trip</a>
        <span class="material-symbols-outlined text-base">chevron_right</span>
        <a href="{{ route('user.trip.detail', $trip->slug) }}" class="max-w-[min(50vw,24rem)] truncate transition hover:text-[#005da6]">{{ $trip->title }}</a>
        <span class="material-symbols-outlined text-base">chevron_right</span>
        <span class="text-slate-800">Pendaftaran</span>
    </nav>

    <header>
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#005da6]">Satu langkah menuju perjalanan Anda</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Formulir pendaftaran</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Isi data peserta dan kontak darurat dengan benar. Detail ini akan digunakan untuk membuat reservasi trip.</p>
    </header>

    @if($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-rose-600">error</span>
                <div>
                    <p class="font-extrabold">Periksa kembali data pendaftaran</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-12 lg:gap-8">
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-7 lg:col-span-8">
            <div class="mb-6 flex items-start gap-3 border-b border-slate-100 pb-5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-[#005da6]">
                    <span class="material-symbols-outlined text-2xl">person_add</span>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">Data peserta</h2>
                    <p class="mt-1 text-sm text-slate-500">Pilih jumlah peserta, lalu isi identitas setiap peserta.</p>
                </div>
            </div>

            <form action="{{ route('user.trip.register.post', $trip->slug) }}" method="POST" class="space-y-5">
                @csrf

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <label for="pax_count" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Jumlah peserta</label>
                    <select name="pax_count" id="pax_count" required
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-800 focus:border-[#005da6] focus:outline-none focus:ring-2 focus:ring-[#005da6]/15">
                        @for($i = 1; $i <= min(6, $availableSlots); $i++)
                            <option value="{{ $i }}" {{ (int) old('pax_count', 1) === $i ? 'selected' : '' }}>
                                {{ $i }} peserta{{ $i > 1 ? ' ('.$i.' kursi)' : '' }}
                            </option>
                        @endfor
                    </select>
                    <p class="mt-1.5 text-xs text-slate-500">
                        Sisa kuota: <strong>{{ $availableSlots }} kursi</strong>. Satu pembayaran untuk seluruh peserta.
                    </p>
                    @error('pax_count') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="rounded-xl border border-sky-100 bg-sky-50/60 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-[#005da6]">Peserta 1 (utama)</p>
                    <p class="mt-1 text-xs text-slate-500">Data peserta utama sekaligus menjadi kontak pemesan.</p>
                </div>

                <div>
                    <label for="participant_name" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Nama lengkap peserta</label>
                    <input type="text" name="participant_name" id="participant_name" value="{{ old('participant_name', Auth::user()->name) }}" required maxlength="255" autocomplete="name"
                           aria-invalid="{{ $errors->has('participant_name') ? 'true' : 'false' }}"
                           class="w-full rounded-xl border {{ $errors->has('participant_name') ? 'border-rose-300' : 'border-slate-200' }} bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15">
                    @error('participant_name')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="nik" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">NIK</label>
                    <div class="relative">
                        <input type="text" name="nik" id="nik" value="{{ old('nik') }}" required minlength="16" maxlength="16" pattern="[0-9]{16}" inputmode="numeric" autocomplete="off"
                               aria-describedby="nik-help" aria-invalid="{{ $errors->has('nik') ? 'true' : 'false' }}"
                               class="w-full rounded-xl border {{ $errors->has('nik') ? 'border-rose-300' : 'border-slate-200' }} bg-slate-50 px-4 py-3 pr-11 font-mono text-sm tracking-wider text-slate-800 placeholder:font-sans placeholder:tracking-normal placeholder:text-slate-400 transition focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15"
                               placeholder="Masukkan 16 digit NIK">
                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-lg text-slate-400" aria-hidden="true">lock</span>
                    </div>
                    <p id="nik-help" class="mt-1 text-xs text-slate-500">Masukkan tepat 16 angka tanpa spasi atau tanda baca.</p>
                    @error('nik')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Nomor telepon peserta</label>
                    <input type="tel" name="phone" id="phone" value="{{ old('phone', Auth::user()->phone) }}" required minlength="9" maxlength="20" autocomplete="tel" inputmode="tel"
                           aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                           class="w-full rounded-xl border {{ $errors->has('phone') ? 'border-rose-300' : 'border-slate-200' }} bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15"
                           placeholder="Contoh: 081234567890">
                    @error('phone')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="border-t border-slate-100 pt-5">
                    <div class="mb-4">
                        <h3 class="text-sm font-extrabold text-slate-900">Kontak darurat</h3>
                        <p class="mt-1 text-xs text-slate-500">Cantumkan orang yang dapat dihubungi bila diperlukan.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="emergency_name" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Nama kontak darurat</label>
                            <input type="text" name="emergency_name" id="emergency_name" value="{{ old('emergency_name') }}" required maxlength="255" autocomplete="off"
                                   aria-invalid="{{ $errors->has('emergency_name') ? 'true' : 'false' }}"
                                   class="w-full rounded-xl border {{ $errors->has('emergency_name') ? 'border-rose-300' : 'border-slate-200' }} bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15"
                                   placeholder="Nama kerabat">
                            @error('emergency_name')
                                <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="emergency_phone" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Nomor telepon darurat</label>
                            <input type="tel" name="emergency_phone" id="emergency_phone" value="{{ old('emergency_phone') }}" required minlength="9" maxlength="20" autocomplete="off" inputmode="tel"
                                   aria-invalid="{{ $errors->has('emergency_phone') ? 'true' : 'false' }}"
                                   class="w-full rounded-xl border {{ $errors->has('emergency_phone') ? 'border-rose-300' : 'border-slate-200' }} bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15"
                                   placeholder="Nomor yang bisa dihubungi">
                            @error('emergency_phone')
                                <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div id="additional_passengers" class="space-y-5"></div>
                @error('passengers') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs leading-5 text-amber-900">
                    <span class="material-symbols-outlined text-lg text-amber-700">schedule</span>
                    <p>Setelah reservasi dibuat, pembayaran perlu diselesaikan dalam <strong>60 menit</strong>. Status dan langkah pembayaran tersedia di halaman detail reservasi.</p>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <a href="{{ route('user.trip.detail', $trip->slug) }}" class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 text-sm font-bold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                        <span class="material-symbols-outlined text-lg">arrow_back</span>
                        Kembali ke detail trip
                    </a>
                    <button type="submit" class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-[#005da6] px-5 text-sm font-extrabold text-white shadow-sm transition hover:bg-[#004882]">
                        Buat reservasi
                        <span class="material-symbols-outlined text-lg">arrow_forward</span>
                    </button>
                </div>
            </form>
        </section>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:col-span-4">
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                @if($tripImage)
                    <img src="{{ $tripImage }}" alt="{{ $trip->title }}" class="h-44 w-full object-cover">
                @else
                    <div class="flex h-44 items-center justify-center bg-sky-50 text-sky-200">
                        <span class="material-symbols-outlined text-6xl">landscape</span>
                    </div>
                @endif
                <div class="p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005da6]">Ringkasan trip</p>
                    <h2 class="mt-1 text-lg font-extrabold leading-snug text-slate-900">{{ $trip->title }}</h2>
                    <p class="mt-1 flex items-center gap-1.5 text-sm text-slate-500">
                        <span class="material-symbols-outlined text-base">location_on</span>
                        {{ $trip->destination }}
                    </p>

                    <div class="mt-4 space-y-3 rounded-xl bg-slate-50 p-4 text-xs">
                        <div class="flex items-start gap-2">
                            <span class="material-symbols-outlined text-base text-[#005da6]">calendar_month</span>
                            <div>
                                <p class="font-bold text-slate-500">Jadwal perjalanan</p>
                                <p class="mt-0.5 font-semibold text-slate-800">{{ $trip->departure_date?->format('d M Y') ?? '-' }} — {{ $trip->return_date?->format('d M Y') ?? '-' }}</p>
                                <p class="mt-0.5 text-slate-500">{{ $trip->duration }}</p>
                            </div>
                        </div>
                        @if($trip->meeting_point)
                            <div class="flex items-start gap-2">
                                <span class="material-symbols-outlined text-base text-[#005da6]">pin_drop</span>
                                <div>
                                    <p class="font-bold text-slate-500">Titik kumpul</p>
                                    <p class="mt-0.5 font-semibold text-slate-800">{{ $trip->meeting_point }}</p>
                                    @if($trip->meeting_time)
                                        <p class="mt-0.5 text-slate-500">Pukul {{ substr($trip->meeting_time, 0, 5) }}</p>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <div class="flex items-end justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold text-slate-500"><span id="pax_label">1 peserta</span></p>
                                <p class="mt-1 text-xs text-slate-400">Harga per peserta: Rp {{ number_format($trip->price, 0, ',', '.') }}</p>
                            </div>
                            <p class="text-xl font-extrabold text-[#005da6]" id="total_price">Rp {{ number_format($trip->price, 0, ',', '.') }}</p>
                        </div>
                        <div class="mt-3 flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-xs">
                            <span class="font-semibold text-slate-600">Total pembayaran</span>
                            <span class="font-extrabold text-[#005da6]" id="total_price_duplicate">Rp {{ number_format($trip->price, 0, ',', '.') }}</span>
                        </div>
                        <div class="mt-3 flex items-center justify-between rounded-lg bg-sky-50 px-3 py-2 text-xs">
                            <span class="font-semibold text-slate-600">Sisa kuota</span>
                            <span class="font-extrabold text-[#005da6]">{{ $availableSlots }} kursi</span>
                        </div>
                    </div>
                </div>
            </section>

            <a href="{{ route('user.trip.detail', $trip->slug) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl px-3 py-2 text-xs font-bold text-slate-500 transition hover:bg-white hover:text-[#005da6]">
                <span class="material-symbols-outlined text-base">visibility</span>
                Tinjau kembali detail trip
            </a>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const price = {{ (int) $trip->price }};
        const oldPassengers = @json(old('passengers', []));
        const select = document.getElementById('pax_count');
        const container = document.getElementById('additional_passengers');
        if (!select || !container) return;

        const rupiah = (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
        const escapeHtml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        function updateSummary(count) {
            const total = price * count;
            document.getElementById('pax_label').textContent = count + ' peserta';
            document.getElementById('total_price').textContent = rupiah(total);
            document.getElementById('total_price_duplicate').textContent = rupiah(total);
        }

        function render(count) {
            const typed = {};
            container.querySelectorAll('[data-field]').forEach((input) => {
                typed[input.dataset.index + ':' + input.dataset.field] = input.value;
            });

            container.innerHTML = '';

            for (let number = 2; number <= count; number++) {
                const index = number - 2;
                const saved = oldPassengers[index] || {};
                const name = typed[index + ':name'] ?? saved.name ?? '';
                const nik = typed[index + ':nik'] ?? saved.nik ?? '';
                const phone = typed[index + ':phone'] ?? saved.phone ?? '';

                const card = document.createElement('div');
                card.className = 'space-y-4 rounded-xl border border-slate-200 bg-white p-4';
                card.innerHTML = `
                    <p class="text-xs font-bold uppercase tracking-wide text-[#005da6]">Peserta ${number}</p>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Nama lengkap</label>
                        <input type="text" name="passengers[${index}][name]" value="${escapeHtml(name)}" required maxlength="255"
                               data-index="${index}" data-field="name"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15">
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">NIK (16 digit)</label>
                            <input type="text" name="passengers[${index}][nik]" value="${escapeHtml(nik)}" required minlength="16" maxlength="16"
                                   pattern="[0-9]{16}" inputmode="numeric"
                                   data-index="${index}" data-field="nik"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 font-mono text-sm tracking-wider text-slate-800 focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Nomor HP</label>
                            <input type="tel" name="passengers[${index}][phone]" value="${escapeHtml(phone)}" required minlength="9" maxlength="20"
                                   inputmode="tel"
                                   data-index="${index}" data-field="phone"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 focus:border-[#005da6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#005da6]/15">
                        </div>
                    </div>`;
                container.appendChild(card);
            }

            updateSummary(count);
        }

        select.addEventListener('change', () => render(parseInt(select.value || '1', 10)));
        render(parseInt(select.value || '1', 10));
    })();
</script>
@endpush
