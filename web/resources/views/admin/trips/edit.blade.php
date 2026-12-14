@extends('layouts.admin')

@section('title', 'Ubah Paket: ' . $trip->title)
@section('page_title', 'Ubah Paket Open Trip')

@section('content')
<div class="space-y-6 max-w-5xl">
    <!-- Top Navigation & Action Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-outline">
                <span>Manajemen Trip</span>
                <span>/</span>
                <span class="text-primary font-bold">Edit Paket</span>
            </div>
            <h1 class="text-xl lg:text-2xl font-extrabold text-inverse-surface mt-1">{{ $trip->title }}</h1>
            <p class="text-xs text-on-surface-variant max-w-2xl mt-0.5">
                Perbarui detail jadwal, harga, atau kuota paket open trip.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.trips.duplicate', $trip) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-tertiary-fixed text-on-tertiary-fixed text-xs font-bold shadow-xs hover:bg-tertiary-fixed-dim transition-all">
                <span class="material-symbols-outlined text-sm">event_repeat</span>
                <span>Buka Batch Baru</span>
            </a>
        </div>
    </div>

    <!-- Main Form -->
    <form action="{{ route('admin.trips.update', $trip) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- SECTION 1: INFORMASI DASAR TRIP -->
        <section class="p-6 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 space-y-5">
            <div class="flex items-center gap-3 pb-3 border-b border-outline-variant/15">
                <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">description</span>
                </div>
                <div>
                    <h2 class="text-base font-bold text-inverse-surface">1. Informasi Dasar Trip</h2>
                    <p class="text-xs text-outline">Identitas paket perjalanan dan klasifikasi kategori destinasi.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Nama Paket Trip -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Nama Paket Open Trip <span class="text-error">*</span>
                    </label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-outline text-lg">travel_explore</span>
                        <input name="title" value="{{ old('title', $trip->title) }}" required
                               class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all"
                               type="text"/>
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
                </div>

                <!-- Deskripsi Lengkap -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Deskripsi Lengkap <span class="text-error">*</span>
                    </label>
                    <textarea name="description" rows="3" required
                              class="w-full p-3.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all">{{ old('description', $trip->description) }}</textarea>
                </div>

                <!-- Itinerary Rencana Perjalanan -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Rencana Perjalanan (Itinerary) <span class="text-error">*</span>
                    </label>
                    <textarea name="itinerary" rows="4" required
                              class="w-full p-3.5 rounded-xl bg-surface-container-low text-on-surface text-xs font-mono focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all">{{ old('itinerary', $trip->itinerary) }}</textarea>
                </div>
            </div>
        </section>

        <!-- SECTION 2: JADWAL & KUOTA -->
        <section class="p-6 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 space-y-5">
            <div class="flex items-center gap-3 pb-3 border-b border-outline-variant/15">
                <div class="w-10 h-10 rounded-xl bg-secondary-fixed text-secondary flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">calendar_month</span>
                </div>
                <div>
                    <h2 class="text-base font-bold text-inverse-surface">2. Jadwal Keberangkatan &amp; Kuota Peserta</h2>
                    <p class="text-xs text-outline">Atur tanggal pelaksanaan, kapasitas kuota tiket, dan harga per peserta.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-5">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Tanggal Berangkat *</label>
                    <input name="departure_date" value="{{ old('departure_date', $trip->departure_date->toDateString()) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="date"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Tanggal Pulang *</label>
                    <input name="return_date" value="{{ old('return_date', $trip->return_date->toDateString()) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="date"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Kapasitas Kuota *</label>
                    <input name="quota" value="{{ old('quota', $trip->quota) }}" min="1" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="number"/>
                    <p class="text-[11px] text-outline mt-1 font-medium">Sisa slot saat ini: {{ $trip->available_slots }}</p>
                    <p class="text-[11px] text-outline mt-0.5">Pax terisi: {{ $trip->paid_slots }}@if($trip->held_slots > 0) · Slot ditahan: {{ $trip->held_slots }}@endif</p>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Harga / Peserta (Rp) *</label>
                    <input name="price" value="{{ old('price', (int)$trip->price) }}" min="1" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-bold tabular-nums focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="number"/>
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
                <div class="w-10 h-10 rounded-xl bg-tertiary-fixed text-tertiary flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">contact_support</span>
                </div>
                <div>
                    <h2 class="text-base font-bold text-inverse-surface">3. Titik Kumpul, PIC &amp; Media</h2>
                    <p class="text-xs text-outline">Informasi teknis briefing lapangan dan foto sampul katalog.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Titik Kumpul (Meeting Point)</label>
                    <input name="meeting_point" value="{{ old('meeting_point', $trip->meeting_point) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="text"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Jam Kumpul</label>
                    <input name="meeting_time" value="{{ old('meeting_time', $trip->meeting_time) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="time"/>
                </div>

                {{-- Dropdown Pilih Tour Guide Lapangan --}}
                <div class="space-y-1.5 md:col-span-2 p-4 rounded-xl bg-surface-container-low/70 border border-outline-variant/30">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-primary text-base">badge</span>
                            Pilih Tour Guide Resmi (Pemandu Lapangan)
                        </label>
                        <a href="{{ route('admin.guides.index') }}" target="_blank" class="text-[11px] font-bold text-primary hover:underline flex items-center gap-0.5">
                            <span>+ Kelola Daftar Guide</span>
                            <span class="material-symbols-outlined text-xs">open_in_new</span>
                        </a>
                    </div>
                    <select id="select_tour_guide_edit" name="tour_guide_id"
                            onchange="refreshGuideWarningEdit()"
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
                    <p class="text-[11px] text-outline mt-1">Nama PIC dan WhatsApp terisi otomatis dari tour leader.</p>
                    <div id="guide_warning_edit" class="hidden mt-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800"></div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Nama PIC / Tour Leader (otomatis)</label>
                    <input id="input_pic_name_edit" name="pic_name" value="{{ old('pic_name', $trip->pic_name) }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container text-on-surface-variant text-sm font-medium cursor-not-allowed focus:outline-none" placeholder="Terisi otomatis dari tour leader" type="text"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">No. WhatsApp PIC (otomatis)</label>
                    <input id="input_pic_phone_edit" name="pic_phone" value="{{ old('pic_phone', $trip->pic_phone) }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container text-on-surface-variant text-sm font-medium cursor-not-allowed focus:outline-none" placeholder="Terisi otomatis dari tour leader" type="text"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Link Grup WhatsApp</label>
                    <input name="whatsapp_group_link" value="{{ old('whatsapp_group_link', $trip->whatsapp_group_link) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="url"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Ganti Foto Sampul</label>
                    <input id="cover_image_input_edit" name="cover_image" accept="image/*"
                           class="w-full text-xs text-outline file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-surface-container file:text-primary hover:file:bg-surface-container-high cursor-pointer" type="file"/>
                    <p class="text-[11px] text-outline">Kosongkan jika tetap memakai foto lama. Format JPG/PNG/WebP, maksimal 3MB.</p>

                    <div class="flex flex-wrap items-start gap-3 pt-1">
                        @if($trip->cover_image)
                            <div>
                                <p class="mb-1 text-[10px] font-bold uppercase tracking-wider text-outline">Foto saat ini</p>
                                <div class="h-24 w-36 overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container">
                                    <img src="{{ str_starts_with($trip->cover_image, 'http') ? $trip->cover_image : asset('storage/' . $trip->cover_image) }}"
                                         alt="Cover saat ini" class="h-full w-full object-cover">
                                </div>
                            </div>
                        @endif

                        <div id="cover_image_preview_wrap_edit" class="hidden">
                            <p class="mb-1 text-[10px] font-bold uppercase tracking-wider text-primary">Foto baru (belum disimpan)</p>
                            <div class="h-24 w-36 overflow-hidden rounded-xl border border-primary/40 bg-surface-container">
                                <img id="cover_image_preview_edit" alt="Pratinjau foto sampul baru" class="h-full w-full object-cover">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Barang Bawaan yang Disarankan</label>
                    <textarea name="bring_list" rows="2"
                              class="w-full p-3 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20">{{ old('bring_list', $trip->bring_list) }}</textarea>
                </div>
            </div>
        </section>

        <!-- SECTION 4: PUBLIKASI & STATUS TRIP -->
        <section class="p-6 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_published" value="1" {{ old('is_published', $trip->is_published) ? 'checked' : '' }}
                           class="w-5 h-5 rounded-lg text-primary focus:ring-primary/20 border-outline-variant">
                    <span class="text-sm font-bold text-inverse-surface">Publikasikan ke Katalog</span>
                </label>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-outline">Status Trip:</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase
                        {{ $trip->status === 'dibuka' ? 'bg-tertiary-fixed text-on-tertiary-fixed' : 'bg-surface-container text-outline' }}">
                        {{ $trip->status }}
                    </span>
                    <x-trip-timeline-badge :trip="$trip" />
                </div>
            </div>

            <div class="flex items-center gap-3">
                @if(! in_array($trip->status, ['dibatalkan', 'selesai'], true))
                    <button type="button" onclick="if(confirm('Batalkan paket trip ini? Semua peserta terdaftar akan ditandai perlu refund.')) document.getElementById('cancel-trip-form').submit();"
                            class="px-4 py-2.5 rounded-xl bg-error-container text-on-error-container text-xs font-bold hover:bg-error hover:text-on-error transition-all">
                        Batalkan Trip
                    </button>
                @endif
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-md hover:bg-primary-container transition-all active:scale-95">
                    Simpan Perubahan
                </button>
            </div>
        </section>
    </form>

    <!-- SECTION 5: GALERI FOTO -->
    <section class="p-6 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 space-y-4">
        <div class="flex items-center gap-3 pb-3 border-b border-outline-variant/15">
            <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-xl">photo_library</span>
            </div>
            <div>
                <h2 class="text-base font-bold text-inverse-surface">5. Galeri Foto Trip</h2>
                <p class="text-xs text-outline">Foto tambahan yang tampil di halaman detail trip (web &amp; aplikasi). Maksimal 6 foto.</p>
            </div>
        </div>

        @if($trip->images->isNotEmpty())
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-6">
                @foreach($trip->images as $image)
                    <div class="group relative aspect-square overflow-hidden rounded-xl border border-outline-variant/30 bg-surface-container">
                        <img src="{{ str_starts_with($image->path, 'http') ? $image->path : asset('storage/' . $image->path) }}"
                             alt="Foto galeri {{ $loop->iteration }}" class="h-full w-full object-cover">
                        <form action="{{ route('admin.trips.images.destroy', [$trip, $image]) }}" method="POST"
                              class="absolute right-1 top-1"
                              onsubmit="return confirm('Hapus foto galeri ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="flex h-7 w-7 items-center justify-center rounded-full bg-black/60 text-white transition hover:bg-error"
                                    title="Hapus foto">
                                <span class="material-symbols-outlined text-base">close</span>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-outline">Belum ada foto galeri. Tambahkan di bawah ini.</p>
        @endif

        <form action="{{ route('admin.trips.images.store', $trip) }}" method="POST" enctype="multipart/form-data" class="space-y-2">
            @csrf
            <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Tambah Foto Galeri</label>
            <input id="gallery_input_edit" name="gallery[]" accept="image/*" multiple
                   class="w-full text-xs text-outline file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-surface-container file:text-primary hover:file:bg-surface-container-high cursor-pointer" type="file"/>
            <p class="text-[11px] text-outline">Bisa pilih beberapa foto sekaligus. Sisa slot: {{ max(0, 6 - $trip->images->count()) }} foto.</p>
            <div id="gallery_preview_edit" class="flex flex-wrap gap-2 pt-1"></div>
            @error('gallery') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
            @error('gallery.*') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror

            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-xs font-bold text-on-primary transition hover:bg-primary-container active:scale-95">
                <span class="material-symbols-outlined text-sm">upload</span>
                <span>Upload Foto Galeri</span>
            </button>
        </form>
    </section>
</div>

<form id="cancel-trip-form" action="{{ route('admin.trips.status', $trip) }}" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="status" value="dibatalkan">
</form>

<script>
    function refreshGuideWarningEdit() {
        const select = document.getElementById('select_tour_guide_edit');
        const nameInput = document.getElementById('input_pic_name_edit');
        const phoneInput = document.getElementById('input_pic_phone_edit');
        const warning = document.getElementById('guide_warning_edit');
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
        if (element) element.addEventListener('change', refreshGuideWarningEdit);
    });

    refreshGuideWarningEdit();

    // Pratinjau langsung foto sampul pengganti.
    (function () {
        const input = document.getElementById('cover_image_input_edit');
        const wrap = document.getElementById('cover_image_preview_wrap_edit');
        const preview = document.getElementById('cover_image_preview_edit');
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
        const input = document.getElementById('gallery_input_edit');
        const preview = document.getElementById('gallery_preview_edit');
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
