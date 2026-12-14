<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TripAnnouncement;
use App\Models\TripPackage;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(
        protected ActivityLogService $activityLog,
    ) {}

    public function index(TripPackage $trip): View
    {
        $announcements = $trip->announcements()->latest('id')->get();

        return view('admin.announcements.index', compact('trip', 'announcements'));
    }

    public function store(Request $request, TripPackage $trip): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        $trip->announcements()->create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'created_by' => auth()->id(),
        ]);

        $this->activityLog->record(
            'announcement.created',
            "Pengumuman \"{$validated['title']}\" dipublikasikan untuk trip \"{$trip->title}\"."
        );

        return redirect()->route('admin.trips.announcements.index', $trip)->with('success', 'Pengumuman baru berhasil dipublikasikan untuk peserta trip ini.');
    }

    public function update(Request $request, TripPackage $trip, TripAnnouncement $announcement): RedirectResponse
    {
        abort_unless($announcement->trip_package_id === $trip->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        $announcement->update([
            'title' => $validated['title'],
            'body' => $validated['body'],
        ]);

        $this->activityLog->record(
            'announcement.updated',
            "Pengumuman \"{$announcement->title}\" pada trip \"{$trip->title}\" diperbarui."
        );

        return redirect()->route('admin.trips.announcements.index', $trip)->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(TripPackage $trip, TripAnnouncement $announcement): RedirectResponse
    {
        // Pastikan pengumuman memang milik trip pada URL (cegah hapus lintas trip).
        abort_unless($announcement->trip_package_id === $trip->id, 404);

        $announcementTitle = $announcement->title;
        $announcement->delete();

        $this->activityLog->record(
            'announcement.deleted',
            "Pengumuman \"{$announcementTitle}\" pada trip \"{$trip->title}\" dihapus."
        );

        return redirect()->route('admin.trips.announcements.index', $trip)->with('success', 'Pengumuman berhasil dihapus.');
    }
}
