<?php

namespace App\Models;

use App\Support\Languages;
use App\Support\Levels;
use App\Support\Photos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One course of the catalogue. Its length is always counted from its lessons
 * and its dates from its weekly rhythm (App\Support\Timetable). The picture is
 * the one an administrator uploaded, otherwise the photograph of the project,
 * otherwise the flag kept in "path".
 */
class Course extends Model
{
    use HasFactory;

    /** The lengths of the filter: key => [label, shortest, longest] in minutes. */
    public const LENGTHS = [
        'short' => ['do 10 godzin', 0, 600],
        'medium' => ['od 10 do 13 godzin', 601, 780],
        'long' => ['ponad 13 godzin', 781, 100000],
    ];

    /** The highest prices the filter offers, in zlotys. */
    public const PRICE_LIMITS = [450, 550, 650];

    public const SORTS = ['name' => 'Nazwa', 'price' => 'Cena, od najniższej', 'level' => 'Poziom, od najniższego', 'length' => 'Długość, od najkrótszego'];

    private const MINUTES = '(select coalesce(sum(lessons.minutes), 0) from lessons where lessons.course_id = courses.id)';

    protected $fillable = [
        'name', 'description', 'language', 'teacher_id', 'path',
        'level', 'price', 'lesson_days', 'lesson_time', 'photo', 'placement_hint', 'outcomes', 'phrases',
    ];

    protected $attributes = ['price' => 0];

    protected function casts(): array
    {
        return ['price' => 'integer', 'outcomes' => 'array', 'phrases' => 'array'];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('id');
    }

    /** The teacher, the number of lessons and their minutes, which every list of courses shows. */
    public function scopeForList(Builder $query): void
    {
        $query->with('teacher')->withCount('lessons')->withSum('lessons', 'minutes');
    }

    /** @param  array{name: string, language: string, level: string, price: int, length: string, sort: string}  $filters */
    public function scopeFiltered(Builder $query, array $filters): void
    {
        $query
            ->when($filters['name'] !== '', fn ($q) => $q->whereRaw("name like ? escape '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['name']).'%']))
            ->when($filters['language'] !== '', fn ($q) => $q->where('language', $filters['language']))
            ->when($filters['level'] !== '', fn ($q) => $q->where('level', $filters['level']))
            ->when($filters['price'] > 0, fn ($q) => $q->where('price', '<=', $filters['price']))
            ->when($filters['length'] !== '', fn ($q) => $q->whereRaw(self::MINUTES.' between ? and ?', array_slice(self::LENGTHS[$filters['length']], 1)));

        match ($filters['sort']) {
            'price' => $query->orderBy('price'),
            'level' => $query->orderByRaw('level is null')->orderBy('level'),
            'length' => $query->orderByRaw(self::MINUTES),
            default => null,
        };
        $query->orderBy('name')->orderBy('id');
    }

    /** @return list<int> ISO weekdays, Monday is 1 */
    public function lessonDays(): array
    {
        $days = array_map('intval', explode(',', (string) $this->lesson_days));

        return array_values(array_filter($days, fn (int $day) => $day >= 1 && $day <= 7));
    }

    public function minutes(): int
    {
        return (int) ($this->attributes['lessons_sum_minutes'] ?? $this->lessons->sum('minutes'));
    }

    public function levelName(): ?string
    {
        return Levels::name($this->level);
    }

    public function flag(): ?string
    {
        return Languages::flag($this->language);
    }

    /** The key of the project's photograph, unless the course has an uploaded picture of its own. */
    public function photoKey(): ?string
    {
        return ! str_starts_with((string) $this->path, 'uploads/') && Photos::exists($this->photo) ? $this->photo : null;
    }

    public function picture(): string
    {
        $key = $this->photoKey();

        return $key ? Photos::url($key, 1280) : asset('storage/img/'.$this->path);
    }
}
