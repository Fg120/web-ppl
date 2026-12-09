<?php

namespace Tests\Unit;

use App\Models\Gudang;
use App\Services\GudangControlService;
use PHPUnit\Framework\TestCase;

class GudangControlServiceTest extends TestCase
{
    private GudangControlService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new GudangControlService;
    }

    private function makeGudang(array $overrides = []): Gudang
    {
        $gudang = new Gudang;
        $gudang->forceFill(array_merge([
            'nama' => 'Gudang 1',
            'kode' => 'gdg01',
            'is_active' => true,
            'ventilasi' => 0,
            'kipas' => 0,
            'kipas2' => false,
            'pemanas' => false,
            'alarm' => false,
            'is_manual_ventilasi' => false,
            'is_manual_kipas' => false,
            'is_manual_kipas2' => false,
            'is_manual_pemanas' => false,
            'min_suhu' => 20.0,
            'max_suhu' => 28.0,
            'min_kelembaban' => 60.0,
            'max_kelembaban' => 70.0,
        ], $overrides));

        return $gudang;
    }

    public function test_normal_band_keeps_all_auto_actuators_off(): void
    {
        $result = $this->service->resolve($this->makeGudang(), 24.0, 65.0);

        $this->assertFalse($result['is_anomalous']);
        $this->assertSame([
            'ventilasi' => 0,
            'kipas' => 0,
            'kipas2' => 0,
            'pemanas' => 0,
        ], $result['payload']);
        $this->assertFalse($result['kipas2_locked_by_pemanas']);
        $this->assertFalse($result['interlock_applied']);
    }

    public function test_high_temperature_activates_cooling_and_cuts_off_heater(): void
    {
        $result = $this->service->resolve($this->makeGudang(), 31.5, 65.0);

        $this->assertTrue($result['is_anomalous']);
        $this->assertSame([
            'ventilasi' => 100,
            'kipas' => 100,
            'kipas2' => 1,
            'pemanas' => 0,
        ], $result['payload']);
    }

    public function test_high_temperature_and_high_humidity_still_cuts_off_heater(): void
    {
        $result = $this->service->resolve($this->makeGudang(), 30.0, 82.0);

        $this->assertTrue($result['is_anomalous']);
        $this->assertSame(0, $result['payload']['pemanas']);
        $this->assertSame(1, $result['payload']['kipas2']);
        $this->assertSame(100, $result['payload']['ventilasi']);
        $this->assertSame(100, $result['payload']['kipas']);
    }

    public function test_low_temperature_turns_on_heater_and_kipas2_while_closing_vents(): void
    {
        $result = $this->service->resolve($this->makeGudang(), 17.5, 65.0);

        $this->assertTrue($result['is_anomalous']);
        $this->assertSame([
            'ventilasi' => 0,
            'kipas' => 0,
            'kipas2' => 1,
            'pemanas' => 1,
        ], $result['payload']);
        $this->assertTrue($result['kipas2_locked_by_pemanas']);
    }

    public function test_high_humidity_at_safe_temp_activates_heater_kipas2_and_exhaust(): void
    {
        $result = $this->service->resolve($this->makeGudang(), 24.0, 78.0);

        $this->assertTrue($result['is_anomalous']);
        $this->assertSame([
            'ventilasi' => 100,
            'kipas' => 100,
            'kipas2' => 1,
            'pemanas' => 1,
        ], $result['payload']);
        $this->assertTrue($result['kipas2_locked_by_pemanas']);
    }

    public function test_cold_and_humid_uses_partial_ventilation_with_heater_and_kipas2(): void
    {
        $result = $this->service->resolve($this->makeGudang(), 17.0, 80.0);

        $this->assertTrue($result['is_anomalous']);
        $this->assertSame([
            'ventilasi' => 50,
            'kipas' => 50,
            'kipas2' => 1,
            'pemanas' => 1,
        ], $result['payload']);
    }

    public function test_low_humidity_at_safe_temp_keeps_actuators_off_to_prevent_brittle_leaves(): void
    {
        $result = $this->service->resolve($this->makeGudang(), 24.0, 50.0);

        $this->assertTrue($result['is_anomalous']);
        $this->assertSame([
            'ventilasi' => 0,
            'kipas' => 0,
            'kipas2' => 0,
            'pemanas' => 0,
        ], $result['payload']);
    }

    public function test_manual_heater_on_forces_auto_kipas2_on_via_airflow_interlock(): void
    {
        $gudang = $this->makeGudang([
            'is_manual_pemanas' => true,
            'pemanas' => true,
            'is_manual_kipas2' => false,
            'kipas2' => false,
        ]);

        $result = $this->service->resolve($gudang, 24.0, 65.0);

        $this->assertSame(1, $result['payload']['pemanas']);
        $this->assertSame(1, $result['payload']['kipas2']);
        $this->assertTrue($result['kipas2_locked_by_pemanas']);
        $this->assertTrue($result['interlock_applied']);
    }

    public function test_manual_heater_on_forces_manual_kipas2_off_to_on_via_airflow_interlock(): void
    {
        $gudang = $this->makeGudang([
            'is_manual_pemanas' => true,
            'pemanas' => true,
            'is_manual_kipas2' => true,
            'kipas2' => false,
        ]);

        $result = $this->service->resolve($gudang, 24.0, 65.0);

        $this->assertSame(1, $result['payload']['pemanas']);
        $this->assertSame(1, $result['payload']['kipas2']);
        $this->assertTrue($result['interlock_applied']);
    }

    public function test_auto_heater_on_overrides_manual_kipas2_off_via_airflow_interlock(): void
    {
        $gudang = $this->makeGudang([
            'is_manual_pemanas' => false,
            'is_manual_kipas2' => true,
            'kipas2' => false,
        ]);

        $result = $this->service->resolve($gudang, 16.0, 65.0);

        $this->assertSame(1, $result['payload']['pemanas']);
        $this->assertSame(1, $result['payload']['kipas2']);
        $this->assertTrue($result['interlock_applied']);
    }

    public function test_manual_kipas2_can_run_independently_when_heater_is_off(): void
    {
        $gudang = $this->makeGudang([
            'is_manual_pemanas' => true,
            'pemanas' => false,
            'is_manual_kipas2' => true,
            'kipas2' => true,
        ]);

        $result = $this->service->resolve($gudang, 24.0, 65.0);

        $this->assertSame(0, $result['payload']['pemanas']);
        $this->assertSame(1, $result['payload']['kipas2']);
        $this->assertFalse($result['kipas2_locked_by_pemanas']);
        $this->assertFalse($result['interlock_applied']);
    }

    public function test_mqtt_payload_uses_integers_and_excludes_atomizer(): void
    {
        $gudang = $this->makeGudang([
            'is_manual_pemanas' => true,
            'pemanas' => true,
        ]);

        $payload = $this->service->buildMqttPayload($gudang, 24.0, 65.0, 1);

        $this->assertArrayNotHasKey('atomizer', $payload);
        $this->assertSame([
            'ventilasi' => 0,
            'kipas' => 0,
            'kipas2' => 1,
            'pemanas' => 1,
            'siren' => 1,
        ], $payload);
        $this->assertSame('{"ventilasi":0,"kipas":0,"kipas2":1,"pemanas":1,"siren":1}', json_encode($payload));
    }
}
