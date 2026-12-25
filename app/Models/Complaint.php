<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    public const STATUSES = ['Pending', 'In Progress', 'Resolved', 'Rejected'];

    public const RECEIVED_REASON = 'Complaint received. It is waiting for review by the administration.';

    // Letters and digits that are easy to confuse (0/O, 1/I/L) are left out.
    private const TRACKING_CHARACTERS = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    protected $fillable = [
        'student_name', 'roll_no', 'email', 'phone', 'department',
        'semester', 'category', 'category_other', 'priority', 'subject', 'description', 'status',
        'attachment_path', 'attachment_name',
    ];

    protected static function booted(): void
    {
        static::creating(function (Complaint $complaint) {
            $complaint->tracking_id ??= self::newTrackingId();
        });
    }

    /** History of the complaint, newest first. */
    public function updates(): HasMany
    {
        return $this->hasMany(ComplaintUpdate::class)->orderByDesc('id');
    }

    /** The ID is random because it is also what allows a student to open the complaint. */
    public static function newTrackingId(?string $year = null): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= self::TRACKING_CHARACTERS[random_int(0, strlen(self::TRACKING_CHARACTERS) - 1)];
            }
            $id = 'SCP-'.($year ?: date('Y')).'-'.substr($code, 0, 4).'-'.substr($code, 4);
        } while (self::where('tracking_id', $id)->exists());

        return $id;
    }

    /** Finds a complaint whether or not the ID was typed with dashes, spaces or capitals. */
    public static function findByTrackingId(string $input): ?self
    {
        $plain = preg_replace('/[^A-Z0-9]/', '', strtoupper($input));

        if (! preg_match('/^SCP(\d{4})([A-Z0-9]{4})([A-Z0-9]{4})$/', $plain, $part)) {
            return null;
        }

        return self::where('tracking_id', "SCP-{$part[1]}-{$part[2]}-{$part[3]}")->first();
    }

    public function isPending(): bool
    {
        return $this->status === 'Pending';
    }

    public function categoryLabel(): string
    {
        return $this->category_other ? "{$this->category}: {$this->category_other}" : $this->category;
    }

    public function attachmentIsImage(): bool
    {
        return in_array($this->attachmentExtension(), ['jpg', 'jpeg', 'png'], true);
    }

    public function attachmentExtension(): string
    {
        return strtolower(pathinfo((string) $this->attachment_path, PATHINFO_EXTENSION));
    }
}
