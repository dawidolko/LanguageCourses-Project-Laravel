<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Database\Seeder;

/**
 * The programme of every sample course, in the order it is taught.
 */
class LessonsSeeder extends Seeder
{
    public function run(): void
    {
        $ids = Course::pluck('id', 'name');
        $rows = [];
        foreach ((require database_path('data/catalogue.php'))['courses'] as $course) {
            foreach ($course['lessons'] as $title => $description) {
                $rows[] = [
                    'title' => $title,
                    'description' => $description,
                    'minutes' => $course['minutes'],
                    'course_id' => $ids[$course['name']],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            Lesson::insert($chunk);
        }
    }
}
