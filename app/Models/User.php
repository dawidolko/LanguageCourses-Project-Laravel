<?php

namespace App\Models;

/* use Illuminate\Contracts\Auth\MustVerifyEmail;
   SHARED_DRAWING: The drawing every account got before initials took its place; the file stays, nobody chose
   it.
   $fillable: The role is set by the code, never from a form.
   hasOwnPicture: The person has a picture of their own; without one the avatar is their initials. */
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    private const SHARED_DRAWING = 'storage/img/user.png';

    public $timestamps = false;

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

    public function isAdmin() : bool
    {
        return (int) $this->role_id === 1;
    }

    public function hasOwnPicture(): bool
    {
        return filled($this->avatar) && $this->avatar !== self::SHARED_DRAWING;
    }
}

