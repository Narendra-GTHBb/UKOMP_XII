<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Transaction;
use App\Services\BookingService;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        protected BookingService $bookingService,
        protected MidtransService $midtransService
    ) {}

    public function equipments(Request $request)
    {
        $query = Equipment::where('is_active', true);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        $equipments = $query->with('category')->get();

        return view('user.catalog', compact('equipments'));
    }

    public function equipmentDetail(int $id)
    {
        $equipment = Equipment::with('category')->findOrFail($id);

        return view('user.equipment-detail', compact('equipment'));
    }

    public function createBooking(Request $request, int $equipmentId)
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'ktp_photo' => ['required', 'image', 'max:2048'],
        ]);

        $ktpPath = $request->file('ktp_photo')->store('ktp', 'local');

        try {
            $booking = $this->bookingService->createBooking([
                'user_id' => $request->user()->id,
                'equipment_id' => $equipmentId,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'ktp_photo' => $ktpPath,
            ]);

            return redirect()->route('user.booking.detail', $booking->id)
                ->with('success', 'Booking berhasil dibuat, menunggu verifikasi admin.');
        } catch (\RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function bookings()
    {
        $bookings = Booking::with(['equipment', 'transaction'])
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(10);

        return view('user.my-bookings', compact('bookings'));
    }

    public function bookingDetail(int $id)
    {
        $booking = Booking::with(['equipment', 'transaction', 'user', 'bookingReturn'])
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        return view('user.booking-detail', compact('booking'));
    }

    public function pay(int $id, Request $request)
    {
        $booking = Booking::with(['equipment', 'user'])
            ->where('user_id', $request->user()->id)
            ->where('status', 'terverifikasi')
            ->findOrFail($id);

        try {
            $snapToken = $this->midtransService->createSnapToken($booking);

            Transaction::firstOrCreate(
                ['booking_id' => $booking->id],
                [
                    'midtrans_order_id' => $booking->booking_code,
                    'gross_amount' => $booking->total_payment,
                    'status' => 'pending',
                ]
            );

            // Return snap token via session untuk trigger popup Snap.js
            return redirect()->route('user.booking.detail', $booking->id)
                ->with('snap_token', $snapToken);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Gagal memproses pembayaran: '.$e->getMessage()]);
        }
    }
}
