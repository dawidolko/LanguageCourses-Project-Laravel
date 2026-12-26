<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One lesson of a course. The order of the lessons is the order they were added in.
 */
class Lesson extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'course_id', 'minutes'];

    protected $attributes = ['minutes' => 90];

    protected $casts = ['minutes' => 'integer'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function enrollments()
    {
        return $this->belongsToMany(Enrollment::class)->withTimestamps();
    }
}
