<?php

namespace Database\Seeders;

use App\Models\Gudang;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LogLingkunganSeeder extends Seeder
{
    /**
     * Seed log lingkungan data every 15 seconds from 7 days ago until now for all gudang.
     */
    public function run(): void
    {
        $gudangList = Gudang::all();

        if ($gudangList->isEmpty()) {
            $this->command?->warn('No gudang found. Skipping log lingkungan seeding.');

            return;
        }

        $startDate = Carbon::now()->subDays(7)->startOfSecond();
        $endDate = Carbon::now()->startOfSecond();
        $chunkSize = 1000;

        foreach ($gudangList as $gudang) {
            $currentDate = $startDate->copy();
            $rows = [];

            while ($currentDate->lte($endDate)) {
                $timestamp = $currentDate->copy();

                $rows[] = [
                    'gudang_id' => $gudang->id,
                    'suhu' => number_format(mt_rand(180, 340) / 10, 1, '.', ''),
                    'kelembaban' => number_format(mt_rand(350, 900) / 10, 1, '.', ''),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];

                if (count($rows) >= $chunkSize) {
                    DB::table('log_lingkungan')->insert($rows);
                    $rows = [];
                }

                $currentDate->addSeconds(15);
            }

            if (! empty($rows)) {
                DB::table('log_lingkungan')->insert($rows);
            }
        }
    }
}
