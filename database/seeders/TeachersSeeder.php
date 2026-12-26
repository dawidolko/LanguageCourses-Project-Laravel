<?php

namespace Database\Seeders;

use App\Models\Teacher;
use Illuminate\Database\Seeder;

/**
 * The teachers of the sample catalogue. The phone numbers cannot belong to
 * anybody.
 */
class TeachersSeeder extends Seeder
{
    public function run(): void
    {
        foreach ((require database_path('data/catalogue.php'))['teachers'] as $index => [$name, $email, $bio]) {
            Teacher::create(['name' => $name, 'email' => $email, 'phone' => sprintf('000-000-%03d', $index + 1), 'bio' => $bio]);
        }
    }
}
