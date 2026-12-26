<?php

namespace App\Livewire\Dashboard;

use App\Models\Announcement;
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
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

class LearningSearch extends Component
{
    public string $search = '';

    public bool $showResults = false;

    public string $scope = 'all';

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

    public function setScope(string $scope): void
    {
        $allowedScopes = ['all', 'navigation', 'courses', 'modules', 'events', 'notifications'];
        $this->scope = in_array($scope, $allowedScopes, true) ? $scope : 'all';

        if ($this->context !== 'favorites') {
            $this->showResults = true;
        }
    }

    public function applyQuickQuery(string $query): void
    {
        $this->updatedSearch($query);
    }

    #[On('dashboard-search-cleared')]
    public function clearSearch(): void
    {
        $this->search = '';
        $this->scope = 'all';
        $this->showResults = false;
    }

    public function mount(string $context = 'learning'): void
    {
        $this->context = in_array($context, ['learning', 'notifications', 'favorites'], true)
            ? $context
            : 'learning';

        if ($this->context === 'notifications') {
            $this->scope = 'notifications';
        }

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

        $this->dispatch('dashboard-notification-count-updated', count: $this->unreadCount);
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

        $navigationMatches = collect();
        $courses = collect();
        $modules = collect();
        $events = collect();
        $notifications = collect();

        $quickLinks = $user instanceof User
            ? $this->navigationCatalog($user, $isTrainer, $canManageAllFormations)->take(5)->values()
            : collect();
        $resumeItems = $user instanceof User && $this->context !== 'favorites'
            ? $this->quickResumeItems($user, $isTrainer)
            : collect();

        $hasSearchTerm = mb_strlen($search) >= 2;

        if ($user instanceof User && $this->showResults && $hasSearchTerm) {
            if ($this->context === 'notifications' || $this->scope === 'notifications') {
                $notifications = $this->searchNotifications($user, $search);
            }

            if ($this->context !== 'notifications') {
                if (in_array($this->scope, ['all', 'navigation'], true)) {
                    $navigationMatches = $this->searchNavigation($search, $user, $isTrainer, $canManageAllFormations);
                }

                if (in_array($this->scope, ['all', 'courses'], true)) {
                    $courses = $this->searchCourses($search, $user, $isTrainer, $canManageAllFormations)
                        ->map(function (Formation $formation): array {
                            $subtitle = $this->normalizeDisplayLabel($formation->localized('subtitle'));

                            return [
                                'title' => $this->normalizeDisplayLabel($formation->localized('title')),
                                'detail' => $subtitle !== '' ? $subtitle : __('Formation publiée'),
                                'href' => route('formations.show', ['formation' => $formation->slug]),
                                'icon' => 'academic-cap',
                                'type' => __('Formation'),
                            ];
                        });
                }

                if (in_array($this->scope, ['all', 'modules'], true)) {
                    $modules = $this->searchModules($search, $user, $isTrainer, $canManageAllFormations)
                        ->filter(fn (FormationModule $module): bool => $module->formation instanceof Formation)
                        ->map(fn (FormationModule $module): array => [
                            'title' => $this->normalizeDisplayLabel($module->localized('title')),
                            'detail' => $this->normalizeDisplayLabel($module->formation->localized('title')),
                            'href' => route('formations.show', [
                                'formation' => $module->formation->slug,
                                'module' => $module->slug,
                            ]),
                            'icon' => 'play-circle',
                            'type' => __('Leçon'),
                        ]);
                }

                if (in_array($this->scope, ['all', 'events'], true)) {
                    $events = $this->searchEvents($search, $user, $isTrainer);
                }
            }
        }

        $totalMatches = $navigationMatches->count()
            + $courses->count()
            + $modules->count()
            + $events->count()
            + $notifications->count();

        return view('livewire.dashboard.learning-search', [
            'navigationMatches' => $navigationMatches,
            'quickLinks' => $quickLinks,
            'resumeItems' => $resumeItems,
            'courses' => $courses,
            'modules' => $modules,
            'events' => $events,
            'notifications' => $notifications,
            'totalMatches' => $totalMatches,
            'recentNotifications' => $this->recentNotifications,
            'searchTerm' => $search,
            'searchContext' => $this->context,
            'isTrainer' => $isTrainer,
            'searchPlaceholder' => match ($this->context) {
                'notifications' => __('Rechercher dans vos notifications…'),
                'favorites' => __('Rechercher dans vos favoris…'),
                default => __('Rechercher une page, une formation, une leçon ou un événement…'),
            },
            'searchAriaLabel' => match ($this->context) {
                'notifications' => __('Rechercher dans vos notifications'),
                'favorites' => __('Rechercher dans vos favoris'),
                default => __('Recherche intelligente dans votre espace'),
            },
            'moduleHeading' => $isTrainer
                ? ($canManageAllFormations ? __('Leçons de la plateforme') : __('Leçons de vos formations'))
                : __('Leçons accessibles'),
            'suggestedQueries' => $isTrainer
                ? ['Laravel', 'Apprenants', 'Concours', 'Factures']
                : ['Laravel', 'Certificat', 'Évaluation', 'Campus'],
        ]);
    }

