<?php

namespace Tests\Feature;

use App\Models\Gudang;
use App\Models\LogLingkungan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PhpMqtt\Client\Contracts\MqttClient;
use PhpMqtt\Client\Facades\MQTT;
use Tests\TestCase;

class GudangControlTest extends TestCase
{
    use RefreshDatabase;

    private function createMandor(): User
    {
        return User::forceCreate([
            'name' => 'Mandor Test',
            'email' => 'mandor-test@example.com',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'role' => User::ROLE_MANDOR,
            'is_active' => true,
        ]);
    }

    private function createOwner(): User
    {
        return User::forceCreate([
            'name' => 'Owner Test',
            'email' => 'owner-test@example.com',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'role' => User::ROLE_OWNER,
            'is_active' => true,
        ]);
    }

    public function test_mandor_can_view_kontrol_page_with_relay_controls(): void
    {
        $mandor = $this->createMandor();
        $gudang = Gudang::create([
            'nama' => 'Gudang Tembakau 1',
            'kode' => 'gdg01',
            'is_active' => true,
            'min_suhu' => 20,
            'max_suhu' => 28,
            'min_kelembaban' => 60,
            'max_kelembaban' => 70,
        ]);

        LogLingkungan::create([
            'gudang_id' => $gudang->id,
            'suhu' => 18.0,
            'kelembaban' => 65.0,
        ]);

        $response = $this->actingAs($mandor)->get(route('kontrol.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('kontrol/Index')
            ->has('gudangList', 1)
            ->where('gudangList.0.kipas2', false)
            ->where('gudangList.0.pemanas', false)
            ->where('gudangList.0.is_manual_kipas2', false)
            ->where('gudangList.0.is_manual_pemanas', false)
            ->where('gudangList.0.effective_controls.pemanas', true)
            ->where('gudangList.0.effective_controls.kipas2', true)
            ->where('gudangList.0.effective_controls.kipas2_locked_by_pemanas', true)
        );
    }

    public function test_mandor_can_view_monitoring_page_with_relay_status(): void
    {
        $mandor = $this->createMandor();
        Gudang::create([
            'nama' => 'Gudang Tembakau 1',
            'kode' => 'gdg01',
            'is_active' => true,
            'is_manual_pemanas' => true,
            'pemanas' => true,
            'is_manual_kipas2' => true,
            'kipas2' => true,
        ]);

        $response = $this->actingAs($mandor)->get(route('monitoring.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('monitoring/Index')
            ->has('gudangList', 1)
            ->where('gudangList.0.effective_controls.pemanas', true)
            ->where('gudangList.0.effective_controls.kipas2', true)
            ->where('gudangList.0.effective_controls.kipas2_locked_by_pemanas', true)
        );
    }

    public function test_updating_controls_enforces_heater_kipas2_interlock_and_publishes_mqtt(): void
    {
        $mandor = $this->createMandor();
        $gudang = Gudang::create([
            'nama' => 'Gudang Tembakau 1',
            'kode' => 'gdg01',
            'is_active' => true,
            'min_suhu' => 20,
            'max_suhu' => 28,
            'min_kelembaban' => 60,
            'max_kelembaban' => 70,
        ]);

        LogLingkungan::create([
            'gudang_id' => $gudang->id,
            'suhu' => 24.0,
            'kelembaban' => 65.0,
        ]);

        $publishedTopic = null;
        $publishedPayload = null;

        $mockClient = Mockery::mock(MqttClient::class);
        $mockClient->shouldReceive('publish')
            ->once()
            ->andReturnUsing(function (string $topic, string $message) use (&$publishedTopic, &$publishedPayload) {
                $publishedTopic = $topic;
                $publishedPayload = json_decode($message, true);
            });

        MQTT::shouldReceive('connection')->once()->andReturn($mockClient);

        $response = $this->actingAs($mandor)->post(route('monitoring.update-controls'), [
            'gudang_id' => $gudang->id,
            'ventilasi' => 40,
            'kipas' => 60,
            'kipas2' => false,
            'pemanas' => true,
            'alarm' => true,
            'is_manual_ventilasi' => true,
            'is_manual_kipas' => true,
            'is_manual_kipas2' => true,
            'is_manual_pemanas' => true,
        ]);

        $response->assertRedirect();

        $gudang->refresh();
        $this->assertTrue($gudang->pemanas);
        $this->assertTrue($gudang->kipas2);
        $this->assertTrue($gudang->is_manual_pemanas);
        $this->assertTrue($gudang->is_manual_kipas2);

        $this->assertSame('gudang/gdg01/kontrol', $publishedTopic);
        $this->assertSame([
            'ventilasi' => 40,
            'kipas' => 60,
            'kipas2' => 1,
            'pemanas' => 1,
        ], $publishedPayload);
    }

    public function test_owner_cannot_update_controls(): void
    {
        $owner = $this->createOwner();
        $gudang = Gudang::create([
            'nama' => 'Gudang Tembakau 1',
            'kode' => 'gdg01',
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->postJson(route('monitoring.update-controls'), [
            'gudang_id' => $gudang->id,
            'ventilasi' => 0,
            'kipas' => 0,
            'kipas2' => false,
            'pemanas' => false,
            'alarm' => false,
            'is_manual_ventilasi' => false,
            'is_manual_kipas' => false,
            'is_manual_kipas2' => false,
            'is_manual_pemanas' => false,
        ]);

        $response->assertForbidden();
    }
}
