<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Complaint extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'resolved' => 'Resolved',
        'rejected' => 'Rejected',
    ];

    protected $fillable = [
        'complaint_code',
        'user_id',
        'is_anonymous',
        'title',
        'category',
        'department',
        'description',
        'priority',
        'status',
        'attachment_path',
        'assigned_to',
        'admin_remarks',
        'rejection_reason',
        'resolved_at',
    ];

    protected $casts = [
        'is_anonymous' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    public static function generateComplaintCode(): string
    {
        // e.g. CMP-2026-4F91A3  — unique, human-shareable tracking ID (FR006)
        do {
            $code = 'CMP-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
        } while (self::where('complaint_code', $code)->exists());

        return $code;
    }

    public static function departments(): array
    {
        return array_merge(config('portal.academic_departments'), config('portal.offices'));
    }

    // Complaints a user may see: department heads only get their own department's
    public function scopeVisibleTo($query, User $user)
    {
        if (in_array($user->role, ['admin', 'officer'], true)) {
            return $query;
        }

        if ($user->role === 'department_head') {
            return $query->where(function ($q) use ($user) {
                $q->where('assigned_to', $user->id);
                if ($user->department) {
                    $q->orWhere('department', $user->department);
                }
            });
        }

        return $query->where('user_id', $user->id);
    }

    public function isVisibleTo(User $user): bool
    {
        return self::visibleTo($user)->whereKey($this->id)->exists();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function resolutionHours(): float
    {
        return $this->created_at->diffInMinutes($this->resolved_at) / 60;
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignedAdmin()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function statusLogs()
    {
        return $this->hasMany(ComplaintStatusLog::class)->orderBy('created_at');
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'pending' => 'bg-warning text-dark',
            'in_progress' => 'bg-info text-dark',
            'resolved' => 'bg-success',
            'rejected' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function categoryLabel(): string
    {
        return ucwords(str_replace('_', ' ', $this->category));
    }
}
