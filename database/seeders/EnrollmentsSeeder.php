<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\Timetable;
use Illuminate\Database\Seeder;

/**
 * Sample enrolments around today. Anna, the demo account, has one course of
 * every kind: under way, about to start, waiting for a decision and finished.
 */
class EnrollmentsSeeder extends Seeder
{
    /** Account, course, status and the start in weeks from now. */
    private const ENROLLMENTS = [
        ['nowak@example.com', 'Angielski w pracy', 'completed', -16],
        ['wisniewska@example.com', 'Niemiecki od podstaw', 'approved', -5],
        ['lewandowski@example.com', 'Francuski konwersacyjny', 'completed', -12],
        ['zielinski@example.com', 'Włoski w biznesie', 'approved', -2],
        ['wojcik@example.com', 'Koreański dla początkujących', 'approved', 2],
        ['nowak@example.com', 'Hiszpański dla podróżników', 'approved', -3],
        ['kaminski@example.com', 'Angielski na co dzień', 'approved', -4],
        ['kwiatkowski@example.com', 'Japoński dla biznesu', 'pending', 3],
        ['szymanska@example.com', 'Niemiecki: mieszkanie i praca', 'approved', 1],
        ['nowak@example.com', 'Portugalski dla podróżników', 'approved', 3],
        ['wozniak@example.com', 'Hiszpański na co dzień', 'pending', 2],
        ['kozlowska@example.com', 'Szwedzki dla zaawansowanych', 'approved', -1],
        ['nowak@example.com', 'Grecki dla początkujących', 'pending', 5],
        ['krol@example.com', 'Angielski akademicki', 'pending', 4],
    ];

    public function run(): void
    {
        foreach (self::ENROLLMENTS as [$email, $name, $status, $weeks]) {
            $course = Course::where('name', $name)->with('lessons')->firstOrFail();
            $start = Timetable::plan($course, $course->lessons->take(1), Timetable::now()->addWeeks($weeks))[0]['start'];
            $made = min($start->subDays(12), Timetable::now()->subHours(20));

            $enrollment = new Enrollment([
                'status' => $status,
                'lesson_date' => $start->toDateString(),
                'user_id' => User::where('email', $email)->value('id'),
                'price' => $course->price,
            ]);
            $enrollment->created_at = $enrollment->updated_at = $made;
            $enrollment->save();
            $enrollment->lessons()->attach($course->lessons->pluck('id'));
        }
    }
}
