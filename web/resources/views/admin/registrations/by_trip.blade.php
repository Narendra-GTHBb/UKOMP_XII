@extends('layouts.admin')

@section('title', 'Peserta ' . $trip->title)
@section('page_title', 'Peserta: ' . $trip->title)

@section('content')
<div class="space-y-6">
    {{-- Header Banner Informasi Trip --}}
    <div class="bg-white p-6 rounded-xl border border-stone-200 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2 py-0.5 text-xs font-semibold rounded bg-stone-100 text-stone-700">{{ $trip->category->name }}</span>
                <span class="text-xs text-stone-400">&bull;</span>
                <span class="text-xs text-stone-500">{{ $trip->departure_date->format('d M Y') }} - {{ $trip->return_date->format('d M Y') }}</span>
            </div>
            <h2 class="text-lg font-bold text-stone-900">{{ $trip->title }}</h2>
            <p class="text-xs text-stone-500 mt-1">
                Destinasi: <span class="font-medium text-stone-700">{{ $trip->destination }}</span> | Kuota: <span class="font-semibold text-stone-800">{{ $trip->quota }} peserta</span>
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.registrations.create', ['trip_id' => $trip->id]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Peserta</span>
            </a>

            <a href="{{ route('admin.trips.registrations.export', $trip) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-stone-300 text-stone-700 text-xs font-semibold hover:bg-stone-50 transition">
                <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export CSV</span>
            </a>

            <a href="{{ route('admin.trips.registrations.print', $trip) }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 bg-stone-800 hover:bg-stone-900 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Manifest</span>
            </a>
        </div>
    </div>

    {{-- Tabel Peserta Trip Ini --}}
    <div class="bg-white rounded-xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-stone-50 text-stone-500 text-xs uppercase tracking-wider border-b border-stone-100">
                        <th class="py-3.5 px-4">Kode</th>
                        <th class="py-3.5 px-4">Nama Peserta</th>
                        <th class="py-3.5 px-4">NIK (Manifest)</th>
                        <th class="py-3.5 px-4">No. HP</th>
                        <th class="py-3.5 px-4">Kontak Darurat</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($registrations as $reg)
                        <tr class="hover:bg-stone-50/60 transition">
                            <td class="py-3.5 px-4 font-mono text-xs font-semibold text-primary-700">
                                {{ $reg->registration_code }}
                            </td>
                            <td class="py-3.5 px-4"><span class="font-semibold text-stone-900">{{ $reg->participant_name }}</span><span class="ml-1.5 inline-flex px-1.5 py-0.5 rounded bg-sky-50 text-[10px] font-bold text-sky-700">{{ $reg->pax_count }} pax</span>@if($reg->pax_count > 1)<span class="block text-[11px] text-stone-500">{{ collect($reg->passengerList())->skip(1)->pluck("name")->join(", ") }}</span>@endif</td>
                            <td class="py-3.5 px-4 font-mono text-xs text-stone-700 tracking-wider">
                                {{ $reg->nik }}
                            </td>
                            <td class="py-3.5 px-4 text-xs font-mono text-stone-600">{{ $reg->phone }}</td>
                            <td class="py-3.5 px-4 text-xs">
                                <span class="font-medium text-stone-800">{{ $reg->emergency_name }}</span>
                                <span class="block text-stone-400 font-mono">{{ $reg->emergency_phone }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($reg->status === 'terdaftar')
                                    <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Terdaftar</span>
                                @elseif($reg->status === 'menunggu_bayar')
                                    <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200">Menunggu Bayar</span>
                                @elseif($reg->status === 'dibatalkan')
                                    <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-700 border border-rose-200">Dibatalkan</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-stone-100 text-stone-600">Kadaluarsa</span>
                                @endif

                                @if($reg->refund_status === 'perlu_refund')
                                    <span class="inline-flex ml-1 px-1.5 py-0.5 text-[10px] font-bold rounded bg-amber-100 text-amber-800">Perlu Refund</span>
                                @elseif($reg->refund_status === 'sudah_refund')
                                    <span class="inline-flex ml-1 px-1.5 py-0.5 text-[10px] font-bold rounded bg-emerald-100 text-emerald-800">Sudah Refund</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('admin.registrations.edit', $reg) }}" class="text-xs font-semibold text-stone-600 hover:text-stone-900 mr-3">
                                    Edit
                                </a>
                                <a href="{{ route('admin.registrations.show', $reg) }}" class="text-xs font-semibold text-primary-600 hover:text-primary-800">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-stone-400 text-xs">
                                Belum ada peserta yang mendaftar pada paket trip ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