    /**
     * @return SupportCollection<int, array<string, mixed>>
     */
    private function searchNotifications(User $user, string $search): SupportCollection
    {
        $needle = $this->normalizeForSearch($search);

        return $user->notifications()
            ->latest()
            ->limit(100)
            ->get()
            ->filter(function (DatabaseNotification $notification) use ($needle): bool {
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

                return Str::contains($this->normalizeForSearch($searchableText), $needle);
            })
            ->take(8)
            ->map(function (DatabaseNotification $notification): array {
                $data = $notification->data ?? [];
                $badge = NotificationBadge::forData($data);
                $title = $data['title']
                    ?? $data['project_title']
                    ?? $data['assessment_title']
                    ?? $data['formation_title']
                    ?? Str::headline($this->normalizeDisplayLabel($data['type'] ?? 'Notification'));
                $detail = $data['message'] ?? $data['feedback'] ?? __('Mise à jour de votre espace');

                return [
                    'title' => $this->normalizeDisplayLabel($title),
                    'detail' => mb_substr($this->normalizeDisplayLabel($detail), 0, 140),
                    'href' => route('notifications.show', ['notificationId' => $notification->getKey()]),
                    'icon' => $badge['icon'],
                    'badge' => $badge,
                    'readLabel' => $notification->read_at === null ? __('Non lue') : __('Lue'),
                ];
            })
            ->values();
    }

    /** @return SupportCollection<int, array{title: string, detail: string, href: string, icon: string, group: string, keywords: string}> */
    private function searchNavigation(string $search, User $user, bool $isTrainer, bool $canManageAllFormations): SupportCollection
    {
        $tokens = collect(explode(' ', $this->normalizeForSearch($search)))
            ->filter(fn (string $token): bool => $token !== '')
            ->values();

        if ($tokens->isEmpty()) {
            return collect();
        }

        return $this->navigationCatalog($user, $isTrainer, $canManageAllFormations)
            ->map(function (array $item) use ($tokens): ?array {
                $item['group'] = $this->normalizeDisplayLabel($item['group']);
                $titleNorm = $this->normalizeForSearch($item['title']);
                $haystack = $this->normalizeForSearch([
                    $item['title'],
                    $item['detail'],
                    $item['keywords'],
                    $item['group'],
                ]);

                foreach ($tokens as $token) {
                    if (! Str::contains($haystack, $token)) {
                        return null;
                    }
                }

                $firstToken = (string) $tokens->first();
                $score = str_starts_with($titleNorm, $firstToken) ? 3 : (Str::contains($titleNorm, $firstToken) ? 2 : 1);
                $item['_score'] = $score;

                return $item;
            })
            ->filter()
            ->sortByDesc('_score')
            ->take(6)
            ->map(function (array $item): array {
                unset($item['_score']);

                return $item;
            })
            ->values();
    }

