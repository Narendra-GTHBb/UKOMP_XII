<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function __construct(
        protected BookingService $bookingService
    ) {}

    public function dashboard()
    {
        $stats = [
            'total_bookings' => Booking::count(),
            'total_revenue' => Transaction::where('status', 'settlement')->sum('gross_amount'),
            'active_equipments' => Equipment::where('is_active', true)->count(),
            'total_users' => User::where('role', 'user')->count(),
        ];
        $recentBookings = Booking::with(['equipment', 'transaction', 'user'])->latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentBookings'));
    }

    public function equipments()
    {
        $equipments = Equipment::with('category')->withCount('bookings')->latest()->get();

        return view('admin.equipments', compact('equipments'));
    }

    public function createEquipment()
    {
        $categories = Category::all();

        return view('admin.equipment-form', compact('categories'));
    }

    public function storeEquipment(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price_per_day' => ['required', 'numeric', 'min:0'],
            'equipment_value' => ['required', 'numeric', 'min:0'],
            'deposit_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'stock' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['boolean'],
        ]);

        $depositAmount = $validated['equipment_value'] * $validated['deposit_percentage'] / 100;

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('equipments', 'public');
        }

        Equipment::create($validated + [
            'deposit_amount' => $depositAmount,
            'is_active' => $request->boolean('is_active', true),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.equipments')->with('success', 'Alat berhasil ditambahkan');
    }

    public function editEquipment(int $id)
    {
        $equipment = Equipment::findOrFail($id);
        $categories = Category::all();

        return view('admin.equipment-form', compact('equipment', 'categories'));
    }

    public function updateEquipment(Request $request, int $id)
    {
        $equipment = Equipment::findOrFail($id);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price_per_day' => ['required', 'numeric', 'min:0'],
            'equipment_value' => ['required', 'numeric', 'min:0'],
            'deposit_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'stock' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['boolean'],
        ]);

        $depositAmount = $validated['equipment_value'] * $validated['deposit_percentage'] / 100;

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('equipments', 'public');
        }

        $equipment->update($validated + [
            'deposit_amount' => $depositAmount,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.equipments')->with('success', 'Alat berhasil diperbarui');
    }

    public function destroyEquipment(int $id)
    {
        $equipment = Equipment::findOrFail($id);
        $equipment->bookings()->whereIn('status', ['menunggu_verifikasi', 'terverifikasi', 'dibayar'])->update(['status' => 'dibatalkan']);
        $equipment->delete();

        return redirect()->route('admin.equipments')->with('success', 'Alat berhasil dihapus');
    }

    public function users()
    {
        $users = User::where('role', 'user')->latest()->get();

        return view('admin.users', compact('users'));
    }

    public function bookings()
    {
        $bookings = Booking::with(['equipment', 'transaction', 'user'])->latest()->paginate(20);

        return view('admin.bookings', compact('bookings'));
    }

    public function bookingDetail(int $id)
    {
        $booking = Booking::with(['equipment', 'transaction', 'user', 'bookingReturn'])->findOrFail($id);

        return view('admin.booking-detail', compact('booking'));
    }

    public function approveBooking(int $id)
    {
        $booking = Booking::where('status', 'menunggu_verifikasi')->findOrFail($id);
        $booking->update(['status' => 'terverifikasi']);

        return back()->with('success', 'Booking disetujui');
    }

    public function rejectBooking(Request $request, int $id)
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:255'],
        ]);

        $booking = Booking::where('status', 'menunggu_verifikasi')->findOrFail($id);
        $booking->update([
            'status' => 'ditolak',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return back()->with('success', 'Booking ditolak');
    }

    public function handOverBooking(int $id)
    {
        $booking = Booking::where('status', 'dibayar')->findOrFail($id);
        $booking->update([
            'status' => 'sedang_disewa',
            'handed_over_at' => now(),
        ]);

        return back()->with('success', 'Alat berhasil diserahkan');
    }

    public function returnBooking(Request $request, int $id)
    {
        $validated = $request->validate([
            'returned_at' => ['required', 'date'],
            'condition' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
            'damage_cost' => ['nullable', 'numeric', 'min:0'],
            'refund_method' => ['required', 'in:tunai,transfer_manual'],
        ]);

        $booking = Booking::where('status', 'sedang_disewa')->findOrFail($id);

        $this->bookingService->processReturn($booking, $validated, $request->user()->id);

        return back()->with('success', 'Pengembalian alat berhasil dicatat');
    }

    /**
     * Stream foto KTP dari disk privat. Hanya admin terautentikasi yang boleh akses
     * (sesuai PRD bagian 14 - Security Requirements).
     */
    public function ktpPhoto(int $id): StreamedResponse
    {
        $booking = Booking::findOrFail($id);

        abort_unless($booking->ktp_photo, 404, 'Foto KTP tidak tersedia.');

        // Foto lama mungkin tersimpan di disk public (kompatibilitas), cek keduanya.
        $disk = Storage::disk('local')->exists($booking->ktp_photo) ? 'local' : 'public';

        abort_unless(Storage::disk($disk)->exists($booking->ktp_photo), 404, 'File KTP tidak ditemukan.');

        return Storage::disk($disk)->response($booking->ktp_photo);
    }
}
