<?php

namespace App\Livewire\Dashboard;

use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Support\Notifications\NotificationBadge;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

class LearningSearch extends Component
{
    public string $search = '';

    public bool $showResults = false;

    public int $unreadCount = 0;

    /** @var array<int, array<string, mixed>> */
    public array $recentNotifications = [];

    public string $context = 'learning';

    public function updatedSearch(string $search): void
    {
        $this->search = mb_substr(Str::squish(strip_tags($search)), 0, 120);
        $this->showResults = $this->search !== '' && $this->context !== 'favorites';
        $this->dispatch('dashboard-search-updated', search: $this->search);
    }

    #[On('dashboard-search-cleared')]
    public function clearSearch(): void
    {
        $this->search = '';
        $this->showResults = false;
    }

    public function mount(string $context = 'learning'): void
    {
        $this->context = in_array($context, ['learning', 'notifications', 'favorites'], true)
            ? $context
            : 'learning';

        $this->refreshNotificationCount();
    }

    public function closeResults(): void
    {
        $this->showResults = false;
    }

    public function refreshNotificationCount(): void
    {
        $user = Auth::user();
        $this->unreadCount = $user instanceof User
            ? $user->unreadNotifications()->count()
            : 0;
        $this->recentNotifications = $user instanceof User
            ? $user->notifications()
                ->latest()
                ->limit(6)
                ->get()
                ->map(fn (DatabaseNotification $notification): array => $this->formatNotification($notification))
                ->all()
            : [];
    }

    public function markNotificationAsRead(string $notificationId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        $notification = $user->notifications()->whereKey($notificationId)->firstOrFail();
        $notification->markAsRead();

        $this->refreshNotificationCount();
    }

    public function markAllNotificationsAsRead(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        $user->unreadNotifications()->update(['read_at' => now()]);
        $this->refreshNotificationCount();
    }

    public function render(): View
    {
        $user = Auth::user();
        $search = mb_substr(Str::squish(strip_tags($this->search)), 0, 120);
        $isTrainer = $user instanceof User && $user->canAccessTrainerDashboard();
        $canManageAllFormations = $user instanceof User && $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
        $courses = collect();
        $modules = collect();
        $notifications = collect();
        if ($user instanceof User && $this->context === 'notifications' && $this->showResults && mb_strlen($search) >= 2) {
            $notifications = $user->notifications()
                ->latest()
                ->limit(100)
                ->get()
                ->filter(function (DatabaseNotification $notification) use ($search): bool {
                    $searchableText = collect($notification->data ?? [])
                        ->only([
                            'title',
                            'message',
                            'project_title',
                            'assessment_title',
                            'formation_title',
                            'contact_subject',
                            'type',
                            'status',
                            'feedback',
                            'participant_name',
                            'learner_name',
                        ])
                        ->filter(fn (mixed $value): bool => is_scalar($value))
                        ->implode(' ');

                    return Str::contains(Str::lower($searchableText), Str::lower($search));
                })
                ->take(8)
                ->map(function (DatabaseNotification $notification): array {
                    $data = $notification->data ?? [];
                    $badge = NotificationBadge::forData($data);
                    $title = $data['title']
                        ?? $data['project_title']
                        ?? $data['assessment_title']
                        ?? $data['formation_title']
                        ?? Str::headline((string) ($data['type'] ?? 'Notification'));
                    $detail = $data['message'] ?? $data['feedback'] ?? 'Mise à jour de votre espace';

                    return [
                        'title' => (string) $title,
                        'detail' => mb_substr(Str::squish((string) $detail), 0, 140),
                        'href' => route('notifications.show', ['notificationId' => $notification->getKey()]),
                        'icon' => $badge['icon'],
                        'badge' => $badge,
                        'readLabel' => $notification->read_at === null ? 'Non lue' : 'Lue',
                    ];
                })
                ->values();
        } elseif ($user instanceof User && $this->context === 'learning' && $this->showResults && mb_strlen($search) >= 2) {
            $courses = $this->searchCourses($search, $user, $isTrainer, $canManageAllFormations)
                ->map(fn (Formation $formation): array => [
                    'title' => $formation->localized('title'),
                    'detail' => filled($formation->localized('subtitle')) ? $formation->localized('subtitle') : __('Formation publiée'),
                    'href' => route('formations.show', ['formation' => $formation->slug]),
                    'icon' => 'academic-cap',
                    'type' => 'Formation',
                ]);

            $modules = $this->searchModules($search, $user, $isTrainer, $canManageAllFormations)
                ->filter(fn (FormationModule $module): bool => $module->formation instanceof Formation)
                ->map(fn (FormationModule $module): array => [
                    'title' => $module->localized('title'),
                    'detail' => $module->formation->title,
                    'href' => route('formations.show', [
                        'formation' => $module->formation->slug,
                        'module' => $module->slug,
                    ]),
                    'icon' => 'play-circle',
                    'type' => 'Leçon',
                ]);
        }

        return view('livewire.dashboard.learning-search', [
            'courses' => $courses,
            'modules' => $modules,
            'notifications' => $notifications,
            'recentNotifications' => $this->recentNotifications,
            'searchTerm' => $search,
            'searchContext' => $this->context,
            'searchPlaceholder' => match ($this->context) {
                'notifications' => 'Rechercher dans vos notifications…',
                'favorites' => 'Rechercher dans vos favoris…',
                default => 'Rechercher une formation, une leçon…',
            },
            'searchAriaLabel' => match ($this->context) {
                'notifications' => 'Rechercher dans vos notifications',
                'favorites' => 'Rechercher dans vos favoris',
                default => 'Rechercher une formation ou une leçon',
            },
            'moduleHeading' => $isTrainer
                ? ($canManageAllFormations ? 'Leçons de la plateforme' : 'Leçons de vos formations')
                : 'Leçons accessibles',
        ]);
    }

