<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /** The drawing every account got before initials took its place; the file stays, nobody chose it. */
    private const SHARED_DRAWING = 'storage/img/user.png';

    public $timestamps = false;

    /* The role is set by the code, never from a form. */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Check if the user is an admin
     */
    public function isAdmin() : bool
    {
        return (int) $this->role_id === 1;
    }

    /** The person has a picture of their own; without one the avatar is their initials. */
    public function hasOwnPicture(): bool
    {
        return filled($this->avatar) && $this->avatar !== self::SHARED_DRAWING;
    }
}

