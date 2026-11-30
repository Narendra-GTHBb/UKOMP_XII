<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\TourGuide;
use App\Models\TripPackage;
use App\Services\TripService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TripController extends Controller
{
    public function __construct(
        protected TripService $tripService
    ) {}

    public function index(Request $request): View
    {
        $this->tripService->syncTripStatuses();

        $status = $request->query('status');
        $categoryId = $request->query('category_id');
        $search = $request->query('search');

        $query = TripPackage::with(['category', 'registrations', 'tourGuide'])->latest('id');

        if ($status) {
            $query->where('status', $status);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('destination', 'like', "%{$search}%");
            });
        }

        $trips = $query->paginate(12)->withQueryString();

        // Hitung slot dinamis
        $trips->getCollection()->transform(function ($trip) {
            $slots = $this->tripService->getSlotSummary($trip);
            $trip->available_slots = $slots['available'];
            $trip->paid_slots = $slots['paid'];
            $trip->held_slots = $slots['held'];

            return $trip;
        });

        $categories = Category::all();

        return view('admin.trips.index', compact('trips', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::all();
        $guides = TourGuide::all();

        return view('admin.trips.create', compact('categories', 'guides'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'tour_guide_id' => ['nullable', 'exists:tour_guides,id'],
            'title' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'itinerary' => ['required', 'string'],
            'departure_date' => ['required', 'date', 'after_or_equal:today'],
            'departure_time' => ['nullable', 'date_format:H:i'],
            'return_date' => ['required', 'date', 'after_or_equal:departure_date'],
            'return_time' => ['nullable', 'date_format:H:i'],
            'price' => ['required', 'numeric', 'min:0'],
            'quota' => ['required', 'integer', 'min:1'],
            'cover_image' => ['nullable', 'image', 'max:3072'],
            'meeting_point' => ['nullable', 'string', 'max:255'],
            'meeting_time' => ['nullable'],
            'bring_list' => ['nullable', 'string'],
            'pic_name' => ['nullable', 'string', 'max:100'],
            'pic_phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_group_link' => ['nullable', 'url', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $this->ensureReturnAfterDeparture($validated);

        $coverImagePath = null;
        if ($request->hasFile('cover_image')) {
            $coverImagePath = $request->file('cover_image')->store('trips', 'public');
        }

        // Jika tour_guide_id dipilih, otomatis sinkron pic_name & pic_phone jika kosong
        $picName = $validated['pic_name'] ?? null;
        $picPhone = $validated['pic_phone'] ?? null;
        if (! empty($validated['tour_guide_id'])) {
            $guide = TourGuide::find($validated['tour_guide_id']);
            if ($guide) {
                $picName = $picName ?: $guide->name;
                $picPhone = $picPhone ?: $guide->phone;
            }
        }

        TripPackage::create([
            'category_id' => $validated['category_id'],
            'tour_guide_id' => $validated['tour_guide_id'] ?? null,
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']).'-'.Str::random(5),
            'destination' => $validated['destination'],
            'description' => $validated['description'],
            'itinerary' => $validated['itinerary'],
            'departure_date' => $validated['departure_date'],
            'departure_time' => $this->normalizeTime($validated['departure_time'] ?? null),
            'return_date' => $validated['return_date'],
            'return_time' => $this->normalizeTime($validated['return_time'] ?? null),
            'price' => $validated['price'],
            'quota' => $validated['quota'],
            'cover_image' => $coverImagePath,
            'meeting_point' => $validated['meeting_point'] ?? null,
            'meeting_time' => $validated['meeting_time'] ?? null,
            'bring_list' => $validated['bring_list'] ?? null,
            'pic_name' => $picName,
            'pic_phone' => $picPhone,
            'whatsapp_group_link' => $validated['whatsapp_group_link'] ?? null,
            'status' => 'dibuka',
            'is_published' => $request->boolean('is_published'),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('admin.trips.index')->with('success', 'Paket trip baru berhasil dibuat.');
    }

    public function edit(TripPackage $trip): View
    {
        $categories = Category::all();
        $guides = TourGuide::all();
        $slots = $this->tripService->getSlotSummary($trip);
        $trip->available_slots = $slots['available'];
        $trip->paid_slots = $slots['paid'];
        $trip->held_slots = $slots['held'];

        return view('admin.trips.edit', compact('trip', 'categories', 'guides'));
    }

    public function update(Request $request, TripPackage $trip): RedirectResponse
    {
        // FR-TRIP-07: Kuota tidak boleh lebih kecil dari slot yang terpakai
        $usedSlots = $trip->registrations()->whereIn('status', ['terdaftar', 'menunggu_bayar'])->count();

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'tour_guide_id' => ['nullable', 'exists:tour_guides,id'],
            'title' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'itinerary' => ['required', 'string'],
            'departure_date' => ['required', 'date'],
            'departure_time' => ['nullable', 'date_format:H:i'],
            'return_date' => ['required', 'date', 'after_or_equal:departure_date'],
            'return_time' => ['nullable', 'date_format:H:i'],
            'price' => ['required', 'numeric', 'min:0'],
            'quota' => ['required', 'integer', 'min:'.max(1, $usedSlots)],
            'cover_image' => ['nullable', 'image', 'max:3072'],
            'meeting_point' => ['nullable', 'string', 'max:255'],
            'meeting_time' => ['nullable'],
            'bring_list' => ['nullable', 'string'],
            'pic_name' => ['nullable', 'string', 'max:100'],
            'pic_phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_group_link' => ['nullable', 'url', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $this->ensureReturnAfterDeparture($validated);

        if ($request->hasFile('cover_image')) {
            if ($trip->cover_image && ! str_starts_with($trip->cover_image, 'http')) {
                Storage::disk('public')->delete($trip->cover_image);
            }
            $trip->cover_image = $request->file('cover_image')->store('trips', 'public');
        }

        $picName = $validated['pic_name'] ?? null;
        $picPhone = $validated['pic_phone'] ?? null;
        if (! empty($validated['tour_guide_id'])) {
            $guide = TourGuide::find($validated['tour_guide_id']);
            if ($guide) {
                $picName = $picName ?: $guide->name;
                $picPhone = $picPhone ?: $guide->phone;
            }
        }

        $trip->update([
            'category_id' => $validated['category_id'],
            'tour_guide_id' => $validated['tour_guide_id'] ?? null,
            'title' => $validated['title'],
            'destination' => $validated['destination'],
            'description' => $validated['description'],
            'itinerary' => $validated['itinerary'],
            'departure_date' => $validated['departure_date'],
            'departure_time' => $this->normalizeTime($validated['departure_time'] ?? null),
            'return_date' => $validated['return_date'],
            'return_time' => $this->normalizeTime($validated['return_time'] ?? null),
            'price' => $validated['price'],
            'quota' => $validated['quota'],
            'meeting_point' => $validated['meeting_point'] ?? null,
            'meeting_time' => $validated['meeting_time'] ?? null,
            'bring_list' => $validated['bring_list'] ?? null,
            'pic_name' => $picName,
            'pic_phone' => $picPhone,
            'whatsapp_group_link' => $validated['whatsapp_group_link'] ?? null,
            'is_published' => $request->boolean('is_published'),
        ]);

        return redirect()->route('admin.trips.index')->with('success', 'Paket trip berhasil diperbarui.');
    }

    /**
     * Pastikan waktu pulang tidak mendahului waktu berangkat.
     * Fallback mengikuti aturan accessor: berangkat 00:00, pulang 23:59:59.
     */
    private function ensureReturnAfterDeparture(array $data): void
    {
        if (empty($data['departure_date']) || empty($data['return_date'])) {
            return;
        }

        $departure = Carbon::parse(
            $data['departure_date'].' '.($data['departure_time'] ?? '00:00:00')
        );
        $return = Carbon::parse(
            $data['return_date'].' '.($data['return_time'] ?? '23:59:59')
        );

        if ($return->lt($departure)) {
            throw ValidationException::withMessages([
                'return_time' => 'Waktu pulang tidak boleh sebelum waktu berangkat.',
            ]);
        }
    }

    private function normalizeTime(?string $time): ?string
    {
        if (! $time) {
            return null;
        }

        return strlen($time) === 5 ? $time.':00' : $time;
    }

    public function updateStatus(Request $request, TripPackage $trip): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:dibuka,berlangsung,selesai,dibatalkan'],
        ]);

        if ($validated['status'] === 'dibatalkan') {
            $this->tripService->cancelTrip($trip);

            return redirect()->back()->with('success', 'Trip berhasil dibatalkan. Seluruh peserta terdaftar telah ditandai perlu refund.');
        }

        $trip->update(['status' => $validated['status']]);

        return redirect()->back()->with('success', 'Status trip berhasil diubah menjadi: '.ucfirst($validated['status']));
    }

    public function destroy(TripPackage $trip): RedirectResponse
    {
        // FR-TRIP-06: Trip yang punya pendaftaran aktif tidak boleh dihapus
        if ($trip->registrations()->whereIn('status', ['terdaftar', 'menunggu_bayar'])->exists()) {
            return redirect()->back()->with('error', 'Trip tidak dapat dihapus karena sudah memiliki peserta terdaftar. Silakan batalkan trip sebagai gantinya.');
        }

        if ($trip->cover_image && ! str_starts_with($trip->cover_image, 'http')) {
            $otherUsingSameImage = TripPackage::where('id', '!=', $trip->id)
                ->where('cover_image', $trip->cover_image)
                ->exists();
            if (! $otherUsingSameImage) {
                Storage::disk('public')->delete($trip->cover_image);
            }
        }

        $trip->delete();

        return redirect()->route('admin.trips.index')->with('success', 'Paket trip berhasil dihapus.');
    }

    /**
     * Tampilkan form pembuatan batch baru (duplikat dari trip sebelumnya).
     */
    public function duplicate(TripPackage $trip): View
    {
        $categories = Category::all();
        $guides = TourGuide::all();

        // Buat saran nama batch baru
        $title = $trip->title;
        if (preg_match('/(Batch|Gelombang)\s+(\d+)/i', $title, $matches)) {
            $currentNum = (int) $matches[2];
            $suggestedTitle = preg_replace('/(Batch|Gelombang)\s+\d+/i', $matches[1].' '.($currentNum + 1), $title);
        } else {
            $suggestedTitle = $title.' - Batch 2';
        }

        // Hitung estimasi durasi dan tanggal baru
        $durationDays = 2;
        if ($trip->departure_date && $trip->return_date) {
            $durationDays = max(0, (int) $trip->departure_date->diffInDays($trip->return_date));
        }

        if ($trip->return_date && $trip->return_date->isFuture()) {
            $suggestedDepartureDate = $trip->return_date->copy()->addDays(7)->toDateString();
        } else {
            $suggestedDepartureDate = now()->addDays(7)->toDateString();
        }

        $suggestedReturnDate = Carbon::parse($suggestedDepartureDate)->addDays($durationDays)->toDateString();

        return view('admin.trips.duplicate', compact(
            'trip',
            'categories',
            'guides',
            'suggestedTitle',
            'suggestedDepartureDate',
            'suggestedReturnDate'
        ));
    }

    /**
     * Simpan paket trip batch baru.
     */
    public function storeDuplicate(Request $request, TripPackage $trip): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'tour_guide_id' => ['nullable', 'exists:tour_guides,id'],
            'title' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'itinerary' => ['required', 'string'],
            'departure_date' => ['required', 'date', 'after_or_equal:today'],
            'departure_time' => ['nullable', 'date_format:H:i'],
            'return_date' => ['required', 'date', 'after_or_equal:departure_date'],
            'return_time' => ['nullable', 'date_format:H:i'],
            'price' => ['required', 'numeric', 'min:0'],
            'quota' => ['required', 'integer', 'min:1'],
            'cover_image' => ['nullable', 'image', 'max:3072'],
            'meeting_point' => ['nullable', 'string', 'max:255'],
            'meeting_time' => ['nullable'],
            'bring_list' => ['nullable', 'string'],
            'pic_name' => ['nullable', 'string', 'max:100'],
            'pic_phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_group_link' => ['nullable', 'url', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $this->ensureReturnAfterDeparture($validated);

        $coverImagePath = $trip->cover_image;
        if ($request->hasFile('cover_image')) {
            $coverImagePath = $request->file('cover_image')->store('trips', 'public');
        }

        $picName = $validated['pic_name'] ?? null;
        $picPhone = $validated['pic_phone'] ?? null;
        if (! empty($validated['tour_guide_id'])) {
            $guide = TourGuide::find($validated['tour_guide_id']);
            if ($guide) {
                $picName = $picName ?: $guide->name;
                $picPhone = $picPhone ?: $guide->phone;
            }
        }

        $newTrip = TripPackage::create([
            'category_id' => $validated['category_id'],
            'tour_guide_id' => $validated['tour_guide_id'] ?? null,
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']).'-'.Str::random(5),
            'destination' => $validated['destination'],
            'description' => $validated['description'],
            'itinerary' => $validated['itinerary'],
            'departure_date' => $validated['departure_date'],
            'departure_time' => $this->normalizeTime($validated['departure_time'] ?? null),
            'return_date' => $validated['return_date'],
            'return_time' => $this->normalizeTime($validated['return_time'] ?? null),
            'price' => $validated['price'],
            'quota' => $validated['quota'],
            'cover_image' => $coverImagePath,
            'meeting_point' => $validated['meeting_point'] ?? null,
            'meeting_time' => $validated['meeting_time'] ?? null,
            'bring_list' => $validated['bring_list'] ?? null,
            'pic_name' => $picName,
            'pic_phone' => $picPhone,
            'whatsapp_group_link' => $validated['whatsapp_group_link'] ?? null,
            'status' => 'dibuka',
            'is_published' => $request->boolean('is_published'),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('admin.trips.index')
            ->with('success', "Batch baru \"{$newTrip->title}\" berhasil dibuka dan siap menerima pendaftaran!");
    }
}
