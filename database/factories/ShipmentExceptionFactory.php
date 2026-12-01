<?php

namespace Database\Factories;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShipmentException>
 */
class ShipmentExceptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'type' => fake()->randomElement(ExceptionType::cases()),
            'severity' => ExceptionSeverity::MEDIUM,
            'status' => ExceptionStatus::OPEN,
            'description' => fake()->sentence(12),
            'detected_at' => now()->subHours(fake()->numberBetween(1, 72)),
            'resolved_at' => null,
            'reported_by' => User::factory()->operator(),
            'resolved_by' => null,
            'resolution_notes' => null,
        ];
    }
}
