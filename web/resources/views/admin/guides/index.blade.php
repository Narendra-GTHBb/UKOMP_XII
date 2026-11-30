@extends('layouts.admin')

@section('title', 'Manajemen Tour Guide')
@section('page_title', 'Manajemen Tour Guide Lapangan')

@section('content')
<div class="space-y-6">
    <!-- Header Title & Action Buttons -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xl lg:text-2xl font-extrabold text-inverse-surface tracking-tight">Pemandu Wisata Lapangan</span>
                <span class="px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-xs font-bold">Direktori HPI</span>
            </div>
            <p class="text-xs text-on-surface-variant mt-1">
                Kelola daftar karyawan / tour leader pemandu trip, spesialisasi wilayah destinasi, dan status ketersediaan tugas.
            </p>
        </div>

        <button type="button" onclick="document.getElementById('modalTambahGuide').classList.remove('hidden')"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-md hover:bg-primary-container transition-all active:scale-95 self-start md:self-auto">
            <span class="material-symbols-outlined text-sm">person_add</span>
            <span>+ Tambah Tour Guide Baru</span>
        </button>
    </div>

    <!-- Operational Filter & Counters Card -->
    <div class="flex flex-col rounded-2xl bg-surface-container-lowest p-5 shadow-xs border border-outline-variant/20 gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-outline-variant/10">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.guides.index') }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ !request('status') ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' }}">
                    <span>Semua Guide</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ !request('status') ? 'bg-on-primary text-primary' : 'bg-surface-container text-on-surface' }}">
                        {{ \App\Models\TourGuide::count() }}
                    </span>
                </a>

                <a href="{{ route('admin.guides.index', ['status' => 'tersedia']) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ request('status') === 'tersedia' ? 'bg-emerald-100 text-emerald-800' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Tersedia</span>
                    <span class="text-xs font-semibold">{{ \App\Models\TourGuide::where('status', 'tersedia')->count() }}</span>
                </a>

                <a href="{{ route('admin.guides.index', ['status' => 'bertugas']) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ request('status') === 'bertugas' ? 'bg-blue-100 text-blue-800' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                    <span>Sedang Bertugas</span>
                    <span class="text-xs font-semibold">{{ \App\Models\TourGuide::where('status', 'bertugas')->count() }}</span>
                </a>

                <a href="{{ route('admin.guides.index', ['status' => 'cuti_nonaktif']) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ request('status') === 'cuti_nonaktif' ? 'bg-rose-100 text-rose-800' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' }}">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    <span>Cuti / Nonaktif</span>
                    <span class="text-xs font-semibold">{{ \App\Models\TourGuide::where('status', 'cuti_nonaktif')->count() }}</span>
                </a>
            </div>

            <div class="text-xs text-outline font-semibold">
                Total {{ $guides->total() }} Pemandu Terdaftar
            </div>
        </div>

        <!-- Search Input -->
        <form method="GET" action="{{ route('admin.guides.index') }}" class="flex items-center gap-3">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="relative flex-1">
                <span class="material-symbols-outlined absolute left-3.5 top-2.5 text-outline text-lg">search</span>
                <input name="search" value="{{ request('search') }}"
                       class="w-full pl-10 pr-4 py-2 bg-surface-container-low rounded-xl text-xs font-medium text-on-surface placeholder-outline focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all"
                       placeholder="Cari nama pemandu, spesialisasi wilayah (misal: Bromo, Lombok), atau no lisensi HPI..." type="text"/>
            </div>
            <button type="submit" class="py-2 px-4 rounded-xl bg-primary text-on-primary text-xs font-bold hover:bg-primary-container transition-all">
                Cari
            </button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('admin.guides.index') }}" class="px-3 py-2 rounded-xl bg-surface-container-low text-outline hover:text-on-surface text-xs font-semibold">Reset</a>
            @endif
        </form>
    </div>

    <!-- Table Daftar Guide -->
    <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/20 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-surface-container-low text-outline text-xs uppercase tracking-wider border-b border-outline-variant/20">
                        <th class="py-3.5 px-5">Nama Pemandu &amp; Lisensi</th>
                        <th class="py-3.5 px-5">Wilayah Spesialisasi</th>
                        <th class="py-3.5 px-5">Kontak WhatsApp</th>
                        <th class="py-3.5 px-5 text-center">Status</th>
                        <th class="py-3.5 px-5 text-center">Trip Dipandu</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/10">
                    @forelse($guides as $guide)
                        <tr class="hover:bg-surface-container-low/50 transition-colors">
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-bold text-sm shrink-0">
                                        {{ substr($guide->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-inverse-surface text-sm">{{ $guide->name }}</p>
                                        <p class="text-[11px] text-outline font-mono mt-0.5">
                                            {{ $guide->license_number ? 'No. ' . $guide->license_number : 'Pemandu Lokal Berpengalaman' }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-1.5 text-xs font-medium text-inverse-surface">
                                    <span class="material-symbols-outlined text-sm text-[#005da6]">location_on</span>
                                    <span>{{ $guide->specialist_area }}</span>
                                </div>
                                @if($guide->notes)
                                    <p class="text-[11px] text-on-surface-variant line-clamp-1 mt-0.5">{{ $guide->notes }}</p>
                                @endif
                            </td>
                            <td class="py-4 px-5 font-mono text-xs font-semibold text-inverse-surface">
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $guide->phone) }}" target="_blank"
                                   class="inline-flex items-center gap-1 text-emerald-700 hover:underline">
                                    <span class="material-symbols-outlined text-sm">chat</span>
                                    <span>{{ $guide->phone }}</span>
                                </a>
                            </td>
                            <td class="py-4 px-5 text-center">
                                @if($guide->status === 'tersedia')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Tersedia
                                    </span>
                                @elseif($guide->status === 'bertugas')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-full bg-blue-100 text-blue-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                        Sedang Bertugas
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-full bg-rose-100 text-rose-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Cuti / Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-center font-bold text-xs text-inverse-surface">
                                <button type="button"
                                        onclick="openTripsHistoryModal({{ json_encode($guide->name) }}, {{ json_encode($guide->tripPackages) }})"
                                        class="px-2.5 py-1 rounded-lg bg-surface-container-high hover:bg-primary hover:text-white transition-all text-xs font-bold inline-flex items-center gap-1 shadow-2xs"
                                        title="Klik untuk melihat daftar trip yang ditugaskan kepada guide ini">
                                    <span class="material-symbols-outlined text-xs">luggage</span>
                                    <span>{{ $guide->trip_packages_count }} Trip</span>
                                </button>
                            </td>
                            <td class="py-4 px-5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    {{-- Tombol Edit --}}
                                    <button type="button"
                                            onclick="openEditModal({{ json_encode($guide) }})"
                                            class="p-1.5 rounded-lg text-outline hover:text-primary hover:bg-primary/10 transition-colors"
                                            title="Ubah Data Guide">
                                        <span class="material-symbols-outlined text-lg">edit</span>
                                    </button>

                                    {{-- Tombol Hapus --}}
                                    <form action="{{ route('admin.guides.destroy', $guide) }}" method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus pemandu ini?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg text-outline hover:text-error hover:bg-error-container/30 transition-colors"
                                                title="Hapus Guide">
                                            <span class="material-symbols-outlined text-lg">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-outline text-xs">
                                <span class="material-symbols-outlined text-3xl mb-1 text-outline block">badge</span>
                                Belum ada data tour guide yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-outline-variant/20">
            {{ $guides->links() }}
        </div>
    </div>
</div>

{{-- MODAL TAMBAH GUIDE --}}
<div id="modalTambahGuide" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden">
    <div class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl overflow-hidden p-6 space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-base font-bold text-slate-800">Tambah Tour Guide Baru</h3>
            <button type="button" onclick="document.getElementById('modalTambahGuide').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form action="{{ route('admin.guides.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Lengkap Guide *</label>
                <input type="text" name="name" required placeholder="misal: Wahyu Hidayat"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Wilayah Spesialisasi *</label>
                <div class="space-y-1.5">
                    <select id="tambah_specialist_area_select"
                            onchange="handleSpecialistAreaChange(this, 'tambah_specialist_area', 'tambah_license_number')"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                        <option value="">-- Pilih Wilayah Destinasi Wisata --</option>
                        <option value="Bromo, Semeru & Malang" data-code="JTM">Bromo, Semeru &amp; Malang (Jawa Timur)</option>
                        <option value="Banyuwangi & Kawah Ijen" data-code="JTM">Banyuwangi &amp; Kawah Ijen (Jawa Timur)</option>
                        <option value="Lombok, Rinjani & Gili" data-code="NTB">Lombok, Rinjani &amp; Gili (NTB)</option>
                        <option value="Labuan Bajo & Pulau Komodo" data-code="NTT">Labuan Bajo &amp; Pulau Komodo (NTT)</option>
                        <option value="Karimunjawa & Jepara" data-code="JTG">Karimunjawa &amp; Jepara (Jawa Tengah)</option>
                        <option value="Dieng & Dataran Tinggi Prau" data-code="JTG">Dieng &amp; Dataran Tinggi Prau (Jawa Tengah)</option>
                        <option value="Yogyakarta & Warisan Budaya" data-code="DIY">Yogyakarta &amp; Warisan Budaya (DIY)</option>
                        <option value="Kepulauan Seribu & Jakarta" data-code="JKT">Kepulauan Seribu (DKI Jakarta)</option>
                        <option value="Derawan & Maratua" data-code="KTM">Derawan &amp; Berau (Kalimantan Timur)</option>
                        <option value="custom" data-code="NAS">Wilayah Lainnya (Ketik Manual)...</option>
                    </select>

                    <input type="text" id="tambah_specialist_area" name="specialist_area" required placeholder="misal: Bromo, Ijen &amp; Malang"
                           oninput="autoGenerateLicense(this.value, 'tambah_license_number')"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nomor WhatsApp *</label>
                    <input type="text" name="phone" required placeholder="081234567890"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-700 uppercase">Nomor Lisensi HPI</label>
                        <span class="text-[10px] text-emerald-600 font-bold bg-emerald-50 px-1.5 py-0.2 rounded">Auto</span>
                    </div>
                    <input type="text" id="tambah_license_number" name="license_number" placeholder="HPI-JTM-2026-xxx"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-mono font-bold text-[#005da6] focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Status Ketersediaan *</label>
                <select name="status" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                    <option value="tersedia">Tersedia (Siap Ditugaskan)</option>
                    <option value="bertugas">Sedang Bertugas di Lapangan</option>
                    <option value="cuti_nonaktif">Cuti / Sedang Berhalangan</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Catatan Tambahan</label>
                <textarea name="notes" rows="2" placeholder="Sertifikasi SAR, kemampuan bahasa asing, dll..."
                          class="w-full p-3 rounded-xl border border-slate-200 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-[#005da6]"></textarea>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalTambahGuide').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary text-white text-xs font-bold hover:bg-primary-container shadow-md">
                    Simpan Guide
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT GUIDE --}}
<div id="modalEditGuide" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden">
    <div class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl overflow-hidden p-6 space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-base font-bold text-slate-800">Ubah Data Tour Guide</h3>
            <button type="button" onclick="document.getElementById('modalEditGuide').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="formEditGuide" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Lengkap Guide *</label>
                <input type="text" id="edit_name" name="name" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Wilayah Spesialisasi *</label>
                <div class="space-y-1.5">
                    <select id="edit_specialist_area_select"
                            onchange="handleSpecialistAreaChange(this, 'edit_specialist_area', 'edit_license')"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                        <option value="">-- Sesuaikan Wilayah Destinasi --</option>
                        <option value="Bromo, Semeru & Malang" data-code="JTM">Bromo, Semeru &amp; Malang (Jawa Timur)</option>
                        <option value="Banyuwangi & Kawah Ijen" data-code="JTM">Banyuwangi &amp; Kawah Ijen (Jawa Timur)</option>
                        <option value="Lombok, Rinjani & Gili" data-code="NTB">Lombok, Rinjani &amp; Gili (NTB)</option>
                        <option value="Labuan Bajo & Pulau Komodo" data-code="NTT">Labuan Bajo &amp; Pulau Komodo (NTT)</option>
                        <option value="Karimunjawa & Jepara" data-code="JTG">Karimunjawa &amp; Jepara (Jawa Tengah)</option>
                        <option value="Dieng & Dataran Tinggi Prau" data-code="JTG">Dieng &amp; Dataran Tinggi Prau (Jawa Tengah)</option>
                        <option value="Yogyakarta & Warisan Budaya" data-code="DIY">Yogyakarta &amp; Warisan Budaya (DIY)</option>
                        <option value="Kepulauan Seribu & Jakarta" data-code="JKT">Kepulauan Seribu (DKI Jakarta)</option>
                        <option value="Derawan & Maratua" data-code="KTM">Derawan &amp; Berau (Kalimantan Timur)</option>
                        <option value="custom" data-code="NAS">Wilayah Lainnya (Ketik Manual)...</option>
                    </select>

                    <input type="text" id="edit_specialist_area" name="specialist_area" required
                           oninput="autoGenerateLicense(this.value, 'edit_license')"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nomor WhatsApp *</label>
                    <input type="text" id="edit_phone" name="phone" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-700 uppercase">Nomor Lisensi HPI</label>
                        <span class="text-[10px] text-emerald-600 font-bold bg-emerald-50 px-1.5 py-0.2 rounded">Auto</span>
                    </div>
                    <input type="text" id="edit_license" name="license_number"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-mono font-bold text-[#005da6] focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Status Ketersediaan *</label>
                <select id="edit_status" name="status" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#005da6]">
                    <option value="tersedia">Tersedia (Siap Ditugaskan)</option>
                    <option value="bertugas">Sedang Bertugas di Lapangan</option>
                    <option value="cuti_nonaktif">Cuti / Sedang Berhalangan</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Catatan Tambahan</label>
                <textarea id="edit_notes" name="notes" rows="2"
                          class="w-full p-3 rounded-xl border border-slate-200 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-[#005da6]"></textarea>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalEditGuide').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary text-white text-xs font-bold hover:bg-primary-container shadow-md">
                    Perbarui Guide
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const regionCodeMap = {
        'Jawa Timur': 'JTM',
        'Bromo': 'JTM',
        'Semeru': 'JTM',
        'Malang': 'JTM',
        'Ijen': 'JTM',
        'Banyuwangi': 'JTM',
        'Jawa Tengah': 'JTG',
        'Karimunjawa': 'JTG',
        'Jepara': 'JTG',
        'Dieng': 'JTG',
        'Prau': 'JTG',
        'Yogyakarta': 'DIY',
        'Jogja': 'DIY',
        'Lombok': 'NTB',
        'Rinjani': 'NTB',
        'Gili': 'NTB',
        'Komodo': 'NTT',
        'Labuan Bajo': 'NTT',
        'Flores': 'NTT',
        'Jakarta': 'JKT',
        'Kepulauan Seribu': 'JKT',
        'Bali': 'BAL',
        'Derawan': 'KTM',
        'Kalimantan': 'KTM',
        'Sumatera': 'SMT'
    };

    function handleSpecialistAreaChange(selectEl, inputAreaId, inputLicenseId) {
        const selectedVal = selectEl.value;
        const selectedOption = selectEl.options[selectEl.selectedIndex];
        const code = selectedOption.getAttribute('data-code') || 'NAS';

        if (selectedVal && selectedVal !== 'custom') {
            document.getElementById(inputAreaId).value = selectedVal;
            const currentYear = new Date().getFullYear();
            const randomCode = Math.floor(100 + Math.random() * 900);
            document.getElementById(inputLicenseId).value = `HPI-${code}-${currentYear}-${randomCode}`;
        } else if (selectedVal === 'custom') {
            document.getElementById(inputAreaId).value = '';
            document.getElementById(inputAreaId).focus();
        }
    }

    function autoGenerateLicense(areaText, inputLicenseId) {
        if (!areaText) return;
        let detectedCode = 'NAS';
        for (const [key, code] of Object.entries(regionCodeMap)) {
            if (areaText.toLowerCase().includes(key.toLowerCase())) {
                detectedCode = code;
                break;
            }
        }
        const currentYear = new Date().getFullYear();
        const randomCode = Math.floor(100 + Math.random() * 900);
        document.getElementById(inputLicenseId).value = `HPI-${detectedCode}-${currentYear}-${randomCode}`;
    }

    function openEditModal(guide) {
        document.getElementById('formEditGuide').action = '/admin/guides/' + guide.id;
        document.getElementById('edit_name').value = guide.name;
        document.getElementById('edit_phone').value = guide.phone;
        document.getElementById('edit_license').value = guide.license_number || '';
        document.getElementById('edit_specialist_area').value = guide.specialist_area;
        document.getElementById('edit_status').value = guide.status;
        document.getElementById('edit_notes').value = guide.notes || '';
        document.getElementById('modalEditGuide').classList.remove('hidden');
    }

    function openTripsHistoryModal(guideName, trips) {
        document.getElementById('historyGuideName').innerText = guideName;
        const listContainer = document.getElementById('tripsHistoryList');
        listContainer.innerHTML = '';

        if (!trips || trips.length === 0) {
            listContainer.innerHTML = '<div class="py-8 text-center text-xs text-slate-400">Belum ada paket trip yang ditugaskan kepada pemandu ini.</div>';
        } else {
            trips.forEach(trip => {
                const statusBadge = trip.status === 'berlangsung' 
                    ? '<span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10px] font-bold">Berlangsung</span>'
                    : (trip.status === 'dibuka'
                        ? '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Dibuka</span>'
                        : '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">' + trip.status + '</span>');

                const item = `
                    <div class="p-3.5 rounded-2xl border border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h4 class="font-bold text-xs text-slate-800 truncate">${trip.title}</h4>
                            <p class="text-[11px] text-slate-500 flex items-center gap-1 mt-0.5">
                                <span class="material-symbols-outlined text-xs text-slate-400">location_on</span>
                                <span>${trip.destination}</span>
                                <span class="text-slate-300">&bull;</span>
                                <span>${trip.departure_date} s/d ${trip.return_date}</span>
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            ${statusBadge}
                            <a href="/admin/trips/${trip.id}/edit" class="p-1 text-slate-400 hover:text-primary rounded-lg" title="Lihat Trip">
                                <span class="material-symbols-outlined text-sm">open_in_new</span>
                            </a>
                        </div>
                    </div>
                `;
                listContainer.insertAdjacentHTML('beforeend', item);
            });
        }

        document.getElementById('modalTripsHistory').classList.remove('hidden');
    }
</script>

{{-- MODAL RIWAYAT PENUGASAN TRIP GUIDE --}}
<div id="modalTripsHistory" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden">
    <div class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl overflow-hidden p-6 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-base font-bold text-slate-800">Riwayat Penugasan Trip</h3>
                <p class="text-xs text-slate-500">Pemandu: <strong id="historyGuideName" class="text-primary"></strong></p>
            </div>
            <button type="button" onclick="document.getElementById('modalTripsHistory').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <div id="tripsHistoryList" class="space-y-2 max-h-80 overflow-y-auto pr-1">
            {{-- Data dimasukkan via Javascript --}}
        </div>

        <div class="pt-3 border-t border-slate-100 flex justify-end">
            <button type="button" onclick="document.getElementById('modalTripsHistory').classList.add('hidden')"
                    class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200">
                Tutup
            </button>
        </div>
    </div>
</div>
@endsection
