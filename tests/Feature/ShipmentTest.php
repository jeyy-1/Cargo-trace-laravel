<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private User $customer;

    private Carrier $carrier;

    private Location $origin;

    private Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->operator()->create();
        $this->customer = User::factory()->customer()->create();
        $this->carrier = Carrier::factory()->create(['is_active' => true]);
        $this->origin = Location::factory()->create(['name' => 'Origin Port', 'code' => 'ORG']);
        $this->destination = Location::factory()->create(['name' => 'Destination Port', 'code' => 'DST']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'electronics',
            'weight_kg' => 1200.5,
            'volume_cbm' => 8.4,
            'expected_departure' => now()->addDay()->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'estimated_arrival' => now()->addDays(11)->format('Y-m-d H:i:s'),
            'notes' => 'Handle with care.',
            'items' => [
                ['description' => 'Laptop docks', 'quantity' => 5, 'weight_kg' => 30, 'declared_value_usd' => 2500],
            ],
        ], $overrides);
    }

    public function test_operator_can_create_a_shipment_with_items(): void
    {
        $response = $this->actingAs($this->operator)
            ->post(route('shipments.store'), $this->payload());

        $shipment = Shipment::query()->firstOrFail();

        $response->assertRedirect(route('shipments.show', $shipment));

        $this->assertSame(ShipmentStatus::CREATED, $shipment->current_status);
        $this->assertMatchesRegularExpression('/^SHP-\d{6}-\d{4}$/', $shipment->shipment_number);
        $this->assertSame(1, $shipment->items()->count());
        $this->assertSame(1, TrackingEvent::query()->where('shipment_id', $shipment->id)->count());

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'shipment_id' => $shipment->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'shipment.created',
            'user_id' => $this->operator->id,
        ]);
    }

    public function test_shipment_creation_requires_at_least_one_item(): void
    {
        $response = $this->actingAs($this->operator)
            ->from(route('shipments.create'))
            ->post(route('shipments.store'), $this->payload(['items' => []]));

        $response->assertSessionHasErrors('items');
        $this->assertSame(0, Shipment::query()->count());
    }

    public function test_shipment_creation_validates_route_dates(): void
    {
        $response = $this->actingAs($this->operator)
            ->from(route('shipments.create'))
            ->post(route('shipments.store'), $this->payload([
                'expected_arrival' => now()->subDay()->format('Y-m-d H:i:s'),
            ]));

        $response->assertSessionHasErrors('expected_arrival');
        $this->assertSame(0, Shipment::query()->count());
    }

    public function test_status_cannot_be_mass_assigned_on_create(): void
    {
        $this->actingAs($this->operator)
            ->post(route('shipments.store'), $this->payload([
                'status' => 'DELIVERED',
                'current_status' => 'DELIVERED',
            ]));

        $this->assertSame(ShipmentStatus::CREATED, Shipment::query()->firstOrFail()->current_status);
    }

    public function test_customers_cannot_create_shipments(): void
    {
        $this->actingAs($this->customer)
            ->post(route('shipments.store'), $this->payload())
            ->assertForbidden();

        $this->assertSame(0, Shipment::query()->count());
    }

    public function test_customers_only_see_their_own_shipments(): void
    {
        $otherCustomer = User::factory()->customer()->create();

        $own = Shipment::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->operator->id,
            'shipment_number' => 'SHP-TEST-0001',
        ]);
        $foreign = Shipment::factory()->create([
            'customer_id' => $otherCustomer->id,
            'created_by' => $this->operator->id,
            'shipment_number' => 'SHP-TEST-0002',
        ]);

        $this->actingAs($this->customer)
            ->get(route('shipments.index'))
            ->assertOk()
            ->assertSee('SHP-TEST-0001')
            ->assertDontSee('SHP-TEST-0002');

        $this->actingAs($this->customer)
            ->get(route('shipments.show', $own))
            ->assertOk();

        $this->actingAs($this->customer)
            ->get(route('shipments.show', $foreign))
            ->assertForbidden();
    }

    public function test_only_admins_can_archive_shipments(): void
    {
        $shipment = Shipment::factory()->create(['created_by' => $this->operator->id]);

        $this->actingAs($this->operator)
            ->delete(route('shipments.destroy', $shipment))
            ->assertForbidden();

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('shipments.destroy', $shipment))
            ->assertRedirect(route('shipments.index'));

        $this->assertSoftDeleted('shipments', ['id' => $shipment->id]);
    }
}
