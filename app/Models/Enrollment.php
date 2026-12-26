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
 */
class Enrollment extends Model
{
    use HasFactory;

    const STATUSES = ['pending', 'approved', 'completed'];

    /** How far ahead a start date may be chosen ("up to six months" in the UI). */
    const BOOKING_WINDOW_MONTHS = 6;

    /** The first start date a learner may choose: today. */
    public static function earliestLessonDate(): Carbon
    {
        return Carbon::today();
    }

    /** The last start date a learner may choose: six months from today. */
    public static function latestLessonDate(): Carbon
    {
        return Carbon::today()->addMonthsNoOverflow(self::BOOKING_WINDOW_MONTHS);
    }

    /**
     * Validation rules for a chosen start date, shared by the cart and checkout.
     *
     * @return array<int, string>
     */
    public static function lessonDateRules(): array
    {
        return [
            'required',
            'date_format:Y-m-d',
            'after_or_equal:' . self::earliestLessonDate()->toDateString(),
            'before_or_equal:' . self::latestLessonDate()->toDateString(),
        ];
    }

    /**
     * Polish messages for the start date rules.
     *
     * @return array<string, string>
     */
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

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'status',
        'lesson_date',
        'user_id',
        'price',
    ];

    protected $casts = ['price' => 'integer', 'lesson_date' => 'datetime'];

    /**
     * Get the user that owns the enrollment.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The lessons that belong to the enrollment.
     */
    public function lessons()
    {
        return $this->belongsToMany(Lesson::class, 'enrollment_lesson')
            ->using(EnrollmentLesson::class)
            ->orderBy('lessons.id');
    }

    /** An enrolment always points at a course through its lessons; null only when an administrator removed them. */
    public function course(): ?Course
    {
        return $this->lessons->first()?->course;
    }

    /** The course is still ahead or under way. */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', '!=', 'completed');
    }

    /** The open enrolments that lead to the given course. */
    public function scopeToCourse(Builder $query, int $courseId): void
    {
        $query->whereHas('lessons', fn (Builder $lessons) => $lessons->where('course_id', $courseId));
    }

    /** Only an enrolment nobody has confirmed yet can be taken back by the learner. */
    public function canBeCancelled(): bool
    {
        return $this->status === self::STATUSES[0];
    }

    /**
     * Every lesson with its day and whether it is behind the learner. A pending enrolment has no lesson behind it, a
     * completed one has them all.
     *
     * @return list<array{lesson: Lesson, start: CarbonImmutable, end: CarbonImmutable, done: bool}>
     */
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
