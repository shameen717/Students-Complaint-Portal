<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'roll_number',
        'department',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Admin, complaint officer or department head
    public function isStaff(): bool
    {
        return array_key_exists($this->role, config('portal.staff_roles'));
    }

    public function scopeStaff($query)
    {
        return $query->whereIn('role', array_keys(config('portal.staff_roles')));
    }

    public function roleLabel(): string
    {
        return config("portal.staff_roles.{$this->role}", 'Student');
    }
}
