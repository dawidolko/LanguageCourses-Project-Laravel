<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;

class HomeController extends Controller
{
    public function index()
    {
        $courses = Course::with('teacher')->withCount('lessons')->inRandomOrder()->limit(6)->get();
        $stats = [
            'courses' => Course::count(),
            'lessons' => Lesson::count(),
            'teachers' => Course::distinct()->count('teacher_id'),
        ];

        return view('home', compact('courses', 'stats'));
    }

    public function regulamin()
    {
        return view('regulamin'); 
    }
}
