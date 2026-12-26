<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Lesson;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The dates of a course, counted from its weekly rhythm (lesson_days and
 * lesson_time) and never stored: the starts a visitor can choose from and the
 * day of every lesson after a chosen start. Lessons skip Polish public
 * holidays. A course without a rhythm meets once a week on the day it started.
 */
final class Timetable
{
    public const ZONE = 'Europe/Warsaw';

    private const DAYS = [1 => 'poniedziałki', 2 => 'wtorki', 3 => 'środy', 4 => 'czwartki', 5 => 'piątki', 6 => 'soboty', 7 => 'niedziele'];

    /** A new group starts every second week; the first one leaves two days to get ready. */
    private const DAYS_OF_NOTICE = 2;

    /**
     * The nearest starts of a course.
     *
     * @return list<CarbonImmutable>
     */
    public static function starts(Course $course, int $count = 4): array
    {
        $days = $course->lessonDays();
        if ($days === []) {
            return [];
        }

        $starts = [];
        $day = self::now()->startOfDay()->addDays(self::DAYS_OF_NOTICE);
        $last = $day->addMonths(5);
        while (count($starts) < $count && $day->lte($last)) {
            $week = intdiv((int) $day->startOfWeek()->format('U'), 604800);
            if ($day->dayOfWeekIso === $days[0] && ($week + $course->id) % 2 === 0 && ! self::isHoliday($day)) {
                $starts[] = self::at($day, $course);
            }
            $day = $day->addDay();
        }

        return $starts;
    }

    /**
     * The day of every lesson of a course that starts on the given day or on the first lesson day after it.
     *
     * @param  iterable<Lesson>  $lessons
     * @return list<array{lesson: Lesson, start: CarbonImmutable, end: CarbonImmutable}>
     */
    public static function plan(Course $course, iterable $lessons, CarbonInterface $from): array
    {
        $day = CarbonImmutable::parse($from->toDateString(), self::ZONE);
        $days = $course->lessonDays() ?: [$day->dayOfWeekIso];

        $plan = [];
        foreach ($lessons as $lesson) {
            while (! in_array($day->dayOfWeekIso, $days, true) || self::isHoliday($day)) {
                $day = $day->addDay();
            }
            $start = self::at($day, $course);
            $plan[] = ['lesson' => $lesson, 'start' => $start, 'end' => $start->addMinutes($lesson->minutes)];
            $day = $day->addDay();
        }

        return $plan;
    }

    /** When the lessons are: wtorki, 18:00. */
    public static function rhythm(Course $course): ?string
    {
        $days = array_map(fn (int $day) => self::DAYS[$day], $course->lessonDays());
        if ($days === []) {
            return null;
        }

        return implode(' i ', $days).($course->lesson_time ? ', '.$course->lesson_time : '');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::ZONE);
    }

    /** Fixed public holidays, Easter Monday and Corpus Christi; Easter and Whitsun are Sundays. */
    public static function isHoliday(CarbonInterface $day): bool
    {
        if (in_array($day->format('m-d'), ['01-01', '01-06', '05-01', '05-03', '08-15', '11-01', '11-11', '12-24', '12-25', '12-26'], true)) {
            return true;
        }
        $easter = self::easter($day->year);

        return in_array($day->toDateString(), array_map(fn (int $after) => $easter->addDays($after)->toDateString(), [0, 1, 49, 60]), true);
    }

    /** Easter Sunday of the Gregorian calendar (Meeus); the calendar extension of PHP is not in every image. */
    private static function easter(int $year): CarbonImmutable
    {
        $century = intdiv($year, 100);
        $golden = $year % 19;
        $moon = (19 * $golden + $century - intdiv($century, 4) - intdiv($century - intdiv($century + 8, 25) + 1, 3) + 15) % 30;
        $week = (32 + 2 * ($century % 4) + 2 * intdiv($year % 100, 4) - $moon - ($year % 100) % 4) % 7;
        $shift = intdiv($golden + 11 * $moon + 22 * $week, 451);
        $day = $moon + $week - 7 * $shift + 114;

        return CarbonImmutable::create($year, intdiv($day, 31), $day % 31 + 1, 0, 0, 0, self::ZONE);
    }

    private static function at(CarbonImmutable $day, Course $course): CarbonImmutable
    {
        return $course->lesson_time ? $day->setTimeFromTimeString($course->lesson_time) : $day->startOfDay();
    }
}
