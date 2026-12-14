@extends('layouts.admin')

@section('title', 'Manajemen Pemesanan & Transaksi')
@section('page_title', 'Manajemen Pemesanan & Transaksi')

@section('content')
<div class="space-y-6">
    <!-- Top Header with Actions -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-[11px] font-bold uppercase tracking-wider">Operasional Real-Time</span>
                <span class="w-1.5 h-1.5 rounded-full bg-tertiary"></span>
                <span class="text-xs text-outline font-semibold">Update Terkini</span>
            </div>
            <h1 class="text-xl lg:text-2xl font-extrabold text-inverse-surface tracking-tight">Manajemen Reservasi &amp; Pendaftar</h1>
            <p class="text-xs text-on-surface-variant mt-0.5">Pantau pendaftaran peserta, verifikasi status pembayaran Midtrans, dan kelola manifest tiket open trip.</p>
        </div>
        <a href="{{ route('admin.registrations.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-sm hover:bg-primary-container transition-colors">
            <span class="material-symbols-outlined text-base">person_add</span>
            <span>Tambah Peserta Manual</span>
        </a>
    </div>

    <!-- Quick Status KPI Cards -->
    @php
        $totalOrders = \App\Models\TripRegistration::count();
        $pendingOrders = \App\Models\TripRegistration::where('status', 'menunggu_bayar')->count();
        $confirmedOrders = \App\Models\TripRegistration::where('status', 'terdaftar')->count();
        $cancelledOrders = \App\Models\TripRegistration::whereIn('status', ['dibatalkan', 'kadaluarsa'])->count();
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Total Pemesanan -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">receipt_long</span>
                </div>
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-semibold">Semua Waktu</span>
            </div>
            <div class="mt-4">
                <span class="text-xs text-outline uppercase tracking-wider block font-bold">Total Reservasi</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-3xl font-extrabold text-inverse-surface">{{ $totalOrders }}</span>
                    <span class="text-xs text-outline font-medium">Booking</span>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-1.5 text-xs text-tertiary font-bold">
                <span class="material-symbols-outlined text-sm">trending_up</span>
                <span>Terdata otomatis di sistem</span>
            </div>
        </div>

        <!-- Card 2: Menunggu Pembayaran -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <div class="w-10 h-10 rounded-xl bg-[#FFF8E7] text-[#B28514] flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">hourglass_top</span>
                </div>
                <span class="text-[11px] px-2.5 py-0.5 rounded-full bg-[#FFF8E7] text-[#B28514] font-bold">Menahan Slot</span>
            </div>
            <div class="mt-4">
                <span class="text-xs text-[#B28514] uppercase tracking-wider font-bold block">Menunggu Bayar</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-3xl font-extrabold text-[#B28514]">{{ $pendingOrders }}</span>
                    <span class="text-xs text-[#B28514] font-medium">Booking</span>
                </div>
            </div>
            <div class="mt-3 text-xs text-outline font-semibold">
                Jendela bayar 60 menit via Midtrans
            </div>
        </div>

        <!-- Card 3: Terverifikasi / Lunas -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <div class="w-10 h-10 rounded-xl bg-tertiary/10 text-tertiary flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">verified</span>
                </div>
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-bold">Lunas</span>
            </div>
            <div class="mt-4">
                <span class="text-xs text-outline uppercase tracking-wider font-bold block">Terdaftar &amp; Terverifikasi</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-3xl font-extrabold text-inverse-surface">{{ $confirmedOrders }}</span>
                    <span class="text-xs text-outline font-medium">Booking</span>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-1.5 text-xs text-tertiary font-bold">
                <span class="material-symbols-outlined text-sm">check_circle</span>
                <span>Masuk manifest lapangan</span>
            </div>
        </div>

        <!-- Card 4: Dibatalkan / Kedaluwarsa -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <div class="w-10 h-10 rounded-xl bg-surface-container text-outline flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">cancel_schedule_send</span>
                </div>
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-surface-container text-outline font-medium">Slot Terlepas</span>
            </div>
            <div class="mt-4">
                <span class="text-xs text-outline uppercase tracking-wider font-bold block">Batal / Kadaluarsa</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-3xl font-extrabold text-on-surface-variant">{{ $cancelledOrders }}</span>
                    <span class="text-xs text-outline font-medium">Booking</span>
                </div>
            </div>
            <div class="mt-3 text-xs text-outline font-medium">
                Kuota otomatis dikembalikan
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-4 rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 flex flex-col md:flex-row gap-3 items-stretch md:items-center justify-between">
        <form method="GET" action="{{ route('admin.registrations.index') }}" class="flex flex-wrap items-center gap-3 flex-1">
            <div class="relative flex-1 min-w-[240px]">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-lg">search</span>
                <input name="search" value="{{ request('search') }}"
                       class="w-full pl-10 pr-4 py-2 bg-surface-container-low rounded-xl text-xs font-medium text-on-surface placeholder-outline focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all"
                       placeholder="Cari ID Booking (OT-...), nama peserta, atau no HP..." type="text"/>
            </div>

            <div class="relative min-w-[180px]">
                <select name="trip_package_id"
                        class="w-full appearance-none pl-3.5 pr-8 py-2 bg-surface-container-low rounded-xl text-xs font-semibold text-on-surface focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all">
                    <option value="">Semua Paket Trip</option>
                    @foreach($trips as $t)
                        <option value="{{ $t->id }}" {{ request('trip_package_id') == $t->id ? 'selected' : '' }}>{{ $t->title }}</option>
                    @endforeach
                </select>
                <span class="material-symbols-outlined absolute right-2.5 top-2 text-outline pointer-events-none text-base">expand_more</span>
            </div>

            <div class="relative min-w-[150px]">
                <select name="status"
                        class="w-full appearance-none pl-3.5 pr-8 py-2 bg-surface-container-low rounded-xl text-xs font-semibold text-on-surface focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all">
                    <option value="">Semua Status</option>
                    <option value="terdaftar" {{ request('status') === 'terdaftar' ? 'selected' : '' }}>Terdaftar (Lunas)</option>
                    <option value="menunggu_bayar" {{ request('status') === 'menunggu_bayar' ? 'selected' : '' }}>Menunggu Bayar</option>
                    <option value="dibatalkan" {{ request('status') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    <option value="kadaluarsa" {{ request('status') === 'kadaluarsa' ? 'selected' : '' }}>Kadaluarsa</option>
                </select>
                <span class="material-symbols-outlined absolute right-2.5 top-2 text-outline pointer-events-none text-base">expand_more</span>
            </div>

            <div class="relative min-w-[170px]">
                <select name="refund_status"
                        class="w-full appearance-none pl-3.5 pr-8 py-2 bg-surface-container-low rounded-xl text-xs font-semibold text-on-surface focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all">
                    <option value="">Semua Refund</option>
                    <option value="perlu_refund" {{ request('refund_status') === 'perlu_refund' ? 'selected' : '' }}>Perlu Refund</option>
                    <option value="sudah_refund" {{ request('refund_status') === 'sudah_refund' ? 'selected' : '' }}>Sudah Refund</option>
                </select>
                <span class="material-symbols-outlined absolute right-2.5 top-2 text-outline pointer-events-none text-base">expand_more</span>
            </div>

            <button type="submit" class="py-2 px-4 rounded-xl bg-primary text-on-primary text-xs font-bold hover:bg-primary-container transition-all">
                Filter
            </button>

            @if(request()->hasAny(['search', 'trip_package_id', 'status', 'refund_status']))
                <a href="{{ route('admin.registrations.index') }}" class="px-3 py-2 rounded-xl bg-surface-container-low text-outline hover:text-on-surface text-xs font-semibold">Reset</a>
            @endif
        </form>
    </div>

    <!-- Data Table -->
    <form method="POST" action="{{ route('admin.registrations.bulk-refund') }}" id="bulkRefundForm">
        @csrf

        {{-- Bar aksi massal: muncul saat ada baris dipilih --}}
        <div id="bulkBar" class="hidden mb-3 rounded-2xl bg-primary/5 border border-primary/20 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs font-semibold text-on-surface">
                <span id="bulkCount" class="font-extrabold text-primary">0</span> pendaftaran dipilih
                <span class="text-outline">— refund diproses untuk status "Perlu Refund", cek status untuk "Menunggu Bayar".</span>
            </p>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="bulkReset"
                        class="px-3 py-2 rounded-xl bg-surface-container-low text-outline hover:text-on-surface text-xs font-semibold">Batal pilih</button>
                <button type="submit" id="bulkSyncBtn" formaction="{{ route('admin.registrations.bulk-sync') }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-surface-container-low text-primary text-xs font-bold hover:bg-surface-container transition-all active:scale-95"
                        title="Tanyakan status terbaru ke Midtrans untuk pendaftaran yang menunggu pembayaran">
                    <span class="material-symbols-outlined text-sm">sync</span>
                    <span>Cek Status Pembayaran</span>
                </button>
                <button type="submit" id="bulkRefundBtn"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-primary text-on-primary text-xs font-bold shadow-md hover:bg-primary-container transition-all active:scale-95">
                    <span class="material-symbols-outlined text-sm">undo</span>
                    <span>Tandai Sudah Refund</span>
                </button>
            </div>
        </div>

        <div class="rounded-2xl bg-surface-container-lowest shadow-xs border border-outline-variant/20 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-surface-container-low text-outline text-xs uppercase tracking-wider border-b border-outline-variant/20">
                        <th class="py-3.5 px-3 w-10">
                            <input type="checkbox" id="bulkSelectAll" title="Pilih semua di halaman ini"
                                   class="rounded border-outline text-primary focus:ring-primary/30">
                        </th>
                        <th class="py-3.5 px-4 font-bold">ID Reservasi</th>
                        <th class="py-3.5 px-4 font-bold">Nama Traveler</th>
                        <th class="py-3.5 px-4 font-bold">Paket Open Trip</th>
                        <th class="py-3.5 px-4 font-bold">Total Biaya</th>
                        <th class="py-3.5 px-4 font-bold">Status Pembayaran</th>
                        <th class="py-3.5 px-4 font-bold">Waktu Transaksi</th>
                        <th class="py-3.5 px-4 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/10">
                    @forelse($registrations as $reg)
                        <tr class="hover:bg-surface-container-low/60 transition-colors">
                            <td class="py-3.5 px-3">
                                <input type="checkbox" name="ids[]" value="{{ $reg->id }}"
                                       data-refundable="{{ $reg->refund_status === 'perlu_refund' ? '1' : '0' }}"
                                       class="bulk-row rounded border-outline text-primary focus:ring-primary/30">
                            </td>
                            <td class="py-3.5 px-4 font-mono text-xs font-bold text-primary">
                                {{ $reg->registration_code }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-inverse-surface block text-xs">{{ $reg->participant_name }} <span class="ml-1 inline-flex px-1.5 py-0.5 rounded bg-sky-50 text-[10px] font-bold text-sky-700">{{ $reg->pax_count }} pax</span></span>
                                <span class="text-[11px] text-outline font-mono">{{ $reg->phone }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-xs font-medium text-on-surface max-w-[200px] truncate">
                                {{ $reg->tripPackage->title ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 font-bold text-inverse-surface text-xs tabular-nums">
                                Rp{{ number_format($reg->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($reg->status === 'terdaftar')
                                    <span class="inline-flex px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-tertiary-fixed text-on-tertiary-fixed">
                                        Terdaftar (Lunas)
                                    </span>
                                @elseif($reg->status === 'menunggu_bayar')
                                    <span class="inline-flex px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-[#FFF8E7] text-[#B28514]">
                                        Menunggu Bayar
                                    </span>
                                @elseif($reg->status === 'dibatalkan')
                                    <span class="inline-flex px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-error-container text-on-error-container">
                                        Dibatalkan
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-surface-container text-outline">
                                        Kadaluarsa
                                    </span>
                                @endif

                                @if($reg->refund_status === 'perlu_refund')
                                    <span class="inline-flex ml-1 px-2 py-0.5 text-[10px] font-bold rounded bg-amber-100 text-amber-800">Perlu Refund</span>
                                @elseif($reg->refund_status === 'sudah_refund')
                                    <span class="inline-flex ml-1 px-2 py-0.5 text-[10px] font-bold rounded bg-tertiary-fixed text-on-tertiary-fixed">Sudah Refund</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-xs text-outline">
                                {{ $reg->created_at->format('d M Y, H:i') }} WIB
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('admin.registrations.edit', $reg) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-container-low text-on-surface-variant text-xs font-bold hover:bg-surface-container transition-colors">
                                    Edit
                                </a>
                                <a href="{{ route('admin.registrations.show', $reg) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-container-low text-primary text-xs font-bold hover:bg-surface-container transition-colors">
                                    <span>Detail</span>
                                    <span class="material-symbols-outlined text-xs">arrow_forward</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-outline text-xs">
                                Tidak ada data pendaftaran yang cocok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>
    </form>

    @push('scripts')
    <script>
        (function () {
            const form = document.getElementById('bulkRefundForm');
            if (!form) return;

            const selectAll = document.getElementById('bulkSelectAll');
            const bar = document.getElementById('bulkBar');
            const counter = document.getElementById('bulkCount');
            const reset = document.getElementById('bulkReset');
            const rows = () => Array.from(form.querySelectorAll('.bulk-row'));

            function refresh() {
                const checked = rows().filter((el) => el.checked);
                counter.textContent = checked.length;
                bar.classList.toggle('hidden', checked.length === 0);

                if (selectAll) {
                    selectAll.checked = checked.length > 0 && checked.length === rows().length;
                }
            }

            selectAll?.addEventListener('change', function () {
                rows().forEach((el) => { el.checked = selectAll.checked; });
                refresh();
            });

            rows().forEach((el) => el.addEventListener('change', refresh));

            reset?.addEventListener('click', function () {
                rows().forEach((el) => { el.checked = false; });
                if (selectAll) selectAll.checked = false;
                refresh();
            });

            form.addEventListener('submit', function (event) {
                const checked = rows().filter((el) => el.checked);
                const isSync = event.submitter && event.submitter.id === 'bulkSyncBtn';

                if (isSync) {
                    if (checked.length === 0) {
                        event.preventDefault();
                        alert('Pilih minimal satu pendaftaran terlebih dahulu.');
                        return;
                    }

                    if (!confirm(`Cek status pembayaran ${checked.length} pendaftaran ke Midtrans?`)) {
                        event.preventDefault();
                    }

                    return;
                }

                const refundable = checked.filter((el) => el.dataset.refundable === '1');
                if (refundable.length === 0) {
                    event.preventDefault();
                    alert('Tidak ada pendaftaran berstatus "Perlu Refund" pada pilihan Anda.');
                    return;
                }

                if (!confirm(`Tandai ${refundable.length} pendaftaran sebagai sudah refund?`)) {
                    event.preventDefault();
                }
            });
        })();
    </script>
    @endpush

    <div>
        {{ $registrations->links() }}
    </div>
</div>
@endsection
