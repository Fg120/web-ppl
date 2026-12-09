<?php

namespace App\Console\Commands;

use App\Events\AnomalyAlertBroadcast;
use App\Models\Gudang;
use App\Models\LogLingkungan;
use App\Services\GudangControlService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\Facades\MQTT;

class MqttRunCommand extends Command
{
    public function __construct(
        private readonly GudangControlService $controlService,
    ) {
        parent::__construct();
    }
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'mqtt:run';

    /**
     * The console command description.
     */
    protected $description = 'Run MQTT handler (subscribe & auto-control) for warehouse environment data';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting MQTT runner...');

        $gudangAktif = Gudang::active()->get(['id', 'nama', 'kode']);

        if ($gudangAktif->isEmpty()) {
            $this->warn('No active gudang found. Please configure gudang in management first.');

            return Command::FAILURE;
        }

        $this->info('Subscribing to configured gudang topics from management data...');

        try {
            $mqtt = MQTT::connection();

            foreach ($gudangAktif as $gudang) {
                $topic = "gudang/{$gudang->kode}/kondisi";

                $mqtt->subscribe($topic, function (string $incomingTopic, string $message) use ($mqtt) {
                    $this->processMessage($incomingTopic, $message, $mqtt);
                }, 1);

                $this->line("- {$topic}");
            }

            $this->info('Connected and listening for messages. Press Ctrl+C to stop.');

            $mqtt->loop(true);

        } catch (\Exception $e) {
            $this->error('MQTT connection failed: '.$e->getMessage());
            Log::error('MQTT subscriber error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * Process incoming MQTT message.
     */
    private function processMessage(string $topic, string $message, $mqtt = null): void
    {
        $this->info("Received on [{$topic}]: {$message}");

        // Extract kode gudang from topic: gudang/{kode}/kondisi
        $parts = explode('/', $topic);
        if (count($parts) !== 3) {
            $this->warn("Invalid topic format: {$topic}");

            return;
        }

        $kodeGudang = $parts[1];

        // Find gudang by kode
        $gudang = Gudang::where('kode', $kodeGudang)->first();

        if (! $gudang) {
            $this->warn("Gudang with code '{$kodeGudang}' not found.");

            return;
        }

        if (! $gudang->is_active) {
            $this->warn("Gudang '{$kodeGudang}' is inactive, skipping.");

            return;
        }

        // Parse JSON payload
        $data = json_decode(trim($message), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->warn("Invalid JSON payload: {$message}");

            return;
        }

        // Support both "kelembaban" (DB) and "kelembapan" (KBBI/IoT)
        $kelembabanVal = $data['kelembaban'] ?? $data['kelembapan'] ?? null;

        if (! isset($data['suhu']) || $kelembabanVal === null) {
            $this->warn("Missing 'suhu' or 'kelembaban'/'kelembapan' in payload.");

            return;
        }

        if (! is_numeric($data['suhu']) || ! is_numeric($kelembabanVal)) {
            $this->warn("Invalid payload value. Expected numeric 'suhu' and 'kelembaban'/'kelembapan'.");

            return;
        }

        // IoT payload format: {"suhu":%.1f,"kelembaban":%.1f}
        $suhu = round((float) $data['suhu'], 1);
        $kelembaban = round((float) $kelembabanVal, 1);

        // Save to log_lingkungan
        try {
            LogLingkungan::create([
                'gudang_id' => $gudang->id,
                'suhu' => $suhu,
                'kelembaban' => $kelembaban,
            ]);

            $this->info("Saved: Gudang={$gudang->nama}, Suhu={$suhu}°C, Kelembaban={$kelembaban}%");

            // Resolve effective automatic & manual control payload (includes heater -> kipas2 airflow interlock)
            $resolution = $this->controlService->resolve($gudang, $suhu, $kelembaban);
            $controlPayload = $resolution['payload'];
            $isAnomalous = $resolution['is_anomalous'];
            $now = now();

            if ($resolution['interlock_applied']) {
                $this->info("Heater airflow interlock applied for {$gudang->nama}: kipas2 forced ON while pemanas is ON.");
            }

            // Trigger anomaly alarm & siren when out of threshold (15-minute cooldown)
            $triggerSiren = false;
            if ($isAnomalous) {
                if ($gudang->alarm) {
                    $shouldAlert = true;
                    if ($gudang->last_alert_at) {
                        $minutesSinceLastAlert = abs($now->diffInMinutes($gudang->last_alert_at));
                        if ($minutesSinceLastAlert < 15) {
                            $shouldAlert = false;
                        }
                    }

                    if ($shouldAlert) {
                        $gudang->update(['last_alert_at' => $now]);
                        $triggerSiren = true;

                        $alertMessage = "Peringatan! Anomali terdeteksi di {$gudang->nama} ({$gudang->kode}). Suhu: {$suhu}°C, Kelembaban: {$kelembaban}%.";
                        event(new AnomalyAlertBroadcast($gudang, $alertMessage));

                        $this->warn("WebSocket alert triggered: {$alertMessage}");
                        Log::warning("Alarm triggered for {$gudang->nama}", [
                            'gudang_id' => $gudang->id,
                            'suhu' => $suhu,
                            'kelembaban' => $kelembaban,
                        ]);
                    } else {
                        $this->info("Anomaly in {$gudang->nama}, but alert is silent (within 15 minute lock).");
                    }
                } else {
                    $this->info("Anomaly in {$gudang->nama}, but alarm is disabled.");
                }
            }

            if ($triggerSiren) {
                $controlPayload['siren'] = 1;
            }

            // Publish immediately on state change or siren trigger, or periodically every >= 15s so ESP32 stays synced
            $cacheKeyLastSent = "gudang:{$gudang->id}:last_auto_control_sent";
            $cacheKeyLastPayload = "gudang:{$gudang->id}:last_control_payload";
            $lastSent = Cache::get($cacheKeyLastSent);
            $lastPayload = Cache::get($cacheKeyLastPayload);
            $payloadJson = json_encode($controlPayload);

            $payloadChanged = $lastPayload !== $payloadJson;
            $secondsSinceLast = $lastSent ? abs($now->diffInSeconds($lastSent)) : 15;
            $shouldSend = $triggerSiren || $payloadChanged || $secondsSinceLast >= 15;

            if ($shouldSend) {
                Cache::put($cacheKeyLastSent, $now, 60);
                Cache::put($cacheKeyLastPayload, $payloadJson, 300);

                if ($mqtt) {
                    $controlTopic = "gudang/{$gudang->kode}/kontrol";
                    $mqtt->publish($controlTopic, $payloadJson, 1);

                    if ($triggerSiren) {
                        $this->warn("Published control & alarm trigger to [{$controlTopic}]: {$payloadJson}");
                    } else {
                        $this->info("Published control message to [{$controlTopic}]: {$payloadJson}");
                    }
                }
            } else {
                $remaining = max(0, (int) ceil(15 - $secondsSinceLast));
                $this->info("Control payload unchanged and throttled. Next sync allowed in {$remaining}s.");
            }
        } catch (\Exception $e) {
            $this->error("Failed to process MQTT message: {$e->getMessage()}");
            Log::error('MQTT message process failed', [
                'gudang_id' => $gudang->id,
                'data' => $data,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
