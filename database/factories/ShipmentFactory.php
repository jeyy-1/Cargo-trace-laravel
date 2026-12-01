<?php

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shipment>
 */
class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        $departure = fake()->dateTimeBetween('-20 days', '+3 days');
        $arrival = (clone $departure)->modify('+'.fake()->numberBetween(8, 25).' days');

        return [
            'shipment_number' => 'SHP-'.now()->format('Ym').'-'.fake()->unique()->numerify('####'),
            'customer_id' => User::factory()->customer(),
            'carrier_id' => Carrier::factory(),
            'origin_location_id' => Location::factory(),
            'destination_location_id' => Location::factory(),
            'cargo_type' => fake()->randomElement(['general', 'electronics', 'textile', 'machinery', 'perishable']),
            'weight_kg' => fake()->randomFloat(2, 100, 18000),
            'volume_cbm' => fake()->randomFloat(3, 1, 60),
            'expected_departure' => $departure,
            'expected_arrival' => $arrival,
            'estimated_arrival' => null,
            'actual_arrival' => null,
            'current_status' => ShipmentStatus::CREATED,
            'current_latitude' => null,
            'current_longitude' => null,
            'notes' => null,
            'created_by' => User::factory()->operator(),
        ];
    }
}
