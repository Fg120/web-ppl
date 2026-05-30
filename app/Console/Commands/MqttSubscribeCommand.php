<?php

namespace App\Console\Commands;

use App\Models\Gudang;
use App\Models\LogLingkungan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\Facades\MQTT;

class MqttSubscribeCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'mqtt:subscribe';

    /**
     * The console command description.
     */
    protected $description = 'Subscribe to MQTT HiveMQ for warehouse environment data';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting MQTT subscriber...');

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

                $mqtt->subscribe($topic, function (string $incomingTopic, string $message) {
                    $this->processMessage($incomingTopic, $message);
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
    private function processMessage(string $topic, string $message): void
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

            // Update gudang control state if present in payload (sync hardware -> DB)
            $controlData = [];
            if (isset($data['ventilasi']) && is_numeric($data['ventilasi'])) {
                $controlData['ventilasi'] = (int) $data['ventilasi'];
            }
            if (isset($data['kipas']) && is_numeric($data['kipas'])) {
                $controlData['kipas'] = (int) $data['kipas'];
            }

            if (! empty($controlData)) {
                $gudang->update($controlData);
                $this->info("Updated controls for {$gudang->nama}: ".json_encode($controlData));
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
