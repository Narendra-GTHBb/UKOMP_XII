@extends('layouts.admin')

@section('title', 'Buka Batch Baru: ' . $trip->title)
@section('page_title', 'Buka Batch Baru')

@section('content')
<div class="space-y-6 max-w-5xl">
    <!-- Top Navigation & Action Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-outline">
                <a href="{{ route('admin.trips.index') }}" class="hover:underline">Manajemen Trip</a>
                <span>/</span>
                <span>{{ $trip->title }}</span>
                <span>/</span>
                <span class="text-tertiary font-bold">Buka Batch Baru</span>
            </div>
            <h1 class="text-xl lg:text-2xl font-extrabold text-inverse-surface mt-1">Buka Gelombang / Batch Baru</h1>
            <p class="text-xs text-on-surface-variant max-w-2xl mt-0.5">
                Duplikasi seluruh data dari <strong>{{ $trip->title }}</strong>. Sesuaikan tanggal keberangkatan dan kuota untuk membuka jadwal perjalanan berikutnya.
            </p>
        </div>
        <a href="{{ route('admin.trips.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-surface-container-low text-on-surface-variant text-xs font-bold hover:bg-surface-container transition-all">
            <span class="material-symbols-outlined text-sm">arrow_back</span>
            <span>Kembali ke Katalog</span>
        </a>
    </div>

    <!-- Info Banner Batch -->
    <div class="p-4 rounded-2xl bg-tertiary-fixed/30 border border-tertiary-fixed flex items-start gap-3">
        <span class="material-symbols-outlined text-tertiary text-2xl mt-0.5">event_repeat</span>
        <div class="text-xs text-on-tertiary-fixed-variant space-y-1">
            <p class="font-bold text-on-tertiary-fixed">Fitur Buka Batch Baru Otomatis</p>
            <p>
                Sistem telah mengisi otomatis nama paket, deskripsi, rencana perjalanan (itinerary), titik kumpul, dan foto cover dari trip sebelumnya. Anda cukup memverifikasi <strong>Nama Batch</strong>, <strong>Tanggal Berangkat &amp; Pulang</strong>, serta <strong>Kapasitas Kuota</strong>.
            </p>
        </div>
    </div>

    <!-- Main Form -->
    <form action="{{ route('admin.trips.duplicate.store', $trip) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <!-- SECTION 1: INFORMASI BATCH & IDENTITAS TRIP -->
        <section class="p-6 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 space-y-5">
            <div class="flex items-center gap-3 pb-3 border-b border-outline-variant/15">
                <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">badge</span>
                </div>
                <div>
                    <h2 class="text-base font-bold text-inverse-surface">1. Identitas &amp; Nama Batch Baru</h2>
                    <p class="text-xs text-outline">Gunakan penamaan batch yang jelas agar memudahkan traveler memilih jadwal.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Nama Paket Trip -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Nama Paket Trip (Batch Baru) <span class="text-error">*</span>
                    </label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-outline text-lg">travel_explore</span>
                        <input name="title" value="{{ old('title', $suggestedTitle) }}" required
                               class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all @error('title') border border-error @enderror"
                               placeholder="misal: Bromo Sunrise — Batch 2" type="text"/>
                    </div>
                    @error('title') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Kategori Destinasi -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Kategori Destinasi <span class="text-error">*</span>
                    </label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-outline text-lg">category</span>
                        <select name="category_id" required
                                class="w-full pl-11 pr-10 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 appearance-none transition-all cursor-pointer">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $trip->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined absolute right-3 text-outline pointer-events-none text-base">expand_more</span>
                    </div>
                    @error('category_id') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Destinasi / Wilayah -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Destinasi / Wilayah <span class="text-error">*</span>
                    </label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-outline text-lg">location_on</span>
                        <input name="destination" value="{{ old('destination', $trip->destination) }}" required
                               class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all"
                               type="text"/>
                    </div>
                    @error('destination') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Deskripsi Lengkap -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Deskripsi Lengkap <span class="text-error">*</span>
                    </label>
                    <textarea name="description" rows="3" required
                              class="w-full p-3.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all">{{ old('description', $trip->description) }}</textarea>
                    @error('description') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Itinerary Rencana Perjalanan -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Rencana Perjalanan (Itinerary) <span class="text-error">*</span>
                    </label>
                    <textarea name="itinerary" rows="4" required
                              class="w-full p-3.5 rounded-xl bg-surface-container-low text-on-surface text-xs font-mono focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all">{{ old('itinerary', $trip->itinerary) }}</textarea>
                    @error('itinerary') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <!-- SECTION 2: JADWAL & KUOTA BATCH BARU -->
        <section class="p-6 rounded-2xl bg-surface-container-lowest shadow-xs border border-tertiary-fixed/50 space-y-5 ring-1 ring-tertiary/20">
            <div class="flex items-center gap-3 pb-3 border-b border-outline-variant/15">
                <div class="w-10 h-10 rounded-xl bg-tertiary text-on-tertiary flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">date_range</span>
                </div>
                <div>
                    <h2 class="text-base font-bold text-inverse-surface">2. Jadwal &amp; Kapasitas Batch Baru</h2>
                    <p class="text-xs text-outline">Tentukan tanggal keberangkatan baru dan slot peserta yang disediakan.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-5">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Tanggal Berangkat <span class="text-error">*</span>
                    </label>
                    <input name="departure_date" value="{{ old('departure_date', $suggestedDepartureDate) }}" min="{{ now()->toDateString() }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="date"/>
                    @error('departure_date') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Tanggal Pulang <span class="text-error">*</span>
                    </label>
                    <input name="return_date" value="{{ old('return_date', $suggestedReturnDate) }}" min="{{ now()->toDateString() }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="date"/>
                    @error('return_date') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Kapasitas Kuota <span class="text-error">*</span>
                    </label>
                    <input name="quota" value="{{ old('quota', $trip->quota) }}" min="1" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="number"/>
                    @error('quota') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Harga / Peserta (Rp) <span class="text-error">*</span>
                    </label>
                    <input name="price" value="{{ old('price', (int)$trip->price) }}" min="1" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-bold tabular-nums focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="number"/>
                    @error('price') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Jam Berangkat <span class="text-outline">(opsional)</span></label>
                    <input name="departure_time" value="{{ old('departure_time', $trip->departure_time ? substr($trip->departure_time, 0, 5) : '') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="time"/>
                    <p class="text-[11px] text-outline font-medium">Kosongkan untuk memakai awal tanggal berangkat.</p>
                    @error('departure_time') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Jam Pulang <span class="text-outline">(opsional)</span></label>
                    <input name="return_time" value="{{ old('return_time', $trip->return_time ? substr($trip->return_time, 0, 5) : '') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="time"/>
                    <p class="text-[11px] text-outline font-medium">Kosongkan untuk memakai akhir tanggal pulang.</p>
                    @error('return_time') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <!-- SECTION 3: KOORDINASI & MEDIA -->
        <section class="p-6 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 space-y-5">
            <div class="flex items-center gap-3 pb-3 border-b border-outline-variant/15">
                <div class="w-10 h-10 rounded-xl bg-primary-fixed text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">contact_support</span>
                </div>
                <div>
                    <h2 class="text-base font-bold text-inverse-surface">3. Titik Kumpul, PIC &amp; Media</h2>
                    <p class="text-xs text-outline">Informasi teknis briefing lapangan dan foto sampul katalog.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Meeting Point</label>
                    <input name="meeting_point" value="{{ old('meeting_point', $trip->meeting_point) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="text"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Waktu Kumpul</label>
                    <input name="meeting_time" value="{{ old('meeting_time', $trip->meeting_time) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="time"/>
                </div>

                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Tour Leader (Pemandu Lapangan)</label>
                    <select id="select_tour_guide_dup" name="tour_guide_id" onchange="refreshGuideWarningDup()"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all cursor-pointer">
                        <option value="" data-name="" data-phone="" data-status="tersedia" data-trips="[]">-- Pilih Tour Leader --</option>
                        @foreach($guides as $g)
                            <option value="{{ $g->id }}"
                                    data-name="{{ $g->name }}"
                                    data-phone="{{ $g->phone }}"
                                    data-status="{{ $g->status }}"
                                    data-trips="{{ $g->tripPackages->map(fn ($t) => ['title' => $t->title, 'start' => $t->departure_at?->toIso8601String(), 'end' => $t->return_at?->toIso8601String()])->values()->toJson() }}"
                                    {{ old('tour_guide_id', $trip->tour_guide_id) == $g->id ? 'selected' : '' }}
                                    {{ $g->status === 'cuti_nonaktif' ? 'disabled class=text-outline' : '' }}>
                                {{ $g->name }} — [{{ $g->specialist_area }}] &bull; {{ $g->availability_label }}
                            </option>
                        @endforeach
                    </select>
                    <div id="guide_warning_dup" class="hidden mt-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800"></div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Nama PIC Lapangan (otomatis)</label>
                    <input id="input_pic_name_dup" name="pic_name" value="{{ old('pic_name', $trip->pic_name) }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container text-on-surface-variant text-sm font-medium cursor-not-allowed focus:outline-none" type="text"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Nomor WhatsApp PIC (otomatis)</label>
                    <input id="input_pic_phone_dup" name="pic_phone" value="{{ old('pic_phone', $trip->pic_phone) }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container text-on-surface-variant text-sm font-medium cursor-not-allowed focus:outline-none" type="text"/>
                </div>

                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Tautan WhatsApp Group Peserta</label>
                    <input name="whatsapp_group_link" value="{{ old('whatsapp_group_link', $trip->whatsapp_group_link) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="url" placeholder="https://chat.whatsapp.com/..."/>
                </div>

                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Daftar Barang Bawaan (Bring List)</label>
                    <textarea name="bring_list" rows="2"
                              class="w-full p-3.5 rounded-xl bg-surface-container-low text-on-surface text-xs font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20">{{ old('bring_list', $trip->bring_list) }}</textarea>
                </div>

                <!-- Foto Sampul -->
                <div class="md:col-span-2 space-y-2 pt-2 border-t border-outline-variant/15">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Foto Sampul (Cover Image)</label>
                    
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                        @if($trip->cover_image)
                            <div class="relative w-36 h-24 rounded-xl overflow-hidden border border-outline-variant/30 bg-surface-container shrink-0">
                                <img src="{{ str_starts_with($trip->cover_image, 'http') ? $trip->cover_image : asset('storage/' . $trip->cover_image) }}"
                                     alt="Cover saat ini" class="w-full h-full object-cover">
                                <div class="absolute bottom-0 inset-x-0 bg-black/60 text-[10px] text-white text-center py-0.5 font-semibold">
                                    Foto Saat Ini
                                </div>
                            </div>
                        @endif
                        <div class="space-y-1">
                            <input id="cover_image_input_dup" name="cover_image" accept="image/*"
                                   class="text-xs text-outline file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-surface-container-high file:text-on-surface hover:file:bg-surface-container" type="file"/>
                            <p class="text-[11px] text-outline">
                                <em>Kosongkan jika ingin tetap menggunakan foto dari trip sebelumnya. Maksimal file 3MB.</em>
                            </p>
                            <div id="cover_image_preview_wrap_dup" class="hidden pt-2">
                                <p class="mb-1 text-[10px] font-bold uppercase tracking-wider text-primary">Foto baru (belum disimpan)</p>
                                <div class="h-24 w-36 overflow-hidden rounded-xl border border-primary/40 bg-surface-container">
                                    <img id="cover_image_preview_dup" alt="Pratinjau foto sampul baru" class="h-full w-full object-cover">
                                </div>
                            </div>
                        </div>
                    </div>
                    @error('cover_image') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Foto Galeri Tambahan -->
                <div class="md:col-span-2 space-y-2 pt-2 border-t border-outline-variant/15">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Foto Galeri Batch Baru (Opsional)</label>
                    @if($trip->images->isNotEmpty())
                        <p class="text-[11px] text-outline">
                            {{ $trip->images->count() }} foto galeri dari batch sebelumnya akan <strong>disalin otomatis</strong>.
                            Tambahkan foto baru di sini jika perlu.
                        </p>
                    @endif
                    <input id="gallery_input_dup" name="gallery[]" accept="image/*" multiple
                           class="text-xs text-outline file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-surface-container-high file:text-on-surface hover:file:bg-surface-container" type="file"/>
                    <p class="text-[11px] text-outline">Maksimal 6 foto, 3MB per foto.</p>
                    <div id="gallery_preview_dup" class="flex flex-wrap gap-2 pt-1"></div>
                    @error('gallery') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <!-- Status Publikasi & Submit Button -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/20 shadow-xs">
            <label class="inline-flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="is_published" value="1" {{ old('is_published', '1') ? 'checked' : '' }}
                       class="w-4 h-4 rounded text-primary focus:ring-primary/20 border-outline">
                <span class="text-xs font-bold text-inverse-surface">Langsung Publikasikan di Katalog Wisata</span>
            </label>

            <div class="flex items-center gap-3 w-full sm:w-auto">
                <a href="{{ route('admin.trips.index') }}"
                   class="flex-1 sm:flex-none text-center px-4 py-2.5 rounded-xl bg-surface-container-low text-on-surface-variant text-xs font-bold hover:bg-surface-container transition-all">
                    Batal
                </a>
                <button type="submit"
                        class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-md hover:bg-primary-container transition-all active:scale-95">
                    <span class="material-symbols-outlined text-sm">rocket_launch</span>
                    <span>Buka &amp; Terbitkan Batch Baru</span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    function refreshGuideWarningDup() {
        const select = document.getElementById('select_tour_guide_dup');
        const nameInput = document.getElementById('input_pic_name_dup');
        const phoneInput = document.getElementById('input_pic_phone_dup');
        const warning = document.getElementById('guide_warning_dup');
        if (!select || !warning) return;

        const option = select.options[select.selectedIndex];
        if (nameInput) nameInput.value = option.getAttribute('data-name') || '';
        if (phoneInput) phoneInput.value = option.getAttribute('data-phone') || '';

        let message = '';
        const status = option.getAttribute('data-status');
        if (select.value && status === 'cuti_nonaktif') {
            message = 'Tour leader ini sedang cuti/nonaktif. Pilih guide lain.';
        }

        const departure = document.querySelector('[name="departure_date"]')?.value;
        const departureTime = document.querySelector('[name="departure_time"]')?.value || '00:00';
        const returnDate = document.querySelector('[name="return_date"]')?.value;
        const returnTime = document.querySelector('[name="return_time"]')?.value || '23:59';

        if (select.value && departure && returnDate) {
            const start = new Date(departure + 'T' + departureTime + ':00');
            const end = new Date(returnDate + 'T' + returnTime + ':59');
            let trips = [];
            try { trips = JSON.parse(option.getAttribute('data-trips') || '[]'); } catch (e) { trips = []; }

            const clash = trips.find(function (trip) {
                return trip.start && trip.end && start <= new Date(trip.end) && end >= new Date(trip.start);
            });

            if (clash) {
                message = 'Tour leader sudah ditugaskan pada trip "' + clash.title + '". Jadwal bentrok, pilih guide lain atau ubah tanggal.';
            }
        }

        warning.textContent = message;
        warning.classList.toggle('hidden', !message);
    }

    ['departure_date', 'departure_time', 'return_date', 'return_time', 'tour_guide_id'].forEach(function (name) {
        const element = document.querySelector('[name="' + name + '"]');
        if (element) element.addEventListener('change', refreshGuideWarningDup);
    });

    refreshGuideWarningDup();

    // Pratinjau langsung foto sampul batch baru.
    (function () {
        const input = document.getElementById('cover_image_input_dup');
        const wrap = document.getElementById('cover_image_preview_wrap_dup');
        const preview = document.getElementById('cover_image_preview_dup');
        if (!input || !wrap || !preview) return;

        input.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) {
                wrap.classList.add('hidden');
                preview.removeAttribute('src');
                return;
            }

            const reader = new FileReader();
            reader.onload = function (event) {
                preview.src = event.target.result;
                wrap.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        });
    })();

    // Pratinjau banyak foto galeri sekaligus.
    (function () {
        const input = document.getElementById('gallery_input_dup');
        const preview = document.getElementById('gallery_preview_dup');
        if (!input || !preview) return;

        input.addEventListener('change', function () {
            preview.innerHTML = '';
            Array.from(this.files || []).forEach(function (file) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    const img = document.createElement('img');
                    img.src = event.target.result;
                    img.alt = file.name;
                    img.className = 'h-20 w-28 rounded-lg border border-outline-variant/30 object-cover';
                    preview.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
        });
    })();
</script>
@endsection
