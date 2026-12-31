<?php

use App\Actions\Formations\ChangeFormationRegistrationStatus;
use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Transition;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component {
    public Formation $formation;

    public $likesCount = 0;

    public $isLiked = false;

    public $bookmarksCount = 0;

    public string $registrationSuccessMessage = '';

    #[Locked]
    public $isBookmarked = false;

    #[Locked]
    public int $approvedReviewCount = 0;

    #[Locked]
    public int $ratedReviewCount = 0;

    #[Locked]
    public float $averageReviewRating = 0;

    #[Locked]
    public int $enrolledLearnerCount = 0;

    #[Locked]
    public ?string $activeModule = null;

    #[Locked]
    public ?string $activeProject = null;

    public bool $showModulePurchaseModal = false;

    #[Locked]
    public ?string $purchaseModuleId = null;

    public bool $modulePurchaseTermsAccepted = false;

    /** @return Collection<int, array<string, mixed>> */
    #[Computed]
    public function instructorTrainers(): Collection
    {
        if (! $this->formation->user_id) {
            return collect();
        }

        $trainer = User::query()
            ->publicTrainer()
            ->select([
                'id',
                'name',
                'first_name',
                'last_name',
                'professional_title',
                'bio',
                'social_links',
                'trainer_domains',
                'trainer_skills',
                'created_at',
            ])
            ->with([
                'media',
                'formations' => fn ($query) => $query
                    ->published()
                    ->whereKeyNot($this->formation->getKey())
                    ->with('category')
                    ->withCount([
                        'modules as active_modules_count' => static fn ($moduleQuery) => $moduleQuery->where('is_active', true),
                        'registrations as approved_registrations_count' => static fn ($regQuery) => $regQuery->where('status', FormationRegistration::STATUS_APPROVED),
                    ])
                    ->orderByDesc('views_count')
                    ->orderByDesc('published_at'),
            ])
            ->withCount([
                'formations as published_formations_count' => static fn ($query) => $query->published(),
                'posts as published_posts_count' => static fn ($query) => $query->published(),
            ])
            ->whereKey($this->formation->user_id)
            ->first();

        if (! $trainer) {
            return collect();
        }

        $profile = $trainer->publicTrainerProfileData();
        $formations = $trainer->formations;
        $derivedDomains = $formations
            ->map(static fn ($formation): ?string => $formation->category?->name)
            ->filter()
            ->countBy()
            ->sortDesc()
            ->keys()
            ->take(5)
            ->values()
            ->all();

        $hasExplicitDomains = $profile['domains'] !== [];

        $totalModules = FormationModule::query()
            ->where('is_active', true)
            ->whereHas('formation', static fn ($query) => $query->published()->where('user_id', $trainer->getKey()))
            ->count();

        return collect([
            [
                'id' => (string) $trainer->getKey(),
                ...$profile,
                'display_domains' => $hasExplicitDomains ? $profile['domains'] : $derivedDomains,
                'domains_are_derived' => ! $hasExplicitDomains && $derivedDomains !== [],
                'stats' => [
                    'formations' => (int) ($trainer->published_formations_count ?? $formations->count()),
                    'modules' => $totalModules,
                    'posts' => (int) ($trainer->published_posts_count ?? 0),
                    'learners' => (int) $formations->sum('approved_registrations_count'),
                    'views' => (int) $formations->sum('views_count'),
                ],
                    'preview_formations' => $formations
                    ->take(3)
                    ->map(static fn ($formation): array => [
                        'title' => (string) $formation->title,
                        'url' => route('formations.show', $formation->slug),
                        'category' => $formation->category?->name,
                        'niveau' => $formation->niveau,
                        'delivery_mode' => $formation->delivery_mode,
                        'modules_count' => (int) $formation->active_modules_count,
                    ])
                    ->values()
                    ->all(),
                'created_year' => $trainer->created_at?->year,
                'profile_url' => route('formateurs.show', $trainer->getKey()),
            ],
        ]);
    }

    public function mount(Formation $formation): void
    {
        abort_unless($formation->is_active && $formation->published_at?->isPast(), 404);

        $this->formation = $formation;
        $this->formation->loadMissing('user.media');
        $this->loadFormationRelations();
        $this->formation->loadCount([
            'comments as approved_reviews_count' => fn(Builder $query): Builder => $query->approved(),
            'registrations as enrolled_learners_count' => fn(Builder $query): Builder => $query->withActiveAccess(),
        ]);
        $this->approvedReviewCount = (int) $this->formation->approved_reviews_count;
        $this->enrolledLearnerCount = (int) $this->formation->enrolled_learners_count;
        $reviewRatings = $this->formation
            ->comments()
            ->approved()
            ->whereNull('parent_id')
            ->get(['metadata'])
            ->pluck('metadata')
            ->map(fn(mixed $metadata): mixed => is_array($metadata) ? $metadata['rating'] ?? null : null)
            ->filter(fn(mixed $rating): bool => is_numeric($rating) && (int) $rating >= 1 && (int) $rating <= 5)
            ->values();
        $this->ratedReviewCount = $reviewRatings->count();
        $this->averageReviewRating = $reviewRatings->isNotEmpty() ? round((float) $reviewRatings->avg(), 1) : 0;
        $sessionKey = 'viewed_formation_' . $formation->id;
        if (!session()->has($sessionKey)) {
            $this->formation->increment('views_count');
            session()->put($sessionKey, true);
        }
        $user = Auth::user();

        if (method_exists($this->formation, 'likes')) {
            $this->likesCount = $this->formation->likes()->count();
            if ($user) {
                $this->isLiked = $this->formation->isLikedBy($user);
            }
        }

        if ($user instanceof User) {
            $this->isBookmarked = $this->formation->isBookmarkedBy($user);
            $this->bookmarksCount = $this->formation->bookmarkedBy()->count();
        }

        $requestedModuleSlug = request()->query('module');
        $requestedModule = is_string($requestedModuleSlug) ? $this->formation->modules->firstWhere('slug', $requestedModuleSlug) : null;

        if (
            $requestedModule
            && (float) ($this->formation->price ?? 0) <= 0
            && $requestedModule->is_paid
            && !$this->moduleIsLocked($requestedModule)
            && !$this->canAccessModuleContent($requestedModule)
        ) {
            $this->openModulePurchase($requestedModule->getKey());
        } elseif ($requestedModule && $this->canAccessLearningContent && $this->canAccessModuleContent($requestedModule) && !$this->moduleIsLocked($requestedModule)) {
            $this->activeModule = (string) $requestedModule->getKey();
        } elseif ($user instanceof User && $this->canAccessLearningContent) {
            $lastProgress = UserModuleProgress::query()
                ->where('user_id', $user->getKey())
                ->whereNotNull('last_accessed_project_id')
                ->whereHas('module', fn (Builder $query): Builder => $query
                    ->where('formation_id', $this->formation->getKey())
                    ->where('is_active', true))
                ->with(['module.projects'])
                ->latest('last_accessed_at')
                ->first();
            $lastProject = $lastProgress?->module?->projects
                ->firstWhere('id', $lastProgress->last_accessed_project_id);
            $lastModule = $lastProgress?->module;

            if (
                $lastModule instanceof FormationModule
                && $lastProject !== null
                && $this->canAccessModuleContent($lastModule)
                && ! $this->moduleIsLocked($lastModule)
            ) {
                $this->activeModule = (string) $lastModule->getKey();
                $this->activeProject = (string) $lastProject->getKey();
            }
        }
    }

    public function hydrate(): void
    {
        $this->loadFormationRelations();
    }

    private function loadFormationRelations(): void
    {
        $this->formation->load([
            'category',
            'media',
            'tags',
            'user.media',
            'modules' => function (Builder|HasMany $query): void {
                $query->where('is_active', true);
            },
            'modules.skills',
            'modules.prerequisiteModule',
            'modules.media',
            'modules.projects',
            'modules.assessments' => function (Builder|HasMany $query): void {
                $query->where('is_active', true);
            },
            'assessments' => function (Builder|HasMany $query): void {
                $query->where('is_active', true);
            },
        ]);
    }

    #[Computed]
    public function learningObjectives(): Collection
    {
        $this->formation->loadMissing([
            'modules' => function (Builder|HasMany $query): void {
                $query->where('is_active', true);
            },
        ]);

        return $this->formation->modules->flatMap(fn(FormationModule $module): array => is_array($module->localized('objectives')) ? $module->localized('objectives') : [])->filter(fn(mixed $objective): bool => is_string($objective) && filled($objective))->unique()->take(8)->values();
    }

    #[Computed]
    public function learningSkills(): Collection
    {
        $this->formation->loadMissing([
            'modules' => function (Builder|HasMany $query): void {
                $query->where('is_active', true);
            },
        ]);
        $this->formation->modules->loadMissing('skills');

        return $this->formation->modules->flatMap(fn(FormationModule $module): Collection => $module->skills)->unique('id')->take(10)->values();
    }

    #[Computed]
    public function pdfs()
    {
        if (!$this->canAccessLearningContent) {
            return collect();
        }

        return $this->formation->getMedia('documents', ['mime_type' => 'application/pdf'])->map(
            fn($media) => [
                'url' => route('formations.media', [$this->formation->slug, $media->getKey()]),
                'name' => $media->name ?? ($media->file_name ?? 'Document'),
                'size' => $media->size,
                'file_name' => $media->file_name,
            ],
        );
    }

    #[Computed]
    public function hasPdf()
    {
        return $this->canAccessLearningContent && $this->formation->getFirstMedia('documents', ['mime_type' => 'application/pdf']) !== null;
    }

    #[Computed]
    public function existingRegistration(): ?FormationRegistration
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            return null;
        }

        return $user->formationRegistrations()->whereBelongsTo($this->formation, 'formation')->first();
    }

    #[Computed]
    public function availableSeats(): ?int
    {
        return $this->formation->availableRegistrationSeats();
    }

    #[Computed]
    public function admissionAssessment(): ?Assessment
    {
        if (!$this->formation->requires_admission_test) {
            return null;
        }

        return $this->formation->admissionAssessment()->where('formation_id', $this->formation->getKey())->whereNull('formation_module_id')->where('type', 'admission')->first();
    }

    #[Computed]
    public function admissionPassed(): bool
    {
        $user = Auth::user();

        return ($user instanceof User && $user->hasActivePremiumSubscription()) || $this->formation->hasPassedAdmissionTest($user instanceof User ? $user : null);
    }

    #[Computed]
    public function latestAdmissionAttempt(): ?UserAssessmentAttempt
    {
        $user = Auth::user();
        $assessment = $this->admissionAssessment;

        if (!$user instanceof User || !$assessment) {
            return null;
        }

        return $assessment->attempts()->whereBelongsTo($user, 'user')->latest('started_at')->first();
    }

    #[Computed]
    public function admissionAttemptsRemaining(): int
    {
        $user = Auth::user();
        $assessment = $this->admissionAssessment;

        if (!$user instanceof User || !$assessment) {
            return 0;
        }

        $attemptCount = $assessment->attempts()->whereBelongsTo($user, 'user')->count();

        return max(0, min(2, max(1, (int) $assessment->attempts_limit)) - $attemptCount);
    }

    #[Computed]
    public function canRegister(): bool
    {
        $user = Auth::user();

        return $this->formation->acceptsRegistrations() && !($user instanceof User && $user->hasActivePremiumSubscription()) && $this->formation->hasPassedAdmissionTest($user instanceof User ? $user : null) && (!$this->existingRegistration || !$this->existingRegistration->isOpen());
    }

    #[Computed]
    public function canAccessLearningContent(): bool
    {
        return $this->formation->canAccessLearningContent(Auth::user());
    }

    #[Computed]
    public function modulePurchases(): Collection
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            return collect();
        }

        return FormationModulePurchase::query()->where('user_id', $user->getKey())->whereHas('module', fn(Builder $query): Builder => $query->where('formation_id', $this->formation->getKey()))->get()->keyBy('formation_module_id');
    }

    #[Computed]
    public function completedModuleIds(): array
    {
        $user = Auth::user();

        if (!$user instanceof User || !$this->canAccessLearningContent) {
            return [];
        }

        return UserModuleProgress::query()->where('user_id', $user->getKey())->where('status', 'completed')->whereHas('module', fn(Builder $query): Builder => $query->where('formation_id', $this->formation->getKey())->where('is_active', true))->pluck('formation_module_id')->all();
    }

    #[Computed]
    public function lockedModuleIds(): array
    {
        $user = Auth::user();

        if (!$user instanceof User || !$this->canAccessLearningContent) {
            return [];
        }

        $lockedModuleIds = [];
        $modules = FormationModule::query()->with('prerequisiteModule')->where('formation_id', $this->formation->getKey())->where('is_active', true)->get();

        foreach ($modules as $module) {
            if (!$module->prerequisite_module_id) {
                continue;
            }

            $prerequisite = $module->prerequisiteModule;

            if (!$prerequisite || $prerequisite->formation_id !== $this->formation->getKey()) {
                $lockedModuleIds[] = $module->getKey();

                continue;
            }

            if ($prerequisite->is_active && !in_array($prerequisite->getKey(), $this->completedModuleIds, true)) {
                $lockedModuleIds[] = $module->getKey();
            }
        }

        return $lockedModuleIds;
    }

    public function moduleIsCompleted(FormationModule $module): bool
    {
        return in_array($module->getKey(), $this->completedModuleIds, true);
    }

    public function startAdmissionTest(): void
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            session()->put('url.intended', route('formations.show', $this->formation->slug));
            $this->redirectRoute('login');

            return;
        }

        if (!$user->hasVerifiedEmail()) {
            $this->redirectRoute('verification.notice');

            return;
        }

        if ($user->hasActivePremiumSubscription()) {
            $this->redirectRoute('formations.learn', ['formation' => $this->formation->slug], navigate: true);

            return;
        }

        $assessment = $this->admissionAssessment;

        if (!$assessment || !$assessment->is_active) {
            Flux::toast(heading: __('Test indisponible'), text: __('Le test d’admission est momentanément indisponible. Réessayez plus tard.'), variant: 'warning');

            return;
        }

        $this->redirectRoute('assessments.take', $assessment);
    }

    public function moduleIsLocked(FormationModule $module): bool
    {
        return in_array($module->getKey(), $this->lockedModuleIds, true);
    }

    public function canAccessModuleContent(FormationModule $module): bool
    {
        if ($module->formation_id !== $this->formation->getKey() || !$module->is_active || !$this->canAccessLearningContent) {
            return false;
        }

        if ((float) ($this->formation->price ?? 0) > 0 || !$module->is_paid) {
            return true;
        }

        $user = Auth::user();

        return $user instanceof User && $user->hasVerifiedEmail() && $this->modulePurchases->get($module->getKey())?->status === FormationModulePurchase::STATUS_PAID;
    }

    public function moduleIsPaywalled(FormationModule $module): bool
    {
        return $module->is_paid && (float) ($this->formation->price ?? 0) <= 0 && !$this->canAccessModuleContent($module);
    }

    #[Computed]
    public function selectedModulePurchase(): ?FormationModulePurchase
    {
        if (!$this->selectedModule) {
            return null;
        }

        return $this->modulePurchases->get($this->selectedModule->getKey());
    }

    public function openRegistration(): void
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            session()->put('url.intended', url()->current());
            $this->redirectRoute('login');

            return;
        }

        if (!$user->hasVerifiedEmail()) {
            $message = 'Vérifiez votre adresse email avant de vous inscrire.';
            $this->addError('registration', $message);
            Flux::toast(heading: 'Email à vérifier', text: $message, variant: 'warning');

            return;
        }

        if ($user->hasActivePremiumSubscription()) {
            $this->redirectRoute('formations.learn', ['formation' => $this->formation->slug], navigate: true);

            return;
        }

        if (!$this->formation->hasPassedAdmissionTest($user)) {
            $message = __('Réussissez le test d’admission avant de vous inscrire à cette formation.');
            $this->addError('registration', $message);
            Flux::toast(heading: __('Test d’admission requis'), text: $message, variant: 'warning');

            return;
        }

        if (!$this->canRegister) {
            $message = 'Vous ne pouvez pas vous inscrire à cette formation pour le moment.';
            $this->addError('registration', $message);
            Flux::toast(heading: 'Inscription indisponible', text: $message, variant: 'warning');

            return;
        }

        $this->redirectRoute('formations.registration', ['formation' => $this->formation->slug], navigate: true);
    }

    public function openModulePurchase(string $moduleId): void
    {
        $module = $this->formation->modules->firstWhere('id', $moduleId);

        if (!$module instanceof FormationModule || !$module->is_active) {
            abort(404);
        }

        $this->activeModule = $module->getKey();
        $this->activeProject = null;

        if ($this->moduleIsLocked($module)) {
            Flux::toast(heading: 'Étape verrouillée', text: 'Terminez le module prérequis avant de continuer.', variant: 'warning');

            return;
        }

        $user = Auth::user();

        if ($user instanceof User && $this->formation->canAccessModuleContent($module, $user)) {
            $this->setModule($moduleId);

            return;
        }

        if ((float) ($this->formation->price ?? 0) > 0) {
            $this->openRegistration();

            return;
        }

        if (!$module->is_paid || (float) ($module->price ?? 0) <= 0) {
            $this->setModule($moduleId);

            return;
        }

        $user = Auth::user();

        if (!$user instanceof User) {
            session()->put('url.intended', url()->current());
            $this->redirectRoute('login');

            return;
        }

        if (!$user->hasVerifiedEmail()) {
            Flux::toast(heading: 'Email à vérifier', text: 'Vérifiez votre adresse email pour acheter un module.', variant: 'warning');

            return;
        }

        if ($this->canAccessModuleContent($module)) {
            return;
        }

        $registration = $this->existingRegistration;

        if (!$registration) {
            $this->openRegistration();

            return;
        }

        if ($registration->status !== FormationRegistration::STATUS_APPROVED || $registration->payment_status !== FormationRegistration::PAYMENT_FREE) {
            Flux::toast(heading: 'Inscription requise', text: 'Votre inscription gratuite doit être approuvée avant de demander l’accès à un module premium.', variant: 'warning');

            return;
        }

        $purchase = $this->modulePurchases->get($module->getKey());

        if ($purchase?->status === FormationModulePurchase::STATUS_PENDING) {
            if ($purchase->payment_method === 'stripe' || (blank($purchase->payment_method) && blank($purchase->payment_reference))) {
                $this->redirectRoute('dashboard.billing', [
                    'checkout' => 'module',
                    'record' => $purchase->getKey(),
                ], navigate: true);

                return;
            }

            $this->purchaseModuleId = $module->getKey();
            $this->showModulePurchaseModal = true;

            return;
        }

        $this->purchaseModuleId = $module->getKey();
        $this->modulePurchaseTermsAccepted = false;
        $this->resetValidation(['modulePurchaseTermsAccepted']);
        $this->showModulePurchaseModal = true;
    }

    public function requestModulePurchase(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail() && $this->formation->canAccessLearningContent($user), 403);

        $module = $this->formation->modules->firstWhere('id', $this->purchaseModuleId);
        abort_unless($module instanceof FormationModule && $module->is_active && $module->is_paid && (float) ($module->price ?? 0) > 0 && (float) ($this->formation->price ?? 0) <= 0, 404);

        abort_if($this->moduleIsLocked($module), 403);

        $validated = $this->validate(
            [
                'modulePurchaseTermsAccepted' => ['accepted'],
            ],
            [
                'modulePurchaseTermsAccepted.accepted' => 'Acceptez les conditions d’achat pour envoyer la demande.',
            ],
        );

        $purchase = DB::transaction(function () use ($module, $user, $validated): FormationModulePurchase {
            $lockedFormation = Formation::query()->lockForUpdate()->findOrFail($this->formation->getKey());

            abort_unless($lockedFormation->is_active && $lockedFormation->published_at?->isPast() && (float) ($lockedFormation->price ?? 0) <= 0, 404);
            abort_unless($lockedFormation->canAccessLearningContent($user), 403);

            $lockedModule = FormationModule::query()->where('formation_id', $this->formation->getKey())->lockForUpdate()->with('prerequisiteModule')->findOrFail($module->getKey());

            abort_unless($lockedModule->is_active && $lockedModule->is_paid && (float) ($lockedModule->price ?? 0) > 0, 404);

            abort_if(!$lockedModule->prerequisitesSatisfiedFor((string) $user->getKey()), 403);

            $purchase = FormationModulePurchase::query()->where('formation_module_id', $lockedModule->getKey())->where('user_id', $user->getKey())->lockForUpdate()->first();

            if ($purchase?->status === FormationModulePurchase::STATUS_PAID) {
                return $purchase->load(['module.formation', 'user']);
            }

            if ($purchase?->status === FormationModulePurchase::STATUS_PENDING) {
                return $purchase->load(['module.formation', 'user']);
            }

            $purchaseData = [
                'user_id' => $user->getKey(),
                'status' => FormationModulePurchase::STATUS_PENDING,
                'amount' => $lockedModule->price,
                'currency' => $lockedFormation->currency ?: 'USD',
                'payment_reference' => '',
                'payment_method' => null,
                'payment_provider' => null,
                'terms_accepted_at' => $validated['modulePurchaseTermsAccepted'] ? now() : null,
                'approved_at' => null,
                'admin_notes' => null,
            ];

            if ($purchase) {
                $purchase->fill($purchaseData)->save();
            } else {
                $purchase = $lockedModule->purchases()->create($purchaseData);
            }

            return $purchase->load(['module.formation', 'user']);
        }, attempts: 3);

        unset($this->modulePurchases, $this->selectedModulePurchase);

        if ($purchase->status === FormationModulePurchase::STATUS_PAID) {
            Flux::toast(heading: 'Module déjà débloqué', text: 'Vous avez déjà accès à ce contenu.', variant: 'success');

            return;
        }

        $this->showModulePurchaseModal = false;
        $this->modulePurchaseTermsAccepted = false;
        $this->redirectRoute('dashboard.billing', [
            'checkout' => 'module',
            'record' => $purchase->getKey(),
        ], navigate: true);
    }

    public function cancelRegistration(ChangeFormationRegistrationStatus $changeStatus): void
    {
        $registration = $this->existingRegistration;

        if (!$registration?->isOpen()) {
            $message = 'Cette inscription ne peut plus être annulée.';
            $this->addError('registration', $message);
            Flux::toast(heading: 'Annulation impossible', text: $message, variant: 'danger');

            return;
        }

        $changeStatus($registration, FormationRegistration::STATUS_CANCELLED);
        $this->registrationSuccessMessage = 'Votre inscription a été annulée.';
        Flux::toast(heading: 'Inscription annulée', text: $this->registrationSuccessMessage, variant: 'success');
    }

    public function rendering(\Illuminate\View\View $view): void
    {
        $title = $this->formation->meta_title ?: $this->formation->localized('title');
        $view->title($title);
        $imageUrl = $this->formation->getFirstMediaUrl('cover') ?: asset('images/logo-app.svg');
        $description = $this->formation->meta_description
            ?: $this->formation->localizedPlainText('excerpt', 160)
            ?: $this->formation->localizedPlainText('content', 160);
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => $this->formation->localized('title'),
            'url' => route('formations.show', $this->formation->slug),
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => route('formations.show', $this->formation->slug),
            ],
            'image' => [$imageUrl],
            'description' => $description,
            'provider' => ['@type' => 'Person', 'name' => 'Gauthier Lobanga'],
        ];
        $view->layoutData([
            'seoDescription' => $description,
            'seoImage' => $imageUrl,
            'seoType' => 'article',
            'seoKeywords' => $this->formation->tags->pluck('name')->toArray(),
            'schema' => $schema,
        ]);
    }

    #[Computed]
    public function activeVideo(): ?\Spatie\MediaLibrary\MediaCollections\Models\Media
    {
        $module = $this->selectedModule;

        if (!$module || !$this->formation->canAccessModuleContent($module, Auth::user())) {
            return null;
        }

        return $module->getFirstMedia('videos');
    }

    #[Computed]
    public function selectedModule(): ?FormationModule
    {
        if (blank($this->activeModule)) {
            return null;
        }

        $module = $this->formation->modules->firstWhere('id', $this->activeModule);

        $module?->loadMissing(['skills', 'prerequisiteModule', 'projects', 'assessments']);

        return $module;
    }

    #[Computed]
    public function selectedModuleAssessments(): Collection
    {
        $assessments = $this->selectedModule?->assessments ?? collect();
        $user = Auth::user();

        if ($assessments->isEmpty()) {
            return $assessments;
        }

        if (!$user instanceof User) {
            return $assessments->map(
                fn(Assessment $assessment): array => [
                    'assessment' => $assessment,
                    'attempt' => null,
                ],
            );
        }

        $latestAttempts = $user->assessmentAttempts()->whereIn('assessment_id', $assessments->modelKeys())->latest('started_at')->get()->unique('assessment_id')->keyBy('assessment_id');

        return $assessments->map(
            fn(Assessment $assessment): array => [
                'assessment' => $assessment,
                'attempt' => $latestAttempts->get($assessment->getKey()),
            ],
        );
    }

    #[Computed]
    public function canAttemptFormationAssessment(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $this->formation->canAccessLearningContent($user);
    }

    public function canAttemptAssessment(Assessment $assessment, ?FormationModule $module = null): bool
    {
        $user = Auth::user();

        if (!$user instanceof User || !$assessment->is_active) {
            return false;
        }

        if ($assessment->formation_id !== null && $assessment->formation_id !== $this->formation->getKey()) {
            return false;
        }

        if ($assessment->formation_module_id !== null) {
            $module ??= $this->formation->modules->firstWhere('id', $assessment->formation_module_id);

            if (!$module || $module->formation_id !== $this->formation->getKey() || !$this->formation->canAccessModuleContent($module, $user) || !$module->prerequisitesSatisfiedFor((string) $user->getKey())) {
                return false;
            }
        }

        if ($assessment->type === 'admission') {
            return true;
        }

        return $user->hasVerifiedEmail() && $this->formation->canAccessLearningContent($user) && $this->canAttemptFormationAssessment;
    }

    #[Computed]
    public function selectedProject(): ?ModuleProject
    {
        if (blank($this->activeProject)) {
            return null;
        }

        foreach ($this->formation->modules as $module) {
            $project = $module->projects->firstWhere('id', $this->activeProject);

            if ($project) {
                return $project;
            }
        }

        return null;
    }

    #[Computed]
    public function selectedModuleSummary(): string
    {
        return Str::limit($this->selectedModule?->localizedPlainText('description') ?? '', 240);
    }

    #[Computed]
    public function selectedProjectSummary(): string
    {
        return Str::limit($this->selectedProject?->localizedPlainText('description') ?? '', 240);
    }

    #[Computed]
    public function previousFormation()
    {
        return Formation::published()->where('id', '<', $this->formation->id)->latest('published_at')->first();
    }

    #[Computed]
    public function nextFormation()
    {
        return Formation::published()->where('id', '>', $this->formation->id)->oldest('published_at')->first();
    }

    #[Transition(type: 'backward')]
    public function goToPreviousFormation($id)
    {
        $formation = Formation::published()->whereKey($id)->firstOrFail();

        return $this->redirectRoute('formations.show', $formation);
    }

    #[Transition(type: 'forward')]
    public function goToNextFormation($id)
    {
        $formation = Formation::published()->whereKey($id)->firstOrFail();

        return $this->redirectRoute('formations.show', $formation);
    }

    #[Computed]
    public function relatedFormations()
    {
        return Formation::published()
            ->with(['category', 'media', 'user.media'])
            ->where('id', '!=', $this->formation->id)
            ->where('delivery_mode', $this->formation->delivery_mode)
            ->where('formation_category_id', $this->formation->formation_category_id)
            ->latest('published_at')
            ->take(3)
            ->get();
    }

    #[Computed]
    public function galleryImages()
    {
        return $this->formation->getMedia('gallery')->map(
            fn($media) => [
                'url' => $media->hasGeneratedConversion('large') ? $media->getUrl('large') : $media->getUrl(),
                'medium' => $media->hasGeneratedConversion('card') ? $media->getUrl('card') : $media->getUrl(),
                'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                'title' => $media->getCustomProperty('title', ''),
                'description' => $media->getCustomProperty('description', ''),
                'alt' => $media->getCustomProperty('alt', $this->formation->localized('title')),
            ],
        );
    }

    #[Computed]
    public function videos()
    {
        if (!$this->canAccessLearningContent) {
            return collect();
        }

        return $this->formation->getMedia('videos')->map(
            fn($media) => [
                'url' => route('formations.media', [$this->formation->slug, $media->getKey()]),
                'name' => $media->name ?? $media->file_name,
                'mime_type' => $media->mime_type,
                'poster' => $media->getCustomProperty('poster', ''),
            ],
        );
    }

    #[Computed]
    public function hasVideo()
    {
        return $this->canAccessLearningContent && $this->formation->getFirstMedia('videos') !== null;
    }

    public function like()
    {
        if (!method_exists($this->formation, 'likes')) {
            return;
        }
        $user = Auth::user();
        if (!$user) {
            return;
        }
        if ($this->formation->isLikedBy($user)) {
            $this->formation->likes()->where('user_id', $user->id)->delete();
            $this->isLiked = false;
        } else {
            $this->formation->likes()->create(['user_id' => $user->id]);
            $this->isLiked = true;
        }
        $this->likesCount = $this->formation->likes()->count();
    }

    public function bookmark(): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 401);
        abort_unless($this->formation->is_active && $this->formation->published_at?->isPast(), 404);

        if ($this->formation->isBookmarkedBy($user)) {
            $this->formation->bookmarkedBy()->detach($user->getKey());
        } else {
            $this->formation->bookmarkedBy()->syncWithoutDetaching([$user->getKey()]);
        }

        $this->isBookmarked = $this->formation->isBookmarkedBy($user);
        $this->bookmarksCount = $this->formation->bookmarkedBy()->count();
    }

    // --------------------------------------------------------------
    // --------------------------------------------------------------
    //  Navigation modules / projets (CORRIGÉE)
    // --------------------------------------------------------------
    public function setModule(?string $moduleId = null): void
    {
        if (blank($moduleId)) {
            $this->activeModule = null;
            $this->activeProject = null;

            return;
        }

        $module = $this->formation->modules->firstWhere('id', $moduleId);
        if (!$module) {
            $this->addError('module', 'Module introuvable.');

            return;
        }

        if ($this->moduleIsLocked($module)) {
            $this->addError('module', 'Terminez d’abord le module prérequis pour débloquer cette étape.');

            return;
        }

        $this->resetValidation(['module', 'project']);
        $this->activeModule = $moduleId;
        $this->activeProject = null;

        if (!$this->canAccessModuleContent($module)) {
            if ($module->is_paid && (float) ($this->formation->price ?? 0) <= 0) {
                $this->openModulePurchase($moduleId);
            } else {
                $this->openRegistration();
            }

            return;
        }
    }

    public function setProject(string $projectId): void
    {
        $projectModule = null;

        foreach ($this->formation->modules as $module) {
            if ($module->projects->contains('id', $projectId)) {
                $projectModule = $module;
                break;
            }
        }

        if (!$projectModule) {
            $this->addError('project', 'Projet introuvable.');

            return;
        }

        if ($this->moduleIsLocked($projectModule)) {
            $this->addError('project', 'Terminez d’abord le module prérequis pour débloquer ce projet.');

            return;
        }

        $this->resetValidation(['module', 'project']);
        $this->activeProject = $projectId;
        $this->activeModule = $projectModule->getKey();

        if (!$this->canAccessModuleContent($projectModule)) {
            if ($projectModule->is_paid && (float) ($this->formation->price ?? 0) <= 0) {
                $this->openModulePurchase($projectModule->getKey());
            } else {
                $this->openRegistration();
            }

            return;
        }

        $user = Auth::user();

        if ($user instanceof User) {
            $progress = UserModuleProgress::query()->firstOrNew([
                'user_id' => $user->getKey(),
                'formation_module_id' => $projectModule->getKey(),
            ]);
            $progress->forceFill([
                'status' => $progress->status === 'completed' ? 'completed' : 'in_progress',
                'started_at' => $progress->started_at ?? now(),
                'last_accessed_at' => now(),
                'last_accessed_project_id' => $projectId,
            ])->save();
        }
    }
};
?>

