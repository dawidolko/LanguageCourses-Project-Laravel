<?php

namespace Tests\Unit;

use App\Models\Course;
use App\Models\Lesson;
use App\Support\Timetable;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Dates counted from the rhythm of a course.
 */
class TimetableTest extends TestCase
{
    private function course(string $days, ?string $time = '18:00'): Course
    {
        $course = new Course(['name' => 'Kurs', 'lesson_days' => $days, 'lesson_time' => $time]);
        $course->id = 1;

        return $course;
    }

    private function lessons(int $count): array
    {
        return array_map(fn (int $number) => new Lesson(['title' => "Lekcja $number", 'minutes' => 90]), range(1, $count));
    }

    /** @return array<string, array{string, bool}> */
    public static function days(): array
    {
        return [
            'Christmas Eve' => ['2026-12-24', true],
            'Epiphany' => ['2027-01-06', true],
            'Easter Monday 2027' => ['2027-03-29', true],
            'Easter Monday 2028' => ['2028-04-17', true],
            'Corpus Christi 2026' => ['2026-06-04', true],
            'Corpus Christi 2027' => ['2027-05-27', true],
            'an ordinary Tuesday' => ['2027-01-12', false],
            'New Year\'s Eve' => ['2026-12-31', false],
        ];
    }

    #[DataProvider('days')]
    public function test_polish_public_holidays_are_known(string $day, bool $holiday): void
    {
        $this->assertSame($holiday, Timetable::isHoliday(CarbonImmutable::parse($day)));
    }

    public function test_the_lessons_follow_the_days_of_the_course_and_skip_holidays(): void
    {
        $plan = Timetable::plan($this->course('1,3'), $this->lessons(5), CarbonImmutable::parse('2026-12-29'));

        $this->assertSame(
            ['2026-12-30 18:00', '2027-01-04 18:00', '2027-01-11 18:00', '2027-01-13 18:00', '2027-01-18 18:00'],
            array_map(fn (array $entry) => $entry['start']->format('Y-m-d H:i'), $plan),
        );
        $this->assertSame('19:30', $plan[0]['end']->format('H:i'));
    }

    public function test_a_course_without_a_rhythm_meets_weekly_from_the_chosen_day(): void
    {
        $plan = Timetable::plan($this->course('', null), $this->lessons(3), CarbonImmutable::parse('2027-02-02'));

        $this->assertSame(['2027-02-02', '2027-02-09', '2027-02-16'], array_map(fn (array $entry) => $entry['start']->toDateString(), $plan));
        $this->assertSame([], Timetable::starts($this->course('')));
        $this->assertNull(Timetable::rhythm($this->course('')));
    }

    public function test_the_offered_starts_are_ahead_two_weeks_apart_and_on_the_right_day(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-02-03 12:00', Timetable::ZONE));
        $starts = Timetable::starts($this->course('2,4'));

        $this->assertCount(4, $starts);
        $this->assertGreaterThanOrEqual('2027-02-05', $starts[0]->toDateString());
        foreach ($starts as $index => $start) {
            $this->assertSame(2, $start->dayOfWeekIso);
            if ($index > 0) {
                $this->assertSame(14, (int) $starts[$index - 1]->startOfDay()->diffInDays($start->startOfDay()));
            }
        }
    }
}
