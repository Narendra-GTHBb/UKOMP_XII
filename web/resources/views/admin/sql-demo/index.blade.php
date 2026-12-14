@extends('layouts.admin')

@section('title', 'Demo SQL — Penilaian Keterampilan')
@section('page_title', 'Demo Objek SQL (Penilaian Keterampilan)')

@section('content')
<div class="space-y-6 max-w-6xl">
    <div class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm">
        <h1 class="text-lg font-bold text-stone-900">Demonstrasi Function, Stored Procedure &amp; Trigger</h1>
        <p class="text-xs text-stone-500 mt-1">
            Halaman ini membaca objek SQL yang dibuat oleh migration
            <span class="font-mono">2026_12_04_000000_create_sql_assessment_objects.php</span>.
            Gunakan halaman ini saat penilaian aspek keterampilan bagian <strong>2.8, 2.9, 2.10</strong>.
        </p>
    </div>

    @if(! $isMySql)
        <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">
            Demo SQL hanya aktif pada database MySQL. Koneksi saat ini bukan MySQL.
        </div>
    @endif

    {{-- 1. FUNCTION --}}
    <div class="bg-white rounded-xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-stone-100">
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-sky-100 text-sky-700 text-[10px] font-bold uppercase tracking-wider">Function</span>
                <h2 class="text-sm font-bold text-stone-900">fn_sisa_kuota(id_trip)</h2>
            </div>
            <p class="text-xs text-stone-500 mt-1">
                Menghitung sisa kuota langsung di database: kuota dikurangi peserta lunas dan peserta
                menunggu bayar yang belum kedaluwarsa (termasuk masa tenggang 5 menit).
            </p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 text-stone-500 text-[11px] uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Trip</th>
                        <th class="px-5 py-3">Kuota</th>
                        <th class="px-5 py-3">Sisa Kuota (hasil function)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($kuota as $row)
                        <tr>
                            <td class="px-5 py-3 font-semibold text-stone-800">{{ $row->title }}</td>
                            <td class="px-5 py-3 text-stone-600">{{ $row->quota }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold {{ $row->sisa_kuota > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $row->sisa_kuota }} kursi
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-xs text-stone-400">
                                Belum ada data (atau koneksi bukan MySQL).
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 2. STORED PROCEDURE --}}
    <div class="bg-white rounded-xl border border-stone-200 shadow-sm p-5 space-y-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-700 text-[10px] font-bold uppercase tracking-wider">Stored Procedure</span>
                <h2 class="text-sm font-bold text-stone-900">sp_ringkasan_trip(id_trip)</h2>
            </div>
            <p class="text-xs text-stone-500 mt-1">
                Mengambil ringkasan satu trip: peserta lunas, menunggu bayar, dibatalkan, dan sisa kuota.
            </p>
        </div>

        <form method="GET" action="{{ route('admin.sql-demo.index') }}" class="flex flex-col sm:flex-row items-start sm:items-end gap-3">
            <div class="w-full sm:w-80">
                <label class="block text-[11px] font-semibold text-stone-500 uppercase tracking-wider mb-1">Pilih Trip</label>
                <select name="trip_id" class="w-full px-3 py-2 rounded-lg border border-stone-300 text-sm bg-white">
                    @foreach($trips as $trip)
                        <option value="{{ $trip->id }}" {{ (int) $selectedId === $trip->id ? 'selected' : '' }}>
                            {{ $trip->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold">
                Jalankan Procedure
            </button>
        </form>

        @if($ringkasan)
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4">
                    <span class="block text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Peserta Lunas</span>
                    <span class="text-2xl font-extrabold text-emerald-800">{{ $ringkasan->peserta_lunas }}</span>
                </div>
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-4">
                    <span class="block text-[11px] font-bold text-amber-700 uppercase tracking-wider">Menunggu Bayar</span>
                    <span class="text-2xl font-extrabold text-amber-800">{{ $ringkasan->menunggu_bayar }}</span>
                </div>
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-4">
                    <span class="block text-[11px] font-bold text-rose-700 uppercase tracking-wider">Dibatalkan</span>
                    <span class="text-2xl font-extrabold text-rose-800">{{ $ringkasan->dibatalkan }}</span>
                </div>
                <div class="rounded-xl bg-sky-50 border border-sky-200 p-4">
                    <span class="block text-[11px] font-bold text-sky-700 uppercase tracking-wider">Sisa Kuota</span>
                    <span class="text-2xl font-extrabold text-sky-800">{{ $ringkasan->sisa_kuota }}</span>
                </div>
            </div>
            <p class="text-[11px] text-stone-400 font-mono">
                CALL sp_ringkasan_trip({{ (int) $selectedId }});
            </p>
        @else
            <p class="text-xs text-stone-400">Pilih trip lalu jalankan procedure untuk melihat hasilnya.</p>
        @endif
    </div>

    {{-- 3. TRIGGER --}}
    <div class="bg-white rounded-xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-stone-100">
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-orange-100 text-orange-700 text-[10px] font-bold uppercase tracking-wider">Trigger</span>
                <h2 class="text-sm font-bold text-stone-900">trg_trip_registration_status_log</h2>
            </div>
            <p class="text-xs text-stone-500 mt-1">
                Setiap perubahan status pendaftaran otomatis dicatat ke tabel
                <span class="font-mono">registration_status_logs</span> tanpa kode PHP tambahan.
                Coba ubah status peserta di menu Pemesanan, lalu muat ulang halaman ini.
            </p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 text-stone-500 text-[11px] uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">ID Pendaftaran</th>
                        <th class="px-5 py-3">Status Lama</th>
                        <th class="px-5 py-3">Status Baru</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-5 py-3 text-xs text-stone-500">{{ \Illuminate\Support\Carbon::parse($log->created_at)->format('d M Y H:i:s') }}</td>
                            <td class="px-5 py-3 font-mono text-xs">#{{ $log->trip_registration_id }}</td>
                            <td class="px-5 py-3 text-xs text-stone-500">{{ $log->old_status ?? '-' }}</td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-full bg-stone-100 text-stone-700 text-[11px] font-bold">{{ $log->new_status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-xs text-stone-400">
                                Belum ada perubahan status yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
