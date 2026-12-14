<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TourGuide;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TourGuideController extends Controller
{
    public function __construct(
        protected ActivityLogService $activityLog,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = TourGuide::with(['tripPackages' => function ($q) {
            $q->select('id', 'tour_guide_id', 'title', 'destination', 'departure_date', 'return_date', 'status');
        }])->withCount(['tripPackages'])->latest('id');

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('specialist_area', 'like', "%{$search}%")
                    ->orWhere('license_number', 'like', "%{$search}%");
            });
        }

        $guides = $query->paginate(10)->withQueryString();

        return view('admin.guides.index', compact('guides'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'specialist_area' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:tersedia,bertugas,cuti_nonaktif'],
            'license_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        $guide = TourGuide::create($validated);

        $this->activityLog->record('guide.created', "Tour guide \"{$guide->name}\" ({$guide->specialist_area}) ditambahkan.");

        return redirect()->route('admin.guides.index')->with('success', 'Tour guide baru berhasil ditambahkan.');
    }

    public function update(Request $request, TourGuide $guide): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'specialist_area' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:tersedia,bertugas,cuti_nonaktif'],
            'license_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        $guide->update($validated);

        $this->activityLog->record('guide.updated', "Data tour guide \"{$guide->name}\" diperbarui (status: {$guide->status}).");

        return redirect()->route('admin.guides.index')->with('success', "Data pemandu \"{$guide->name}\" berhasil diperbarui.");
    }

    public function destroy(TourGuide $guide): RedirectResponse
    {
        // Cek apakah sedang memandu trip aktif
        $activeTrips = $guide->tripPackages()->whereIn('status', ['dibuka', 'berlangsung'])->exists();
        if ($activeTrips) {
            return redirect()->back()->with('error', 'Pemandu tidak dapat dihapus karena masih ditugaskan pada paket trip aktif.');
        }

        $guideName = $guide->name;
        $guide->delete();

        $this->activityLog->record('guide.deleted', "Tour guide \"{$guideName}\" dihapus dari sistem.");

        return redirect()->route('admin.guides.index')->with('success', 'Pemandu berhasil dihapus dari sistem.');
    }
}
