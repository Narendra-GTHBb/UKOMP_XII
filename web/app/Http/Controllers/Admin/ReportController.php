<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TripPackage;
use App\Models\TripRegistration;
use App\Services\TripService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan pendapatan admin.
 *
 * Angka dihitung dari pendaftaran berstatus "terdaftar" pada rentang tanggal
 * pembayaran (paid_at), dikurangi refund yang benar-benar sudah dikembalikan
 * (refund_status = sudah_refund pada refunded_at).
 */
class ReportController extends Controller
{
    public function __construct(
        protected TripService $tripService,
    ) {}

    public function index(Request $request): View
    {
        $filter = $this->resolveFilter($request);

        $perTrip = $this->perTripRows($filter);
        $summary = $this->summary($filter, $perTrip);
        $monthly = $this->monthlyTrend($filter['trip_id']);

        return view('admin.reports.index', [
            'from' => $filter['from']->toDateString(),
            'to' => $filter['to']->toDateString(),
            'preset' => $filter['preset'],
            'tripId' => $filter['trip_id'],
            'trips' => TripPackage::orderBy('title')->get(['id', 'title']),
            'perTrip' => $perTrip,
            'summary' => $summary,
            'monthly' => $monthly,
        ]);
    }

    /**
     * Unduh laporan pendapatan per trip sebagai CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filter = $this->resolveFilter($request);
        $perTrip = $this->perTripRows($filter);
        $summary = $this->summary($filter, $perTrip);

        $fileName = 'Laporan_Pendapatan_'.$filter['from']->format('Ymd').'_'.$filter['to']->format('Ymd').'.csv';

        return response()->stream(function () use ($filter, $perTrip, $summary) {
            $file = fopen('php://output', 'w');

            // BOM agar Excel membaca UTF-8 dengan benar.
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, ['# LAPORAN PENDAPATAN TRIPWISE']);
            fputcsv($file, ['Periode', $filter['from']->format('d/m/Y').' - '.$filter['to']->format('d/m/Y')]);
            fputcsv($file, ['Dasar Perhitungan', 'Tanggal pembayaran (paid_at) untuk pendaftaran berstatus terdaftar']);
            fputcsv($file, ['Dibuat', now()->format('d/m/Y H:i').' WIB']);
            fputcsv($file, []);

            fputcsv($file, [
                'No', 'Paket Trip', 'Kategori', 'Tanggal Berangkat', 'Kuota',
                'Peserta Lunas', 'Total Pax', 'Pendapatan Kotor (Rp)', 'Refund (Rp)', 'Pendapatan Bersih (Rp)', 'Okupansi (%)',
            ]);

            $no = 1;
            foreach ($perTrip as $row) {
                fputcsv($file, [
                    $no++,
                    $this->csvSafe($row->title),
                    $this->csvSafe($row->category_name),
                    $row->departure_date?->format('d/m/Y') ?? '-',
                    $row->quota,
                    $row->participants,
                    $row->pax,
                    $row->gross,
                    $row->refund,
                    $row->net,
                    $row->occupancy,
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, [
                'TOTAL',
                '',
                '',
                '',
                $summary['quota'],
                $summary['participants'],
                $summary['pax'],
                $summary['gross'],
                $summary['refund'],
                $summary['net'],
                $summary['occupancy'],
            ]);

            fclose($file);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * Normalisasi filter periode & trip dari query string.
     *
     * @return array{from: Carbon, to: Carbon, preset: ?string, trip_id: ?int}
     */
    private function resolveFilter(Request $request): array
    {
        $preset = $request->query('preset');

        [$defaultFrom, $defaultTo] = match ($preset) {
            'bulan_lalu' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'tahun_ini' => [now()->startOfYear(), now()->endOfDay()],
            'bulan_ini' => [now()->startOfMonth(), now()->endOfDay()],
            default => [now()->startOfMonth(), now()->endOfDay()],
        };

        $from = $this->parseDate($request->query('from')) ?? $defaultFrom;
        $to = $this->parseDate($request->query('to')) ?? $defaultTo;

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        $tripId = $request->query('trip_id');
        $tripId = is_numeric($tripId) ? (int) $tripId : null;

        return [
            'from' => $from->copy()->startOfDay(),
            'to' => $to->copy()->endOfDay(),
            'preset' => $preset,
            'trip_id' => $tripId,
        ];
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Rekap pendapatan per paket trip pada periode terpilih.
     *
     * @param  array{from: Carbon, to: Carbon, preset: ?string, trip_id: ?int}  $filter
     * @return Collection<int, object>
     */
    private function perTripRows(array $filter): Collection
    {
        $paid = TripRegistration::query()
            ->selectRaw('trip_package_id')
            ->selectRaw('COUNT(*) as participants')
            ->selectRaw('COALESCE(SUM(pax_count), 0) as pax')
            ->selectRaw('COALESCE(SUM(amount), 0) as gross')
            ->where('status', 'terdaftar')
            ->whereBetween('paid_at', [$filter['from'], $filter['to']])
            ->when($filter['trip_id'], fn ($q) => $q->where('trip_package_id', $filter['trip_id']))
            ->groupBy('trip_package_id')
            ->get()
            ->keyBy('trip_package_id');

        $refunds = TripRegistration::query()
            ->selectRaw('trip_package_id')
            ->selectRaw('COALESCE(SUM(amount), 0) as refund')
            ->where('refund_status', 'sudah_refund')
            ->whereBetween('refunded_at', [$filter['from'], $filter['to']])
            ->when($filter['trip_id'], fn ($q) => $q->where('trip_package_id', $filter['trip_id']))
            ->groupBy('trip_package_id')
            ->pluck('refund', 'trip_package_id');

        $tripIds = $paid->keys()->merge($refunds->keys())->unique()->values();

        if ($tripIds->isEmpty()) {
            return collect();
        }

        $trips = TripPackage::with('category:id,name')
            ->whereIn('id', $tripIds)
            ->get()
            ->keyBy('id');

        return $tripIds
            ->map(function ($tripId) use ($paid, $refunds, $trips) {
                $trip = $trips->get($tripId);
                if (! $trip) {
                    return null;
                }

                $gross = (int) ($paid->get($tripId)->gross ?? 0);
                $participants = (int) ($paid->get($tripId)->participants ?? 0);
                $pax = (int) ($paid->get($tripId)->pax ?? 0);
                $refund = (int) ($refunds->get($tripId) ?? 0);
                $quota = max(1, (int) $trip->quota);

                return (object) [
                    'id' => $trip->id,
                    'title' => $trip->title,
                    'category_name' => $trip->category?->name ?? '-',
                    'departure_date' => $trip->departure_date,
                    'quota' => (int) $trip->quota,
                    'participants' => $participants,
                    'pax' => $pax,
                    'gross' => $gross,
                    'refund' => $refund,
                    'net' => max(0, $gross - $refund),
                    'occupancy' => (int) min(100, round(($pax / $quota) * 100)),
                ];
            })
            ->filter()
            ->sortByDesc('net')
            ->values();
    }

    /**
     * Ringkasan angka untuk kartu statistik dan baris total.
     *
     * @param  array{from: Carbon, to: Carbon, preset: ?string, trip_id: ?int}  $filter
     * @param  Collection<int, object>  $perTrip
     * @return array<string, int|float>
     */
    private function summary(array $filter, Collection $perTrip): array
    {
        $gross = (int) $perTrip->sum('gross');
        $refund = (int) $perTrip->sum('refund');
        $net = max(0, $gross - $refund);
        $participants = (int) $perTrip->sum('participants');
        $pax = (int) $perTrip->sum('pax');

        return [
            'gross' => $gross,
            'refund' => $refund,
            'net' => $net,
            'participants' => $participants,
            'pax' => $pax,
            'quota' => (int) $perTrip->sum('quota'),
            'average_per_pax' => $pax > 0 ? (int) round($gross / $pax) : 0,
            'trip_count' => $perTrip->count(),
            'occupancy' => $perTrip->sum('quota') > 0
                ? (int) round(($pax / $perTrip->sum('quota')) * 100)
                : 0,
        ];
    }

    /**
     * Tren pendapatan bersih 6 bulan terakhir untuk grafik batang sederhana.
     *
     * @return Collection<int, array{label: string, net: int, gross: int}>
     */
    private function monthlyTrend(?int $tripId): Collection
    {
        $start = now()->subMonthsNoOverflow(5)->startOfMonth();

        // Dikelompokkan di PHP agar portabel di MySQL maupun SQLite (testing).
        $paid = TripRegistration::query()
            ->where('status', 'terdaftar')
            ->where('paid_at', '>=', $start)
            ->when($tripId, fn ($q) => $q->where('trip_package_id', $tripId))
            ->get(['paid_at', 'amount'])
            ->groupBy(fn (TripRegistration $registration) => $registration->paid_at?->format('Y-m'))
            ->map(fn (Collection $rows) => (int) $rows->sum('amount'));

        $refunds = TripRegistration::query()
            ->where('refund_status', 'sudah_refund')
            ->where('refunded_at', '>=', $start)
            ->when($tripId, fn ($q) => $q->where('trip_package_id', $tripId))
            ->get(['refunded_at', 'amount'])
            ->groupBy(fn (TripRegistration $registration) => $registration->refunded_at?->format('Y-m'))
            ->map(fn (Collection $rows) => (int) $rows->sum('amount'));

        return collect(range(5, 0))
            ->map(function (int $back) use ($paid, $refunds) {
                $month = now()->subMonthsNoOverflow($back)->startOfMonth();
                $key = $month->format('Y-m');

                $gross = (int) ($paid->get($key) ?? 0);
                $refund = (int) ($refunds->get($key) ?? 0);

                return [
                    'label' => $month->translatedFormat('M Y'),
                    'gross' => $gross,
                    'net' => max(0, $gross - $refund),
                ];
            })
            ->values();
    }

    /**
     * Cegah formula injection pada CSV (sel berawalan =, +, -, @).
     */
    private function csvSafe(?string $value): string
    {
        $value = (string) $value;

        return preg_replace('/^[=+\-@]/', "'$0", $value) ?? $value;
    }
}
