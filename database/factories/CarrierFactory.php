<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Carrier>
 */
class CarrierFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company().' Shipping';

        return [
            'name' => $name,
            'code' => strtoupper(Str::random(3)).fake()->unique()->numerify('###'),
            'contact_person' => fake()->name(),
            'contact_email' => fake()->companyEmail(),
            'contact_phone' => fake()->numerify('+62 21 #### ####'),
            'tracking_url' => null,
            'is_active' => true,
        ];
    }
}