    /** @return SupportCollection<int, array{title: string, detail: string, href: string, icon: string, group: string, keywords: string}> */
    private function navigationCatalog(User $user, bool $isTrainer, bool $canManageAllFormations): SupportCollection
    {
        $items = collect([
            [
                'title' => __('Vue d’ensemble'),
                'detail' => __('Tableau de bord, indicateurs et activité'),
                'href' => route('dashboard'),
                'icon' => 'squares-2x2',
                'group' => __('Principal'),
                'keywords' => 'accueil dashboard stats apercu tableau bord',
            ],
        ]);

        if ($isTrainer) {
            $items = $items->merge([
                [
                    'title' => __('Suivi des apprenants'),
                    'detail' => __('Progression des cohortes et inscriptions'),
                    'href' => route('trainer.learners'),
                    'icon' => 'user-group',
                    'group' => __('Principal'),
                    'keywords' => 'apprenants etudiants inscrits cohortes',
                ],
                [
                    'title' => __('Remises et corrections'),
                    'detail' => __('Devoirs et rendus évalués'),
                    'href' => route('trainer.submissions.index'),
                    'icon' => 'clipboard-document-check',
                    'group' => __('Pédagogie'),
                    'keywords' => 'projets soumissions corrections devoirs',
                ],
                [
                    'title' => __('Examens finaux'),
                    'detail' => __('Validation des copies et résultats'),
                    'href' => route('trainer.exams'),
                    'icon' => 'document-check',
                    'group' => __('Pédagogie'),
                    'keywords' => 'examens epreuves notes copies',
                ],
                [
                    'title' => __('Suivi Campus'),
                    'detail' => __('Encadrement TFC et demandes étudiantes'),
                    'href' => route('trainer.campus'),
                    'icon' => 'building-library',
                    'group' => __('Campus'),
                    'keywords' => 'campus tfc encadrement etudiant rendez vous',
                ],
                [
                    'title' => __('Gestion de la communauté'),
                    'detail' => __('Modération, groupes Campus et adhésions'),
                    'href' => route('dashboard.community.manage'),
                    'icon' => 'user-group',
                    'group' => __('Communauté'),
                    'keywords' => 'communaute moderation publications groupes demandes membres signalements',
                ],
                [
                    'title' => __('Gestion des concours'),
                    'detail' => __('Épreuves, classements et jury'),
                    'href' => route('trainer.competitions'),
                    'icon' => 'trophy',
                    'group' => __('Campus'),
                    'keywords' => 'concours competitions jury corrections',
                ],
                [
                    'title' => __('Calendrier & événements'),
                    'detail' => __('Ateliers, visios et sessions'),
                    'href' => route('trainer.events'),
                    'icon' => 'calendar-days',
                    'group' => __('Campus'),
                    'keywords' => 'calendrier agenda mentorat visio planning',
                ],
            ]);

            if ($user->is_active) {
                $items->push([
                    'title' => __('Analytique du portfolio'),
                    'detail' => __('Audience, trafic et conversion en direct'),
                    'href' => $user->hasRole('super_admin')
                        ? route('filament.admin.pages.portfolio-analytics')
                        : route('trainer.portfolio-analytics'),
                    'icon' => 'chart-bar',
                    'group' => __('Analytique'),
                    'keywords' => 'analytique analytics statistiques live',
                ]);
            }
        } else {
            $items = $items->merge([
                [
                    'title' => __('Mes formations'),
                    'detail' => __('Cours en cours, progression et modules'),
                    'href' => route('formations.suivi'),
                    'icon' => 'academic-cap',
                    'group' => __('Principal'),
                    'keywords' => 'formations cours apprentissage modules lecons',
                ],
                [
                    'title' => __('Mes certificats'),
                    'detail' => __('Attestations obtenues et vérification'),
                    'href' => route('dashboard', ['section' => 'certificates']).'#mes-certificats',
                    'icon' => 'trophy',
                    'group' => __('Parcours'),
                    'keywords' => 'certificat diplome attestation pdf verification',
                ],
                [
                    'title' => __('Évaluations'),
                    'detail' => __('Quiz, bilans et scores détaillés'),
                    'href' => route('assessments.index'),
                    'icon' => 'clipboard-document-check',
                    'group' => __('Parcours'),
                    'keywords' => 'evaluations quiz tests qcm notes',
                ],
                [
                    'title' => __('Espace Campus'),
                    'detail' => __('Suivi TFC, mentorat et groupes'),
                    'href' => route('dashboard.campus'),
                    'icon' => 'building-library',
                    'group' => __('Campus'),
                    'keywords' => 'campus tfc memoire etudiant mentorat groupe',
                ],
            ]);
        }

        return $items->merge([
            [
                'title' => __('Questions-réponses'),
                'detail' => __('Échanges et entraide sur les leçons'),
                'href' => route('questions.index'),
                'icon' => 'chat-bubble-left-right',
                'group' => __('Pédagogie'),
                'keywords' => 'questions reponses forum aide',
            ],
            [
                'title' => __('Notifications'),
                'detail' => __('Alertes, confirmations et suivi'),
                'href' => route('notifications'),
                'icon' => 'bell',
                'group' => __('Compte'),
                'keywords' => 'notifications alertes messages',
            ],
            [
                'title' => __('Mes favoris'),
                'detail' => __('Contenus et formations sauvegardés'),
                'href' => route('dashboard.favorites'),
                'icon' => 'heart',
                'group' => __('Campus'),
                'keywords' => 'favoris wishlist enregistres',
            ],
            [
                'title' => __('Mes événements'),
                'detail' => __('Inscriptions aux sessions et concours'),
                'href' => route('dashboard.events'),
                'icon' => 'calendar-days',
                'group' => __('Campus'),
                'keywords' => 'evenements webinaires ateliers calendrier',
            ],
            [
                'title' => __('Récompenses'),
                'detail' => __('Solde de points et avantages'),
                'href' => route('dashboard.rewards'),
                'icon' => 'gift',
                'group' => __('Compte'),
                'keywords' => 'recompenses points badges bonus',
            ],
            [
                'title' => __('Paiements & Factures'),
                'detail' => __('Historique des transactions et reçus PDF'),
                'href' => route('dashboard.billing'),
                'icon' => 'credit-card',
                'group' => __('Compte'),
                'keywords' => 'paiements factures recus stripe carte',
            ],
            [
                'title' => __('Abonnement Premium'),
                'detail' => __('Avantages et gestion de formule'),
                'href' => route('premium.index'),
                'icon' => 'sparkles',
                'group' => __('Compte'),
                'keywords' => 'abonnement premium pro vip',
            ],
            [
                'title' => __('Mon profil'),
                'detail' => __('Identité, bio, avatar et préférences'),
                'href' => route('profile.edit'),
                'icon' => 'user-circle',
                'group' => __('Compte'),
                'keywords' => 'profil compte photo bio parametres',
            ],
            [
                'title' => __('Sécurité'),
                'detail' => __('Mot de passe, 2FA et sessions'),
                'href' => route('security.edit'),
                'icon' => 'shield-check',
                'group' => __('Compte'),
                'keywords' => 'securite mot passe 2fa authentification',
            ],
        ])->map(function (array $item): array {
            foreach (['title', 'detail', 'href', 'icon', 'group', 'keywords'] as $key) {
                $item[$key] = $this->normalizeDisplayLabel($item[$key] ?? '');
            }

            return $item;
        });
    }

