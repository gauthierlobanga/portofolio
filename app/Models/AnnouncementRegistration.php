<?php

namespace App\Models;

use Database\Factories\AnnouncementRegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;

/** @property-read Announcement $announcement */
#[Hidden(['competition_submission_title', 'competition_submission_url', 'competition_submission_description', 'competition_submission_source', 'competition_submission_submitted_at', 'competition_score', 'competition_score_breakdown', 'competition_rank', 'competition_feedback', 'competition_public_consent', 'competition_pseudonym', 'competition_similarity_percent', 'competition_correction_status', 'competition_reward_coupon_id'])]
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
        'competition_submission_source',
        'competition_submission_submitted_at',
        'competition_score',
        'competition_score_breakdown',
        'competition_rank',
        'competition_feedback',
        'competition_public_consent',
        'competition_pseudonym',
        'competition_similarity_percent',
        'competition_correction_status',
        'competition_reward_coupon_id',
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
            'competition_score_breakdown' => 'array',
            'competition_rank' => 'integer',
            'competition_public_consent' => 'boolean',
            'competition_similarity_percent' => 'decimal:2',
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

    /** @return HasOne<CompetitionRewardClaim, $this> */
    public function rewardClaim(): HasOne
    {
        return $this->hasOne(CompetitionRewardClaim::class);
    }

    public function competitionRewardCoupon(): BelongsTo
    {
        return $this->belongsTo(PaymentCoupon::class, 'competition_reward_coupon_id');
    }

    public function reviewRequests(): HasMany
    {
        return $this->hasMany(CompetitionReviewRequest::class);
    }

    public function publicPseudonym(): string
    {
        if (filled($this->competition_pseudonym)) {
            return (string) $this->competition_pseudonym;
        }

        return 'Candidat '.strtoupper(substr(str_replace('-', '', (string) $this->getKey()), 0, 6));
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

        return filled($announcement->event_type)
            && (($announcement->event_starts_at?->isToday() ?? false)
                || ($announcement->event_starts_at?->isPast() ?? false))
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
