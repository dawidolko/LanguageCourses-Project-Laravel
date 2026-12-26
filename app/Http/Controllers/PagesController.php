<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Teacher;
use App\Support\Levels;

/**
 * The reading pages: the levels, the teachers, the phrasebook made of the
 * phrases of the courses, and the authors of the photographs.
 */
class PagesController extends Controller
{
    public function levels()
    {
        $courses = Course::query()->forList()->whereNotNull('level')->orderBy('name')->limit(200)->get()->groupBy('level');

        return view('pages.levels', ['levels' => Levels::ALL, 'courses' => $courses]);
    }

    public function teachers()
    {
        $teachers = Teacher::has('courses')->with(['courses' => fn ($courses) => $courses->forList()->orderBy('level')->orderBy('name')])
            ->orderBy('id')->paginate(20);

        return view('pages.teachers', compact('teachers'));
    }

    public function phrases()
    {
        $languages = Course::whereNotNull('phrases')->orderBy('language')->orderBy('level')->orderBy('id')->limit(200)
            ->get(['id', 'name', 'language', 'level', 'phrases'])->filter(fn (Course $course) => $course->phrases)->groupBy('language');

        return view('pages.phrases', compact('languages'));
    }

    public function credits()
    {
        return view('pages.credits', ['photos' => config('photos')]);
    }
}
