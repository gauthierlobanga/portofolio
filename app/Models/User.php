<?php

namespace App\Models;

use App\Concerns\HasUserPreferences;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string|null $telephone
 * @property string $name (accessor)
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property bool $email_verified
 * @property string $password
 * @property bool $is_active
 * @property array|null $preferences
 * @property array<string, string>|null $social_links
 * @property array<string, mixed>|null $trainer_calendar_settings
 * @property Carbon|null $last_login_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $global_id
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'first_name', 'last_name', 'professional_title', 'bio', 'social_links', 'trainer_domains', 'trainer_skills', 'trainer_profile_public', 'telephone', 'email_verified_at', 'email', 'password', 'is_active', 'public_learning_profile', 'preferences', 'trainer_calendar_settings', 'campus_university', 'campus_faculty', 'campus_program', 'campus_promotion', 'campus_email', 'campus_status', 'campus_semester_goal', 'campus_consent_at', 'campus_verified_at', 'campus_verification_proof_path', 'campus_rejection_reason', 'campus_verified_by', 'campus_show_in_directory', 'campus_share_progress'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'campus_university', 'campus_faculty', 'campus_program', 'campus_promotion', 'campus_email', 'campus_status', 'campus_semester_goal', 'campus_consent_at', 'campus_verified_at', 'campus_verification_proof_path', 'campus_rejection_reason', 'campus_verified_by', 'campus_show_in_directory', 'campus_share_progress'])]
class User extends Authenticatable implements FilamentUser, HasAvatar, HasLocalePreference, HasMedia, HasName, MustVerifyEmail, PasskeyUser
{
    private const TRAINER_DASHBOARD_ROLES = ['super_admin', 'admin', 'Manager', 'trainer', 'formateur'];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    use HasRoles, HasUserPreferences, InteractsWithMedia; // HasUserPreferences est un trait personnalisé (voir ci-dessous)
    use HasUuids, SoftDeletes;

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

    /**
     * The attributes that should be appended to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'avatar_url',
        'name',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_active' => 'boolean',
            'public_learning_profile' => 'boolean',
            'trainer_profile_public' => 'boolean',
            'email_verified' => 'boolean',
            'last_login_at' => 'datetime',
            'inactive_learning_reminded_at' => 'datetime',
            'preferences' => 'array',
            'social_links' => 'array',
            'trainer_domains' => 'array',
            'trainer_skills' => 'array',
            'trainer_calendar_settings' => 'array',
            'campus_consent_at' => 'datetime',
            'campus_verified_at' => 'datetime',
            'campus_show_in_directory' => 'boolean',
            'campus_share_progress' => 'boolean',
            'reward_points_balance' => 'integer',
            'reward_points_lifetime' => 'integer',
            'learning_streak_days' => 'integer',
            'longest_streak_days' => 'integer',
            'last_learning_activity_date' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return array<string, string> */
    public static function campusStatuses(): array
    {
        return [
            'not_requested' => 'Aucune demande',
            'pending' => 'À vérifier',
            'verified' => 'Vérifié',
            'rejected' => 'À corriger',
        ];
    }

    public function isCampusVerified(): bool
    {
        $attributes = $this->getAttributes();

        return ($attributes['campus_status'] ?? null) === 'verified'
            && ($attributes['campus_verified_at'] ?? null) !== null;
    }

    /** @return HasOne<CampusProject, $this> */
    public function campusProject(): HasOne
    {
        return $this->hasOne(CampusProject::class);
    }

    /** @return HasMany<CampusMeeting, $this> */
    public function campusMeetings(): HasMany
    {
        return $this->hasMany(CampusMeeting::class, 'student_id');
    }

    /** @return HasMany<CampusMeeting, $this> */
    public function campusMeetingsAsTrainer(): HasMany
    {
        return $this->hasMany(CampusMeeting::class, 'trainer_id');
    }

    /** @return HasMany<CampusJournalEntry, $this> */
    public function campusJournalEntries(): HasMany
    {
        return $this->hasMany(CampusJournalEntry::class, 'student_id');
    }