    /**
     * @return array{
     *     id: string,
     *     title: string,
     *     summary: string,
     *     href: string,
     *     icon: string,
     *     badge: array{label: string, color: string, icon: string},
     *     unread: bool,
     *     createdAt: string
     * }
     */
    private function formatNotification(DatabaseNotification $notification): array
    {
        $data = $notification->data ?? [];
        $badge = NotificationBadge::forData($data);
        $titleValue = $data['title']
            ?? $data['project_title']
            ?? $data['assessment_title']
            ?? $data['formation_title']
            ?? null;
        $messageValue = $data['message'] ?? $data['feedback'] ?? null;
        $title = is_scalar($titleValue) ? Str::squish((string) $titleValue) : '';
        $summary = is_scalar($messageValue) ? Str::squish((string) $messageValue) : '';
        if ($title === '') {
            $title = 'Nouvelle notification';
        }

        if ($summary === '') {
            $summary = 'Une mise à jour est disponible dans votre espace de formation.';
        }

        return [
            'id' => (string) $notification->getKey(),
            'title' => mb_substr($title, 0, 100),
            'summary' => mb_substr($summary, 0, 140),
            'href' => route('notifications.show', ['notificationId' => $notification->getKey()]),
            'icon' => $badge['icon'],
            'badge' => $badge,
            'unread' => $notification->read_at === null,
            'createdAt' => $notification->created_at?->diffForHumans() ?? 'À l’instant',
        ];
    }

    /**
     * @return Collection<int, Formation>
     */
    private function searchCourses(string $search, User $user, bool $isTrainer, bool $canManageAllFormations): Collection
    {
        if (mb_strlen($search) < 3) {
            $prefix = addcslashes($search, '\\%_').'%';
            $query = Formation::query()
                ->where(fn (Builder $query): Builder => $query
                    ->where('title', 'like', $prefix)
                    ->orWhere('slug', 'like', $prefix));

            return $this->applyCourseVisibility($query, $user, $isTrainer, $canManageAllFormations)
                ->orderBy('title')
                ->limit(5)
                ->get();
        }

        return Formation::search($search)
            ->take(5)
            ->query(fn (Builder $query): Builder => $this->applyCourseVisibility($query, $user, $isTrainer, $canManageAllFormations))
            ->get();
    }

