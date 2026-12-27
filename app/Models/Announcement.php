<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonInterface|null $event_ends_at
 * @property CarbonInterface|null $event_starts_at
 * @property CarbonInterface|null $competition_submission_deadline
 */
class Announcement extends Model
{
    use HasFactory, HasLocalizedContent, HasUuids;

    /**
     * Indique que les clés primaires sont de type string (UUID)
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indique que les clés primaires ne sont pas auto-incrémentées
     *
     * @var bool
     */
    public $incrementing = false;

    protected $table = 'announcements';

    protected $fillable = [
        'target_audience',
        'type',
        'event_type',
        'event_format',
        'event_location',
        'event_starts_at',
        'event_ends_at',
        'competition_format',
        'competition_registration_deadline',
        'competition_submission_deadline',
        'competition_rules',
        'competition_prize',
        'competition_judging_criteria',
        'competition_show_leaderboard',
        'competition_season_id',
        'competition_assessment_id',
        'competition_rubric',
        'competition_question_count',
        'competition_duration_minutes',
        'competition_max_participants',
        'competition_max_laureates',
        'competition_finalist_places',
        'competition_finalist_discount_percent',
        'competition_reward_sessions',
        'competition_results_published_at',
        'competition_reward_claim_deadline',
        'requires_paid_registration',
        'price',
        'currency',
        'payment_instructions',
        'formation_id',
        'created_by',
        'title',
        'message',
        'action_url',
        'action_text',
        'starts_at',
        'ends_at',
        'notifications_dispatched_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'event_starts_at' => 'datetime',
            'event_ends_at' => 'datetime',
            'competition_registration_deadline' => 'datetime',
            'competition_submission_deadline' => 'datetime',
            'competition_rubric' => 'array',
            'competition_question_count' => 'integer',
            'competition_duration_minutes' => 'integer',
            'competition_max_participants' => 'integer',
            'competition_max_laureates' => 'integer',
            'competition_finalist_places' => 'integer',
            'competition_finalist_discount_percent' => 'integer',
            'competition_reward_sessions' => 'integer',
            'competition_results_published_at' => 'datetime',
            'competition_reward_claim_deadline' => 'datetime',
            'notifications_dispatched_at' => 'datetime',
            'is_active' => 'boolean',
            'requires_paid_registration' => 'boolean',
            'competition_show_leaderboard' => 'boolean',
            'price' => 'decimal:2',
        ];
    }

    public static function eventTypes(): array
    {
        return [
            'mentorat' => __('Mentorat'),
            'atelier' => __('Atelier pratique'),
            'visioconference' => __('Formation en visioconférence'),
            'presentation' => __('Présentation'),
            'formation_speciale' => __('Formation spéciale'),
            'competition' => __('Concours'),
        ];
    }

    /** @return array<string, string> */
    public static function competitionFormats(): array
    {
        return [
            'weekly_league' => __('Ligue hebdomadaire'),
            'code_challenge' => __('Défi de code'),
            'ctf' => 'Capture the Flag',
            'hackathon' => __('Hackathon'),
            'project' => __('Projet à présenter'),
        ];
    }

    public function isCompetition(): bool
    {
        return $this->event_type === 'competition';
    }

    public function isPaidEvent(): bool
    {
        return $this->requires_paid_registration || (float) ($this->price ?? 0) > 0;
    }

    public function eventAccessExpiresAt(): ?CarbonInterface
    {
        if ($this->event_starts_at === null) {
            return null;
        }

        $expiresAt = $this->isCompetition()
            ? ($this->competition_submission_deadline ?? $this->event_ends_at ?? $this->event_starts_at->copy()->addHours(2))
            : ($this->event_ends_at ?? $this->event_starts_at->copy()->addHours(2));

        if ($this->ends_at !== null && $this->ends_at->lt($expiresAt)) {
            return $this->ends_at;
        }

        return $expiresAt;
    }

    public function eventAccessIsExpired(): bool
    {
        $expiresAt = $this->eventAccessExpiresAt();

        return ! $this->is_active
            || $this->ends_at?->isPast() === true
            || $expiresAt === null
            || $expiresAt->isPast();
    }

    public function eventAccessTargetUrl(): ?string
    {
        foreach ([$this->action_url, $this->localized('event_location')] as $target) {
            if (! is_string($target) || ! filter_var($target, FILTER_VALIDATE_URL)) {
                continue;
            }

            $scheme = strtolower((string) parse_url($target, PHP_URL_SCHEME));

            if (in_array($scheme, ['http', 'https'], true)) {
                return $target;
            }
        }

        return null;
    }

    public static function eventFormats(): array
    {
        return [
            'in_person' => __('En présentiel'),
            'online' => __('En visioconférence'),
            'hybrid' => __('Hybride'),
        ];
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function competitionSeason(): BelongsTo
    {
        return $this->belongsTo(CompetitionSeason::class, 'competition_season_id');
    }

    public function competitionAssessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'competition_assessment_id');
    }

    public function rewardClaims(): HasMany
    {
        return $this->hasMany(CompetitionRewardClaim::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(AnnouncementRegistration::class);
    }

    public function registrationFor(User $user): ?AnnouncementRegistration
    {
        return $this->registrations()
            ->where(function (Builder $query) use ($user): void {
                $query->where('user_id', $user->getKey())
                    ->orWhereRaw('LOWER(email) = ?', [mb_strtolower(trim($user->email))]);
            })
            ->latest('created_at')
            ->first();
    }

    public function registrationLinks(): HasMany
    {
        return $this->hasMany(AnnouncementRegistrationLink::class);
    }

    public function isVisibleTo(User $user): bool
    {
        return match ($this->target_audience) {
            'all' => true,
            'vendors' => $user->canAccessTrainerDashboard(),
            'buyers' => $user->hasActiveFormationRegistration(),
            default => false,
        };
    }

    public function acceptsRegistrations(): bool
    {
        if ($this->isCompetition()) {
            return $this->is_active
                && ! $this->starts_at?->isFuture()
                && ! $this->ends_at?->isPast()
                && ! $this->competition_registration_deadline?->isPast()
                && ! $this->competition_submission_deadline?->isPast();
        }

        return $this->is_active
            && ! $this->starts_at?->isFuture()
            && ! $this->ends_at?->isPast()
            && ! $this->event_starts_at?->isPast();
    }

    /**
     * scopeActive.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            });
    }

    /**
     * Scope competitions visible to all learners that have not yet ended.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleCompetition(Builder $query): Builder
    {
        return $query->where('event_type', 'competition')
            ->where('target_audience', 'all')
            ->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $query): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            })
            ->where(function (Builder $query): void {
                $query->whereNull('event_starts_at')
                    ->orWhere('event_starts_at', '>', now())
                    ->orWhere(function (Builder $query): void {
                        $query->whereNotNull('event_ends_at')
                            ->where('event_ends_at', '>=', now());
                    })
                    ->orWhere(function (Builder $query): void {
                        $query->whereNotNull('competition_submission_deadline')
                            ->where('competition_submission_deadline', '>=', now());
                    });
            })
            ->orderByRaw('COALESCE(event_starts_at, starts_at, created_at) ASC');
    }

    /**
     * scopeForVendors.
     */
    public function scopeForVendors(Builder $query): Builder
    {
        return $query->whereIn('target_audience', ['all', 'vendors']);
    }

    /**
     * scopeForBuyers.
     */
    public function scopeForBuyers(Builder $query): Builder
    {
        return $query->whereIn('target_audience', ['all', 'buyers']);
    }
}
