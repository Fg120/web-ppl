<?php

namespace App\Services;

use App\Models\Gudang;

class GudangControlService
{
    /**
     * Resolve effective actuator commands for a warehouse based on sensor readings,
     * manual overrides, and the mandatory heater airflow interlock (pemanas ON => kipas2 ON).
     *
     * Auto-control matrix for tobacco warehouse storage:
     * - Suhu > max_suhu: ventilasi 100%, kipas 100%, kipas2 ON, pemanas OFF (thermal cutoff)
     * - Suhu < min_suhu: pemanas ON, kipas2 ON; ventilasi/kipas 0% (or 50% if RH also > max)
     * - Kelembaban > max_kelembaban (and suhu <= max_suhu): pemanas ON (sensible dehumidification),
     *   kipas2 ON, ventilasi 100% (50% if suhu < min), kipas 100% (50% if suhu < min)
     * - Kelembaban < min_kelembaban (and suhu >= min_suhu): all OFF to prevent over-drying leaves
     * - Normal band: all OFF
     *
     * @return array{
     *     payload: array{ventilasi: int, kipas: int, kipas2: int, pemanas: int},
     *     auto: array{ventilasi: int, kipas: int, kipas2: bool, pemanas: bool},
     *     is_anomalous: bool,
     *     conditions: array{
     *         suhu_tinggi: bool,
     *         suhu_rendah: bool,
     *         kelembaban_tinggi: bool,
     *         kelembaban_rendah: bool,
     *     },
     *     kipas2_locked_by_pemanas: bool,
     *     interlock_applied: bool,
     * }
     */
    public function resolve(Gudang $gudang, ?float $suhu = null, ?float $kelembaban = null): array
    {
        $hasReadings = $suhu !== null && $kelembaban !== null;

        $isSuhuTinggi = $hasReadings
            && $gudang->max_suhu !== null
            && $suhu > (float) $gudang->max_suhu;

        $isSuhuRendah = $hasReadings
            && $gudang->min_suhu !== null
            && $suhu < (float) $gudang->min_suhu;

        $isKelembabanTinggi = $hasReadings
            && $gudang->max_kelembaban !== null
            && $kelembaban > (float) $gudang->max_kelembaban;

        $isKelembabanRendah = $hasReadings
            && $gudang->min_kelembaban !== null
            && $kelembaban < (float) $gudang->min_kelembaban;

        // 1. Proportional actuators (servo ventilation & PWM exhaust fan)
        if ($isSuhuTinggi) {
            $autoVentilasi = 100;
            $autoKipas = 100;
        } elseif ($isKelembabanTinggi) {
            // Partial exchange when both cold and humid so moisture vents without losing all heat
            $autoVentilasi = $isSuhuRendah ? 50 : 100;
            $autoKipas = $isSuhuRendah ? 50 : 100;
        } else {
            $autoVentilasi = 0;
            $autoKipas = 0;
        }

        // 2. Heater relay (thermal cutoff overrides everything when suhu > max_suhu)
        $autoPemanas = ! $isSuhuTinggi && ($isSuhuRendah || $isKelembabanTinggi);

        // 3. Circulation / heater blower fan relay
        $autoKipas2 = $autoPemanas || $isSuhuTinggi || $isKelembabanTinggi;

        // 4. Apply manual overrides
        $ventilasi = $gudang->is_manual_ventilasi
            ? max(0, min(100, (int) $gudang->ventilasi))
            : $autoVentilasi;

        $kipas = $gudang->is_manual_kipas
            ? max(0, min(100, (int) $gudang->kipas))
            : $autoKipas;

        $pemanas = $gudang->is_manual_pemanas
            ? ($gudang->pemanas ? 1 : 0)
            : ($autoPemanas ? 1 : 0);

        $kipas2 = $gudang->is_manual_kipas2
            ? ($gudang->kipas2 ? 1 : 0)
            : ($autoKipas2 ? 1 : 0);

        // 5. Mandatory airflow safety interlock: whenever pemanas is ON, kipas2 must also be ON
        $interlockApplied = false;
        if ($pemanas === 1 && $kipas2 !== 1) {
            $kipas2 = 1;
            $interlockApplied = true;
        }

        return [
            'payload' => [
                'ventilasi' => $ventilasi,
                'kipas' => $kipas,
                'kipas2' => $kipas2,
                'pemanas' => $pemanas,
            ],
            'auto' => [
                'ventilasi' => $autoVentilasi,
                'kipas' => $autoKipas,
                'kipas2' => $autoKipas2,
                'pemanas' => $autoPemanas,
            ],
            'is_anomalous' => $isSuhuTinggi || $isSuhuRendah || $isKelembabanTinggi || $isKelembabanRendah,
            'conditions' => [
                'suhu_tinggi' => $isSuhuTinggi,
                'suhu_rendah' => $isSuhuRendah,
                'kelembaban_tinggi' => $isKelembabanTinggi,
                'kelembaban_rendah' => $isKelembabanRendah,
            ],
            'kipas2_locked_by_pemanas' => $pemanas === 1,
            'interlock_applied' => $interlockApplied,
        ];
    }

    /**
     * Build the compact MQTT JSON payload compatible with PPL.ino.
     * Uses integer 0/1 for relays because PPL.ino parses them via .toInt() == 1.
     *
     * @return array<string, int>
     */
    public function buildMqttPayload(
        Gudang $gudang,
        ?float $suhu = null,
        ?float $kelembaban = null,
        ?int $siren = null,
    ): array {
        $payload = $this->resolve($gudang, $suhu, $kelembaban)['payload'];

        if ($siren !== null) {
            $payload['siren'] = $siren === 1 ? 1 : 0;
        }

        return $payload;
    }
}
