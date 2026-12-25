<?php

namespace Database\Seeders;

use App\Models\Teacher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TeachersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        Teacher::insert([
            [
                'name' => 'Pan Kowalski',
                'email' => 'kowalski@example.com',
                'phone' => '000-000-001',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Pani Nowak',
                'email' => 'nowak@example.com',
                'phone' => '000-000-002',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'dr Wiśniewski',
                'email' => 'wisniewski@example.com',
                'phone' => '000-000-003',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'prof. Zieliński',
                'email' => 'zielinski@example.com',
                'phone' => '000-000-004',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Pani Wójcik',
                'email' => 'wojcik@example.com',
                'phone' => '000-000-005',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'dr Kamiński',
                'email' => 'kaminski@example.com',
                'phone' => '000-000-006',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Pani Lewandowska',
                'email' => 'lewandowska@example.com',
                'phone' => '000-000-007',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Pan Kwiatkowski',
                'email' => 'kwiatkowski@example.com',
                'phone' => '000-000-008',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'dr Szymański',
                'email' => 'szymanski@example.com',
                'phone' => '000-000-009',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'prof. Woźniak',
                'email' => 'wozniak@example.com',
                'phone' => '000-000-010',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Pani Kozłowska',
                'email' => 'kozlowska@example.com',
                'phone' => '000-000-011',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Pani Król',
                'email' => 'krol@example.com',
                'phone' => '000-000-012',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Pan Tomaszewski',
                'email' => 'tomaszewski@example.com',
                'phone' => '000-000-013',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
