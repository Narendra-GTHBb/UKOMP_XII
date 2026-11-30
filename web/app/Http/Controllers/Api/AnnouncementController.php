<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TripAnnouncementResource;
use App\Models\TripAnnouncement;
use App\Models\TripPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    /**
     * Ambil pengumuman trip khusus untuk peserta yang sudah berstatus 'terdaftar'.
     */
    public function index(Request $request, TripPackage $trip): JsonResponse
    {
        $user = $request->user();

        // Verifikasi apakah user berstatus 'terdaftar' pada trip ini (atau admin)
        $isRegistered = $trip->registrations()
            ->where('user_id', $user->id)
            ->where('status', 'terdaftar')
            ->exists();

        if (! $isRegistered && ! $user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Pengumuman hanya dapat dilihat oleh peserta yang sudah terdaftar.',
            ], 403);
        }

        $announcements = TripAnnouncement::where('trip_package_id', $trip->id)
            ->latest('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar pengumuman berhasil diambil.',
            'data' => TripAnnouncementResource::collection($announcements),
        ]);
    }
}
