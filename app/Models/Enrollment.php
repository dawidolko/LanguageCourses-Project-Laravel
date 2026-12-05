<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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
    ];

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
            ->using(EnrollmentLesson::class);
    }
}