<div class="min-h-screen bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]">
    @if ($formation->requires_admission_test)
        <section class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 sm:pt-7 lg:px-8" aria-labelledby="admission-test-heading">
            <div
                class="flex flex-col gap-5 rounded-sm border border-emerald-600/25 bg-white p-5 dark:border-emerald-400/25 dark:bg-[#0c1815] sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="flex min-w-0 items-start gap-4">
                    <span
                        class="grid size-11 shrink-0 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 text-emerald-700 dark:border-emerald-400/25 dark:text-emerald-300">
                        <flux:icon.academic-cap class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <p
                            class="text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            {{ __('Étape préalable · admission') }}</p>
                        <h2 id="admission-test-heading"
                            class="mt-1 text-base font-semibold tracking-tight text-[#0b1f1a] dark:text-white">
                            {{ __('Validez votre niveau avant l’inscription') }}</h2>
                        <p class="mt-1 max-w-3xl text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9] sm:text-sm">
                            {{ __('Cette formation demande la réussite d’une évaluation d’admission avant l’ouverture des inscriptions et des cours.') }}
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs font-medium text-[#345448] dark:text-[#b8cdc4]">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 dark:border-white/[0.08] dark:bg-[#08120e]">
                                <flux:icon.sparkles class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                {{ __('Niveau :') }}
                                {{ $formation->niveau ? __($formation->niveau) : __('Tous niveaux') }}
                            </span>
                            @if ($this->admissionAssessment)
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <flux:icon.check-badge class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                    {{ __('Seuil requis :') }}
                                    {{ number_format((float) $this->admissionAssessment->passing_score, 0) }} %
                                </span>
                                @if ($this->admissionAssessment->duration_minutes)
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 dark:border-white/[0.08] dark:bg-[#08120e]">
                                        <flux:icon.clock class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                        {{ $this->admissionAssessment->duration_minutes }} min
                                    </span>
                                @endif
                                @if ($this->latestAdmissionAttempt?->score !== null)
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 font-semibold dark:border-white/[0.08] dark:bg-[#08120e]">
                                        {{ __('Dernier score :') }}
                                        {{ number_format((float) $this->latestAdmissionAttempt->score, 1, ',', ' ') }} %
                                    </span>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 flex-col items-stretch gap-2 sm:items-end">
                    @if ($this->admissionPassed)
                        <span
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-4 text-xs font-semibold text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300"><flux:icon.check-circle
                                class="size-4" /> {{ __('Admission validée') }}</span>
                        <span
                            class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Vous pouvez maintenant vous inscrire.') }}</span>
                    @elseif (!$this->admissionAssessment || !$this->admissionAssessment->is_active)
                        <span
                            class="inline-flex h-10 items-center justify-center rounded-xs border border-amber-500/25 bg-amber-500/10 px-4 text-xs font-semibold text-amber-800 dark:border-amber-400/25 dark:text-amber-300">{{ __('Évaluation momentanément indisponible') }}</span>
                    @elseif (!auth()->user() || !auth()->user()->hasVerifiedEmail())
                        <button type="button" wire:click="startAdmissionTest"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">{{ auth()->user() ? __('Vérifier mon adresse e-mail') : __('Se connecter pour passer le test') }}
                            <flux:icon.arrow-right class="size-4" /></button>
                    @elseif ($this->admissionAttemptsRemaining > 0 || $this->latestAdmissionAttempt?->status === 'started')
                        <button type="button" wire:click="startAdmissionTest"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">{{ $this->latestAdmissionAttempt?->status === 'started' ? __('Reprendre le test') : ($this->latestAdmissionAttempt ? __('Voir le résultat et réessayer') : __('Passer le test')) }}
                            <flux:icon.arrow-right class="size-4" /></button>
                        <span
                            class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ $this->latestAdmissionAttempt?->status === 'started' ? __('Votre tentative est en cours.') : trans_choice(':count tentative restante|:count tentatives restantes', $this->admissionAttemptsRemaining, ['count' => $this->admissionAttemptsRemaining]) }}</span>
                    @else
                        <span
                            class="inline-flex h-10 items-center justify-center rounded-xs border border-amber-500/25 bg-amber-500/10 px-4 text-xs font-semibold text-amber-800 dark:border-amber-400/25 dark:text-amber-300">{{ __('Tentatives autorisées épuisées') }}</span>
                        @if ($this->latestAdmissionAttempt)
                            <button type="button" wire:click="startAdmissionTest"
                                class="text-xs font-semibold text-emerald-700 underline underline-offset-4 dark:text-emerald-400">{{ __('Consulter le dernier résultat') }}</button>
                        @endif
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($formation->delivery_mode === 'in_person')
        <x-formations.in-person-show :formation="$formation" :available-seats="$this->availableSeats" :can-register="$this->canRegister" :can-access-learning-content="$this->canAccessLearningContent"
            :existing-registration="$this->existingRegistration" :objectives="$this->learningObjectives" :registration-success-message="$registrationSuccessMessage" :is-bookmarked="$isBookmarked" :admission-required="$formation->requires_admission_test" :admission-passed="$this->admissionPassed"
            :admission-assessment="$this->admissionAssessment" :selected-module="$this->selectedModule" :selected-module-summary="$this->selectedModuleSummary" :can-access-selected-module="$this->selectedModule ? $this->canAccessModuleContent($this->selectedModule) : false" />
    @else
        <x-formations.online-show :formation="$formation" :objectives="$this->learningObjectives" :skills="$this->learningSkills" :related-formations="$this->relatedFormations"
            :can-register="$this->canRegister" :can-access-learning-content="$this->canAccessLearningContent" :existing-registration="$this->existingRegistration" :approved-review-count="$approvedReviewCount" :rated-review-count="$ratedReviewCount"
            :average-review-rating="$averageReviewRating" :enrolled-learner-count="$enrolledLearnerCount" :is-bookmarked="$isBookmarked" :admission-required="$formation->requires_admission_test" :admission-passed="$this->admissionPassed"
            :admission-assessment="$this->admissionAssessment" :selected-module="$this->selectedModule" :selected-module-summary="$this->selectedModuleSummary" :selected-module-assessments="$this->selectedModuleAssessments" :selected-project="$this->selectedProject"
            :selected-project-summary="$this->selectedProjectSummary" :locked-module-ids="$this->lockedModuleIds" :completed-module-ids="$this->completedModuleIds" :can-access-selected-module="$this->selectedModule ? $this->canAccessModuleContent($this->selectedModule) : false" :instructor-trainers="$this->instructorTrainers" />
    @endif
    <flux:modal wire:model="showModulePurchaseModal" variant="floating" class="w-full max-w-xl" scroll="body">
        @php
            $modulePurchase = $purchaseModuleId ? $this->modulePurchases->get($purchaseModuleId) : null;
            $purchaseModule = $purchaseModuleId ? $formation->modules->firstWhere('id', $purchaseModuleId) : null;
        @endphp
        @if ($purchaseModule)
            <div class="space-y-5">
                <div class="flex items-start gap-3.5">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-sm border border-amber-500/25 bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                        <flux:icon.lock-closed class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-amber-700 dark:text-amber-300">
                            {{ __('Accès premium') }}</p>
                        <flux:heading size="lg" class="mt-0.5 text-zinc-950 dark:text-white">
                            {{ $purchaseModule->title }}</flux:heading>
                        <flux:text class="mt-1 text-zinc-600 dark:text-zinc-400">{{ $formation->localized('title') }}
                        </flux:text>
                    </div>
                </div>

                @if ($modulePurchase?->status === \App\Models\FormationModulePurchase::STATUS_PENDING && ($modulePurchase->payment_method !== 'stripe' || filled($modulePurchase->payment_reference)))
                    <div class="rounded-sm border border-amber-500/25 bg-amber-50/80 p-4 dark:bg-amber-500/10">
                        <p class="font-semibold text-amber-950 dark:text-amber-100">
                            {{ __('Votre référence est en cours de vérification') }}</p>
                        <p class="mt-1.5 text-sm leading-6 text-zinc-700 dark:text-zinc-300">{{ __('Référence :') }}
                            <span class="font-semibold">{{ $modulePurchase->payment_reference }}</span>.
                            {{ __('Une notification vous sera envoyée après décision.') }}
                        </p>
                    </div>
                @else
                    <div
                        class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <div class="flex items-center justify-between gap-4">
                            <span
                                class="text-sm font-medium text-zinc-600 dark:text-zinc-300">{{ __('Montant à régler') }}</span>
                            <span
                                class="text-xl font-bold tabular-nums text-zinc-950 dark:text-white">{{ \Illuminate\Support\Number::currency((float) $purchaseModule->price, $formation->currency, locale: app()->getLocale()) }}</span>
                        </div>
                        <p class="mt-1.5 text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                            {{ __('Choisissez votre mode de règlement sur la page de paiement. L’accès sera ouvert après confirmation du règlement.') }}
                        </p>
                    </div>

                    <form wire:submit="requestModulePurchase" class="space-y-4">
                        <flux:checkbox wire:model="modulePurchaseTermsAccepted"
                            label="{{ __('J’accepte les conditions d’achat du module et je comprends que l’accès sera débloqué après confirmation du paiement.') }}" />
                        <flux:error name="modulePurchaseTermsAccepted" />
                        <div
                            class="flex flex-col-reverse gap-3 border-t border-emerald-950/[0.08] pt-4 sm:flex-row sm:justify-end dark:border-white/[0.08]">
                            <flux:modal.close>
                                <flux:button variant="ghost" type="button" class="w-full rounded-xs sm:w-auto">
                                    {{ __('Fermer') }}
                                </flux:button>
                            </flux:modal.close>
                            <flux:button variant="primary" type="submit" class="w-full rounded-xs sm:w-auto"
                                wire:loading.attr="disabled" wire:target="requestModulePurchase">
                                <span wire:loading.remove
                                    wire:target="requestModulePurchase">{{ __('Continuer vers le paiement') }}</span>
                                <span wire:loading
                                    wire:target="requestModulePurchase">{{ __('Envoi en cours…') }}</span>
                            </flux:button>
                        </div>
                    </form>
                @endif
            </div>
        @endif
    </flux:modal>

    @script
        <script>
            if (window.hljs && typeof window.hljs.highlightAll === 'function') {
                window.hljs.highlightAll();
            }
        </script>
    @endscript
</div>
