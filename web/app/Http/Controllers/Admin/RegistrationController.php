<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationController extends Controller
{
    /**
     * Daftar pendaftar global lintas trip (FR-ADMIN-01).
     */
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $tripId = $request->query('trip_package_id');
        $search = $request->query('search');

        $query = TripRegistration::with(['tripPackage', 'user', 'latestTransaction'])->latest('id');

        if ($status) {
            $query->where('status', $status);
        }

        if ($tripId) {
            $query->where('trip_package_id', $tripId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('registration_code', 'like', "%{$search}%")
                    ->orWhere('participant_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $registrations = $query->paginate(15)->withQueryString();
        $trips = TripPackage::select('id', 'title')->orderBy('title')->get();

        return view('admin.registrations.index', compact('registrations', 'trips'));
    }

    /**
     * Daftar pendaftar per trip tertentu.
     */
    public function tripRegistrations(TripPackage $trip, Request $request): View
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = $trip->registrations()->with(['user', 'latestTransaction'])->latest('id');

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('registration_code', 'like', "%{$search}%")
                    ->orWhere('participant_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $registrations = $query->paginate(20)->withQueryString();

        return view('admin.registrations.by_trip', compact('trip', 'registrations'));
    }

    /**
     * Detail pendaftaran (termasuk NIK dan riwayat pembayaran).
     */
    public function show(TripRegistration $registration): View
    {
        $registration->load(['tripPackage.category', 'user', 'transactions']);

        return view('admin.registrations.show', compact('registration'));
    }

    /**
     * Halaman cetak daftar peserta (manifest lapangan, print CSS tanpa layout sidebar).
     */
    public function printManifest(TripPackage $trip): View
    {
        // Hanya cetak peserta yang berstatus 'terdaftar'
        $participants = $trip->registrations()
            ->where('status', 'terdaftar')
            ->orderBy('participant_name', 'asc')
            ->get();

        return view('admin.registrations.print', compact('trip', 'participants'));
    }

    /**
     * Export daftar peserta ke format CSV (FR-ADMIN-04, aman formula injection & NIK teks).
     */
    public function exportCsv(TripPackage $trip): StreamedResponse
    {
        $participants = $trip->registrations()
            ->where('status', 'terdaftar')
            ->orderBy('participant_name', 'asc')
            ->get();

        $fileName = 'Manifest_'.str_replace(' ', '_', $trip->title).'_'.date('Ymd').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($trip, $participants) {
            $file = fopen('php://output', 'w');

            // Info Header Metadata Trip
            $guideInfo = ($trip->tourGuide?->name ?? $trip->pic_name ?? '-').($trip->tourGuide?->license_number ? ' (HPI: '.$trip->tourGuide->license_number.')' : '');
            fputcsv($file, ['# MANIFEST RESMI PERJALANAN OPENTRIP']);
            fputcsv($file, ['Paket Trip', $trip->title]);
            fputcsv($file, ['Destinasi', $trip->destination]);
            fputcsv($file, ['Jadwal', $trip->departure_date->format('d/m/Y').' - '.$trip->return_date->format('d/m/Y')]);
            fputcsv($file, ['Tour Guide Lapangan', $guideInfo]);
            fputcsv($file, ['Total Peserta Lunas', $participants->count().' Orang']);
            fputcsv($file, []); // baris kosong pemisah

            // Header Tabel CSV
            fputcsv($file, ['No', 'Kode Pendaftaran', 'Nama Peserta', 'NIK', 'No. HP', 'Kontak Darurat', 'HP Darurat', 'Status Pembayaran']);

            $no = 1;
            foreach ($participants as $p) {
                // Escape formula injection untuk sel yang berawalan =, +, -, @
                $safeName = preg_replace('/^[=+\-@]/', "'$0", $p->participant_name);
                $safeEmergency = preg_replace('/^[=+\-@]/', "'$0", $p->emergency_name);

                fputcsv($file, [
                    $no++,
                    $p->registration_code,
                    $safeName,
                    "'".$p->nik, // Format teks agar tidak jadi saintifik di Excel
                    "'".$p->phone,
                    $safeEmergency,
                    "'".$p->emergency_phone,
                    ucfirst($p->status),
                ]);
            }
            fclose($file);
        }, 200, $headers);
    }

    /**
     * Catat refund manual oleh admin (FR-PAY-06).
     */
    public function markRefunded(TripRegistration $registration): RedirectResponse
    {
        $registration->update([
            'refund_status' => 'sudah_refund',
            'refunded_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Status refund berhasil dicatat sebagai sudah refund.');
    }
}
