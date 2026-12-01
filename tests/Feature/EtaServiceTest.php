<?php

namespace Tests\Feature;

use App\Enums\DelayTier;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Services\EtaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    use RefreshDatabase;

    private EtaService $eta;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-01 12:00:00');
        $this->eta = app(EtaService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_arriving_within_the_window_is_on_time(): void
    {
        $shipment = Shipment::factory()->create([
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'expected_arrival' => now(),
            'estimated_arrival' => now()->subHours(2),
        ]);

        $result = $this->eta->analyze($shipment);

        $this->assertFalse($result['delayed']);
        $this->assertSame(DelayTier::ON_TIME, $result['tier']);
        $this->assertSame(-2.0, $result['delay_hours']);
        $this->assertTrue($result['within_ontime_threshold']);
    }

    public function test_small_delay_is_low_tier(): void
    {
        $shipment = Shipment::factory()->create([
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'expected_arrival' => now(),
            'estimated_arrival' => now()->addHours(3),
        ]);

        $result = $this->eta->analyze($shipment);

        $this->assertTrue($result['delayed']);
        $this->assertSame(DelayTier::LOW, $result['tier']);
        $this->assertSame(3.0, $result['delay_hours']);
        $this->assertTrue($result['has_eta']);
    }

    public function test_medium_and_high_tiers_follow_the_configured_thresholds(): void
    {
        $medium = Shipment::factory()->create([
            'expected_arrival' => now(),
            'estimated_arrival' => now()->addHours(10),
        ]);
        $high = Shipment::factory()->create([
            'expected_arrival' => now(),
            'estimated_arrival' => now()->addHours(30),
        ]);

        $this->assertSame(DelayTier::MEDIUM, $this->eta->analyze($medium)['tier']);
        $this->assertSame(DelayTier::HIGH, $this->eta->analyze($high)['tier']);
        $this->assertTrue($this->eta->analyze($medium)['within_ontime_threshold'], '10h late is inside the 12h tolerance.');
        $this->assertFalse($this->eta->analyze($high)['within_ontime_threshold']);
    }

    public function test_actual_arrival_takes_priority_over_the_estimate(): void
    {
        $shipment = Shipment::factory()->create([
            'current_status' => ShipmentStatus::DELIVERED,
            'expected_arrival' => now(),
            'estimated_arrival' => now()->addHours(20),
            'actual_arrival' => now()->addHours(5),
        ]);

        $result = $this->eta->analyze($shipment);

        $this->assertSame(5.0, $result['delay_hours']);
        $this->assertSame(DelayTier::LOW, $result['tier']);
        $this->assertStringContainsString('Delivered', $result['reason']);
    }

    public function test_undelivered_shipments_without_eta_are_measured_against_now(): void
    {
        $shipment = Shipment::factory()->create([
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'expected_arrival' => now()->subHours(30),
            'estimated_arrival' => null,
            'actual_arrival' => null,
        ]);

        $result = $this->eta->analyze($shipment);

        $this->assertTrue($result['delayed']);
        $this->assertFalse($result['has_eta']);
        $this->assertSame(30.0, $result['delay_hours']);
        $this->assertSame(DelayTier::HIGH, $result['tier']);
    }

    public function test_delivered_shipment_without_any_arrival_reference_is_unknown(): void
    {
        $shipment = Shipment::factory()->create([
            'current_status' => ShipmentStatus::DELIVERED,
            'expected_arrival' => now(),
            'estimated_arrival' => null,
            'actual_arrival' => null,
        ]);

        $result = $this->eta->analyze($shipment);

        $this->assertFalse($result['delayed']);
        $this->assertNull($result['delay_hours']);
        $this->assertSame(DelayTier::UNKNOWN, $result['tier']);
    }

    public function test_delayed_and_on_time_scopes_use_the_database_clock(): void
    {
        Shipment::factory()->create([
            'expected_arrival' => now()->subDay(),
            'estimated_arrival' => now(),
        ]);
        Shipment::factory()->create([
            'expected_arrival' => now()->addWeek(),
            'estimated_arrival' => now()->addDays(3),
        ]);

        $this->assertSame(1, Shipment::query()->delayed()->count());
        $this->assertSame(1, Shipment::query()->onTime()->count());
    }
}
