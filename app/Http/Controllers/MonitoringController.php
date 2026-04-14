<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\LogLingkungan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class MonitoringController extends Controller
{
    /**
     * Display the monitoring dashboard.
     */
    public function index()
    {
        $gudangList = Gudang::active()
            ->withCount('logLingkungan')
            ->get()
            ->map(function ($gudang) {
                $latestLog = $gudang->logLingkungan()->latest()->first();

                return [
                    'id' => $gudang->id,
                    'nama' => $gudang->nama,
                    'kode' => $gudang->kode,
                    'latest_suhu' => $latestLog?->suhu,
                    'latest_kelembaban' => $latestLog?->kelembaban,
                    'latest_time' => $latestLog?->created_at?->toISOString(),
                    'log_count' => $gudang->log_lingkungan_count,
                ];
            });

        return Inertia::render('monitoring/Index', [
            'gudangList' => $gudangList,
        ]);
    }

    /**
     * Get log data for a specific gudang with time filter.
     */
    public function getLogData(Request $request)
    {
        $request->validate([
            'gudang_id' => ['required', 'exists:gudang,id'],
            'filter' => ['required', 'in:15m,1h,3h,6h,12h,24h,7d'],
        ]);

        $gudangId = $request->gudang_id;
        $filter = $request->filter;

        $now = now();

        $from = match ($filter) {
            '15m' => $now->subMinutes(15),
            '1h' => $now->subHour(),
            '3h' => $now->subHours(3),
            '6h' => $now->subHours(6),
            '12h' => $now->subHours(12),
            '24h' => $now->subDay(),
            '7d' => $now->subDays(7),
        };

        $logs = LogLingkungan::where('gudang_id', $gudangId)
            ->where('created_at', '>=', $from)
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($log) {
                return [
                    'suhu' => (float) $log->suhu,
                    'kelembaban' => (float) $log->kelembaban,
                    'time' => $log->created_at->toISOString(),
                ];
            });

        return response()->json([
            'logs' => $logs,
        ]);
    }

    /**
     * Get and consume test alert event for a specific gudang.
     */
    public function getTestAlert(Request $request)
    {
        $request->validate([
            'gudang_id' => ['required', 'exists:gudang,id'],
        ]);

        $gudangId = (int) $request->gudang_id;
        $cacheKey = "monitoring:test-alert:{$gudangId}";

        $alert = Cache::pull($cacheKey);

        if (! is_array($alert)) {
            return response()->json([
                'alert' => null,
            ]);
        }

        return response()->json([
            'alert' => [
                'id' => $alert['id'] ?? null,
                'message' => $alert['message'] ?? 'Alert test dari CLI.',
                'triggered_at' => $alert['triggered_at'] ?? now()->toISOString(),
            ],
        ]);
    }
}