    /**
     * @return Collection<int, FormationModule>
     */
    private function searchModules(string $search, User $user, bool $isTrainer, bool $canManageAllFormations): Collection
    {
        if (mb_strlen($search) < 3) {
            $prefix = addcslashes($search, '\\%_').'%';
            $query = FormationModule::query()
                ->where(fn (Builder $query): Builder => $query
                    ->where('title', 'like', $prefix)
                    ->orWhere('slug', 'like', $prefix));

            return $this->applyModuleVisibility($query, $user, $isTrainer, $canManageAllFormations)
                ->orderBy('title')
                ->limit(6)
                ->get();
        }

        return FormationModule::search($search)
            ->take(6)
            ->query(fn (Builder $query): Builder => $this->applyModuleVisibility($query, $user, $isTrainer, $canManageAllFormations))
            ->get();
    }

    private function applyCourseVisibility(Builder $query, User $user, bool $isTrainer, bool $canManageAllFormations): Builder
    {
        $query
            ->where('is_active', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());

        if ($isTrainer && ! $canManageAllFormations) {
            $query->where('user_id', $user->getKey());
        }

        return $query;
    }

    private function applyModuleVisibility(Builder $query, User $user, bool $isTrainer, bool $canManageAllFormations): Builder
    {
        $query
            ->without('projects')
            ->with('formation:id,title,slug,user_id,is_active,published_at,price')
            ->where('is_active', true)
            ->whereNotNull('slug')
            ->whereHas('formation', function (Builder $formationQuery) use ($user, $isTrainer, $canManageAllFormations): void {
                $formationQuery
                    ->where('is_active', true)
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now());

                if ($isTrainer) {
                    if (! $canManageAllFormations) {
                        $formationQuery->where('user_id', $user->getKey());
                    }

                    return;
                }

                $formationQuery->whereHas(
                    'registrations',
                    fn (Builder $registrations): Builder => $this->applyLearnerRegistrationAccess($registrations, $user),
                );
            });

        if (! $isTrainer) {
            $query
                ->whereDoesntHave('prerequisiteModule', function (Builder $prerequisite) use ($user): void {
                    $prerequisite
                        ->where('is_active', true)
                        ->whereDoesntHave('userProgress', fn (Builder $progress): Builder => $progress
                            ->where('user_id', $user->getKey())
                            ->where('status', 'completed'));
                })
                ->where(function (Builder $moduleAccess) use ($user): void {
                    $moduleAccess->where('is_paid', false)
                        ->orWhere(function (Builder $paidModule): void {
                            $paidModule
                                ->where('is_paid', true)
                                ->whereHas('formation', fn (Builder $formation): Builder => $formation->where('price', '>', 0));
                        });

                    if ($user->hasVerifiedEmail()) {
                        $moduleAccess->orWhere(function (Builder $paidModule) use ($user): void {
                            $paidModule
                                ->where('is_paid', true)
                                ->whereHas('purchases', fn (Builder $purchases): Builder => $purchases
                                    ->where('user_id', $user->getKey())
                                    ->where('status', FormationModulePurchase::STATUS_PAID));
                        });
                    }
                });
        }

        return $query;
    }

    /**
     * Restrict learner search results to approved registrations with valid payment access.
     *
     * @param  Builder<FormationRegistration>  $query
     * @return Builder<FormationRegistration>
     */
    private function applyLearnerRegistrationAccess(Builder $query, User $user): Builder
    {
        return $query
            ->where('user_id', $user->getKey())
            ->withActiveAccess();
    }
}
