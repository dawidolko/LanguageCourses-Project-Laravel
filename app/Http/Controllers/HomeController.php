<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Support\Levels;
use App\Support\PlacementTest;
use App\Support\Timetable;

/**
 * The home page and the terms. The nearest starts are counted from the rhythm
 * of every course, so the list is never out of date.
 */
class HomeController extends Controller
{
    public function index()
    {
        $languages = Course::query()->orderBy('language')->orderBy('level')->limit(500)->get(['id', 'language', 'level'])->groupBy('language')
            ->map(fn ($courses) => ['count' => $courses->count(), 'levels' => $courses->pluck('level')->filter()->unique()->values()]);
        $starting = Course::query()->forList()->whereNotNull('lesson_days')->limit(200)->get()
            ->map(fn (Course $course) => ['course' => $course, 'start' => Timetable::starts($course, 1)[0] ?? null])
            ->filter(fn (array $item) => $item['start'])->sortBy(fn (array $item) => $item['start']->getTimestamp())->take(6)->values();

        return view('home', [
            'languages' => $languages,
            'levels' => Levels::ALL,
            'starting' => $starting,
            'example' => Course::with(['lessons', 'teacher'])->whereNotNull('photo')->where('level', 'A1')->has('lessons', '>=', 3)
                ->whereKeyNot($starting->first()['course']->id ?? 0)->orderByDesc('id')->first(),
            'question' => PlacementTest::questions('angielski')[3],
            'stats' => [
                'courses' => Course::count(),
                'lessons' => Lesson::count(),
                'teachers' => Course::distinct()->count('teacher_id'),
            ],
        ]);
    }

    public function regulamin()
    {
        return view('regulamin');
    }
}
