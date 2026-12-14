<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\TourGuide;
use App\Models\TripImage;
use App\Models\TripPackage;
use App\Services\ActivityLogService;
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
    /** Jumlah maksimum foto galeri (di luar cover utama). */
    private const GALLERY_MAX = 6;

    public function __construct(
        protected TripService $tripService,
        protected ActivityLogService $activityLog,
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
        $guides = $this->guidesForForm();

        return view('admin.trips.create', compact('categories', 'guides'));
    }

    /**
     * Detail trip di admin belum punya halaman tersendiri; arahkan ke edit
     * agar URL /admin/trips/{id} tidak menghasilkan error 500.
     */
    public function show(TripPackage $trip): RedirectResponse
    {
        return redirect()->route('admin.trips.edit', $trip);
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
            'price' => ['required', 'numeric', 'min:1'],
            'quota' => ['required', 'integer', 'min:1'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'meeting_point' => ['nullable', 'string', 'max:255'],
            'meeting_time' => ['nullable'],
            'bring_list' => ['nullable', 'string'],
            'pic_name' => ['nullable', 'string', 'max:100'],
            'pic_phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_group_link' => ['nullable', 'url', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
            'gallery' => ['nullable', 'array', 'max:'.self::GALLERY_MAX],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $this->ensureReturnAfterDeparture($validated);

        $coverImagePath = null;
        if ($request->hasFile('cover_image')) {
            $coverImagePath = $request->file('cover_image')->store('trips', 'public');
        }

        // Tour leader dipilih dari daftar; PIC selalu mengikuti data guide.
        $guide = $this->resolveTourGuide($validated);
        $picName = $guide?->name;
        $picPhone = $guide?->phone;

        $trip = TripPackage::create([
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

        $this->storeGalleryImages($trip, $request->file('gallery', []));

        $this->activityLog->record('trip.created', "Trip \"{$trip->title}\" dibuat (kuota {$trip->quota} peserta, berangkat {$trip->departure_date?->format('d M Y')}).");

        return redirect()->route('admin.trips.index')->with('success', 'Paket trip baru berhasil dibuat.');
    }

    public function edit(TripPackage $trip): View
    {
        $categories = Category::all();
        $guides = $this->guidesForForm($trip);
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
            'price' => ['required', 'numeric', 'min:1'],
            'quota' => ['required', 'integer', 'min:'.max(1, $usedSlots)],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'meeting_point' => ['nullable', 'string', 'max:255'],
            'meeting_time' => ['nullable'],
            'bring_list' => ['nullable', 'string'],
            'pic_name' => ['nullable', 'string', 'max:100'],
            'pic_phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_group_link' => ['nullable', 'url', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
            'gallery' => ['nullable', 'array', 'max:'.self::GALLERY_MAX],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $this->ensureReturnAfterDeparture($validated);

        // Tanggal trip lama boleh dibiarkan, tetapi perubahan jadwal tidak
        // boleh mundur ke masa lalu atau terlalu jauh ke depan.
        $oldDeparture = $trip->departure_date?->copy()->setTimeFromTimeString($trip->departure_time ?? '00:00:00');
        $newDeparture = Carbon::parse($validated['departure_date'].' '.($validated['departure_time'] ?? '00:00'));

        if (! $oldDeparture || ! $newDeparture->equalTo($oldDeparture)) {
            if ($newDeparture->isPast()) {
                throw ValidationException::withMessages([
                    'departure_date' => 'Tanggal/waktu berangkat tidak boleh di masa lalu.',
                ]);
            }

            if ($newDeparture->gt(now()->addYears(2))) {
                throw ValidationException::withMessages([
                    'departure_date' => 'Tanggal berangkat maksimal 2 tahun ke depan.',
                ]);
            }
        }

        $this->ensureGalleryCapacity($trip, count($request->file('gallery', [])));

        $oldCoverImage = $trip->cover_image;

        if ($request->hasFile('cover_image')) {
            $trip->cover_image = $request->file('cover_image')->store('trips', 'public');
        }

        // Tour leader dipilih dari daftar; PIC selalu mengikuti data guide.
        $guide = $this->resolveTourGuide($validated, $trip);
        $picName = $guide?->name;
        $picPhone = $guide?->phone;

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

        if ($request->hasFile('cover_image')) {
            $this->deleteFileIfUnused($oldCoverImage);
        }

        $this->storeGalleryImages($trip, $request->file('gallery', []));

        $this->activityLog->record('trip.updated', "Trip \"{$trip->title}\" diperbarui (harga Rp{$trip->price}, kuota {$trip->quota}).");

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

    /**
     * Guide beserta trip aktifnya untuk keperluan deteksi bentrok jadwal di form.
     */
    private function guidesForForm(?TripPackage $excludeTrip = null)
    {
        return TourGuide::with(['tripPackages' => function ($query) use ($excludeTrip) {
            $query->whereIn('status', ['dibuka', 'berlangsung'])
                ->when($excludeTrip, fn ($q) => $q->where('id', '!=', $excludeTrip->id));
        }])->orderBy('name')->get();
    }

    private function normalizeTime(?string $time): ?string
    {
        if (! $time) {
            return null;
        }

        return strlen($time) === 5 ? $time.':00' : $time;
    }

    /**
     * Validasi tour leader terpilih: tidak boleh cuti/nonaktif dan tidak boleh
     * bentrok jadwal dengan trip aktif lain. PIC trip mengikuti data guide.
     */
    private function resolveTourGuide(array $data, ?TripPackage $currentTrip = null): ?TourGuide
    {
        if (empty($data['tour_guide_id'])) {
            return null;
        }

        $guide = TourGuide::find($data['tour_guide_id']);

        if (! $guide) {
            throw ValidationException::withMessages([
                'tour_guide_id' => 'Tour leader yang dipilih tidak ditemukan.',
            ]);
        }

        if ($guide->isOnLeave()) {
            throw ValidationException::withMessages([
                'tour_guide_id' => "Tour leader {$guide->name} sedang cuti/nonaktif dan tidak dapat ditugaskan.",
            ]);
        }

        $conflicts = $guide->conflictingTrips($data, $currentTrip?->id);

        if ($conflicts->isNotEmpty()) {
            $conflict = $conflicts->first();

            throw ValidationException::withMessages([
                'tour_guide_id' => "Tour leader {$guide->name} sudah ditugaskan pada trip \"{$conflict->title}\" ("
                    .$conflict->departure_date?->format('d M Y').' s/d '.$conflict->return_date?->format('d M Y')
                    .'). Pilih guide lain atau ubah jadwal trip.',
            ]);
        }

        return $guide;
    }

    public function updateStatus(Request $request, TripPackage $trip): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:dibuka,berlangsung,selesai,dibatalkan'],
        ]);

        if ($validated['status'] === 'dibatalkan') {
            $this->tripService->cancelTrip($trip);

            $this->activityLog->record(
                'trip.status_changed',
                "Trip \"{$trip->title}\" dibatalkan. Seluruh peserta terdaftar ditandai perlu refund."
            );

            return redirect()->back()->with('success', 'Trip berhasil dibatalkan. Seluruh peserta terdaftar telah ditandai perlu refund.');
        }

        $oldStatus = $trip->status;
        $trip->update(['status' => $validated['status']]);

        $this->activityLog->record(
            'trip.status_changed',
            "Status trip \"{$trip->title}\" diubah dari \"{$oldStatus}\" menjadi \"{$validated['status']}\"."
        );

        return redirect()->back()->with('success', 'Status trip berhasil diubah menjadi: '.ucfirst($validated['status']));
    }

    /**
     * Simpan beberapa foto galeri sekaligus ke disk publik.
     */
    private function storeGalleryImages(TripPackage $trip, array $files): void
    {
        $files = array_values(array_filter($files));

        if ($files === []) {
            return;
        }

        $sortOrder = (int) $trip->images()->max('sort_order');

        foreach ($files as $file) {
            $path = $file->store('trips/gallery', 'public');

            $trip->images()->create([
                'path' => $path,
                'sort_order' => ++$sortOrder,
            ]);
        }
    }

    private function ensureGalleryCapacity(TripPackage $trip, int $incoming): void
    {
        if ($incoming <= 0) {
            return;
        }

        if ($trip->images()->count() + $incoming > self::GALLERY_MAX) {
            throw ValidationException::withMessages([
                'gallery' => 'Maksimal '.self::GALLERY_MAX.' foto galeri per trip.',
            ]);
        }
    }

    /**
     * Hapus file fisik hanya jika tidak dipakai trip/foto lain.
     */
    private function deleteFileIfUnused(?string $path): void
    {
        if (! $path || str_starts_with($path, 'http')) {
            return;
        }

        $stillUsed = TripImage::where('path', $path)->exists()
            || TripPackage::where('cover_image', $path)->exists();

        if (! $stillUsed) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Tambah foto galeri dari halaman edit (tanpa menyimpan seluruh form).
     */
    public function storeImages(Request $request, TripPackage $trip): RedirectResponse
    {
        $validated = $request->validate([
            'gallery' => ['required', 'array', 'max:'.self::GALLERY_MAX],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $this->ensureGalleryCapacity($trip, count($validated['gallery']));
        $this->storeGalleryImages($trip, $request->file('gallery', []));

        $this->activityLog->record('trip.images_added', count($validated['gallery'])." foto galeri ditambahkan pada trip \"{$trip->title}\".");

        return back()->with('success', 'Foto galeri berhasil ditambahkan.');
    }

    /**
     * Hapus satu foto galeri.
     */
    public function destroyImage(TripPackage $trip, TripImage $image): RedirectResponse
    {
        abort_unless($image->trip_package_id === $trip->id, 404);

        $path = $image->path;
        $image->delete();
        $this->deleteFileIfUnused($path);

        $this->activityLog->record('trip.image_deleted', "Satu foto galeri dihapus dari trip \"{$trip->title}\".");

        return back()->with('success', 'Foto galeri berhasil dihapus.');
    }

    public function destroy(TripPackage $trip): RedirectResponse
    {
        // FR-TRIP-06: trip yang punya riwayat pendaftaran tidak boleh dihapus,
        // termasuk peserta yang sudah lunas/dibatalkan/refund.
        if ($trip->registrations()->exists()) {
            return redirect()->back()->with('error', 'Trip ini sudah memiliki riwayat pendaftaran sehingga tidak dapat dihapus. Gunakan status "Dibatalkan" atau nonaktifkan publikasinya agar riwayat peserta tetap tersimpan.');
        }

        $galleryPaths = $trip->images()->pluck('path')->all();
        $deletedTitle = $trip->title;

        $trip->delete();

        $this->activityLog->record('trip.deleted', "Trip \"{$deletedTitle}\" dihapus dari sistem.");

        if ($trip->cover_image) {
            $this->deleteFileIfUnused($trip->cover_image);
        }

        foreach ($galleryPaths as $path) {
            $this->deleteFileIfUnused($path);
        }

        return redirect()->route('admin.trips.index')->with('success', 'Paket trip berhasil dihapus.');
    }

    /**
     * Tampilkan form pembuatan batch baru (duplikat dari trip sebelumnya).
     */
    public function duplicate(TripPackage $trip): View
    {
        $categories = Category::all();
        $guides = $this->guidesForForm();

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
            'price' => ['required', 'numeric', 'min:1'],
            'quota' => ['required', 'integer', 'min:1'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'meeting_point' => ['nullable', 'string', 'max:255'],
            'meeting_time' => ['nullable'],
            'bring_list' => ['nullable', 'string'],
            'pic_name' => ['nullable', 'string', 'max:100'],
            'pic_phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_group_link' => ['nullable', 'url', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
            'gallery' => ['nullable', 'array', 'max:'.self::GALLERY_MAX],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $this->ensureReturnAfterDeparture($validated);

        $coverImagePath = $trip->cover_image;
        if ($request->hasFile('cover_image')) {
            $coverImagePath = $request->file('cover_image')->store('trips', 'public');
        }

        // Tour leader dipilih dari daftar; PIC selalu mengikuti data guide.
        $guide = $this->resolveTourGuide($validated);
        $picName = $guide?->name;
        $picPhone = $guide?->phone;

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

        // Salin galeri dari trip sumber (file fisik dipakai bersama; file baru
        // dihapus hanya jika tidak direferensikan trip/foto lain).
        foreach ($trip->images as $sourceImage) {
            $newTrip->images()->create([
                'path' => $sourceImage->path,
                'sort_order' => $sourceImage->sort_order,
            ]);
        }

        $this->ensureGalleryCapacity($newTrip, count($request->file('gallery', [])));
        $this->storeGalleryImages($newTrip, $request->file('gallery', []));

        $this->activityLog->record(
            'trip.duplicated',
            "Batch baru \"{$newTrip->title}\" dibuat dari duplikat \"{$trip->title}\"."
        );

        return redirect()->route('admin.trips.index')
            ->with('success', "Batch baru \"{$newTrip->title}\" berhasil dibuka dan siap menerima pendaftaran!");
    }
}
