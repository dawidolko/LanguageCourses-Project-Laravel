<?php

namespace App\Models;

use App\Support\Timetable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One person on one course. The status, the chosen start and the price of that
 * day are stored; the timetable and the progress are counted from them.
 * BOOKING_WINDOW_MONTHS: How far ahead a start date may be chosen ("up to six months" in the UI).
 * course: An enrolment always points at a course through its lessons; null only when an administrator removed
 * them.
 * scopeOpen: The course is still ahead or under way.
 * canBeCancelled: Only an enrolment nobody has confirmed yet can be taken back by the learner.
 * plan: Every lesson with its day and whether it is behind the learner. A pending enrolment has no lesson
 * behind it, a completed one has them all.
 */
class Enrollment extends Model
{
    use HasFactory;

    const STATUSES = ['pending', 'approved', 'completed'];

    const BOOKING_WINDOW_MONTHS = 6;

    public static function earliestLessonDate(): Carbon
    {
        return Carbon::today();
    }

    public static function latestLessonDate(): Carbon
    {
        return Carbon::today()->addMonthsNoOverflow(self::BOOKING_WINDOW_MONTHS);
    }

    public static function lessonDateRules(): array
    {
        return [
            'required',
            'date_format:Y-m-d',
            'after_or_equal:' . self::earliestLessonDate()->toDateString(),
            'before_or_equal:' . self::latestLessonDate()->toDateString(),
        ];
    }

    public static function lessonDateMessages(string $field): array
    {
        $earliest = self::earliestLessonDate()->format('d.m.Y');
        $latest = self::latestLessonDate()->format('d.m.Y');

        return [
            $field . '.required' => 'Wybierz datę rozpoczęcia kursu.',
            $field . '.date_format' => 'Podaj datę rozpoczęcia w formacie RRRR-MM-DD.',
            $field . '.after_or_equal' => 'Data rozpoczęcia nie może być wcześniejsza niż ' . $earliest . '.',
            $field . '.before_or_equal' => 'Data rozpoczęcia musi przypadać najpóźniej ' . $latest . ' (do 6 miesięcy od dziś).',
        ];
    }

    protected $fillable = [
        'status',
        'lesson_date',
        'user_id',
        'price',
    ];

    protected $casts = ['price' => 'integer', 'lesson_date' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lessons()
    {
        return $this->belongsToMany(Lesson::class, 'enrollment_lesson')
            ->using(EnrollmentLesson::class)
            ->orderBy('lessons.id');
    }

    public function course(): ?Course
    {
        return $this->lessons->first()?->course;
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('status', '!=', 'completed');
    }

    public function scopeToCourse(Builder $query, int $courseId): void
    {
        $query->whereHas('lessons', fn (Builder $lessons) => $lessons->where('course_id', $courseId));
    }

    public function canBeCancelled(): bool
    {
        return $this->status === self::STATUSES[0];
    }

    public function plan(): array
    {
        $course = $this->course();
        if (! $course) {
            return [];
        }
        $now = Timetable::now();

        return array_map(fn (array $entry) => $entry + ['done' => match ($this->status) {
            'completed' => true,
            'approved' => $entry['end']->lte($now),
            default => false,
        }], Timetable::plan($course, $this->lessons, $this->lesson_date));
    }
}
