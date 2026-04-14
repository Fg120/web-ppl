<?php

namespace App\Console\Commands;

use App\Models\Gudang;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class MonitoringTestAlertCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'monitoring:test-alert
                            {--gudang= : ID atau kode gudang target}
                            {--message= : Pesan custom untuk modal alert test}
                            {--suhu=55 : Nilai suhu simulasi (hanya untuk pesan test)}
                            {--kelembaban=95 : Nilai kelembaban simulasi (hanya untuk pesan test)}';

    /**
     * The console command description.
     */
    protected $description = 'Kirim event alert test ke monitoring tanpa menyentuh data log asli';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $gudangOption = $this->option('gudang');
        $suhuOption = $this->option('suhu');
        $kelembabanOption = $this->option('kelembaban');
        $customMessage = $this->option('message');

        if (! is_numeric((string) $suhuOption) || ! is_numeric((string) $kelembabanOption)) {
            $this->error('Nilai --suhu dan --kelembaban harus numerik.');

            return Command::FAILURE;
        }

        $suhu = round((float) $suhuOption, 2);
        $kelembaban = round((float) $kelembabanOption, 2);

        $gudang = $this->resolveGudang($gudangOption);

        if (! $gudang) {
            $this->error('Gudang tidak ditemukan atau tidak aktif. Gunakan --gudang=<id|kode> yang valid.');

            return Command::FAILURE;
        }

        $message = is_string($customMessage) && trim($customMessage) !== ''
            ? trim($customMessage)
            : "[TEST] Suhu {$suhu}°C dan Kelembaban {$kelembaban}% (simulasi CLI, bukan data asli).";

        $payload = [
            'id' => (string) Str::uuid(),
            'message' => $message,
            'triggered_at' => now()->toISOString(),
        ];

        Cache::put("monitoring:test-alert:{$gudang->id}", $payload, now()->addMinutes(10));

        $this->info('Event alert test berhasil dikirim.');
        $this->line("Gudang     : {$gudang->nama} ({$gudang->kode})");
        $this->line("Message    : {$payload['message']}");
        $this->line("Triggered  : {$payload['triggered_at']}");
        $this->line('Catatan    : Tidak ada insert ke tabel log_lingkungan.');

        return Command::SUCCESS;
    }

    private function resolveGudang(?string $gudangOption): ?Gudang
    {
        $query = Gudang::query()->where('is_active', true);

        if (! $gudangOption) {
            return $query->orderBy('id')->first();
        }

        if (is_numeric($gudangOption)) {
            return $query->where('id', (int) $gudangOption)->first();
        }

        return $query->where('kode', $gudangOption)->first();
    }
}
