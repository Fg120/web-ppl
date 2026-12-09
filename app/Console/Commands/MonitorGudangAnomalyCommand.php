<?php

namespace App\Console\Commands;

use App\Events\AnomalyAlertBroadcast;
use App\Models\Gudang;
use App\Services\GudangControlService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\Facades\MQTT;

class MonitorGudangAnomalyCommand extends Command
{
    public function __construct(
        private readonly GudangControlService $controlService,
    ) {
        parent::__construct();
    }
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'monitoring:check-anomalies';

    /**
     * The console command description.
     */
    protected $description = 'Check all active warehouses for environment anomalies persisting for 15 minutes and trigger WebSocket alerts';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Checking warehouses for anomalies...');

        $gudangAktif = Gudang::active()->get();

        foreach ($gudangAktif as $gudang) {
            $latestLog = $gudang->logLingkungan()->latest()->first();

            if (!$latestLog) {
                continue;
            }

            $suhu = $latestLog->suhu;
            $kelembaban = $latestLog->kelembaban;

            $isSuhuAnomalous = ($gudang->max_suhu !== null && $suhu > $gudang->max_suhu) ||
                               ($gudang->min_suhu !== null && $suhu < $gudang->min_suhu);
            $isKelembabanAnomalous = ($gudang->max_kelembaban !== null && $kelembaban > $gudang->max_kelembaban) ||
                                     ($gudang->min_kelembaban !== null && $kelembaban < $gudang->min_kelembaban);

            $isAnomalous = $isSuhuAnomalous || $isKelembabanAnomalous;

            if ($isAnomalous) {
                if ($gudang->anomaly_started_at === null) {
                    $gudang->update([
                        'anomaly_started_at' => now(),
                    ]);
                    $this->info("Anomaly started in {$gudang->nama} at " . now()->toDateTimeString());
                } else {
                    $timeElapsed = now()->diffInMinutes($gudang->anomaly_started_at);
                    
                    if ($timeElapsed >= 15) {
                        // Check if all logs in the last 15 minutes are anomalous
                        $cutoff = now()->subMinutes(15);
                        $logs = $gudang->logLingkungan()
                            ->where('created_at', '>=', $cutoff)
                            ->get();

                        $allLogsAnomalous = $logs->isNotEmpty() && $logs->every(function ($log) use ($gudang) {
                            $isSuhu = ($gudang->max_suhu !== null && $log->suhu > $gudang->max_suhu) ||
                                      ($gudang->min_suhu !== null && $log->suhu < $gudang->min_suhu);
                            $isKelembaban = ($gudang->max_kelembaban !== null && $log->kelembaban > $gudang->max_kelembaban) ||
                                            ($gudang->min_kelembaban !== null && $log->kelembaban < $gudang->min_kelembaban);
                            return $isSuhu || $isKelembaban;
                        });

                        if ($allLogsAnomalous) {
                            // Check if alert only sounds if alarm column is true
                            if ($gudang->alarm) {
                                // Silent for 1 hour after triggered
                                $shouldAlert = true;
                                if ($gudang->last_alert_at) {
                                    $hoursSinceLastAlert = now()->diffInHours($gudang->last_alert_at);
                                    if ($hoursSinceLastAlert < 1) {
                                        $shouldAlert = false;
                                    }
                                }

                                if ($shouldAlert) {
                                    $gudang->update([
                                        'last_alert_at' => now(),
                                    ]);

                                    $message = "Peringatan! Anomali terdeteksi di {$gudang->nama} ({$gudang->kode}) selama 15 menit terakhir. Suhu: {$suhu}°C, Kelembaban: {$kelembaban}%.";
                                    
                                    // Send via WebSocket Event
                                    event(new AnomalyAlertBroadcast($gudang, $message));

                                    // Send MQTT trigger to ESP32 (siren for 1 minute)
                                    try {
                                        $mqtt = MQTT::connection();
                                        $controlTopic = "gudang/{$gudang->kode}/kontrol";
                                        $controlPayload = $this->controlService->buildMqttPayload(
                                            $gudang,
                                            (float) $suhu,
                                            (float) $kelembaban,
                                            1,
                                        );
                                        $mqtt->publish($controlTopic, json_encode($controlPayload), 1);
                                        $this->warn("Published alarm trigger to [{$controlTopic}]: ".json_encode($controlPayload));
                                    } catch (\Exception $e) {
                                        $this->error("Failed to publish alarm trigger to MQTT: " . $e->getMessage());
                                        Log::error("Failed to publish alarm trigger to MQTT: " . $e->getMessage());
                                    }

                                    $this->warn("WebSocket alert triggered: {$message}");
                                    Log::warning("WebSocket alert triggered for {$gudang->nama}", [
                                        'gudang_id' => $gudang->id,
                                        'suhu' => $suhu,
                                        'kelembaban' => $kelembaban,
                                    ]);
                                } else {
                                    $this->info("Anomaly persists in {$gudang->nama}, but alert is currently silent (within 1 hour lock).");
                                }
                            } else {
                                $this->info("Anomaly persists in {$gudang->nama}, but alarm column is false (alert sound is disabled).");
                            }
                        }
                    }
                }
            } else {
                if ($gudang->anomaly_started_at !== null) {
                    $gudang->update([
                        'anomaly_started_at' => null,
                    ]);
                    $this->info("Gudang {$gudang->nama} is back to normal. Resetting anomaly timestamp.");
                }
            }
        }

        return Command::SUCCESS;
    }
}
