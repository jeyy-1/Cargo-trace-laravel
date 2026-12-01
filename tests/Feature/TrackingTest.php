<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->operator()->create();
    }

    private function shipmentWithHistory(ShipmentStatus $status = ShipmentStatus::CREATED): Shipment
    {
        $shipment = Shipment::factory()->create([
            'current_status' => $status,
            'created_by' => $this->operator->id,
            'actual_arrival' => $status === ShipmentStatus::DELIVERED ? now()->subHour() : null,
        ]);

        TrackingEvent::factory()->create([
            'shipment_id' => $shipment->id,
            'status' => $status,
            'location_name' => 'Origin Port',
            'event_time' => now()->subHours(2),
            'created_by' => $this->operator->id,
        ]);

        return $shipment;
    }

    public function test_operator_can_append_a_valid_tracking_event(): void
    {
        $shipment = $this->shipmentWithHistory();

        $response = $this->actingAs($this->operator)->post(route('shipments.tracking', $shipment), [
            'status' => 'BOOKED',
            'event_time' => now()->format('Y-m-d H:i:s'),
            'location_name' => 'Origin Port',
            'description' => 'Space confirmed.',
        ]);

        $response->assertRedirect(route('shipments.show', $shipment));

        $shipment->refresh();
        $this->assertSame(ShipmentStatus::BOOKED, $shipment->current_status);
        $this->assertSame(2, $shipment->trackingEvents()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'tracking.created']);
        $this->assertDatabaseHas('notifications', ['shipment_id' => $shipment->id]);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $shipment = $this->shipmentWithHistory();

        $response = $this->actingAs($this->operator)
            ->from(route('shipments.show', $shipment))
            ->post(route('shipments.tracking', $shipment), [
                'status' => 'IN_TRANSIT',
                'event_time' => now()->format('Y-m-d H:i:s'),
                'location_name' => 'Origin Port',
            ]);

        $response->assertSessionHasErrors(['status' => 'Invalid transition CREATED → IN_TRANSIT. Allowed next status: BOOKED.']);
        $this->assertSame(ShipmentStatus::CREATED, $shipment->fresh()->current_status);
        $this->assertSame(1, $shipment->trackingEvents()->count());
    }

    public function test_event_time_can_never_go_backwards(): void
    {
        $shipment = $this->shipmentWithHistory();

        $response = $this->actingAs($this->operator)
            ->from(route('shipments.show', $shipment))
            ->post(route('shipments.tracking', $shipment), [
                'status' => 'BOOKED',
                'event_time' => now()->subHours(3)->format('Y-m-d H:i:s'),
                'location_name' => 'Origin Port',
            ]);

        $response->assertSessionHasErrors('event_time');
        $this->assertSame(1, $shipment->trackingEvents()->count());
    }

    public function test_a_status_change_must_happen_after_the_latest_event(): void
    {
        $shipment = $this->shipmentWithHistory();

        $response = $this->actingAs($this->operator)
            ->from(route('shipments.show', $shipment))
            ->post(route('shipments.tracking', $shipment), [
                'status' => 'BOOKED',
                'event_time' => now()->subHours(2)->format('Y-m-d H:i:s'),
                'location_name' => 'Origin Port',
            ]);

        $response->assertSessionHasErrors('event_time');
        $this->assertStringContainsString('must happen after', session('errors')->first('event_time'));
        $this->assertSame(1, $shipment->trackingEvents()->count());
    }

    public function test_delivered_is_a_terminal_state(): void
    {
        $shipment = $this->shipmentWithHistory(ShipmentStatus::DELIVERED);

        $response = $this->actingAs($this->operator)
            ->from(route('shipments.show', $shipment))
            ->post(route('shipments.tracking', $shipment), [
                'status' => 'IN_TRANSIT',
                'event_time' => now()->format('Y-m-d H:i:s'),
                'location_name' => 'Origin Port',
            ]);

        $response->assertSessionHasErrors(['status' => 'This shipment is already delivered. The lifecycle is final.']);
        $this->assertSame(1, $shipment->trackingEvents()->count());
    }

    public function test_waypoint_events_do_not_need_a_status_change(): void
    {
        $shipment = $this->shipmentWithHistory(ShipmentStatus::IN_TRANSIT);

        $this->actingAs($this->operator)->post(route('shipments.tracking', $shipment), [
            'status' => 'IN_TRANSIT',
            'event_time' => now()->format('Y-m-d H:i:s'),
            'location_name' => 'Suez Canal Anchorage',
            'latitude' => 31.2,
            'longitude' => 32.3,
            'description' => 'Waiting for the convoy slot.',
        ])->assertRedirect(route('shipments.show', $shipment));

        $this->assertSame(2, $shipment->trackingEvents()->count());
        $this->assertSame(31.2, (float) $shipment->fresh()->current_latitude);
        $this->assertEqualsWithDelta(32.3, (float) $shipment->fresh()->current_longitude, 0.0001);
    }

    public function test_customers_cannot_record_tracking_events(): void
    {
        $shipment = $this->shipmentWithHistory();
        $customer = User::query()->findOrFail($shipment->customer_id);

        $this->actingAs($customer)
            ->post(route('shipments.tracking', $shipment), [
                'status' => 'BOOKED',
                'event_time' => now()->format('Y-m-d H:i:s'),
                'location_name' => 'Origin Port',
            ])
            ->assertForbidden();

        $this->assertSame(1, $shipment->trackingEvents()->count());
    }

    public function test_api_tracking_history_is_chronological_and_append_only(): void
    {
        $shipment = $this->shipmentWithHistory();
        $admin = User::factory()->admin()->create();

        TrackingEvent::factory()->create([
            'shipment_id' => $shipment->id,
            'status' => ShipmentStatus::BOOKED,
            'event_time' => now()->subHour(),
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/shipments/{$shipment->id}/tracking");

        $response->assertOk()
            ->assertJsonPath('meta.events_count', 2)
            ->assertJsonPath('meta.current_status', 'CREATED');

        $times = collect($response->json('data'))->pluck('event_time')->all();
        $sorted = $times;
        sort($sorted);
        $this->assertSame($sorted, $times, 'Tracking history must be ordered oldest first.');
    }
}
