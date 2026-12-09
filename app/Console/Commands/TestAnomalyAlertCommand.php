<?php

namespace App\Console\Commands;

use App\Events\AnomalyAlertBroadcast;
use App\Models\Gudang;
use App\Services\GudangControlService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\Facades\MQTT;

class TestAnomalyAlertCommand extends Command
{
    public function __construct(
        private readonly GudangControlService $controlService,
    ) {
        parent::__construct();
    }
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'monitoring:test-alert {gudang_kode? : Kode gudang yang ingin diuji}';

    /**
     * The console command description.
     */
    protected $description = 'Send a test anomaly alert (WebSocket broadcast and MQTT siren trigger)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Mempersiapkan pengiriman test alert...');

        $kode = $this->argument('gudang_kode');

        if ($kode) {
            $gudang = Gudang::active()->where('kode', $kode)->first();
        } else {
            $gudang = Gudang::active()->first();
        }

        if (!$gudang) {
            $this->error('Gudang aktif tidak ditemukan! Pastikan Anda memiliki gudang dengan status aktif di database.');
            return Command::FAILURE;
        }

        $this->info("Menggunakan Gudang: {$gudang->nama} (Kode: {$gudang->kode})");

        $message = "[TEST] Peringatan! Uji coba anomali terdeteksi di {$gudang->nama} ({$gudang->kode}). Ini adalah pesan uji coba.";

        // 1. Kirim via WebSocket (Laravel Reverb)
        $this->info('Mengirim broadcast WebSocket...');
        event(new AnomalyAlertBroadcast($gudang, $message));
        $this->info('Broadcast WebSocket berhasil dikirim.');

        // 2. Kirim via MQTT (ESP32 Buzzer)
        $this->info('Menghubungkan ke MQTT dan mem-publish pemicu siren...');
        try {
            $mqtt = MQTT::connection();
            $controlTopic = "gudang/{$gudang->kode}/kontrol";
            $latestLog = $gudang->logLingkungan()->latest()->first();
            $controlPayload = $this->controlService->buildMqttPayload(
                $gudang,
                $latestLog?->suhu !== null ? (float) $latestLog->suhu : null,
                $latestLog?->kelembaban !== null ? (float) $latestLog->kelembaban : null,
                1,
            );
            $mqtt->publish($controlTopic, json_encode($controlPayload), 1);
            $this->warn("MQTT publish sukses ke [{$controlTopic}]: ".json_encode($controlPayload));
        } catch (\Exception $e) {
            $this->error("Gagal mengirim ke MQTT: " . $e->getMessage());
            Log::error("Failed to publish test alert to MQTT: " . $e->getMessage());
        }

        $this->info('Pengujian selesai!');
        return Command::SUCCESS;
    }
}