    /** @return BelongsToMany<CampusGroup, $this> */
    public function campusGroups(): BelongsToMany
    {
        return $this->belongsToMany(CampusGroup::class, 'campus_group_members')
            ->withPivot(['status', 'joined_at'])
            ->withTimestamps();
    }

    /** @return HasMany<CampusPrivacyRequest, $this> */
    public function campusPrivacyRequests(): HasMany
    {
        return $this->hasMany(CampusPrivacyRequest::class);
    }

    /** @return HasOne<LearnerPortfolio, $this> */
    public function learnerPortfolio(): HasOne
    {
        return $this->hasOne(LearnerPortfolio::class);
    }

    /** @return HasMany<LearningCredential, $this> */
    public function learningCredentials(): HasMany
    {
        return $this->hasMany(LearningCredential::class);
    }

    /** @return HasMany<FormationLessonProgress, $this> */
    public function lessonProgress(): HasMany
    {
        return $this->hasMany(FormationLessonProgress::class);
    }

    /** @return HasMany<FormationLessonBookmark, $this> */
    public function lessonBookmarks(): HasMany
    {
        return $this->hasMany(FormationLessonBookmark::class);
    }

    /** @return HasMany<PlatformAiRequest, $this> */
    public function platformAiRequests(): HasMany
    {
        return $this->hasMany(PlatformAiRequest::class);
    }

    /** @return HasMany<CampusAccessLog, $this> */
    public function campusAccessLogs(): HasMany
    {
        return $this->hasMany(CampusAccessLog::class, 'student_id');
    }

    /**
     * Get the user's full name (concatenation of first and last name).
     */
    public function getNameAttribute(): string
    {
        $storedName = trim((string) ($this->attributes['name'] ?? ''));

        if ($storedName !== '') {
            return $storedName;
        }

        $fullName = trim(($this->first_name ?? '').' '.($this->last_name ?? ''));

        if (! empty($fullName)) {
            return $fullName;
        }

        return '';
    }

    /**
     * Get the user's initials.
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    public function preferredLocale(): string
    {
        return $this->getPreferencesObject()->getLanguage();
    }

    /**
     * Relations avec les autres modèles (exemple)
     */
    /** @return HasMany<Post, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /** @return HasMany<Formation, $this> */
    public function formations(): HasMany
    {
        return $this->hasMany(Formation::class);
    }

    /** @return HasMany<FormationRegistration, $this> */
    public function formationRegistrations(): HasMany
    {
        return $this->hasMany(FormationRegistration::class);
    }

    /** @return HasMany<AnnouncementRegistration, $this> */
    public function announcementRegistrations(): HasMany
    {
        return $this->hasMany(AnnouncementRegistration::class);
    }

    /** @return BelongsToMany<Formation, $this> */
    public function favoriteFormations(): BelongsToMany
    {
        return $this->belongsToMany(Formation::class, 'formation_bookmarks', 'user_id', 'formation_id')
            ->withTimestamps();
    }

