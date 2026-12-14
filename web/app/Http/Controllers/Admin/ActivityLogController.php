<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman jejak aktivitas (audit trail) panel admin.
 *
 * Menampilkan aksi admin dan perubahan status pembayaran terbaru,
 * dengan filter aksi, rentang tanggal, dan pencarian teks.
 */
class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = $request->query('action');
        $search = trim((string) $request->query('search'));
        $from = $request->query('from');
        $to = $request->query('to');

        $query = ActivityLog::with(['user:id,name,email,role', 'registration:id,registration_code,participant_name'])
            ->latest('created_at')
            ->latest('id');

        if ($action) {
            $query->where('action', $action);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('registration', function ($r) use ($search) {
                        $r->where('registration_code', 'like', "%{$search}%");
                    });
            });
        }

        if ($from) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to) {
            $query->whereDate('created_at', '<=', $to);
        }

        $logs = $query->paginate(25)->withQueryString();

        // Statistik ringkas untuk kartu atas.
        $totalToday = ActivityLog::whereDate('created_at', today())->count();
        $totalAll = ActivityLog::count();

        return view('admin.activity.index', compact(
            'logs',
            'action',
            'search',
            'from',
            'to',
            'totalToday',
            'totalAll'
        ));
    }
}
