<?php

namespace App\Models;

use Database\Factories\AnnouncementRegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;

#[Hidden(['competition_submission_title', 'competition_submission_url', 'competition_submission_description', 'competition_submission_submitted_at', 'competition_score', 'competition_rank', 'competition_feedback', 'competition_public_consent'])]
class AnnouncementRegistration extends Model
{
    /** @use HasFactory<AnnouncementRegistrationFactory> */
    use HasFactory, HasUuids, Notifiable;

    public const PAYMENT_PENDING = 'pending';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_FREE = 'free';

    public const ATTENDANCE_REGISTERED = 'registered';

    public const ATTENDANCE_ATTENDED = 'attended';

    public const ATTENDANCE_ABSENT = 'absent';

    protected $fillable = [
        'announcement_id',
        'user_id',
        'full_name',
        'email',
        'phone',
        'participant_type',
        'amount',
        'currency',
        'payment_status',
        'attendance_status',
        'payment_reference',
        'terms_accepted_at',
        'reminders_opt_in',
        'reminder_channel',
        'paid_at',
        'attendance_marked_at',
        'attendance_marked_by',
        'competition_submission_title',
        'competition_submission_url',
        'competition_submission_description',
        'competition_submission_submitted_at',
        'competition_score',
        'competition_rank',
        'competition_feedback',
        'competition_public_consent',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'terms_accepted_at' => 'datetime',
            'reminders_opt_in' => 'boolean',
            'event_reminder_sent_at' => 'datetime',
            'paid_at' => 'datetime',
            'attendance_marked_at' => 'datetime',
            'competition_submission_submitted_at' => 'datetime',
            'competition_score' => 'decimal:2',
            'competition_rank' => 'integer',
            'competition_public_consent' => 'boolean',
        ];
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function routeNotificationForTwilio(?Notification $notification = null): ?string
    {
        return $this->phone;
    }

    public function attendanceMarker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attendance_marked_by');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }

    public function needsPaymentConfirmation(): bool
    {
        return $this->payment_status === self::PAYMENT_PENDING;
    }

    public function canUpdateAttendance(): bool
    {
        $announcement = $this->announcement;

        return $announcement !== null
            && filled($announcement->event_type)
            && $announcement->event_starts_at?->isPast() === true
            && in_array($this->payment_status, [self::PAYMENT_PAID, self::PAYMENT_FREE], true);
    }

    /** @return array<string, string> */
    public static function attendanceStatuses(): array
    {
        return [
            self::ATTENDANCE_REGISTERED => 'Inscrit',
            self::ATTENDANCE_ATTENDED => 'Présent',
            self::ATTENDANCE_ABSENT => 'Absent',
        ];
    }

    public static function participantTypes(): array
    {
        return [
            'student' => 'Étudiant',
            'employee' => 'Salarié',
            'freelance' => 'Indépendant',
            'job_seeker' => 'En recherche d’emploi',
            'other' => 'Autre',
        ];
    }
}
