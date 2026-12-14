<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Services\TripService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected TripService $tripService
    ) {}

    public function index(): View
    {
        $currentMonth = now()->month;
        $currentYear = now()->year;

        // Pendapatan kotor bulan ini
        $monthlyGrossRevenue = TripRegistration::where('status', 'terdaftar')
            ->whereMonth('paid_at', $currentMonth)
            ->whereYear('paid_at', $currentYear)
            ->sum('amount');

        // Total refund bulan ini (hanya yang benar-benar sudah ditransfer).
        $monthlyRefunds = TripRegistration::where('refund_status', 'sudah_refund')
            ->whereMonth('refunded_at', $currentMonth)
            ->whereYear('refunded_at', $currentYear)
            ->sum('amount');

        $netMonthlyRevenue = max(0, $monthlyGrossRevenue - $monthlyRefunds);

        // Pendapatan keseluruhan (All-Time Lunas)
        $allTimeGrossRevenue = TripRegistration::where('status', 'terdaftar')->sum('amount');
        $allTimeRefunds = TripRegistration::where('refund_status', 'sudah_refund')->sum('amount');
        $netTotalRevenue = max(0, $allTimeGrossRevenue - $allTimeRefunds);

        // Total metrik operasional realtime
        $totalTripsCount = TripPackage::count();
        $upcomingTripsCount = TripPackage::open()->count();
        $totalReservations = TripRegistration::count();
        $pendingOrders = TripRegistration::where('status', 'menunggu_bayar')->count();
        $confirmedOrders = TripRegistration::where('status', 'terdaftar')->sum('pax_count');
        $cancelledOrders = TripRegistration::whereIn('status', ['dibatalkan', 'kadaluarsa'])->count();
        $totalRegisteredParticipants = (int) $confirmedOrders;

        // Destinasi Terpopuler (Top Trip Real-time)
        $topTrip = TripPackage::published()->open()->withCount(['registrations' => function ($q) {
            $q->whereIn('status', ['terdaftar', 'menunggu_bayar']);
        }])->orderBy('registrations_count', 'desc')->first();

        if ($topTrip) {
            $slots = $this->tripService->getSlotSummary($topTrip);
            $topTrip->available_slots = $slots['available'];
            $topTrip->booked_slots = $slots['paid'];
            $topTrip->held_slots = $slots['held'];
            $topTrip->occupancy_percent = min(100, round(($topTrip->booked_slots / max(1, $topTrip->quota)) * 100));
        }

        // Ambil trip-trip yang hampir penuh (sisa slot <= 20% kuota)
        $allOpenTrips = TripPackage::open()->with('category')->get();
        $almostFullTrips = $allOpenTrips->filter(function ($trip) {
            $slots = $this->tripService->getAvailableSlots($trip);
            $trip->available_slots = $slots;

            return $slots > 0 && ($slots / max(1, $trip->quota)) <= 0.2;
        });

        // 6 Pendaftaran terbaru realtime
        $recentRegistrations = TripRegistration::with(['tripPackage', 'user'])
            ->latest('id')
            ->take(6)
            ->get();

        return view('admin.dashboard', compact(
            'netMonthlyRevenue',
            'netTotalRevenue',
            'totalTripsCount',
            'upcomingTripsCount',
            'totalReservations',
            'pendingOrders',
            'confirmedOrders',
            'cancelledOrders',
            'totalRegisteredParticipants',
            'topTrip',
            'almostFullTrips',
            'recentRegistrations'
        ));
    }
}
