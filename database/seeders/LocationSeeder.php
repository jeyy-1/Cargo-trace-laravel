<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            // Southeast Asia
            ['IDJKT', 'Tanjung Priok Port', 'port', 'Jakarta', 'Indonesia', 'ID', -6.1035, 106.8862, 'Asia/Jakarta'],
            ['IDSUB', 'Tanjung Perak Port', 'port', 'Surabaya', 'Indonesia', 'ID', -7.2046, 112.7350, 'Asia/Jakarta'],
            ['SGSIN', 'Port of Singapore', 'port', 'Singapore', 'Singapore', 'SG', 1.2644, 103.8401, 'Asia/Singapore'],
            ['MYPKG', 'Port Klang', 'port', 'Klang', 'Malaysia', 'MY', 3.0000, 101.3925, 'Asia/Kuala_Lumpur'],
            ['VNSGN', 'Cat Lai Port', 'port', 'Ho Chi Minh City', 'Vietnam', 'VN', 10.7593, 106.7582, 'Asia/Ho_Chi_Minh'],
            ['LKCMB', 'Port of Colombo', 'port', 'Colombo', 'Sri Lanka', 'LK', 6.9538, 79.8494, 'Asia/Colombo'],
            // Waypoint
            ['EGSZZ', 'Suez Canal Anchorage', 'port', 'Port Said', 'Egypt', 'EG', 31.2599, 32.3019, 'Africa/Cairo'],
            // Europe
            ['NLRTM', 'Port of Rotterdam', 'port', 'Rotterdam', 'Netherlands', 'NL', 51.9490, 4.1406, 'Europe/Amsterdam'],
            ['DEHAM', 'Port of Hamburg', 'port', 'Hamburg', 'Germany', 'DE', 53.5410, 9.9280, 'Europe/Berlin'],
            ['BEANR', 'Port of Antwerp', 'port', 'Antwerp', 'Belgium', 'BE', 51.2630, 4.4025, 'Europe/Brussels'],
            ['ESVLC', 'Port of Valencia', 'port', 'Valencia', 'Spain', 'ES', 39.4421, -0.3166, 'Europe/Madrid'],
            ['ESALG', 'Port of Algeciras', 'port', 'Algeciras', 'Spain', 'ES', 36.1376, -5.4398, 'Europe/Madrid'],
            ['ITGOA', 'Port of Genoa', 'port', 'Genoa', 'Italy', 'IT', 44.4048, 8.9221, 'Europe/Rome'],
            ['FRLEH', 'Port of Le Havre', 'port', 'Le Havre', 'France', 'FR', 49.4844, 0.1050, 'Europe/Paris'],
            // Inland hubs
            ['SGSIN-WH', 'Jurong Logistics Hub', 'warehouse', 'Singapore', 'Singapore', 'SG', 1.3267, 103.7072, 'Asia/Singapore'],
            ['NLRTM-WH', 'Waalhaven Distribution Centre', 'warehouse', 'Rotterdam', 'Netherlands', 'NL', 51.8836, 4.4260, 'Europe/Amsterdam'],
        ];

        foreach ($locations as [$code, $name, $type, $city, $country, $countryCode, $lat, $lng, $timezone]) {
            Location::create([
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'city' => $city,
                'country' => $country,
                'country_code' => $countryCode,
                'latitude' => $lat,
                'longitude' => $lng,
                'timezone' => $timezone,
            ]);
        }
    }
}
