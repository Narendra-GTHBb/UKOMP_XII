<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TripPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SqlDemoController extends Controller
{
    /**
     * Halaman demonstrasi objek SQL untuk penilaian keterampilan:
     * function, stored procedure, dan trigger.
     */
    public function index(Request $request): View
    {
        $isMySql = DB::getDriverName() === 'mysql';

        $trips = TripPackage::orderBy('title')->get(['id', 'title', 'quota']);
        $selectedId = (int) $request->query('trip_id', $trips->first()->id ?? 0);

        $ringkasan = null;
        $logs = collect();
        $kuota = collect();

        if ($isMySql) {
            if ($selectedId > 0) {
                $ringkasan = DB::select('CALL sp_ringkasan_trip(?)', [$selectedId])[0] ?? null;

                $logs = DB::table('registration_status_logs')
                    ->latest('id')
                    ->limit(10)
                    ->get();
            }

            $kuota = collect(DB::select('
                SELECT id, title, quota, fn_sisa_kuota(id) AS sisa_kuota
                FROM trip_packages
                ORDER BY title
            '));
        }

        return view('admin.sql-demo.index', compact(
            'isMySql',
            'trips',
            'selectedId',
            'ringkasan',
            'logs',
            'kuota'
        ));
    }
}
