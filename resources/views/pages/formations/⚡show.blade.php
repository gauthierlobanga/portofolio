<?php

use App\Actions\Analytics\TrackPortfolioEvent;
use App\Actions\Formations\ChangeFormationRegistrationStatus;
use App\Actions\Formations\NotifyFormationTeamOfRegistration;
use App\Actions\Formations\RegisterForFormation;
use App\Actions\Newsletter\SubscribeToNewsletter;
use App\Exceptions\Formations\FormationRegistrationException;
use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Notifications\FormationModulePurchaseAdminAlert;
use App\Notifications\FormationModulePurchaseSubmitted;
use App\Notifications\FormationRegistrationSubmitted;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Transition;
use Livewire\Component;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

new #[Layout('layouts::main')] class extends Component
{
    public Formation $formation;

    public $likesCount = 0;

    public $isLiked = false;

    public $bookmarksCount = 0;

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

    public bool $showRegistrationModal = false;

    public string $registrationMessage = '';

    public string $paymentReference = '';

    public bool $termsAccepted = false;

    public bool $privacyAccepted = false;

    public bool $newsletterOptIn = false;

    #[Locked]
    public int $registrationStep = 1;

    public array $registrationDetails = [
        'first_name' => '',
        'last_name' => '',
        'telephone' => '',
        'city' => '',
        'country' => '',
        'level' => 'beginner',
        'situation' => 'student',
        'discovery_source' => '',
        'objective' => '',
        'has_computer' => true,
        'accessibility_needs' => false,
    ];

    public string $paymentPreference = 'full';

    public string $registrationSuccessMessage = '';

    public bool $showModulePurchaseModal = false;

    #[Locked]
    public ?string $purchaseModuleId = null;

    public string $modulePaymentReference = '';

    public bool $modulePurchaseTermsAccepted = false;

    public function mount(Formation $formation): void
    {
        abort_unless($formation->is_active && $formation->published_at?->isPast(), 404);

        $this->formation = $formation;
        $this->formation->loadMissing('user.media');
        $this->loadFormationRelations();
        $this->formation->loadCount([
            'comments as approved_reviews_count' => fn (Builder $query): Builder => $query->approved(),
            'registrations as enrolled_learners_count' => fn (Builder $query): Builder => $query->withActiveAccess(),
        ]);
        $this->approvedReviewCount = (int) $this->formation->approved_reviews_count;
        $this->enrolledLearnerCount = (int) $this->formation->enrolled_learners_count;
        $reviewRatings = $this->formation
            ->comments()
            ->approved()
            ->whereNull('parent_id')
            ->get(['metadata'])
            ->pluck('metadata')
            ->map(fn (mixed $metadata): mixed => is_array($metadata) ? $metadata['rating'] ?? null : null)
            ->filter(fn (mixed $rating): bool => is_numeric($rating) && (int) $rating >= 1 && (int) $rating <= 5)
            ->values();
        $this->ratedReviewCount = $reviewRatings->count();
        $this->averageReviewRating = $reviewRatings->isNotEmpty() ? round((float) $reviewRatings->avg(), 1) : 0;
        $sessionKey = 'viewed_formation_'.$formation->id;
        if (! session()->has($sessionKey)) {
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

        if ($requestedModule && $this->canAccessLearningContent && $this->canAccessModuleContent($requestedModule) && ! $this->moduleIsLocked($requestedModule)) {
            $this->activeModule = (string) $requestedModule->getKey();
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
            'user',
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

        return $this->formation->modules->flatMap(fn (FormationModule $module): array => is_array($module->objectives) ? $module->objectives : [])->filter(fn (mixed $objective): bool => is_string($objective) && filled($objective))->unique()->take(8)->values();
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

        return $this->formation->modules->flatMap(fn (FormationModule $module): Collection => $module->skills)->unique('id')->take(10)->values();
    }

    #[Computed]
    public function pdfs()
    {
        if (! $this->canAccessLearningContent) {
            return collect();
        }

        return $this->formation->getMedia('documents', ['mime_type' => 'application/pdf'])->map(
            fn ($media) => [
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

        if (! $user instanceof User) {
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
        if (! $this->formation->requires_admission_test) {
            return null;
        }

        return $this->formation->admissionAssessment()
            ->where('formation_id', $this->formation->getKey())
            ->whereNull('formation_module_id')
            ->where('type', 'admission')
            ->first();
    }

    #[Computed]
    public function admissionPassed(): bool
    {
        $user = Auth::user();

        return $this->formation->hasPassedAdmissionTest($user instanceof User ? $user : null);
    }

    #[Computed]
    public function latestAdmissionAttempt(): ?UserAssessmentAttempt
    {
        $user = Auth::user();
        $assessment = $this->admissionAssessment;

        if (! $user instanceof User || ! $assessment) {
            return null;
        }

        return $assessment->attempts()
            ->whereBelongsTo($user, 'user')
            ->latest('started_at')
            ->first();
    }

    #[Computed]
    public function admissionAttemptsRemaining(): int
    {
        $user = Auth::user();
        $assessment = $this->admissionAssessment;

        if (! $user instanceof User || ! $assessment) {
            return 0;
        }

        $attemptCount = $assessment->attempts()
            ->whereBelongsTo($user, 'user')
            ->count();

        return max(0, max(1, (int) $assessment->attempts_limit) - $attemptCount);
    }

    #[Computed]
    public function canRegister(): bool
    {
        $user = Auth::user();

        return $this->formation->acceptsRegistrations()
            && $this->formation->hasPassedAdmissionTest($user instanceof User ? $user : null)
            && (! $this->existingRegistration || ! $this->existingRegistration->isOpen());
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

        if (! $user instanceof User) {
            return collect();
        }

        return FormationModulePurchase::query()->where('user_id', $user->getKey())->whereHas('module', fn (Builder $query): Builder => $query->where('formation_id', $this->formation->getKey()))->get()->keyBy('formation_module_id');
    }

    #[Computed]
    public function completedModuleIds(): array
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->canAccessLearningContent) {
            return [];
        }

        return UserModuleProgress::query()->where('user_id', $user->getKey())->where('status', 'completed')->whereHas('module', fn (Builder $query): Builder => $query->where('formation_id', $this->formation->getKey())->where('is_active', true))->pluck('formation_module_id')->all();
    }

    #[Computed]
    public function lockedModuleIds(): array
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->canAccessLearningContent) {
            return [];
        }

        $lockedModuleIds = [];
        $modules = FormationModule::query()->with('prerequisiteModule')->where('formation_id', $this->formation->getKey())->where('is_active', true)->get();

        foreach ($modules as $module) {
            if (! $module->prerequisite_module_id) {
                continue;
            }

            $prerequisite = $module->prerequisiteModule;

            if (! $prerequisite || $prerequisite->formation_id !== $this->formation->getKey()) {
                $lockedModuleIds[] = $module->getKey();

                continue;
            }

            if ($prerequisite->is_active && ! in_array($prerequisite->getKey(), $this->completedModuleIds, true)) {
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

        if (! $user instanceof User) {
            session()->put('url.intended', route('formations.show', $this->formation->slug));
            $this->redirectRoute('login');

            return;
        }

        if (! $user->hasVerifiedEmail()) {
            $this->redirectRoute('verification.notice');

            return;
        }

        $assessment = $this->admissionAssessment;

        if (! $assessment || ! $assessment->is_active) {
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
        if ($module->formation_id !== $this->formation->getKey()
            || ! $module->is_active
            || ! $this->canAccessLearningContent) {
            return false;
        }

        if ((float) ($this->formation->price ?? 0) > 0 || ! $module->is_paid) {
            return true;
        }

        $user = Auth::user();

        return $user instanceof User && $user->hasVerifiedEmail() && $this->modulePurchases->get($module->getKey())?->status === FormationModulePurchase::STATUS_PAID;
    }

    public function moduleIsPaywalled(FormationModule $module): bool
    {
        return $module->is_paid && (float) ($this->formation->price ?? 0) <= 0 && ! $this->canAccessModuleContent($module);
    }

    #[Computed]
    public function selectedModulePurchase(): ?FormationModulePurchase
    {
        if (! $this->selectedModule) {
            return null;
        }

        return $this->modulePurchases->get($this->selectedModule->getKey());
    }

    public function openRegistration(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            session()->put('url.intended', url()->current());
            $this->redirectRoute('login');

            return;
        }

        if (! $user->hasVerifiedEmail()) {
            $message = 'Vérifiez votre adresse email avant de vous inscrire.';
            $this->addError('registration', $message);
            Flux::toast(heading: 'Email à vérifier', text: $message, variant: 'warning');

            return;
        }

        if (! $this->formation->hasPassedAdmissionTest($user)) {
            $message = __('Réussissez le test d’admission avant de vous inscrire à cette formation.');
            $this->addError('registration', $message);
            Flux::toast(heading: __('Test d’admission requis'), text: $message, variant: 'warning');

            return;
        }

        if (! $this->canRegister) {
            $message = 'Vous ne pouvez pas vous inscrire à cette formation pour le moment.';
            $this->addError('registration', $message);
            Flux::toast(heading: 'Inscription indisponible', text: $message, variant: 'warning');

            return;
        }

        $this->resetValidation();
        $this->registrationSuccessMessage = '';
        $this->registrationMessage = '';
        $this->paymentReference = '';
        $this->termsAccepted = false;
        $this->privacyAccepted = false;
        $this->newsletterOptIn = false;
        $this->registrationStep = 1;
        $nameParts = preg_split('/\s+/u', trim($user->name), 2, PREG_SPLIT_NO_EMPTY) ?: [];
        $this->registrationDetails = [
            'first_name' => $user->first_name ?: ($nameParts[0] ?? ''),
            'last_name' => $user->last_name ?: ($nameParts[1] ?? ''),
            'telephone' => (string) ($user->telephone ?? ''),
            'city' => '',
            'country' => '',
            'level' => 'beginner',
            'situation' => 'student',
            'discovery_source' => '',
            'objective' => '',
            'has_computer' => true,
            'accessibility_needs' => false,
        ];
        $this->paymentPreference = (float) ($this->formation->price ?? 0) > 0 ? 'full' : 'free';
        $this->showRegistrationModal = true;
    }

    public function continueRegistration(): void
    {
        if ($this->registrationStep === 2) {
            $this->validate([
                'registrationDetails.first_name' => ['required', 'string', 'max:100'],
                'registrationDetails.last_name' => ['required', 'string', 'max:100'],
                'registrationDetails.telephone' => ['nullable', 'string', 'max:40'],
                'registrationDetails.city' => ['required', 'string', 'max:120'],
                'registrationDetails.country' => ['required', 'string', 'max:100'],
            ]);
        }

        if ($this->registrationStep === 3) {
            $this->validate([
                'registrationDetails.level' => ['required', 'in:beginner,intermediate,advanced'],
                'registrationDetails.situation' => ['required', 'in:student,employee,freelance,job_seeker,other'],
                'registrationDetails.discovery_source' => ['nullable', 'in:search,social,recommendation,blog,other'],
                'registrationDetails.objective' => ['nullable', 'string', 'max:500'],
                'registrationDetails.has_computer' => ['required', 'boolean'],
                'registrationDetails.accessibility_needs' => ['required', 'boolean'],
            ]);
        }

        $this->resetValidation();
        $this->transition(type: 'forward');
        $this->registrationStep = min(4, $this->registrationStep + 1);
    }

    public function previousRegistrationStep(): void
    {
        $this->resetValidation();
        $this->transition(type: 'backward');
        $this->registrationStep = max(1, $this->registrationStep - 1);
    }

    public function openModulePurchase(string $moduleId): void
    {
        $module = $this->formation->modules->firstWhere('id', $moduleId);

        if (! $module instanceof FormationModule || ! $module->is_active) {
            abort(404);
        }

        $this->activeModule = $module->getKey();
        $this->activeProject = null;

        if ($this->moduleIsLocked($module)) {
            Flux::toast(heading: 'Étape verrouillée', text: 'Terminez le module prérequis avant de continuer.', variant: 'warning');

            return;
        }

        if ((float) ($this->formation->price ?? 0) > 0) {
            $this->openRegistration();

            return;
        }

        if (! $module->is_paid || (float) ($module->price ?? 0) <= 0) {
            $this->setModule($moduleId);

            return;
        }

        $user = Auth::user();

        if (! $user instanceof User) {
            session()->put('url.intended', url()->current());
            $this->redirectRoute('login');

            return;
        }

        if (! $user->hasVerifiedEmail()) {
            Flux::toast(heading: 'Email à vérifier', text: 'Vérifiez votre adresse email pour acheter un module.', variant: 'warning');

            return;
        }

        if ($this->canAccessModuleContent($module)) {
            return;
        }

        $registration = $this->existingRegistration;

        if (! $registration) {
            $this->openRegistration();

            return;
        }

        if ($registration->status !== FormationRegistration::STATUS_APPROVED || $registration->payment_status !== FormationRegistration::PAYMENT_FREE) {
            Flux::toast(heading: 'Inscription requise', text: 'Votre inscription gratuite doit être approuvée avant de demander l’accès à un module premium.', variant: 'warning');

            return;
        }

        if (blank($this->formation->payment_instructions)) {
            Flux::toast(heading: 'Paiement non configuré', text: 'Les instructions de paiement de cette formation ne sont pas encore disponibles.', variant: 'warning');

            return;
        }

        $purchase = $this->modulePurchases->get($module->getKey());
        $this->purchaseModuleId = $module->getKey();
        $this->modulePaymentReference = $purchase?->payment_reference ?? '';
        $this->modulePurchaseTermsAccepted = false;
        $this->resetValidation(['modulePaymentReference', 'modulePurchaseTermsAccepted']);
        $this->showModulePurchaseModal = true;
    }

    public function requestModulePurchase(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail() && $this->formation->canAccessLearningContent($user), 403);

        $module = $this->formation->modules->firstWhere('id', $this->purchaseModuleId);
        abort_unless($module instanceof FormationModule && $module->is_active && $module->is_paid && (float) ($module->price ?? 0) > 0 && (float) ($this->formation->price ?? 0) <= 0 && filled($this->formation->payment_instructions), 404);

        abort_if($this->moduleIsLocked($module), 403);

        $validated = $this->validate(
            [
                'modulePaymentReference' => ['required', 'string', 'max:255'],
                'modulePurchaseTermsAccepted' => ['accepted'],
            ],
            [
                'modulePaymentReference.required' => 'Saisissez la référence du virement ou du paiement mobile.',
                'modulePurchaseTermsAccepted.accepted' => 'Acceptez les conditions d’achat pour envoyer la demande.',
            ],
        );

        $purchase = DB::transaction(function () use ($module, $user, $validated): FormationModulePurchase {
            $lockedFormation = Formation::query()->lockForUpdate()->findOrFail($this->formation->getKey());

            abort_unless($lockedFormation->is_active && $lockedFormation->published_at?->isPast() && (float) ($lockedFormation->price ?? 0) <= 0 && filled($lockedFormation->payment_instructions), 404);
            abort_unless($lockedFormation->canAccessLearningContent($user), 403);

            $lockedModule = FormationModule::query()->where('formation_id', $this->formation->getKey())->lockForUpdate()->with('prerequisiteModule')->findOrFail($module->getKey());

            abort_unless($lockedModule->is_active && $lockedModule->is_paid && (float) ($lockedModule->price ?? 0) > 0, 404);

            abort_if(! $lockedModule->prerequisitesSatisfiedFor((string) $user->getKey()), 403);

            $purchase = FormationModulePurchase::query()->where('formation_module_id', $lockedModule->getKey())->where('user_id', $user->getKey())->lockForUpdate()->first();

            if ($purchase?->status === FormationModulePurchase::STATUS_PAID) {
                return $purchase->load(['module.formation', 'user']);
            }

            if ($purchase?->status === FormationModulePurchase::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'modulePaymentReference' => 'Votre paiement est déjà en cours de vérification.',
                ]);
            }

            $purchaseData = [
                'user_id' => $user->getKey(),
                'status' => FormationModulePurchase::STATUS_PENDING,
                'amount' => $lockedModule->price,
                'currency' => $lockedFormation->currency ?: 'EUR',
                'payment_reference' => trim($validated['modulePaymentReference']),
                'terms_accepted_at' => now(),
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

        $user->notify(new FormationModulePurchaseSubmitted($purchase));

        User::query()->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', ['super_admin', 'admin', 'Manager']))->get()->each(fn (User $admin): mixed => $admin->notify(new FormationModulePurchaseAdminAlert($purchase)));

        $this->showModulePurchaseModal = false;
        $this->modulePurchaseTermsAccepted = false;
        Flux::toast(heading: 'Paiement à vérifier', text: 'Votre référence a été transmise. Le module sera ouvert après vérification.', variant: 'success', duration: 7000);
    }

    public function register(RegisterForFormation $register, TrackPortfolioEvent $trackPortfolioEvent): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            $this->openRegistration();

            return;
        }

        try {
            $isPaidFormation = (float) ($this->formation->price ?? 0) > 0;
            $validated = $this->validate([
                'registrationDetails.first_name' => ['required', 'string', 'max:100'],
                'registrationDetails.last_name' => ['required', 'string', 'max:100'],
                'registrationDetails.telephone' => ['nullable', 'string', 'max:40'],
                'registrationDetails.city' => ['required', 'string', 'max:120'],
                'registrationDetails.country' => ['required', 'string', 'max:100'],
                'registrationDetails.level' => ['required', 'in:beginner,intermediate,advanced'],
                'registrationDetails.situation' => ['required', 'in:student,employee,freelance,job_seeker,other'],
                'registrationDetails.discovery_source' => ['nullable', 'in:search,social,recommendation,blog,other'],
                'registrationDetails.objective' => ['nullable', 'string', 'max:500'],
                'registrationDetails.has_computer' => ['required', 'boolean'],
                'registrationDetails.accessibility_needs' => ['required', 'boolean'],
                'registrationMessage' => ['nullable', 'string', 'max:2000'],
                'paymentReference' => ['nullable', 'string', 'max:255'],
                'paymentPreference' => [$isPaidFormation ? 'required' : 'nullable', 'in:'.($isPaidFormation ? 'full,deposit,on_site' : 'free')],
                'termsAccepted' => ['accepted'],
                'privacyAccepted' => ['accepted'],
                'newsletterOptIn' => ['boolean'],
            ], [
                'termsAccepted.accepted' => 'Vous devez accepter les conditions de participation.',
                'privacyAccepted.accepted' => 'Vous devez accepter la politique de confidentialité pour gérer votre inscription.',
            ]);
        } catch (ValidationException $exception) {
            Flux::toast(heading: 'Formulaire incomplet', text: 'Acceptez les conditions d’inscription pour continuer.', variant: 'warning');

            throw $exception;
        }

        try {
            $validatedDetails = $validated['registrationDetails'];
            $details = [
                'first_name' => trim($validatedDetails['first_name']),
                'last_name' => trim($validatedDetails['last_name']),
                'telephone' => trim((string) $validatedDetails['telephone']) ?: null,
                'city' => trim($validatedDetails['city']),
                'country' => trim($validatedDetails['country']),
                'level' => $validatedDetails['level'],
                'situation' => $validatedDetails['situation'],
                'discovery_source' => $validatedDetails['discovery_source'] ?: null,
                'objective' => trim((string) $validatedDetails['objective']) ?: null,
                'has_computer' => (bool) $validatedDetails['has_computer'],
                'accessibility_needs' => (bool) $validatedDetails['accessibility_needs'],
                'payment_preference' => $validated['paymentPreference'],
                'newsletter_opt_in' => (bool) $validated['newsletterOptIn'],
                'privacy_accepted_at' => now()->toIso8601String(),
            ];
            $registration = $register(
                $this->formation,
                $user,
                $validated['registrationMessage'],
                (bool) $validated['termsAccepted'],
                $validated['paymentReference'],
                $details,
            );
        } catch (FormationRegistrationException $exception) {
            $this->addError('registration', $exception->getMessage());
            Flux::toast(heading: 'Inscription impossible', text: $exception->getMessage(), variant: 'danger');

            return;
        }

        $user->forceFill([
            'first_name' => $details['first_name'],
            'last_name' => $details['last_name'],
            'telephone' => $details['telephone'],
        ])->save();

        if ($details['newsletter_opt_in']) {
            try {
                app(SubscribeToNewsletter::class)($user->email, 'compte', 'inscription_formation');
            } catch (Throwable $exception) {
                Log::warning('La demande de newsletter liée à une inscription n’a pas pu être confirmée.', [
                    'user_id' => $user->getKey(),
                    'exception' => $exception::class,
                ]);
            }
        }

        $user->notify(new FormationRegistrationSubmitted($registration));
        $trackPortfolioEvent('formation_registration', $registration->formation, ['status' => $registration->status]);

        app(NotifyFormationTeamOfRegistration::class)($registration);

        $this->showRegistrationModal = false;
        $hasImmediateAccess = $registration->status === FormationRegistration::STATUS_APPROVED
            && in_array($registration->payment_status, [FormationRegistration::PAYMENT_FREE, FormationRegistration::PAYMENT_PAID], true);
        if ($hasImmediateAccess) {
            $this->enrolledLearnerCount++;
        }
        $this->registrationSuccessMessage = match (true) {
            $registration->status === FormationRegistration::STATUS_WAITLISTED => 'La formation est complète. Votre demande a été ajoutée à la liste d’attente.',
            $hasImmediateAccess => 'Votre inscription est confirmée. Vous pouvez commencer la formation dès maintenant.',
            default => 'Votre demande d’inscription a bien été envoyée. Vous recevrez une notification après son traitement.',
        };
        Flux::toast(
            heading: $registration->status === FormationRegistration::STATUS_WAITLISTED
                ? 'Vous êtes sur la liste d’attente'
                : ($hasImmediateAccess ? 'Inscription confirmée' : 'Demande envoyée'),
            text: $this->registrationSuccessMessage,
            variant: 'success',
            duration: 7000,
        );
        $this->registrationMessage = '';
        $this->paymentReference = '';
        $this->termsAccepted = false;
        $this->privacyAccepted = false;
        $this->newsletterOptIn = false;
    }

    public function cancelRegistration(ChangeFormationRegistrationStatus $changeStatus): void
    {
        $registration = $this->existingRegistration;

        if (! $registration?->isOpen()) {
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
        $view->title($this->formation->title);
        $imageUrl = $this->formation->getFirstMediaUrl('cover') ?: asset('images/logo-app.svg');
        $description = $this->formation->getPlainTextContent(160);
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => $this->formation->title,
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

        if (! $module || ! $this->formation->canAccessModuleContent($module, Auth::user())) {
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

        if (! $user instanceof User) {
            return $assessments->map(
                fn (Assessment $assessment): array => [
                    'assessment' => $assessment,
                    'attempt' => null,
                ],
            );
        }

        $latestAttempts = $user->assessmentAttempts()->whereIn('assessment_id', $assessments->modelKeys())->latest('started_at')->get()->unique('assessment_id')->keyBy('assessment_id');

        return $assessments->map(
            fn (Assessment $assessment): array => [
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

        if (! $user instanceof User || ! $assessment->is_active) {
            return false;
        }

        if ($assessment->formation_id !== null && $assessment->formation_id !== $this->formation->getKey()) {
            return false;
        }

        if ($assessment->formation_module_id !== null) {
            $module ??= $this->formation->modules->firstWhere('id', $assessment->formation_module_id);

            if (! $module || $module->formation_id !== $this->formation->getKey() || ! $this->formation->canAccessModuleContent($module, $user) || ! $module->prerequisitesSatisfiedFor((string) $user->getKey())) {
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
    public function selectedModuleDescription(): string
    {
        return $this->sanitizeRichText($this->selectedModule?->description);
    }

    #[Computed]
    public function selectedProjectDescription(): string
    {
        return $this->sanitizeRichText($this->selectedProject?->description);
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
            ->with(['category', 'media'])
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
            fn ($media) => [
                'url' => $media->hasGeneratedConversion('large') ? $media->getUrl('large') : $media->getUrl(),
                'medium' => $media->hasGeneratedConversion('card') ? $media->getUrl('card') : $media->getUrl(),
                'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                'title' => $media->getCustomProperty('title', ''),
                'description' => $media->getCustomProperty('description', ''),
                'alt' => $media->getCustomProperty('alt', $this->formation->title),
            ],
        );
    }

    #[Computed]
    public function videos()
    {
        if (! $this->canAccessLearningContent) {
            return collect();
        }

        return $this->formation->getMedia('videos')->map(
            fn ($media) => [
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
        if (! method_exists($this->formation, 'likes')) {
            return;
        }
        $user = Auth::user();
        if (! $user) {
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
        if (! $module) {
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

        if (! $this->canAccessModuleContent($module)) {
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

        if (! $projectModule) {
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

        if (! $this->canAccessModuleContent($projectModule)) {
            if ($projectModule->is_paid && (float) ($this->formation->price ?? 0) <= 0) {
                $this->openModulePurchase($projectModule->getKey());
            } else {
                $this->openRegistration();
            }

            return;
        }

    }

    private function sanitizeRichText(?string $content): string
    {
        if (blank($content)) {
            return '';
        }

        $config = new HtmlSanitizerConfig()->allowSafeElements()->allowRelativeLinks();

        return new HtmlSanitizer($config)->sanitize($content);
    }
};
?>

<div class="min-h-screen bg-white dark:bg-zinc-950">
    @if ($formation->requires_admission_test)
        <section class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 sm:pt-7 lg:px-8" aria-labelledby="admission-test-heading">
            <div class="flex flex-col gap-5 rounded-2xl border border-emerald-700/20 bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/70 p-5 shadow-xs dark:border-emerald-400/20 dark:from-emerald-950/35 dark:via-zinc-900/90 dark:to-teal-950/25 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="flex min-w-0 items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl border border-emerald-700/20 bg-white text-emerald-800 shadow-xs dark:border-emerald-400/20 dark:bg-zinc-900 dark:text-emerald-300"><flux:icon.academic-cap class="size-6" /></span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-800 dark:text-emerald-300">{{ __('Étape préalable · admission') }}</p>
                        <h2 id="admission-test-heading" class="mt-1 text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Validez votre niveau avant l’inscription') }}</h2>
                        <p class="mt-1 max-w-3xl text-sm leading-6 text-zinc-700 dark:text-zinc-300">{{ __('Cette formation demande la réussite d’une évaluation d’admission avant l’ouverture des inscriptions et des cours.') }}</p>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-700/15 bg-white/85 px-3 py-1 dark:border-zinc-700 dark:bg-zinc-900/70">
                                <flux:icon.sparkles class="size-3.5 text-emerald-700 dark:text-emerald-300" /> {{ __('Niveau :') }} {{ $formation->niveau ? __($formation->niveau) : __('Tous niveaux') }}
                            </span>
                            @if ($this->admissionAssessment)
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-700/15 bg-white/85 px-3 py-1 dark:border-zinc-700 dark:bg-zinc-900/70">
                                    <flux:icon.check-badge class="size-3.5 text-emerald-700 dark:text-emerald-300" /> {{ __('Seuil requis :') }} {{ number_format((float) $this->admissionAssessment->passing_score, 0) }} %
                                </span>
                                @if ($this->admissionAssessment->duration_minutes)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-700/15 bg-white/85 px-3 py-1 dark:border-zinc-700 dark:bg-zinc-900/70">
                                        <flux:icon.clock class="size-3.5 text-emerald-700 dark:text-emerald-300" /> {{ $this->admissionAssessment->duration_minutes }} min
                                    </span>
                                @endif
                                @if ($this->latestAdmissionAttempt?->score !== null)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-700/15 bg-white/85 px-3 py-1 font-semibold dark:border-zinc-700 dark:bg-zinc-900/70">
                                        {{ __('Dernier score :') }} {{ number_format((float) $this->latestAdmissionAttempt->score, 1, ',', ' ') }} %
                                    </span>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 flex-col items-stretch gap-2 sm:items-end">
                    @if ($this->admissionPassed)
                        <span class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-emerald-700/20 bg-white px-4 text-sm font-semibold text-emerald-800 dark:border-emerald-400/20 dark:bg-zinc-900 dark:text-emerald-300"><flux:icon.check-circle class="size-4" /> {{ __('Admission validée') }}</span>
                        <span class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Vous pouvez maintenant vous inscrire.') }}</span>
                    @elseif (! $this->admissionAssessment || ! $this->admissionAssessment->is_active)
                        <span class="inline-flex min-h-10 items-center justify-center rounded-xl border border-amber-700/20 bg-amber-50 px-4 text-sm font-semibold text-amber-900 dark:border-amber-400/20 dark:bg-amber-950/30 dark:text-amber-200">{{ __('Évaluation momentanément indisponible') }}</span>
                    @elseif (! auth()->user() || ! auth()->user()->hasVerifiedEmail())
                        <button type="button" wire:click="startAdmissionTest" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ auth()->user() ? __('Vérifier mon adresse e-mail') : __('Se connecter pour passer le test') }} <flux:icon.arrow-right class="size-4" /></button>
                    @elseif ($this->admissionAttemptsRemaining > 0 || $this->latestAdmissionAttempt?->status === 'started')
                        <button type="button" wire:click="startAdmissionTest" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ $this->latestAdmissionAttempt?->status === 'started' ? __('Reprendre le test') : ($this->latestAdmissionAttempt ? __('Voir le résultat et réessayer') : __('Passer le test')) }} <flux:icon.arrow-right class="size-4" /></button>
                        <span class="text-xs text-zinc-600 dark:text-zinc-400">{{ $this->latestAdmissionAttempt?->status === 'started' ? __('Votre tentative est en cours.') : trans_choice(':count tentative restante|:count tentatives restantes', $this->admissionAttemptsRemaining, ['count' => $this->admissionAttemptsRemaining]) }}</span>
                    @else
                        <span class="inline-flex min-h-10 items-center justify-center rounded-xl border border-amber-700/20 bg-amber-50 px-4 text-sm font-semibold text-amber-900 dark:border-amber-400/20 dark:bg-amber-950/30 dark:text-amber-200">{{ __('Tentatives autorisées épuisées') }}</span>
                        @if ($this->latestAdmissionAttempt)
                            <button type="button" wire:click="startAdmissionTest" class="text-sm font-semibold text-emerald-800 underline underline-offset-4 dark:text-emerald-300">{{ __('Consulter le dernier résultat') }}</button>
                        @endif
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($formation->delivery_mode === 'in_person')
        <x-formations.in-person-show
            :formation="$formation"
            :available-seats="$this->availableSeats"
            :can-register="$this->canRegister"
            :existing-registration="$this->existingRegistration"
            :objectives="$this->learningObjectives"
            :registration-success-message="$registrationSuccessMessage"
            :is-bookmarked="$isBookmarked"
            :admission-required="$formation->requires_admission_test"
            :admission-passed="$this->admissionPassed"
            :admission-assessment="$this->admissionAssessment"
        />
    @else
        <x-formations.online-show
            :formation="$formation"
            :objectives="$this->learningObjectives"
            :skills="$this->learningSkills"
            :related-formations="$this->relatedFormations"
            :can-register="$this->canRegister"
            :can-access-learning-content="$this->canAccessLearningContent"
            :existing-registration="$this->existingRegistration"
            :approved-review-count="$approvedReviewCount"
            :rated-review-count="$ratedReviewCount"
            :average-review-rating="$averageReviewRating"
            :enrolled-learner-count="$enrolledLearnerCount"
            :is-bookmarked="$isBookmarked"
            :admission-required="$formation->requires_admission_test"
            :admission-passed="$this->admissionPassed"
            :admission-assessment="$this->admissionAssessment"
        />
    @endif
    <flux:modal wire:model="showRegistrationModal" variant="floating" class="w-full max-w-5xl" scroll="body">
        <div class="space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.academic-cap class="size-6" /></span>
                    <div>
                        <flux:heading size="lg">{{ (float) ($formation->price ?? 0) > 0 ? __('Votre demande d’inscription') : __('Inscription à la formation') }}</flux:heading>
                        <flux:text class="mt-1">
                            @if ((float) ($formation->price ?? 0) > 0)
                                {{ __('Complétez les quatre étapes. Le paiement et l’accès seront confirmés par l’équipe.') }}
                            @elseif ($formation->requires_registration_approval)
                                {{ __('Complétez les quatre étapes. Le formateur validera votre inscription avant l’ouverture de l’accès.') }}
                            @else
                                {{ __('Complétez les quatre étapes. Votre accès gratuit sera activé dès la confirmation.') }}
                            @endif
                        </flux:text>
                    </div>
                </div>
                <p class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">{{ __('Étape :current sur :total', ['current' => $registrationStep, 'total' => 4]) }}</p>
            </div>

            <ol class="grid grid-cols-2 gap-2 sm:grid-cols-4" aria-label="{{ __('Étapes de l’inscription') }}">
                @foreach ([__('Formation'), __('Informations'), __('Profil'), (float) ($formation->price ?? 0) > 0 ? __('Paiement') : ($formation->requires_registration_approval ? __('Validation') : __('Confirmation'))] as $stepLabel)
                    <li class="rounded-xl border p-3 {{ $registrationStep === $loop->iteration ? 'border-emerald-600 bg-emerald-50 dark:border-emerald-500 dark:bg-emerald-950/50' : ($registrationStep > $loop->iteration ? 'border-emerald-200 bg-emerald-50/50 dark:border-emerald-900 dark:bg-emerald-950/20' : 'border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900') }}">
                        <span class="text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">0{{ $loop->iteration }}</span>
                        <span class="mt-1 block text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $stepLabel }}</span>
                    </li>
                @endforeach
            </ol>

            <form wire:submit="register" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <div class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950 sm:p-7">
                    @if ($registrationStep === 1)
                        <div wire:transition="registration-step" class="space-y-4">
                        <h3 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Confirmez votre formation') }}</h3>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Vérifiez les informations avant de poursuivre.') }}</p>
                        <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 dark:border-emerald-900/70 dark:bg-emerald-950/30">
                            <span class="inline-flex rounded-full border border-emerald-700/30 px-3 py-1 text-xs font-semibold text-emerald-800 dark:text-emerald-300">{{ __($formation->delivery_mode_label) }}</span>
                            <h4 class="mt-3 text-xl font-semibold text-zinc-950 dark:text-white">{{ $formation->title }}</h4>
                            @if ($formation->subtitle)<p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $formation->subtitle }}</p>@endif
                            <dl class="mt-5 grid gap-3 border-t border-emerald-900/10 pt-4 text-sm sm:grid-cols-2 dark:border-emerald-100/10">
                                <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Tarif') }}</dt><dd class="mt-1 font-semibold text-zinc-900 dark:text-white">{{ (float) ($formation->price ?? 0) > 0 ? \Illuminate\Support\Number::currency((float) $formation->price, $formation->currency, locale: app()->getLocale()) : __('Gratuit') }}</dd></div>
                                <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Durée') }}</dt><dd class="mt-1 font-semibold text-zinc-900 dark:text-white">{{ $formation->duration ?: __('À préciser') }}</dd></div>
                                @if ($formation->start_date)<div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Prochaine session') }}</dt><dd class="mt-1 font-semibold text-zinc-900 dark:text-white">{{ $formation->start_date->locale(app()->getLocale())->translatedFormat('d M Y') }}@if ($formation->end_date) {{ __('au') }} {{ $formation->end_date->locale(app()->getLocale())->translatedFormat('d M Y') }}@endif</dd></div>@endif
                                @if ($formation->location)<div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Lieu') }}</dt><dd class="mt-1 font-semibold text-zinc-900 dark:text-white">{{ $formation->location }}</dd></div>@endif
                            </dl>
                        </div>
                        @if ($formation->payment_instructions && (float) ($formation->price ?? 0) > 0)
                            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100"><p class="font-semibold">{{ __('Modalités de règlement') }}</p><p class="mt-1 whitespace-pre-line">{{ $formation->payment_instructions }}</p></div>
                        @endif
                        </div>
                    @elseif ($registrationStep === 2)
                        <div wire:transition="registration-step" class="space-y-4">
                        <h3 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Vos informations') }}</h3>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Votre adresse de compte recevra les confirmations de l’équipe.') }}</p>
                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <flux:input wire:model="registrationDetails.first_name" label="{{ __('Prénom') }}" autocomplete="given-name" />
                            <flux:input wire:model="registrationDetails.last_name" label="{{ __('Nom') }}" autocomplete="family-name" />
                            <flux:input type="email" :value="auth()->user()->email" label="{{ __('Adresse e-mail du compte') }}" readonly />
                            <flux:input type="tel" wire:model="registrationDetails.telephone" label="{{ __('Téléphone / WhatsApp') }}" autocomplete="tel" />
                            <flux:input wire:model="registrationDetails.city" label="{{ __('Ville') }}" autocomplete="address-level2" />
                            <flux:input wire:model="registrationDetails.country" label="{{ __('Pays') }}" autocomplete="country-name" />
                        </div>
                        </div>
                    @elseif ($registrationStep === 3)
                        <div wire:transition="registration-step" class="space-y-4">
                        <h3 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Votre profil d’apprentissage') }}</h3>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Ces informations aident le formateur à adapter son accompagnement.') }}</p>
                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <flux:field>
                                <x-responsive-select id="registration-level" :label="__('Votre niveau actuel')" model="registrationDetails.level" :live="false" :value="$registrationDetails['level'] ?? ''" :placeholder="__('Choisir un niveau')" :options="['beginner' => __('Débutant'), 'intermediate' => __('Intermédiaire'), 'advanced' => __('Avancé')]" />
                                <flux:error name="registrationDetails.level" />
                            </flux:field>
                            <flux:field>
                                    <x-responsive-select id="registration-situation" :label="__('Votre situation')" model="registrationDetails.situation" :live="false" :value="$registrationDetails['situation'] ?? ''" :placeholder="__('Choisir votre situation')" :options="['student' => __('Étudiant(e)'), 'employee' => __('Salarié(e)'), 'freelance' => __('Indépendant(e)'), 'job_seeker' => __('En recherche d’emploi'), 'other' => __('Autre')]" />
                                <flux:error name="registrationDetails.situation" />
                            </flux:field>
                            <div class="sm:col-span-2">
                                <flux:field>
                                    <x-responsive-select id="registration-discovery-source" :label="__('Comment avez-vous connu cette formation ?')" model="registrationDetails.discovery_source" :live="false" :value="$registrationDetails['discovery_source'] ?? ''" :options="['' => __('Je préfère ne pas préciser'), 'search' => __('Recherche web'), 'social' => __('Réseaux sociaux'), 'recommendation' => __('Recommandation'), 'blog' => __('Blog ou vidéo'), 'other' => __('Autre')]" />
                                    <flux:error name="registrationDetails.discovery_source" />
                                </flux:field>
                            </div>
                            <div class="sm:col-span-2"><flux:textarea wire:model="registrationDetails.objective" label="{{ __('Votre objectif') }}" description="{{ __('Facultatif, 500 caractères maximum.') }}" rows="3" maxlength="500" placeholder="{{ __('Qu’aimeriez-vous construire ou apprendre ?') }}" /></div>
                        </div>
                        <div class="mt-5 space-y-3 rounded-2xl bg-zinc-50 p-4 dark:bg-zinc-900">
                            <flux:checkbox wire:model="registrationDetails.has_computer" label="{{ __('Je dispose d’un ordinateur et d’une connexion internet.') }}" />
                            <flux:checkbox wire:model="registrationDetails.accessibility_needs" label="{{ __('Je souhaite parler d’un besoin d’adaptation avec le formateur.') }}" />
                        </div>
                        </div>
                    @else
                        <div wire:transition="registration-step" class="space-y-4">
                        <h3 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ (float) ($formation->price ?? 0) > 0 ? __('Paiement et validation') : __('Confirmez votre inscription') }}</h3>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                            @if ((float) ($formation->price ?? 0) > 0)
                                {{ __('Envoyez votre demande. Aucun paiement n’est débité à cette étape.') }}
                            @elseif ($formation->requires_registration_approval)
                                {{ __('L’inscription est gratuite. Votre demande sera validée par le formateur avant l’accès au contenu.') }}
                            @else
                                {{ __('La formation est gratuite. Après confirmation, vous pourrez accéder au programme et suivre votre progression.') }}
                            @endif
                        </p>
                        @if ((float) ($formation->price ?? 0) > 0)
                            <div class="mt-5 space-y-3">
                                @foreach (['full' => [__('Paiement complet'), __('Le montant total sera confirmé avec les instructions de règlement.')], 'deposit' => [__('Acompte à la réservation'), __('À confirmer par l’équipe selon les modalités de la formation.')], 'on_site' => [__('Paiement sur place'), __('À confirmer par l’équipe avant la session.')]] as $method => [$methodTitle, $methodDescription])
                                    <label class="flex cursor-pointer items-start gap-3 rounded-2xl border p-4 transition {{ $paymentPreference === $method ? 'border-emerald-600 bg-emerald-50/70 dark:border-emerald-500 dark:bg-emerald-950/30' : 'border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950' }}">
                                        <input type="radio" wire:model="paymentPreference" value="{{ $method }}" class="mt-1 size-4 accent-emerald-700">
                                        <span><span class="block font-semibold text-zinc-900 dark:text-white">{{ $methodTitle }}</span><span class="mt-1 block text-sm leading-5 text-zinc-600 dark:text-zinc-400">{{ $methodDescription }}</span></span>
                                    </label>
                                @endforeach
                            </div>
                            <flux:input class="mt-4" wire:model="paymentReference" label="{{ __('Référence de paiement déjà effectué') }}" description="{{ __('Facultatif. Ne saisissez jamais de numéro de carte ou de code secret.') }}" autocomplete="off" maxlength="255" />
                        @else
                            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-100">{{ __('Cette formation est gratuite.') }}</div>
                        @endif
                        <flux:textarea class="mt-4" wire:model="registrationMessage" label="{{ __('Message complémentaire') }}" description="{{ __('Facultatif : attentes ou contraintes à signaler.') }}" rows="3" maxlength="2000" />
                        <div class="mt-5 space-y-3 rounded-2xl border border-zinc-200 p-4 dark:border-zinc-800">
                            <flux:checkbox wire:model="termsAccepted" label="{{ __('J’accepte les conditions de participation.') }}" />
                            <p class="-mt-2 ml-7 text-xs text-zinc-500 dark:text-zinc-400"><a class="underline underline-offset-2" href="{{ route('terms') }}" target="_blank" rel="noopener">{{ __('Lire les conditions d’utilisation') }}</a></p>
                            <flux:checkbox wire:model="privacyAccepted" label="{{ __('J’ai lu la politique de confidentialité et accepte l’utilisation de mes données pour gérer mon inscription.') }}" />
                            <p class="-mt-2 ml-7 text-xs text-zinc-500 dark:text-zinc-400"><a class="underline underline-offset-2" href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('Lire la politique de confidentialité') }}</a></p>
                            <flux:checkbox wire:model="newsletterOptIn" label="{{ __('Je souhaite recevoir la newsletter GauDev. Je pourrai me désinscrire à tout moment.') }}" />
                        </div>
                        </div>
                    @endif
                    <flux:error name="registration" />
                    <div class="mt-7 flex flex-col-reverse gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                        @if ($registrationStep > 1)<flux:button type="button" variant="ghost" wire:click="previousRegistrationStep" class="w-full sm:w-auto">{{ __('Retour') }}</flux:button>@else<flux:modal.close><flux:button type="button" variant="ghost" class="w-full sm:w-auto">{{ __('Annuler') }}</flux:button></flux:modal.close>@endif
                        @if ($registrationStep < 4)
                            <flux:button type="button" variant="primary" wire:click="continueRegistration" wire:loading.attr="disabled" wire:target="continueRegistration" class="w-full sm:w-auto">{{ __('Continuer') }} <flux:icon.arrow-right class="size-4" /></flux:button>
                        @else
                            <flux:button variant="primary" type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="register"><span wire:loading.remove wire:target="register">{{ (float) ($formation->price ?? 0) <= 0 && ! $formation->requires_registration_approval ? __('Confirmer mon inscription') : __('Envoyer ma demande') }}</span><span wire:loading wire:target="register">{{ __('Envoi en cours…') }}</span></flux:button>
                        @endif
                    </div>
                </div>

                <aside class="h-fit rounded-2xl border border-zinc-200 bg-zinc-50 p-5 dark:border-zinc-800 dark:bg-zinc-900 lg:sticky lg:top-4">
                    <h3 class="font-semibold text-zinc-950 dark:text-white">{{ __('Récapitulatif') }}</h3>
                    <dl class="mt-4 space-y-4 border-t border-zinc-200 pt-4 text-sm dark:border-zinc-700">
                        <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Formation') }}</dt><dd class="mt-1 font-semibold text-zinc-900 dark:text-white">{{ $formation->title }}</dd></div>
                        <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Format') }}</dt><dd class="mt-1 font-medium text-zinc-900 dark:text-white">{{ __($formation->delivery_mode_label) }}</dd></div>
                        <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Tarif et accès') }}</dt><dd class="mt-1 font-medium text-zinc-900 dark:text-white">{{ (float) ($formation->price ?? 0) > 0 ? ($paymentPreference === 'deposit' ? __('Acompte demandé') : ($paymentPreference === 'on_site' ? __('Sur place demandé') : __('Paiement complet'))) : ($formation->requires_registration_approval ? __('Gratuit · validation requise') : __('Gratuit · accès immédiat après confirmation')) }}</dd></div>
                    </dl>
                    <div class="mt-5 flex items-end justify-between border-t border-zinc-200 pt-4 dark:border-zinc-700"><span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Total indiqué') }}</span><strong class="text-xl text-zinc-950 dark:text-white">{{ (float) ($formation->price ?? 0) > 0 ? \Illuminate\Support\Number::currency((float) $formation->price, $formation->currency, locale: app()->getLocale()) : __('Gratuit') }}</strong></div>
                    <p class="mt-4 flex gap-2 text-xs leading-5 text-zinc-500 dark:text-zinc-400"><flux:icon.shield-check class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" />@if ((float) ($formation->price ?? 0) > 0){{ __('Le paiement et l’accès seront confirmés après vérification par l’équipe.') }}@elseif ($formation->requires_registration_approval){{ __('Le formateur confirmera votre accès après examen de l’inscription.') }}@else{{ __('Votre accès sera disponible immédiatement après la confirmation de votre inscription gratuite.') }}@endif</p>
                </aside>
            </form>
        </div>
    </flux:modal>

    <flux:modal wire:model="showModulePurchaseModal" variant="floating" class="w-full max-w-xl" scroll="body">
        @php
            $modulePurchase = $purchaseModuleId ? $this->modulePurchases->get($purchaseModuleId) : null;
            $purchaseModule = $purchaseModuleId ? $formation->modules->firstWhere('id', $purchaseModuleId) : null;
        @endphp
        @if ($purchaseModule)
            <div class="space-y-6">
                <div class="flex items-start gap-4">
                    <span
                        class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200">
                        <flux:icon.lock-closed class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-amber-800 dark:text-amber-300">
                            {{ __('Accès premium') }}</p>
                        <flux:heading size="lg" class="mt-1">{{ $purchaseModule->title }}</flux:heading>
                        <flux:text class="mt-1">{{ $formation->title }}</flux:text>
                    </div>
                </div>

                @if ($modulePurchase?->status === \App\Models\FormationModulePurchase::STATUS_PENDING)
                    <div
                        class="rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/30">
                        <p class="font-semibold text-amber-950 dark:text-amber-100">{{ __('Votre référence est en cours de vérification') }}</p>
                        <p class="mt-2 text-sm leading-6 text-zinc-700 dark:text-zinc-300">{{ __('Référence :') }} <span
                                class="font-semibold">{{ $modulePurchase->payment_reference }}</span>. {{ __('Une notification vous sera envoyée après décision.') }}</p>
                    </div>
                @else
                    <div
                        class="rounded-2xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/70">
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-sm font-medium text-zinc-600 dark:text-zinc-300">{{ __('Montant à régler') }}</span>
                            <span
                                class="text-xl font-bold tabular-nums text-zinc-950 dark:text-white">{{ \Illuminate\Support\Number::currency((float) $purchaseModule->price, $formation->currency, locale: app()->getLocale()) }}</span>
                        </div>
                        <p class="mt-2 text-xs leading-5 text-zinc-500 dark:text-zinc-400">{{ __('L’accès est activé après contrôle manuel du paiement par l’équipe.') }}</p>
                    </div>

                    <div
                        class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100">
                        <p class="font-semibold">{{ __('Instructions de paiement') }}</p>
                        <p class="mt-2 whitespace-pre-line leading-6">{{ $formation->payment_instructions }}</p>
                        <p class="mt-3 text-xs leading-5">{{ __('Seule la référence de transaction est demandée ici. N’envoyez jamais vos données de carte, votre code PIN ou un mot de passe.') }}</p>
                    </div>

                    <form wire:submit="requestModulePurchase" class="space-y-5">
                        <flux:input wire:model="modulePaymentReference" label="{{ __('Référence de transaction') }}"
                            description="{{ __('Référence du virement ou du paiement mobile, sans données bancaires confidentielles.') }}"
                            autocomplete="off" maxlength="255" required />
                        <flux:checkbox wire:model="modulePurchaseTermsAccepted"
                            label="{{ __('Je confirme avoir effectué le paiement et j’accepte les conditions d’achat du module.') }}" />
                        <flux:error name="modulePaymentReference" />
                        <flux:error name="modulePurchaseTermsAccepted" />
                        <div
                            class="flex flex-col-reverse gap-3 border-t border-zinc-200 pt-5 sm:flex-row sm:justify-end dark:border-zinc-700">
                            <flux:modal.close>
                                <flux:button variant="ghost" type="button" class="w-full sm:w-auto">{{ __('Fermer') }}
                                </flux:button>
                            </flux:modal.close>
                            <flux:button variant="primary" type="submit" class="w-full sm:w-auto"
                                wire:loading.attr="disabled" wire:target="requestModulePurchase">
                                <span wire:loading.remove wire:target="requestModulePurchase">{{ __('Envoyer la référence') }}</span>
                                <span wire:loading wire:target="requestModulePurchase">{{ __('Envoi en cours…') }}</span>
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
