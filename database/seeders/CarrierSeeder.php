<?php

namespace Database\Seeders;

use App\Models\Carrier;
use Illuminate\Database\Seeder;

class CarrierSeeder extends Seeder
{
    public function run(): void
    {
        $carriers = [
            [
                'name' => 'Nusantara Ocean Lines',
                'code' => 'NOL',
                'contact_person' => 'Hendra Gunawan',
                'contact_email' => 'ops@nusantaraocean.test',
                'contact_phone' => '+62 21 2930 8811',
                'tracking_url' => 'https://tracking.nusantaraocean.test',
                'is_active' => true,
            ],
            [
                'name' => 'Meridian Freight',
                'code' => 'MFR',
                'contact_person' => 'Leonard Chua',
                'contact_email' => 'control@meridianfreight.test',
                'contact_phone' => '+65 6221 7744',
                'tracking_url' => 'https://track.meridianfreight.test',
                'is_active' => true,
            ],
            [
                'name' => 'StraitsLink Shipping',
                'code' => 'SLS',
                'contact_person' => 'Farah Aziz',
                'contact_email' => 'desk@straitslink.test',
                'contact_phone' => '+60 3 5510 2200',
                'tracking_url' => null,
                'is_active' => true,
            ],
            [
                'name' => 'EuroBridge Logistics',
                'code' => 'EBL',
                'contact_person' => 'Jan de Vries',
                'contact_email' => 'operations@eurobridge.test',
                'contact_phone' => '+31 10 412 8890',
                'tracking_url' => 'https://my.eurobridge.test/track',
                'is_active' => true,
            ],
        ];

        foreach ($carriers as $carrier) {
            Carrier::create($carrier);
        }
    }
}
