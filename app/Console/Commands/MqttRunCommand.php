<?php

namespace App\Console\Commands;

use App\Models\Gudang;
use App\Models\LogLingkungan;
use App\Events\AnomalyAlertBroadcast;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use PhpMqtt\Client\Facades\MQTT;

class MqttRunCommand extends Command
{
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

            // Automatic control system
            $isTriggered = ($gudang->max_suhu !== null && $suhu > $gudang->max_suhu) ||
                            ($gudang->max_kelembaban !== null && $kelembaban > $gudang->max_kelembaban);

            $isTurnOff = ($gudang->min_suhu !== null && $suhu < $gudang->min_suhu) ||
                          ($gudang->min_kelembaban !== null && $kelembaban < $gudang->min_kelembaban);

            if ($isTriggered) {
                // Check if last send was less than 15 seconds ago using Cache
                $now = now();
                $shouldSend = true;
                $cacheKeyLastSent = "gudang:{$gudang->id}:last_auto_control_sent";
                $lastSent = Cache::get($cacheKeyLastSent);
                if ($lastSent) {
                    $secondsSinceLast = $now->diffInSeconds($lastSent);
                    if ($secondsSinceLast < 15) {
                        $shouldSend = false;
                    }
                }

                if ($shouldSend) {
                    $controlPayload = [
                        'is_manual_ventilasi' => (bool)$gudang->is_manual_ventilasi,
                        'is_manual_kipas' => (bool)$gudang->is_manual_kipas,
                        'ventilasi' => $gudang->is_manual_ventilasi ? (int)$gudang->ventilasi : 100,
                        'kipas' => $gudang->is_manual_kipas ? (int)$gudang->kipas : 100,
                    ];

                    // Save the send timestamp in Cache
                    Cache::put($cacheKeyLastSent, $now, 60);

                    // Forget the auto off cache flag so it can be turned off later
                    Cache::forget("gudang:{$gudang->id}:auto_off_sent");

                    $hasAutoControl = !$gudang->is_manual_ventilasi || !$gudang->is_manual_kipas;
                    if ($hasAutoControl) {
                        $this->info("Automatic control triggered (ON) for {$gudang->nama}: Suhu ({$suhu}°C) / Kelembaban ({$kelembaban}%). Sending MQTT control.");

                        if ($mqtt) {
                            $controlTopic = "gudang/{$gudang->kode}/kontrol";
                            $mqtt->publish($controlTopic, json_encode($controlPayload), 1);
                            $this->info("Published control message to [{$controlTopic}]: " . json_encode($controlPayload));
                        }
                    } else {
                        $this->info("Automatic control ON condition is active for {$gudang->nama}, but all controls are in manual mode. Sending manual settings.");
                        if ($mqtt) {
                            $controlTopic = "gudang/{$gudang->kode}/kontrol";
                            $mqtt->publish($controlTopic, json_encode($controlPayload), 1);
                        }
                    }

                    if ($gudang->alarm) {
                        $shouldAlert = true;
                        if ($gudang->last_alert_at) {
                            $minutesSinceLastAlert = $now->diffInMinutes($gudang->last_alert_at);
                            if ($minutesSinceLastAlert < 15) {
                                $shouldAlert = false;
                            }
                        }

                        if ($shouldAlert) {
                            $gudang->update(['last_alert_at' => $now]);

                            $message = "Peringatan! Anomali terdeteksi di {$gudang->nama} ({$gudang->kode}). Suhu: {$suhu}°C, Kelembaban: {$kelembaban}%.";

                            // Broadcast WebSocket alert
                            event(new AnomalyAlertBroadcast($gudang, $message));

                            // Publish siren via MQTT
                            if ($mqtt) {
                                try {
                                    $sirenTopic = "gudang/{$gudang->kode}/kontrol";
                                    $sirenPayload = array_merge($controlPayload, ['siren' => 1]);
                                    $mqtt->publish($sirenTopic, json_encode($sirenPayload), 1);
                                    $this->warn("Published alarm trigger to [{$sirenTopic}]: " . json_encode($sirenPayload));
                                } catch (\Exception $e) {
                                    $this->error("Failed to publish alarm trigger to MQTT: " . $e->getMessage());
                                    Log::error("Failed to publish alarm trigger to MQTT: " . $e->getMessage());
                                }
                            }

                            $this->warn("WebSocket alert triggered: {$message}");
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
                } else {
                    $this->info("Automatic control ON condition is active, but throttled. Next send allowed in " . (15 - $secondsSinceLast) . "s.");
                }
            } elseif ($isTurnOff) {
                $controlPayload = [
                    'is_manual_ventilasi' => (bool)$gudang->is_manual_ventilasi,
                    'is_manual_kipas' => (bool)$gudang->is_manual_kipas,
                    'ventilasi' => $gudang->is_manual_ventilasi ? (int)$gudang->ventilasi : 0,
                    'kipas' => $gudang->is_manual_kipas ? (int)$gudang->kipas : 0,
                ];

                $hasAutoControl = !$gudang->is_manual_ventilasi || !$gudang->is_manual_kipas;
                if ($hasAutoControl) {
                    $cacheKey = "gudang:{$gudang->id}:auto_off_sent";
                    if (!Cache::get($cacheKey)) {
                        Cache::put($cacheKey, true, 3600);

                        $this->info("Automatic control triggered (OFF) for {$gudang->nama}: Suhu ({$suhu}°C) / Kelembaban ({$kelembaban}%). Sending MQTT control.");

                        if ($mqtt) {
                            $controlTopic = "gudang/{$gudang->kode}/kontrol";
                            $mqtt->publish($controlTopic, json_encode($controlPayload), 1);
                            $this->info("Published control message to [{$controlTopic}]: " . json_encode($controlPayload));
                        }
                    }
                } else {
                    $this->info("Automatic control OFF condition is active for {$gudang->nama}, but all controls are in manual mode. Sending manual settings.");
                    if ($mqtt) {
                        $controlTopic = "gudang/{$gudang->kode}/kontrol";
                        $mqtt->publish($controlTopic, json_encode($controlPayload), 1);
                    }
                }
            } else {
                // Normal range / manual mode: publish current settings from database
                $controlPayload = [
                    'is_manual_ventilasi' => (bool)$gudang->is_manual_ventilasi,
                    'is_manual_kipas' => (bool)$gudang->is_manual_kipas,
                    'ventilasi' => (int)$gudang->ventilasi,
                    'kipas' => (int)$gudang->kipas,
                ];
                if ($mqtt) {
                    $controlTopic = "gudang/{$gudang->kode}/kontrol";
                    $mqtt->publish($controlTopic, json_encode($controlPayload), 1);
                    $this->info("Published current settings to [{$controlTopic}]: " . json_encode($controlPayload));
                }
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
