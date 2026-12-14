<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\TripPackageResource;
use App\Models\Category;
use App\Models\TripPackage;
use App\Services\TripService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TripController extends Controller
{
    public function __construct(
        protected TripService $tripService
    ) {}

    /**
     * Ambil katalog trip terbuka dengan filter kategori & search.
     */
    public function index(Request $request): JsonResponse
    {
        $categoryId = $request->query('category_id') ? (int) $request->query('category_id') : null;
        $search = $request->query('search');

        $trips = $this->tripService->getCatalogTrips($categoryId, $search);

        return response()->json([
            'success' => true,
            'message' => 'Daftar trip berhasil diambil.',
            'data' => TripPackageResource::collection($trips),
        ]);
    }

    /**
     * Ambil detail suatu trip beserta info koordinasi dasar.
     */
    public function show(TripPackage $trip): JsonResponse
    {
        $trip->load(['category', 'images']);
        $trip->available_slots = $this->tripService->getAvailableSlots($trip);

        return response()->json([
            'success' => true,
            'message' => 'Detail trip berhasil diambil.',
            'data' => new TripPackageResource($trip),
        ]);
    }

    /**
     * Ambil daftar kategori trip untuk kebutuhan filter Android.
     */
    public function categories(): JsonResponse
    {
        $categories = Category::all();

        return response()->json([
            'success' => true,
            'message' => 'Daftar kategori berhasil diambil.',
            'data' => CategoryResource::collection($categories),
        ]);
    }
}
