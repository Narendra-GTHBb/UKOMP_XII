<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Rules\Nik;
use App\Services\ActivityLogService;
use App\Services\PaymentService;
use App\Services\RegistrationService;
use App\Services\TripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationController extends Controller
{
    public function __construct(
        protected TripService $tripService,
        protected RegistrationService $registrationService,
        protected ActivityLogService $activityLog,
        protected PaymentService $paymentService,
    ) {}

    /**
     * Form tambah peserta manual (peserta offline/DP).
     */
    public function create(Request $request): View
    {
        $trips = TripPackage::whereIn('status', ['dibuka', 'berlangsung'])
            ->orderBy('departure_date')
            ->get(['id', 'title', 'departure_date', 'quota', 'status', 'price']);

        $selectedTripId = (int) old('trip_package_id', $request->query('trip_id'));

        return view('admin.registrations.create', compact('trips', 'selectedTripId'));
    }

    /**
     * Simpan peserta manual tanpa alur pembayaran Midtrans.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'trip_package_id' => ['required', 'exists:trip_packages,id'],
            'participant_name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16', new Nik],
            'phone' => ['required', 'string', 'max:20'],
            'emergency_name' => ['required', 'string', 'max:255'],
            'emergency_phone' => ['required', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:1'],
            'status' => ['required', 'in:terdaftar,menunggu_bayar'],
        ]);

        $trip = TripPackage::findOrFail($validated['trip_package_id']);

        if (in_array($trip->status, ['dibatalkan', 'selesai'], true)) {
            return back()->withErrors(['trip_package_id' => 'Trip ini sudah dibatalkan/selesai sehingga tidak bisa ditambahi peserta.'])->withInput();
        }

        $registration = $this->registrationService->createManualRegistration($trip, $validated);

        $this->activityLog->record(
            'registration.created',
            "Peserta manual {$registration->participant_name} ditambahkan ke trip \"{$trip->title}\" dengan kode {$registration->registration_code}.",
            $registration
        );

        return redirect()->route('admin.trips.registrations', $trip)
            ->with('success', "Peserta manual berhasil ditambahkan dengan kode {$registration->registration_code}.");
    }

    /**
     * Form edit data peserta manual.
     */
    public function edit(TripRegistration $registration): View
    {
        $registration->load('tripPackage');

        return view('admin.registrations.edit', compact('registration'));
    }

    /**
     * Perbarui data peserta manual (data diri, nominal, status).
     */
    public function update(Request $request, TripRegistration $registration): RedirectResponse
    {
        // Data lama yang NIK-nya belum sesuai format tetap bisa diedit,
        // tetapi bila NIK diubah, format baru wajib valid.
        $nikRules = ['required', 'digits:16'];
        if ($request->input('nik') !== $registration->nik) {
            $nikRules[] = new Nik;
        }

        $validated = $request->validate([
            'participant_name' => ['required', 'string', 'max:255'],
            'nik' => $nikRules,
            'phone' => ['required', 'string', 'max:20'],
            'emergency_name' => ['required', 'string', 'max:255'],
            'emergency_phone' => ['required', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:1'],
            'status' => ['required', 'in:terdaftar,menunggu_bayar,dibatalkan'],
        ]);

        $wasActive = in_array($registration->status, ['terdaftar', 'menunggu_bayar'], true);
        $willBeActive = in_array($validated['status'], ['terdaftar', 'menunggu_bayar'], true);

        if ($willBeActive && ! $wasActive
            && $this->tripService->getAvailableSlots($registration->tripPackage) <= 0) {
            return back()->withErrors(['status' => 'Kuota trip sudah penuh. Perbesar kuota atau batalkan peserta lain terlebih dahulu.'])->withInput();
        }

        $data = [
            'participant_name' => $validated['participant_name'],
            'nik' => $validated['nik'],
            'phone' => $validated['phone'],
            'emergency_name' => $validated['emergency_name'],
            'emergency_phone' => $validated['emergency_phone'],
            'amount' => $validated['amount'],
            'status' => $validated['status'],
        ];

        if ($validated['status'] === 'terdaftar' && ! $registration->paid_at) {
            $data['paid_at'] = now();
        }

        if ($validated['status'] === 'menunggu_bayar' && ! $registration->expires_at) {
            $data['expires_at'] = now()->addMinutes(60);
        }

        $oldStatus = $registration->status;
        $registration->update($data);

        $this->activityLog->record(
            'registration.updated',
            "Data peserta {$registration->registration_code} diperbarui".($oldStatus !== $registration->status
                ? " (status: {$oldStatus} -> {$registration->status})."
                : '.'),
            $registration
        );

        return redirect()->route('admin.registrations.show', $registration)
            ->with('success', 'Data peserta berhasil diperbarui.');
    }

    /**
     * Daftar pendaftar global lintas trip (FR-ADMIN-01).
     */
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $tripId = $request->query('trip_package_id');
        $search = $request->query('search');
        $refundStatus = $request->query('refund_status');

        $query = TripRegistration::with(['tripPackage', 'user', 'latestTransaction'])->latest('id');

        if ($status) {
            $query->where('status', $status);
        }

        if (in_array($refundStatus, ['perlu_refund', 'sudah_refund'], true)) {
            $query->where('refund_status', $refundStatus);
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
                foreach ($p->passengerList() as $passenger) {
                    // Escape formula injection untuk sel yang berawalan =, +, -, @
                    $safeName = preg_replace('/^[=+\-@]/', "'$0", $passenger['name']);
                    $safeEmergency = $passenger['is_lead']
                        ? preg_replace('/^[=+\-@]/', "'$0", $p->emergency_name)
                        : '-';

                    fputcsv($file, [
                        $no++,
                        $p->registration_code,
                        $safeName.($passenger['is_lead'] ? ' (utama)' : ''),
                        "'".$passenger['nik'], // Format teks agar tidak jadi saintifik di Excel
                        "'".$passenger['phone'],
                        $safeEmergency,
                        $passenger['is_lead'] ? "'".$p->emergency_phone : '-',
                        ucfirst($p->status),
                    ]);
                }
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

        $this->activityLog->record(
            'registration.refunded',
            "Refund pendaftaran {$registration->registration_code} (Rp{$registration->amount}) dicatat sebagai sudah refund.",
            $registration
        );

        return redirect()->back()->with('success', 'Status refund berhasil dicatat sebagai sudah refund.');
    }

    /**
     * Sinkronkan status pembayaran beberapa pendaftaran sekaligus ke Midtrans.
     *
     * Dipakai saat webhook tidak bisa menjangkau server (mis. pengembangan di
     * localhost) sehingga admin tetap bisa merekonsiliasi pembayaran manual.
     */
    public function bulkSyncPayments(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:trip_registrations,id'],
        ], [
            'ids.required' => 'Pilih minimal satu pendaftaran terlebih dahulu.',
            'ids.min' => 'Pilih minimal satu pendaftaran terlebih dahulu.',
        ]);

        $registrations = TripRegistration::whereIn('id', $validated['ids'])
            ->where('status', 'menunggu_bayar')
            ->get();

        if ($registrations->isEmpty()) {
            return redirect()->back()->with(
                'error',
                'Tidak ada pendaftaran berstatus menunggu pembayaran pada pilihan Anda.'
            );
        }

        $paid = 0;
        $stillWaiting = 0;

        foreach ($registrations as $registration) {
            try {
                $this->paymentService->syncStatus($registration);
            } catch (\Throwable $e) {
                report($e);
            }

            if ($registration->refresh()->status === 'terdaftar') {
                $paid++;
            } else {
                $stillWaiting++;
            }
        }

        if ($paid > 0) {
            $this->activityLog->record(
                'registration.paid',
                "{$paid} pembayaran dikonfirmasi lunas lewat sinkronisasi manual Midtrans".
                ($stillWaiting > 0 ? ", {$stillWaiting} masih menunggu." : '.')
            );
        }

        $message = "{$paid} pembayaran terkonfirmasi lunas".
            ($stillWaiting > 0 ? ", {$stillWaiting} masih menunggu atau gagal dicek." : '.');

        return redirect()->back()->with($paid > 0 ? 'success' : 'error', $message);
    }

    /**
     * Tandai beberapa pendaftaran sekaligus sebagai sudah refund.
     *
     * Hanya pendaftaran berstatus "perlu_refund" yang diproses agar data
     * yang belum perlu refund (atau sudah refund) tidak ikut berubah.
     */
    public function bulkMarkRefunded(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:trip_registrations,id'],
        ], [
            'ids.required' => 'Pilih minimal satu pendaftaran terlebih dahulu.',
            'ids.min' => 'Pilih minimal satu pendaftaran terlebih dahulu.',
        ]);

        $registrations = TripRegistration::whereIn('id', $validated['ids'])
            ->where('refund_status', 'perlu_refund')
            ->get(['id', 'registration_code', 'amount']);

        if ($registrations->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada pendaftaran berstatus "perlu refund" pada pilihan Anda.');
        }

        TripRegistration::whereIn('id', $registrations->pluck('id'))->update([
            'refund_status' => 'sudah_refund',
            'refunded_at' => now(),
        ]);

        $total = (int) $registrations->sum('amount');
        $codes = $registrations->pluck('registration_code');
        $sample = $codes->take(5)->implode(', ').($codes->count() > 5 ? ', ...' : '');

        $this->activityLog->record(
            'registration.refunded',
            $registrations->count().' pendaftaran ditandai sudah refund (total Rp'.number_format($total, 0, ',', '.').'): '.$sample
        );

        return redirect()->back()->with(
            'success',
            $registrations->count().' pendaftaran berhasil ditandai sudah refund (total Rp'.number_format($total, 0, ',', '.').').'
        );
    }
}