    /** @return BelongsToMany<Post, $this> */
    public function bookmarkedPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_bookmarks', 'user_id', 'post_id')
            ->withTimestamps();
    }

    /** @return BelongsToMany<Project, $this> */
    public function starredProjects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_stars')
            ->withTimestamps();
    }

    /** @return BelongsToMany<Project, $this> */
    public function pinnedProjects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_pins')
            ->withPivot('position')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    /** @return BelongsToMany<FormationQuestionReply, $this> */
    public function votedFormationQuestionReplies(): BelongsToMany
    {
        return $this->belongsToMany(FormationQuestionReply::class, 'formation_question_reply_votes')
            ->withTimestamps();
    }

    /** @return HasMany<FavoriteCollection, $this> */
    public function favoriteCollections(): HasMany
    {
        return $this->hasMany(FavoriteCollection::class);
    }

    public function hasActiveFormationRegistration(): bool
    {
        return $this->formationRegistrations()
            ->whereIn('status', [
                FormationRegistration::STATUS_PENDING,
                FormationRegistration::STATUS_APPROVED,
                FormationRegistration::STATUS_WAITLISTED,
            ])
            ->where(fn (Builder $registration) => $registration
                ->where('status', '!=', FormationRegistration::STATUS_APPROVED)
                ->orWhere(fn (Builder $approved) => $approved->accessNotExpired()))
            ->exists();
    }

    public function canAccessLearningWorkspace(): bool
    {
        return $this->canAccessTrainerDashboard()
            || $this->hasActiveFormationRegistration()
            || $this->hasActivePremiumSubscription();
    }

    public function canAccessTrainerDashboard(): bool
    {
        return $this->can('view_trainer_dashboard')
            || $this->hasAnyRole(self::TRAINER_DASHBOARD_ROLES);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopePublicTrainer(Builder $query): Builder
    {
        return $query
            ->where('trainer_profile_public', true)
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->where(function (Builder $access): void {
                $access
                    ->whereHas('roles', fn (Builder $roles): Builder => $roles->whereIn('name', self::TRAINER_DASHBOARD_ROLES))
                    ->orWhereHas('permissions', fn (Builder $permissions): Builder => $permissions->where('name', 'view_trainer_dashboard'))
                    ->orWhereHas('roles.permissions', fn (Builder $permissions): Builder => $permissions->where('name', 'view_trainer_dashboard'));
            });
    }

    public function canAccessLearnerDashboard(): bool
    {
        return ($this->hasActiveFormationRegistration() || $this->hasActivePremiumSubscription())
            && ($this->can('view_learner_dashboard') || ! $this->canAccessTrainerDashboard());
    }

    /** @return HasMany<UserSubscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    /** @return HasMany<RewardTransaction, $this> */
    public function rewardTransactions(): HasMany
    {
        return $this->hasMany(RewardTransaction::class);
    }

    /** @return HasMany<RewardRedemption, $this> */
    public function rewardRedemptions(): HasMany
    {
        return $this->hasMany(RewardRedemption::class);
    }

    /** @return HasMany<PaymentCoupon, $this> */
    public function personalCoupons(): HasMany
    {
        return $this->hasMany(PaymentCoupon::class);
    }

    public function activeSubscription(): ?UserSubscription
    {
        if ($this->relationLoaded('subscriptions')) {
            return $this->getRelation('subscriptions')
                ->first(fn (UserSubscription $subscription): bool => $subscription->isCurrentlyActive());
        }

        return $this->subscriptions()
            ->with('plan')
            ->currentlyActive()
            ->latest('ends_at')
            ->first();
    }

    public function hasActivePremiumSubscription(): bool
    {
        if (! $this->hasVerifiedEmail() || ! $this->is_active) {
            return false;
        }

        if ($this->relationLoaded('subscriptions')) {
            return $this->getRelation('subscriptions')
                ->contains(fn (UserSubscription $subscription): bool => $subscription->isCurrentlyActive());
        }

        return $this->subscriptions()
            ->currentlyActive()
            ->exists();
    }

    public function rewardTierLabel(): string
    {
        return match ($this->getAttributes()['reward_tier'] ?? 'bronze') {
            'platinum' => __('Platine'),
            'gold' => __('Or'),
            'silver' => __('Argent'),
            default => __('Bronze'),
        };
    }

    /** @return HasMany<FormationCertificate, $this> */
    public function formationCertificates(): HasMany
    {
        return $this->hasMany(FormationCertificate::class);
    }

    /** @return HasMany<SocialAccount, $this> */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /** @return HasMany<FormationModulePurchase, $this> */
    public function formationModulePurchases(): HasMany
    {
        return $this->hasMany(FormationModulePurchase::class);
    }

    /** @return HasMany<UserModuleProgress, $this> */
    public function moduleProgress(): HasMany
    {
        return $this->hasMany(UserModuleProgress::class);
    }

    /** @return HasMany<UserProjectSubmission, $this> */
    public function projectSubmissions(): HasMany
    {
        return $this->hasMany(UserProjectSubmission::class);
    }

    /** @return HasMany<UserAssessmentAttempt, $this> */
    public function assessmentAttempts(): HasMany
    {
        return $this->hasMany(UserAssessmentAttempt::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<PostLike, $this> */
    public function postLikes(): HasMany
    {
        return $this->hasMany(PostLike::class);
    }

    /** @return HasMany<PostBookMark, $this> */
    public function postBookmarks(): HasMany
    {
        return $this->hasMany(PostBookMark::class);
    }

    /** @return HasMany<Contact, $this> */
    public function answeredContacts(): HasMany
    {
        return $this->hasMany(Contact::class, 'repondu_par');
    }

    /** @return HasMany<NewsletterCampaign, $this> */
    public function newsletterCampaigns(): HasMany
    {
        return $this->hasMany(NewsletterCampaign::class, 'cree_par');
    }

    /** @return HasMany<CommunityPost, $this> */
    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class);
    }

    /**
     * Return validated http/https social links keyed by platform.
     *
     * @return array<string, string>
     */
    public function safeSocialLinks(): array
    {
        $raw = is_array($this->social_links) ? $this->social_links : [];
        $allowed = ['github', 'linkedin', 'x', 'twitter', 'youtube', 'website'];
        $safe = [];

        foreach ($allowed as $platform) {
            $url = $raw[$platform] ?? null;

            if (! is_string($url) || trim($url) === '') {
                continue;
            }

            $url = trim($url);
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

            if (in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL)) {
                $safe[$platform] = $url;
            }
        }

        return $safe;
    }

    /**
     * Return only public trainer links using HTTPS.
     *
     * @return array<string, string>
     */
    public function safePublicTrainerSocialLinks(): array
    {
        $raw = is_array($this->social_links) ? $this->social_links : [];
        $links = [];

        foreach (['github', 'linkedin', 'x', 'website'] as $platform) {
            $url = $raw[$platform] ?? ($platform === 'x' ? ($raw['twitter'] ?? null) : null);

            if (! is_string($url) || trim($url) === '') {
                continue;
            }

            $url = trim($url);

            if (strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https' || ! filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }

            $links[$platform] = $url;
        }

        return $links;
    }

    /**
     * Return only fields approved for a public trainer profile.
     *
     * @return array{name: string, title: ?string, bio: ?string, photo: ?string, domains: list<string>, skills: list<string>, social_links: array<string, string>}
     */
    public function publicTrainerProfileData(): array
    {
        return [
            'name' => $this->name,
            'title' => $this->professional_title,
            'bio' => $this->bio,
            'photo' => $this->hasMedia('avatar') ? $this->getFirstMediaUrl('avatar', 'medium') : null,
            'domains' => $this->publicTrainerList($this->trainer_domains),
            'skills' => $this->publicTrainerList($this->trainer_skills),
            'social_links' => $this->safePublicTrainerSocialLinks(),
        ];
    }

    /**
     * @return list<string>
     */
    private function publicTrainerList(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $list = [];

        foreach ($items as $item) {
            if (is_string($item) && trim($item) !== '') {
                $list[] = trim($item);
            }
        }

        return $list;
    }

    /**
     * Return trainer calendar customization preferences merged with sensible defaults.
     *
     * @return array{default_view: string, week_starts_on: int, day_start_hour: int, day_end_hour: int, accent_color: string, show_formation_milestones: bool, default_meeting_url: ?string}
     */
    public function resolvedCalendarSettings(): array
    {
        $saved = is_array($this->trainer_calendar_settings) ? $this->trainer_calendar_settings : [];

        $savedView = $saved['default_view'] ?? null;
        $validCalendarViews = ['day', 'fourDay', 'month', 'week', 'year', 'planning'];
        $view = $savedView === 'agenda'
            ? 'planning'
            : (in_array($savedView, $validCalendarViews, true) ? $savedView : 'month');
        $weekStart = in_array((int) ($saved['week_starts_on'] ?? 1), [0, 1], true)
            ? (int) ($saved['week_starts_on'] ?? 1)
            : 1;
        $startHour = max(6, min(12, (int) ($saved['day_start_hour'] ?? 8)));
        $endHour = max($startHour + 4, min(23, (int) ($saved['day_end_hour'] ?? 20)));
        $accent = in_array($saved['accent_color'] ?? null, ['emerald', 'sky', 'amber', 'violet'], true)
            ? $saved['accent_color']
            : 'emerald';
        $meetingUrl = is_string($saved['default_meeting_url'] ?? null)
            && in_array(strtolower((string) parse_url($saved['default_meeting_url'], PHP_URL_SCHEME)), ['http', 'https'], true)
            ? trim($saved['default_meeting_url'])
            : null;

        return [
            'default_view' => $view,
            'week_starts_on' => $weekStart,
            'day_start_hour' => $startHour,
            'day_end_hour' => $endHour,
            'accent_color' => $accent,
            'show_formation_milestones' => (bool) ($saved['show_formation_milestones'] ?? true),
            'default_meeting_url' => $meetingUrl,
        ];
    }

    /** @return HasMany<CookieConsent, $this> */
    public function cookieConsents(): HasMany
    {
        return $this->hasMany(CookieConsent::class);
    }

    /**
     * Media Library
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')
            ->singleFile()
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Avatar de taille moyenne (carré 400x400) – pour profil, cartes, etc.
        $this->addMediaConversion('medium')
            ->performOnCollections('avatar')
            ->format('webp')
            ->width(400)
            ->height(400)                     // crop carré
            ->fit(Fit::Crop, 400, 400)
            ->quality(90)                     // excellente qualité
            ->sharpen(10)                     // netteté accrue
            ->withResponsiveImages()          // variantes automatiques (srcset)
            ->optimize()
            ->nonQueued();

        // Avatar miniature (carré 150x150) – pour listes, commentaires, notifications
        $this->addMediaConversion('thumb')
            ->performOnCollections('avatar')
            ->format('webp')
            ->width(150)
            ->height(150)
            ->fit(Fit::Crop, 150, 150)
            ->quality(90)
            ->sharpen(10)
            ->withResponsiveImages()
            ->optimize();
    }

    /**
     * Filament Accessors
     */
    public function getFilamentName(): string
    {
        return $this->name ? $this->name : "{$this->first_name} {$this->last_name}";
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatar_url;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active
            && $this->hasVerifiedEmail()
            && $this->hasAnyRole(['super_admin', 'admin', 'Manager']);
    }

    /**
     * Accessors
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->hasMedia('avatar')) {
            return $this->getFirstMediaUrl('avatar', 'medium');
        }

        // Générer les initiales via ui-avatars
        $name = trim($this->name ?? $this->email);
        if (empty($name)) {
            $initials = '?';
        } else {
            $parts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);
            $initials = collect($parts)
                ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                ->take(2)
                ->implode('');
        }

        return 'https://ui-avatars.com/api/?name='.urlencode($initials)
            .'&background=F59E0B&color=FFFFFF&size=128&bold=true';
    }

    /**
     * Détermine si cet utilisateur peut impersonner d'autres utilisateurs
     */
    public function canImpersonate(): bool
    {
        return $this->hasRole('super_admin') && $this->is_active;
    }

    /**
     * Détermine si cet utilisateur peut être impersonné
     */
    public function canBeImpersonated(): bool
    {
        if ($this->hasRole('super_admin')) {
            return false;
        }

        if ($this->id === Auth::id()) {
            return false;
        }

        return true;
    }

    /**
     * Check if user has admin role
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('super_admin') || $this->hasRole('admin');
    }

    /**
     * Check if user has editor role
     */
    public function isEditor(): bool
    {
        return $this->hasRole('editor');
    }

    /**
     * Boot method
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            if (empty($user->is_active)) {
                $user->is_active = true;
            }
        });
    }
}
