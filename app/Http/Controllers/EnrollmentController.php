<?php

namespace App\Http\Controllers;

use App\Support\Timetable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * One enrolment of the signed-in person: the timetable, the confirmation to
 * print, the calendar file and the way out while nobody has confirmed it yet.
 * Every method looks only among the person's own enrolments, so the number of
 * somebody else's answers 404, like one that does not exist.
 */
class EnrollmentController extends Controller
{
    public function show(Request $request, int $id)
    {
        return view('user.enrollment', $this->details($request, $id));
    }

    public function confirmation(Request $request, int $id)
    {
        return view('user.confirmation', $this->details($request, $id));
    }

    public function calendar(Request $request, int $id): Response
    {
        ['course' => $course, 'plan' => $plan, 'enrollment' => $enrollment] = $this->details($request, $id);
        $stamp = Timetable::now()->utc()->format('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//languageCourses//Plan lekcji//PL', 'CALSCALE:GREGORIAN'];
        foreach ($plan as $index => $entry) {
            $timed = (bool) $course->lesson_time;
            array_push($lines,
                'BEGIN:VEVENT',
                "UID:zapis-{$enrollment->id}-lekcja-".($index + 1).'@languagecourses',
                'DTSTAMP:'.$stamp,
                $timed ? 'DTSTART:'.$entry['start']->utc()->format('Ymd\THis\Z') : 'DTSTART;VALUE=DATE:'.$entry['start']->format('Ymd'),
                $timed ? 'DTEND:'.$entry['end']->utc()->format('Ymd\THis\Z') : 'DTEND;VALUE=DATE:'.$entry['start']->addDay()->format('Ymd'),
                $this->calendarText('SUMMARY', $course->name.': '.$entry['lesson']->title),
                $this->calendarText('DESCRIPTION', $entry['lesson']->description),
                'END:VEVENT',
            );
        }
        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="plan-lekcji-'.$enrollment->id.'.ics"',
        ]);
    }

    public function cancel(Request $request, int $id)
    {
        $enrollment = $request->user()->enrollments()->findOrFail($id);
        if (! $enrollment->canBeCancelled()) {
            return redirect()->route('user.enrollment', $id)->with('error', 'Zapis jest już zatwierdzony. Rezygnację zgłoś lektorowi.');
        }

        DB::transaction(function () use ($enrollment) {
            $enrollment->lessons()->detach();
            $enrollment->delete();
        });

        return redirect()->route('user.profile')->with('success', 'Zapis został wycofany.');
    }

    private function details(Request $request, int $id): array
    {
        $enrollment = $request->user()->enrollments()->with('lessons.course.teacher', 'user')->findOrFail($id);
        $course = $enrollment->course() ?? abort(404);

        return ['enrollment' => $enrollment, 'course' => $course, 'plan' => $enrollment->plan()];
    }

    /** A text property, escaped and folded at 75 bytes as RFC 5545 asks. */
    private function calendarText(string $name, string $text): string
    {
        $line = $name.':'.str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', ''], $text);
        $folded = '';
        while (strlen($line) > 73) {
            $part = mb_strcut($line, 0, 73);
            $folded .= $part."\r\n ";
            $line = substr($line, strlen($part));
        }

        return $folded.$line;
    }
}
