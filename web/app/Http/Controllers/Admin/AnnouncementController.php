<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TripAnnouncement;
use App\Models\TripPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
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

        return redirect()->route('admin.trips.announcements.index', $trip)->with('success', 'Pengumuman baru berhasil dipublikasikan untuk peserta trip ini.');
    }

    public function destroy(TripPackage $trip, TripAnnouncement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()->route('admin.trips.announcements.index', $trip)->with('success', 'Pengumuman berhasil dihapus.');
    }
}