    /** @return SupportCollection<int, array{title: string, detail: string, href: string, icon: string, type: string}> */
    private function quickResumeItems(User $user, bool $isTrainer): SupportCollection
    {
        if ($isTrainer) {
            return Formation::query()
                ->where('is_active', true)
                ->where('user_id', $user->getKey())
                ->latest('updated_at')
                ->limit(2)
                ->get(['id', 'title', 'slug', 'subtitle'])
                ->map(fn (Formation $formation): array => [
                    'title' => $this->normalizeDisplayLabel($formation->localized('title')),
                    'detail' => $this->normalizeDisplayLabel(__('Gérer votre formation')),
                    'href' => route('formations.show', ['formation' => $formation->slug]),
                    'icon' => 'academic-cap',
                    'type' => $this->normalizeDisplayLabel(__('Formateur')),
                ]);
        }

        return FormationRegistration::query()
            ->where('user_id', $user->getKey())
            ->withActiveAccess()
            ->whereHas('formation', fn (Builder $query): Builder => $query->where('is_active', true))
            ->with('formation:id,title,slug,subtitle')
            ->latest('updated_at')
            ->limit(2)
            ->get()
            ->filter(fn (FormationRegistration $registration): bool => $registration->formation instanceof Formation)
            ->map(fn (FormationRegistration $registration): array => [
                'title' => $this->normalizeDisplayLabel($registration->formation->localized('title')),
                'detail' => $this->normalizeDisplayLabel(__('Reprendre votre apprentissage')),
                'href' => route('formations.learn', ['formation' => $registration->formation->slug]),
                'icon' => 'play-circle',
                'type' => $this->normalizeDisplayLabel(__('En cours')),
            ])
            ->values();
    }

