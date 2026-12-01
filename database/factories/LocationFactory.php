<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        $ports = [
            ['Tanjung Priok Port', 'Jakarta', 'Indonesia', 'ID', -6.1035, 106.8862],
            ['Port of Singapore', 'Singapore', 'Singapore', 'SG', 1.2644, 103.8401],
            ['Port of Rotterdam', 'Rotterdam', 'Netherlands', 'NL', 51.9490, 4.1406],
            ['Port of Hamburg', 'Hamburg', 'Germany', 'DE', 53.5410, 9.9280],
            ['Port of Antwerp', 'Antwerp', 'Belgium', 'BE', 51.2630, 4.4025],
        ];

        $port = fake()->randomElement($ports);

        return [
            'name' => $port[0],
            'code' => strtoupper(fake()->unique()->bothify('LOC-???##')),
            'type' => 'port',
            'city' => $port[1],
            'country' => $port[2],
            'country_code' => $port[3],
            'latitude' => $port[4],
            'longitude' => $port[5],
            'timezone' => 'UTC',
        ];
    }
}
