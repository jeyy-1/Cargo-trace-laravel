<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Ayu Kartika',
                'email' => 'admin@cargotrace.test',
                'role' => UserRole::ADMIN,
                'company' => 'CargoTrace HQ',
                'phone' => '+62 21 5550 100',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'operator@cargotrace.test',
                'role' => UserRole::OPERATOR,
                'company' => 'CargoTrace Operations Sea',
                'phone' => '+62 21 5550 201',
            ],
            [
                'name' => 'Siti Rahma',
                'email' => 'operator2@cargotrace.test',
                'role' => UserRole::OPERATOR,
                'company' => 'CargoTrace Operations Sea',
                'phone' => '+62 21 5550 202',
            ],
            [
                'name' => 'Andi Wijaya',
                'email' => 'customer@cargotrace.test',
                'role' => UserRole::CUSTOMER,
                'company' => 'PT Archipelago Electronics',
                'phone' => '+62 812 3400 1001',
            ],
            [
                'name' => 'Maya Putri',
                'email' => 'maya@cargotrace.test',
                'role' => UserRole::CUSTOMER,
                'company' => 'PT Batik Nusantara',
                'phone' => '+62 812 3400 1002',
            ],
            [
                'name' => 'Rizky Hidayat',
                'email' => 'rizky@cargotrace.test',
                'role' => UserRole::CUSTOMER,
                'company' => 'PT Garuda Machinery',
                'phone' => '+62 812 3400 1003',
            ],
            [
                'name' => 'Clara Tan',
                'email' => 'clara@cargotrace.test',
                'role' => UserRole::CUSTOMER,
                'company' => 'Straits Fresh Foods Pte Ltd',
                'phone' => '+65 6123 4401',
            ],
            [
                'name' => 'Daniel Weber',
                'email' => 'daniel@cargotrace.test',
                'role' => UserRole::CUSTOMER,
                'company' => 'Rheinwerk Automotive GmbH',
                'phone' => '+49 40 9988 220',
            ],
            [
                'name' => 'Nadia Rahman',
                'email' => 'nadia@cargotrace.test',
                'role' => UserRole::CUSTOMER,
                'company' => 'Medika Pharma Sdn Bhd',
                'phone' => '+60 3 7788 5500',
            ],
        ];

        foreach ($users as $data) {
            User::create([
                ...$data,
                'password' => 'password',
                'is_active' => true,
                'last_login_at' => now()->subHours(random_int(1, 40)),
            ]);
        }
    }
}
