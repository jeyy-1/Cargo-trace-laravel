<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipment_endpoints_require_authentication(): void
    {
        $this->getJson('/api/shipments')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Unauthenticated.');

        $this->postJson('/api/shipments', [])
            ->assertStatus(401);
    }

    public function test_shipment_list_is_paginated_with_filters(): void
    {
        $admin = User::factory()->admin()->create();

        Shipment::factory()->count(3)->create([
            'current_status' => 'IN_TRANSIT',
            'created_by' => $admin->id,
        ]);
        Shipment::factory()->create([
            'current_status' => 'CREATED',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/shipments?per_page=2&status=IN_TRANSIT&sort=shipment_number&direction=asc');

        $response->assertOk()
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3);

        $this->assertCount(2, $response->json('data'));
        foreach ($response->json('data') as $row) {
            $this->assertSame('IN_TRANSIT', $row['status']);
        }
    }

    public function test_customers_only_see_their_own_shipments_through_the_api(): void
    {
        $customer = User::factory()->customer()->create();
        $other = User::factory()->customer()->create();

        Shipment::factory()->create(['customer_id' => $customer->id, 'shipment_number' => 'SHP-API-0001']);
        Shipment::factory()->create(['customer_id' => $other->id, 'shipment_number' => 'SHP-API-0002']);

        $response = $this->actingAs($customer, 'sanctum')->getJson('/api/shipments');

        $response->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertSame('SHP-API-0001', $response->json('data.0.shipment_number'));
    }

    public function test_customers_cannot_read_foreign_shipments(): void
    {
        $customer = User::factory()->customer()->create();
        $foreign = Shipment::factory()->create(['customer_id' => User::factory()->customer()->create()->id]);

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/shipments/{$foreign->id}")
            ->assertForbidden();
    }

    public function test_api_creates_updates_and_archives_a_shipment(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create(['is_active' => true]);
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        $payload = [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'general',
            'weight_kg' => 900,
            'expected_departure' => now()->addDays(2)->format('Y-m-d\TH:i:s'),
            'expected_arrival' => now()->addDays(12)->format('Y-m-d\TH:i:s'),
            'items' => [
                ['description' => 'Pallets', 'quantity' => 10, 'weight_kg' => 250],
            ],
        ];

        $create = $this->actingAs($admin, 'sanctum')->postJson('/api/shipments', $payload);

        $create->assertCreated()
            ->assertJsonPath('data.status', 'CREATED')
            ->assertJsonPath('message', 'Shipment created.');

        $id = $create->json('data.id');
        $this->assertMatchesRegularExpression('/^SHP-\d{6}-\d{4}$/', $create->json('data.shipment_number'));

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/shipments/{$id}")
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.customer.id', $customer->id);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/shipments/{$id}", ['notes' => 'Updated through the API.'])
            ->assertOk()
            ->assertJsonPath('message', 'Shipment updated.');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/shipments/{$id}")
            ->assertOk();

        $this->assertSoftDeleted('shipments', ['id' => $id]);
    }

    public function test_api_validation_errors_use_the_standard_envelope(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/shipments', ['cargo_type' => 'not-a-type'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'The given data was invalid.')
            ->assertJsonStructure(['errors' => ['customer_id', 'carrier_id', 'cargo_type', 'items']]);
    }

    public function test_customers_cannot_create_shipments_through_the_api(): void
    {
        $customer = User::factory()->customer()->create();
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/shipments', [
                'customer_id' => $customer->id,
                'carrier_id' => $carrier->id,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'cargo_type' => 'general',
                'weight_kg' => 100,
                'expected_departure' => now()->addDay()->format('Y-m-d\TH:i:s'),
                'expected_arrival' => now()->addDays(5)->format('Y-m-d\TH:i:s'),
                'items' => [['description' => 'Box', 'quantity' => 1]],
            ])
            ->assertForbidden();
    }

    public function test_api_tracking_post_and_exception_flow(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::factory()->create(['created_by' => $admin->id]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/shipments/{$shipment->id}/tracking", [
                'status' => 'BOOKED',
                'event_time' => now()->subSecond()->format('Y-m-d H:i:s'),
                'location_name' => 'Origin Port',
                'description' => 'Booked through the API.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'BOOKED');

        $this->assertSame('BOOKED', $shipment->fresh()->current_status->value);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/shipments/{$shipment->id}/tracking", [
                'status' => 'DELIVERED',
                'event_time' => now()->format('Y-m-d H:i:s'),
                'location_name' => 'Origin Port',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['status']]);
    }
}
