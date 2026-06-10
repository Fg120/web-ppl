<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\LogLingkungan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MonitoringController extends Controller
{
    /**
     * Display the monitoring dashboard.
     */
    public function index()
    {
        if (auth()->user()->role === 'owner') {
            return redirect()->route('dashboard')->with('flash', [
                'type' => 'error',
                'message' => 'Anda tidak diizinkan mengakses halaman monitoring.',
            ]);
        }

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
                    'ventilasi' => $gudang->ventilasi,
                    'kipas' => $gudang->kipas,
                    'alarm' => (bool) $gudang->alarm,
                    'is_manual_ventilasi' => (bool) $gudang->is_manual_ventilasi,
                    'is_manual_kipas' => (bool) $gudang->is_manual_kipas,
                    'min_suhu' => (float) $gudang->min_suhu,
                    'max_suhu' => (float) $gudang->max_suhu,
                    'min_kelembaban' => (float) $gudang->min_kelembaban,
                    'max_kelembaban' => (float) $gudang->max_kelembaban,
                ];
            });

        return Inertia::render('monitoring/Index', [
            'gudangList' => $gudangList,
        ]);
    }

    /**
     * Update all control data for a specific gudang.
     */
    public function updateControls(Request $request)
    {
        if (auth()->user()->role === 'owner') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'gudang_id' => ['required', 'exists:gudang,id'],
            'ventilasi' => ['required', 'integer', 'between:0,100'],
            'kipas' => ['required', 'integer', 'between:0,100'],
            'alarm' => ['required', 'boolean'],
            'is_manual_ventilasi' => ['required', 'boolean'],
            'is_manual_kipas' => ['required', 'boolean'],
        ]);

        \Log::info('Update controls for gudang ' . $request->gudang_id, $request->all());

        $gudang = Gudang::findOrFail($request->gudang_id);
        $result = $gudang->update([
            'ventilasi' => (int) $request->ventilasi,
            'kipas' => (int) $request->kipas,
            'alarm' => $request->boolean('alarm'),
            'is_manual_ventilasi' => $request->boolean('is_manual_ventilasi'),
            'is_manual_kipas' => $request->boolean('is_manual_kipas'),
        ]);

        \Log::info('Update result:', ['success' => $result]);

        // Publish to MQTT control topic immediately
        try {
            $mqtt = \PhpMqtt\Client\Facades\MQTT::connection();
            $controlTopic = "gudang/{$gudang->kode}/kontrol";
            $controlPayload = [
                'is_manual_ventilasi' => $request->boolean('is_manual_ventilasi'),
                'is_manual_kipas' => $request->boolean('is_manual_kipas'),
                'ventilasi' => (int) $request->ventilasi,
                'kipas' => (int) $request->kipas,
                'siren' => $request->boolean('alarm') ? null : 0,
            ];
            // Filter out null values
            $controlPayload = array_filter($controlPayload, function ($value) {
                return $value !== null;
            });
            $mqtt->publish($controlTopic, json_encode($controlPayload), 1);
            \Log::info("Published MQTT control update: " . json_encode($controlPayload));
        } catch (\Exception $e) {
            \Log::error("Failed to publish control update to MQTT: " . $e->getMessage());
        }

        return back()->with([
            'success' => true,
            'message' => "Successfully updated controls",
        ]);
    }

    public function getLogData(Request $request)
    {
        if (auth()->user()->role === 'owner') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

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

        // Define aggregation interval in seconds
        $interval = match ($filter) {
            '1h' => 60,         // per minute
            '3h' => 300,        // per 5 minutes
            '6h' => 900,        // per 15 minutes
            '12h' => 1800,      // per 30 minutes
            '24h' => 3600,      // per hour
            '7d' => 86400,      // per day
            default => null,    // no aggregation for 15m
        };

        $query = LogLingkungan::where('gudang_id', $gudangId)
            ->where('created_at', '>=', $from);

        if ($interval) {
            $driver = DB::getDriverName();

            $timeExpression = match ($driver) {
                'mysql' => "FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(created_at) / {$interval}) * {$interval})",
                'pgsql' => "to_timestamp(floor(extract(epoch from created_at) / {$interval}) * {$interval})",
                'sqlite' => "datetime((strftime('%s', created_at) / {$interval}) * {$interval}, 'unixepoch')",
                default => 'created_at',
            };

            $logs = $query->selectRaw("
                    AVG(suhu) as suhu, 
                    AVG(kelembaban) as kelembaban, 
                    {$timeExpression} as time
                ")
                ->groupBy('time')
                ->orderBy('time', 'asc')
                ->get();
        } else {
            $logs = $query->orderBy('created_at', 'asc')
                ->get()
                ->map(function ($log) {
                    return [
                        'suhu' => $log->suhu,
                        'kelembaban' => $log->kelembaban,
                        'time' => $log->created_at,
                    ];
                });
        }

        $formattedLogs = $logs->map(function ($log) {
            // Handle both object (Eloquent) and array (from selectRaw)
            $suhu = is_object($log) ? $log->suhu : $log['suhu'];
            $kelembaban = is_object($log) ? $log->kelembaban : $log['kelembaban'];
            $time = is_object($log) ? $log->time : $log['time'];

            return [
                'suhu' => round((float) $suhu, 2),
                'kelembaban' => round((float) $kelembaban, 2),
                'time' => $time instanceof \Carbon\Carbon ? $time->toISOString() : \Carbon\Carbon::parse($time)->toISOString(),
            ];
        });

        return response()->json([
            'logs' => $formattedLogs,
        ]);
    }
}