    /** @return SupportCollection<int, array{title: string, detail: string, href: string, icon: string, type: string}> */
    private function searchEvents(string $search, User $user, bool $isTrainer): SupportCollection
    {
        $contains = '%'.addcslashes($search, '\\%_').'%';

        return Announcement::query()
            ->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->where(function (Builder $query) use ($contains): void {
                $query->where('title', 'like', $contains)
                    ->orWhere('message', 'like', $contains);
            })
            ->latest('event_starts_at')
            ->limit(10)
            ->get()
            ->filter(fn (Announcement $announcement): bool => $announcement->isVisibleTo($user))
            ->take(4)
            ->map(function (Announcement $announcement) use ($isTrainer): array {
                $isCompetition = method_exists($announcement, 'isCompetition') && $announcement->isCompetition();

                return [
                    'title' => $this->normalizeDisplayLabel($announcement->localized('title')),
                    'detail' => $announcement->event_starts_at
                        ? $announcement->event_starts_at->translatedFormat('d M Y · H:i')
                        : mb_substr($this->normalizeDisplayLabel($announcement->localized('message')), 0, 90),
                    'href' => $isCompetition
                        ? route('concours.show', ['announcement' => $announcement])
                        : ($isTrainer ? route('trainer.events') : route('dashboard.events')),
                    'icon' => $isCompetition ? 'trophy' : 'calendar-days',
                    'type' => $this->normalizeDisplayLabel($isCompetition ? __('Concours') : __('Événement')),
                ];
            })
            ->values();
    }

    private function normalizeForSearch(mixed $value): string
    {
        if (is_array($value)) {
            return collect($value)
                ->map(fn (mixed $item): string => $this->normalizeForSearch($item))
                ->filter(fn (string $item): bool => $item !== '')
                ->implode(' ');
        }

        if (! is_scalar($value) && ! $value instanceof \Stringable) {
            return '';
        }

        return Str::ascii(Str::lower(Str::squish(strip_tags((string) $value))));
    }

    private function normalizeDisplayLabel(mixed $value): string
    {
        if (is_array($value)) {
            return collect($value)
                ->map(fn (mixed $item): string => $this->normalizeDisplayLabel($item))
                ->filter(fn (string $item): bool => $item !== '')
                ->implode(' · ');
        }

        if (! is_scalar($value) && ! $value instanceof \Stringable) {
            return '';
        }

        return Str::squish(strip_tags((string) $value));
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
        $likeTerm = mb_strlen($search) < 3
            ? addcslashes($search, '\\%_').'%'
            : '%'.addcslashes($search, '\\%_').'%';

        if (mb_strlen($search) >= 3) {
            $scoutResults = Formation::search($search)
                ->take(5)
                ->query(fn (Builder $query): Builder => $this->applyCourseVisibility($query, $user, $isTrainer, $canManageAllFormations))
                ->get();

            if ($scoutResults->isNotEmpty()) {
                return $scoutResults;
            }
        }

        $query = Formation::query()
            ->where(fn (Builder $query): Builder => $query
                ->where('title', 'like', $likeTerm)
                ->orWhere('subtitle', 'like', $likeTerm)
                ->orWhere('slug', 'like', $likeTerm));

        return $this->applyCourseVisibility($query, $user, $isTrainer, $canManageAllFormations)
            ->orderBy('title')
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, FormationModule>
     */
    private function searchModules(string $search, User $user, bool $isTrainer, bool $canManageAllFormations): Collection
    {
        $likeTerm = mb_strlen($search) < 3
            ? addcslashes($search, '\\%_').'%'
            : '%'.addcslashes($search, '\\%_').'%';

        if (mb_strlen($search) >= 3) {
            $scoutResults = FormationModule::search($search)
                ->take(6)
                ->query(fn (Builder $query): Builder => $this->applyModuleVisibility($query, $user, $isTrainer, $canManageAllFormations))
                ->get();

            if ($scoutResults->isNotEmpty()) {
                return $scoutResults;
            }
        }

        $query = FormationModule::query()
            ->where(fn (Builder $query): Builder => $query
                ->where('title', 'like', $likeTerm)
                ->orWhere('slug', 'like', $likeTerm));

        return $this->applyModuleVisibility($query, $user, $isTrainer, $canManageAllFormations)
            ->orderBy('title')
            ->limit(6)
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
