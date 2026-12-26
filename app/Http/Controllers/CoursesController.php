<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Support\CourseFilters;
use App\Support\Levels;
use App\Support\Timetable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The catalogue with its filters and the page of one course.
 */
class CoursesController extends Controller
{
    public function index(Request $request)
    {
        $filters = CourseFilters::from($request);
        $courses = Course::query()->forList()->filtered($filters)->paginate(10);
        $languages = Course::distinct()->orderBy('language')->pluck('language');

        return view('courses.index', compact('courses', 'languages', 'filters'));
    }

    public function show(Request $request, $id)
    {
        $course = Course::with('teacher')->findOrFail($id);
        $lessons = $course->lessons;
        $teacher = $course->teacher;
        $starts = Timetable::starts($course);
        $chosen = is_string($request->query('termin')) ? $request->query('termin') : null;
        $enrollment = $request->user()?->enrollments()->open()->toCourse($course->id)->latest('id')->first();
        $related = $this->related($course);

        return view('courses.show', compact('course', 'lessons', 'teacher', 'starts', 'chosen', 'enrollment', 'related'));
    }

    /**
     * Three courses to look at next: the same language first, from the nearest level up, then the same level in
     * another language.
     *
     * @return Collection<int, Course>
     */
    private function related(Course $course): Collection
    {
        $same = Course::query()->forList()->where('language', $course->language)->whereKeyNot($course->id)->limit(20)->get()
            ->sortBy(fn (Course $other) => [Levels::distance($course->level, $other->level), $other->level < $course->level, $other->id]);
        $level = $same->count() >= 3 || ! $course->level ? collect() : Course::query()->forList()
            ->where('level', $course->level)->where('language', '!=', $course->language)->orderBy('id')->limit(3)->get();

        return $same->concat($level)->take(3)->values();
    }
}
