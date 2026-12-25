<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;

class CoursesController extends Controller
{
    public function index(Request $request)
    {
        $query = Course::with('teacher')->withCount('lessons');

        /* An address can also carry name[]=…: anything that is not text is no filter. */
        $name = is_string($request->query('name')) ? trim($request->query('name')) : '';
        $language = is_string($request->query('language')) ? $request->query('language') : '';

        if ($name !== '') {
            $query->whereRaw("name like ? escape '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($name, 0, 100)).'%']);
        }

        if ($language !== '') {
            $query->where('language', $language);
        }

        $courses = $query->paginate(10);

        $languages = Course::distinct()->orderBy('language')->pluck('language');

        return view('courses.index', compact('courses', 'languages', 'name', 'language'));
    }

    public function show($id)
    {
        $course = Course::findOrFail($id);
        $lessons = $course->lessons;
        $teacher = $course->teacher;
        return view('courses.show', compact('course', 'lessons', 'teacher'));
    }
}
