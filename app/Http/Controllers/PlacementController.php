<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Support\Levels;
use App\Support\PlacementTest;
use Illuminate\Http\Request;

/**
 * The placement test: a choice of language, the questions and the result with
 * courses to start with. Everything is a GET, nothing is saved.
 */
class PlacementController extends Controller
{
    public function index()
    {
        return view('placement.index', ['tests' => PlacementTest::languages()]);
    }

    public function show(Request $request, string $slug)
    {
        $language = PlacementTest::languages()[$slug] ?? abort(404);

        return view('placement.show', [
            'slug' => $slug,
            'language' => $language,
            'questions' => PlacementTest::questions($slug),
            'answers' => PlacementTest::answers($slug, $request->query()),
        ]);
    }

    public function result(Request $request, string $slug)
    {
        $language = PlacementTest::languages()[$slug] ?? abort(404);
        $answers = PlacementTest::answers($slug, $request->query());
        if ($answers === []) {
            return redirect()->route('placement.show', $slug)->with('error', 'Zaznacz przynajmniej jedną odpowiedź.');
        }

        $result = PlacementTest::result($slug, $answers);
        $courses = Course::query()->forList()->where('language', $language)->whereNotNull('level')->limit(50)->get()
            ->sortBy(fn (Course $course) => [Levels::distance($result['level'], $course->level), $course->level, $course->id])
            ->take(3)->values();

        return view('placement.result', [
            'slug' => $slug,
            'language' => $language,
            'questions' => PlacementTest::questions($slug),
            'answers' => $answers,
            'result' => $result,
            'courses' => $courses,
        ]);
    }
}
