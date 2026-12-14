@extends('layouts.admin')

@section('title', 'Tambah Open Trip Baru')
@section('page_title', 'Buat Paket Open Trip Baru')

@section('content')
<div class="space-y-6 max-w-5xl">
    <!-- Top Navigation & Action Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-outline">
                <span>Manajemen Trip</span>
                <span>/</span>
                <span class="text-primary font-bold">Tambah Open Trip Baru</span>
            </div>
            <h1 class="text-xl lg:text-2xl font-extrabold text-inverse-surface mt-1">Buat Paket Open Trip Baru</h1>
            <p class="text-xs text-on-surface-variant max-w-2xl mt-0.5">
                Lengkapi formulir di bawah untuk mempublikasikan jadwal perjalanan open trip baru ke platform pencarian traveler.
            </p>
        </div>
    </div>

    <!-- Main Form -->
    <form action="{{ route('admin.trips.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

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
                        <input name="title" value="{{ old('title') }}" required
                               class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all @error('title') border border-error @enderror"
                               placeholder="misal: Sailing Komodo Liveaboard 4D3N Phinisi Deluxe" type="text"/>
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
                            <option value="">Pilih Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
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
                        <input name="destination" value="{{ old('destination') }}" required
                               class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all"
                               placeholder="misal: Taman Nasional Komodo, NTT" type="text"/>
                    </div>
                    @error('destination') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Deskripsi Lengkap -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Deskripsi Lengkap <span class="text-error">*</span>
                    </label>
                    <textarea name="description" rows="3" required
                              class="w-full p-3.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all"
                              placeholder="Jelaskan daya tarik, suasana, dan fasilitas yang didapat peserta...">{{ old('description') }}</textarea>
                    @error('description') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Itinerary Rencana Perjalanan -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Rencana Perjalanan (Itinerary) <span class="text-error">*</span>
                    </label>
                    <textarea name="itinerary" rows="4" required
                              class="w-full p-3.5 rounded-xl bg-surface-container-low text-on-surface text-xs font-mono focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all"
                              placeholder="Hari 1: Kumpul di meeting point, pelayaran ke Pulau Kelor...&#10;Hari 2: Trekking sunrise Pulau Padar, snorkeling Pink Beach...&#10;Hari 3: Wisata Pulau Komodo, kembali ke pelabuhan...">{{ old('itinerary') }}</textarea>
                    @error('itinerary') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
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
                    <p class="text-xs text-outline">Atur tanggal pelaksanaan, kapasitas slot tiket, dan harga per peserta.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-5">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Tanggal Berangkat <span class="text-error">*</span>
                    </label>
                    <input name="departure_date" value="{{ old('departure_date') }}" min="{{ now()->toDateString() }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="date"/>
                    @error('departure_date') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Tanggal Pulang <span class="text-error">*</span>
                    </label>
                    <input name="return_date" value="{{ old('return_date') }}" min="{{ now()->toDateString() }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="date"/>
                    @error('return_date') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Kapasitas Kuota <span class="text-error">*</span>
                    </label>
                    <input name="quota" value="{{ old('quota', 15) }}" min="1" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="number"/>
                    @error('quota') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Harga / Peserta (Rp) <span class="text-error">*</span>
                    </label>
                    <input name="price" value="{{ old('price') }}" min="1" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-bold tabular-nums focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" placeholder="450000" type="number"/>
                    @error('price') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Jam Berangkat <span class="text-outline">(opsional)</span>
                    </label>
                    <input name="departure_time" value="{{ old('departure_time') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20" type="time"/>
                    <p class="text-[11px] text-outline font-medium">Kosongkan untuk memakai awal tanggal berangkat.</p>
                    @error('departure_time') <p class="text-xs text-error font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">
                        Jam Pulang <span class="text-outline">(opsional)</span>
                    </label>
                    <input name="return_time" value="{{ old('return_time') }}"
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
                    <input name="meeting_point" value="{{ old('meeting_point') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20"
                           placeholder="Contoh: Dermaga Marina Labuan Bajo" type="text"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Jam Kumpul (WIB / WITA)</label>
                    <input name="meeting_time" value="{{ old('meeting_time') }}"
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
                    <select id="select_tour_guide" name="tour_guide_id"
                            onchange="refreshGuideWarning()"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container text-on-surface text-sm font-semibold focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all cursor-pointer">
                        <option value="" data-name="" data-phone="" data-status="tersedia" data-trips="[]">-- Pilih Tour Leader --</option>
                        @foreach($guides as $g)
                            <option value="{{ $g->id }}"
                                    data-name="{{ $g->name }}"
                                    data-phone="{{ $g->phone }}"
                                    data-status="{{ $g->status }}"
                                    data-trips="{{ $g->tripPackages->map(fn ($t) => ['title' => $t->title, 'start' => $t->departure_at?->toIso8601String(), 'end' => $t->return_at?->toIso8601String()])->values()->toJson() }}"
                                    {{ old('tour_guide_id') == $g->id ? 'selected' : '' }}
                                    {{ $g->status === 'cuti_nonaktif' ? 'disabled class=text-outline' : '' }}>
                                {{ $g->name }} — [{{ $g->specialist_area }}] &bull; {{ $g->availability_label }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-outline mt-1">
                        Nama PIC dan nomor WhatsApp terisi otomatis dari tour leader yang dipilih.
                    </p>
                    <div id="guide_warning_create" class="hidden mt-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800"></div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Nama PIC / Tour Leader (otomatis)</label>
                    <input id="input_pic_name" name="pic_name" value="{{ old('pic_name') }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container text-on-surface-variant text-sm font-medium cursor-not-allowed focus:outline-none"
                           placeholder="Terisi otomatis dari tour leader" type="text"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">No. WhatsApp PIC (otomatis)</label>
                    <input id="input_pic_phone" name="pic_phone" value="{{ old('pic_phone') }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container text-on-surface-variant text-sm font-medium cursor-not-allowed focus:outline-none"
                           placeholder="Terisi otomatis dari tour leader" type="text"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Link Grup WhatsApp (Peserta Terdaftar)</label>
                    <input name="whatsapp_group_link" value="{{ old('whatsapp_group_link') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20"
                           placeholder="https://chat.whatsapp.com/..." type="url"/>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Upload Foto Sampul Trip</label>
                    <input id="cover_image_input" name="cover_image" accept="image/*"
                           class="w-full text-xs text-outline file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-surface-container file:text-primary hover:file:bg-surface-container-high cursor-pointer" type="file"/>
                    <p class="text-[11px] text-outline">Format JPG/PNG/WebP, maksimal 3MB. Pratinjau muncul otomatis setelah file dipilih.</p>
                    <div id="cover_image_preview_wrap" class="hidden pt-1">
                        <img id="cover_image_preview" alt="Pratinjau foto sampul"
                             class="h-40 w-full max-w-sm rounded-xl border border-outline-variant/30 object-cover bg-surface-container">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Foto Galeri Trip (Opsional)</label>
                    <input id="gallery_input" name="gallery[]" accept="image/*" multiple
                           class="w-full text-xs text-outline file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-surface-container file:text-primary hover:file:bg-surface-container-high cursor-pointer" type="file"/>
                    <p class="text-[11px] text-outline">Bisa pilih beberapa foto sekaligus. Maksimal 6 foto, 3MB per foto.</p>
                    <div id="gallery_preview" class="flex flex-wrap gap-2 pt-1"></div>
                </div>

                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-bold text-inverse-surface uppercase tracking-wider">Barang Bawaan yang Disarankan</label>
                    <textarea name="bring_list" rows="2"
                              class="w-full p-3 rounded-xl bg-surface-container-low text-on-surface text-sm font-medium focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20"
                              placeholder="Kamera waterproof, obat-obatan pribadi, pakaian renang, jaket hangat...">{{ old('bring_list') }}</textarea>
                </div>
            </div>
        </section>

        <!-- SECTION 4: PENGATURAN PUBLIKASI -->
        <section class="p-6 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="is_published" value="1" {{ old('is_published', true) ? 'checked' : '' }}
                       class="w-5 h-5 rounded-lg text-primary focus:ring-primary/20 border-outline-variant">
                <div>
                    <span class="text-sm font-bold text-inverse-surface block">Publikasikan Langsung ke Katalog</span>
                    <span class="text-xs text-on-surface-variant">Calon peserta dapat langsung melihat dan memesan trip ini di aplikasi Android</span>
                </div>
            </label>

            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('admin.trips.index') }}" class="px-5 py-2.5 rounded-xl bg-surface-container text-on-surface text-xs font-bold hover:bg-surface-container-high transition-all">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-md hover:bg-primary-container transition-all active:scale-95">
                    <span class="material-symbols-outlined text-sm">rocket_launch</span>
                    <span>Publikasikan Paket Trip 🚀</span>
                </button>
            </div>
        </section>
    </form>
</div>

<script>
    function refreshGuideWarning() {
        const select = document.getElementById('select_tour_guide');
        const nameInput = document.getElementById('input_pic_name');
        const phoneInput = document.getElementById('input_pic_phone');
        const warning = document.getElementById('guide_warning_create');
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
        if (element) element.addEventListener('change', refreshGuideWarning);
    });

    refreshGuideWarning();

    // Pratinjau langsung foto sampul yang dipilih.
    (function () {
        const input = document.getElementById('cover_image_input');
        const wrap = document.getElementById('cover_image_preview_wrap');
        const preview = document.getElementById('cover_image_preview');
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
        const input = document.getElementById('gallery_input');
        const preview = document.getElementById('gallery_preview');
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
