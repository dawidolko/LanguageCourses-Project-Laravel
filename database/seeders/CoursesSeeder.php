<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * The courses of the sample catalogue. "path" is the flag of the language: it
 * is what a course shows when its photograph is missing.
 */
class CoursesSeeder extends Seeder
{
    private const FLAGS = [
        'Angielski' => 'english', 'Arabski' => 'arabic', 'Chiński' => 'mandarin', 'Francuski' => 'french', 'Grecki' => 'greek',
        'Hiszpański' => 'spanish', 'Japoński' => 'japanese', 'Koreański' => 'korean', 'Niderlandzki' => 'dutch', 'Niemiecki' => 'german',
        'Portugalski' => 'portuguese', 'Rosyjski' => 'russian', 'Szwedzki' => 'swedish', 'Turecki' => 'turkish', 'Włoski' => 'italian',
    ];

    public function run(): void
    {
        foreach ((require database_path('data/catalogue.php'))['courses'] as $course) {
            Course::create(Arr::only($course, ['name', 'description', 'language', 'level', 'price', 'photo', 'outcomes', 'phrases']) + [
                'teacher_id' => $course['teacher'],
                'lesson_days' => $course['days'],
                'lesson_time' => $course['time'],
                'placement_hint' => $course['hint'],
                'path' => 'courses/'.self::FLAGS[$course['language']].'.jpg',
            ]);
        }
    }
}
