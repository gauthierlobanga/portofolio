<?php

use App\Models\Assessment;
use App\Actions\Assessments\ExamRetakeAccess;
use App\Models\ExamRetakePurchase;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Examen final')] #[Layout('layouts::app.sidebar')] class extends Component
{
    #[Locked]
    public Assessment $assessment;

    #[Locked]
    public int $questionsCount = 0;

    public bool $acceptedRules = false;

    public function mount(Assessment $assessment): void
    {
        $this->assessment = $assessment->load(['formation', 'module.formation']);
        $this->questionsCount = $this->assessment->questions()->count();
        $this->authorizeExamOverview();
    }

    public function startExam(): void
    {
        abort_unless($this->acceptedRules, 403);

        $overview = $this->examOverview();
        abort_unless($overview['canStart'], 403);

        app(ExamRetakeAccess::class)->startInitial($this->assessment, auth()->user());
        $this->redirectRoute('assessments.take', $this->assessment, navigate: true);
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        return $this->examOverview();
    }

    /** @return array<string, mixed> */
    private function examOverview(): array
    {
        $formation = $this->assessment->module?->formation ?? $this->assessment->formation;
        abort_unless($formation instanceof Formation, 404);

        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $hasFormationAccess = $formation->canAccessLearningContent($user);

        $activeModuleQuery = $formation->modules()->where('is_active', true);
        $module = $this->assessment->module;

        if ($module) {
            $previousModules = (clone $activeModuleQuery)
                ->where('sort_order', '<', $module->sort_order)
                ->with('prerequisiteModule')
                ->orderBy('sort_order')
                ->get();
            $hasModuleAccess = $formation->canAccessModuleContent($module, $user);
        } else {
            $previousModules = (clone $activeModuleQuery)
                ->with('prerequisiteModule')
                ->orderBy('sort_order')
                ->get();
            $hasModuleAccess = true;
        }

        $previousModuleIds = $previousModules->modelKeys();
        $previousProgress = UserModuleProgress::query()
            ->where('user_id', $user->getKey())
            ->whereIn('formation_module_id', $previousModuleIds)
            ->where('status', 'completed')
            ->pluck('formation_module_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all();

        $previousAssessments = Assessment::query()
            ->where('is_active', true)
            ->whereIn('formation_module_id', $previousModuleIds)
            ->where('type', '!=', 'admission')
            ->pluck('id');

        $passedAssessmentIds = UserAssessmentAttempt::query()
            ->where('user_id', $user->getKey())
            ->whereIn('assessment_id', $previousAssessments)
            ->where('status', 'graded')
            ->where('passed', true)
            ->distinct()
            ->pluck('assessment_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all();

        $requiredProjectIds = ModuleProject::query()
            ->whereIn('formation_module_id', $previousModuleIds)
            ->where(fn (Builder $query): Builder => $query->where('is_mandatory', true)->orWhere('is_final_evidence', true))
            ->pluck('id');

        $gradedProjectIds = UserProjectSubmission::query()
            ->where('user_id', $user->getKey())
            ->whereIn('module_project_id', $requiredProjectIds)
            ->where('status', UserProjectSubmission::STATUS_GRADED)
            ->pluck('module_project_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all();

        $prerequisiteModule = $module?->prerequisiteModule;
        $prerequisiteSatisfied = ! $prerequisiteModule
            || ! $prerequisiteModule->is_active
            || in_array((string) $prerequisiteModule->getKey(), $previousProgress, true);

        $prerequisiteRows = [
            [
                'title' => 'Inscription et accès à la formation',
                'description' => 'Votre inscription doit être approuvée et l’accès au contenu activé.',
                'complete' => $hasFormationAccess && $hasModuleAccess,
            ],
            [
                'title' => 'Modules précédents terminés',
                'description' => $previousModules->isEmpty()
                    ? 'Aucun module précédent n’est requis.'
                    : $previousModules->count().' module(s) à terminer dans l’ordre du parcours.',
                'complete' => count($previousProgress) === $previousModules->count(),
            ],
            [
                'title' => 'Évaluations précédentes réussies',
                'description' => $previousAssessments->isEmpty()
                    ? 'Aucune évaluation précédente n’est requise.'
                    : count($passedAssessmentIds).' sur '.$previousAssessments->count().' validée(s).',
                'complete' => count($passedAssessmentIds) === $previousAssessments->count(),
            ],
            [
                'title' => 'Exercices obligatoires corrigés',
                'description' => $requiredProjectIds->isEmpty()
                    ? 'Aucun projet obligatoire ne précède cet examen.'
                    : count($gradedProjectIds).' sur '.$requiredProjectIds->count().' corrigé(s).',
                'complete' => count($gradedProjectIds) === $requiredProjectIds->count(),
            ],
            [
                'title' => 'Prérequis du module validés',
                'description' => $prerequisiteModule
                    ? 'Module requis : '.$prerequisiteModule->title.'.'
                    : 'Aucun module préalable spécifique n’est défini.',
                'complete' => $prerequisiteSatisfied,
            ],
        ];

        $attemptCount = UserAssessmentAttempt::query()
            ->where('user_id', $user->getKey())
            ->where('assessment_id', $this->assessment->getKey())
            ->count();
        $latestAttempt = UserAssessmentAttempt::query()
            ->where('user_id', $user->getKey())
            ->where('assessment_id', $this->assessment->getKey())
            ->latest('started_at')
            ->first();
        $attemptsLimit = $this->assessment->initialAttemptsLimit();
        $canResume = $latestAttempt?->status === 'started';
        $hasPassed = UserAssessmentAttempt::query()->where('user_id', $user->getKey())
            ->where('assessment_id', $this->assessment->getKey())->where('passed', true)->exists();
        $allPrerequisitesMet = collect($prerequisiteRows)->every(fn (array $row): bool => $row['complete']);

        return [
            'formation' => $formation,
            'prerequisiteRows' => $prerequisiteRows,
            'completedPrerequisites' => collect($prerequisiteRows)->where('complete', true)->count(),
            'attemptCount' => $attemptCount,
            'attemptsLimit' => $attemptsLimit,
            'bestScore' => UserAssessmentAttempt::query()
                ->where('user_id', $user->getKey())
                ->where('assessment_id', $this->assessment->getKey())
                ->whereNotNull('score')
                ->max('score'),
            'awaitingCorrection' => $latestAttempt?->status === 'completed',
            'canStart' => $hasFormationAccess && $allPrerequisitesMet && $hasModuleAccess && $this->assessment->isAvailableFor($user) && ! $hasPassed && ($canResume || (($latestAttempt === null || $latestAttempt->status === 'graded') && $attemptCount < $attemptsLimit)),
            'canResume' => $canResume,
            'canPurchaseRetake' => (float) $this->assessment->retake_price > 0
                && app(ExamRetakeAccess::class)->eligible($this->assessment, $user),
            'retakePurchase' => ExamRetakePurchase::query()->where('user_id', $user->getKey())
                ->where('assessment_id', $this->assessment->getKey())->whereNull('attempt_id')
                ->whereIn('status', ['pending', 'paid'])->latest()->first(),
        ];
    }

    private function authorizeExamOverview(): void
    {
        abort_unless($this->assessment->is_active && $this->assessment->type === 'exam', 404);

        $formation = $this->assessment->module?->formation ?? $this->assessment->formation;
        abort_unless($formation instanceof Formation && $formation->is_active && $formation->published_at?->isPast(), 404);

        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);

        abort_unless($formation->canAccessLearningContent($user), 403);
    }
};
?>

<flux:main data-no-global-animations class="min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto w-full max-w-7xl space-y-7">
        @if (session('status'))
            <p role="status" class="rounded-xl border border-emerald-600/30 bg-emerald-50 p-4 text-sm text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ session('status') }}</p>
        @endif
        <nav class="flex flex-wrap items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
            <a href="{{ route('formations.suivi') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Mes formations') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <a href="{{ route('formations.learn', $formation) }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ $formation->localized('title') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <span aria-current="page">{{ __('Examen final') }}</span>
        </nav>

        <header class="flex flex-col justify-between gap-5 lg:flex-row lg:items-end">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.15em] text-emerald-700 dark:text-emerald-300">{{ $formation->localized('title') }}</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Examen final :title', ['title' => $assessment->localized('title')]) }}</h1>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ __('Validez vos acquis et obtenez votre attestation de réussite.') }}</p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full border border-amber-500/40 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-900 dark:border-amber-500/40 dark:bg-amber-950/50 dark:text-amber-300">{{ $canResume ? 'En cours' : ($canStart ? 'Prêt à commencer' : 'Verrouillé') }}</span>
        </header>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Informations sur l’examen') }}">
            @foreach ([['Durée', $assessment->duration_minutes ? $assessment->duration_minutes.' min' : 'Sans limite', 'clock'], ['Questions', $questionsCount, 'question-mark-circle'], ['Seuil de réussite', number_format((float) $assessment->passing_score, 0).' %', 'trophy'], ['Tentatives', $attemptsLimit, 'arrow-path']] as [$label, $value, $icon])
                <article class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]"><div class="flex items-center justify-between gap-3"><p class="text-sm text-[#587068] dark:text-[#8aa39c]">{{ $label }}</p><flux:icon :name="$icon" class="size-5 text-emerald-700 dark:text-emerald-400" /></div><p class="mt-3 text-2xl font-semibold tabular-nums">{{ $value }}</p>@if ($label === 'Tentatives' && $bestScore !== null)<p class="mt-1 text-xs text-[#71877f] dark:text-[#8aa39c]">Meilleure note conservée : {{ number_format((float) $bestScore, 0, ',', ' ') }} %</p>@endif</article>
            @endforeach
        </section>

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.35fr)_minmax(20rem,0.65fr)]">
            <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-7" aria-labelledby="exam-prerequisites-title">
                <div class="flex flex-wrap items-center justify-between gap-3"><h2 id="exam-prerequisites-title" class="text-xl font-semibold">{{ __('Prérequis') }}</h2><span class="rounded-full border border-emerald-700/30 px-3 py-1 font-mono text-xs text-emerald-800 dark:text-emerald-300">{{ $completedPrerequisites }} sur {{ count($prerequisiteRows) }} validés</span></div>
                <ul class="mt-5 divide-y divide-[#e3eee9] dark:divide-[#1a332c]">
                    @foreach ($prerequisiteRows as $row)
                        <li wire:key="exam-prerequisite-{{ $loop->index }}" class="flex items-center gap-4 py-4 first:pt-2 last:pb-1">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full {{ $row['complete'] ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' }}"><flux:icon :name="$row['complete'] ? 'check' : 'lock-closed'" class="size-5" /></span>
                            <div class="min-w-0 flex-1"><h3 class="font-semibold">{{ $row['title'] }}</h3><p class="mt-1 text-sm leading-5 text-[#71877f] dark:text-[#8aa39c]">{{ $row['description'] }}</p></div>
                            <span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $row['complete'] ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-50 text-amber-900 dark:bg-amber-950/50 dark:text-amber-300' }}">{{ $row['complete'] ? 'Validé' : 'À faire' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <aside class="space-y-4">
                <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6" aria-labelledby="exam-start-title">
                    <span class="grid size-11 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.shield-check class="size-6" /></span>
                    <h2 id="exam-start-title" class="mt-4 text-xl font-semibold">{{ $canResume ? 'Reprendre votre examen ?' : 'Prêt à commencer ?' }}</h2>
                    <p class="mt-2 text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ $awaitingCorrection ? 'Votre copie est en cours de correction. Vous serez informé dès que le résultat sera disponible.' : ($canStart ? 'Le chronomètre démarre à l’ouverture. Vos réponses sont sauvegardées automatiquement.' : 'Vérifiez les prérequis et la disponibilité de l’examen avant de commencer.') }}</p>
                    <label class="mt-5 flex cursor-pointer items-start gap-3 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]"><input type="checkbox" wire:model.live="acceptedRules" class="mt-1 size-4 rounded border-[#b7d1c7] text-emerald-700 focus:ring-emerald-600 dark:border-[#1a332c] dark:bg-[#09120f]"><span>J’ai lu le règlement et je m’engage à passer l’examen seul(e).</span></label>
                    <flux:button type="button" variant="primary" icon="arrow-right" class="mt-5 w-full" wire:click="startExam" :disabled="! $canStart || ! $acceptedRules">{{ $canResume ? 'Reprendre l’examen' : 'Commencer l’examen' }}</flux:button>
                    @if ($canPurchaseRetake)
                        <div class="mt-5 space-y-3 rounded-xl border border-amber-500/30 bg-amber-50 p-4 text-sm text-amber-950 dark:bg-amber-950/30 dark:text-amber-100">
                            <h3 class="font-semibold">{{ __('Reprise après deux échecs') }}</h3>
                            @if ($retakePurchase?->status === 'paid')
                                <form method="POST" action="{{ route('assessments.retake.start', $assessment) }}">
                                    @csrf
                                    <label class="mb-3 flex items-start gap-2">
                                        <input type="checkbox" name="accepted_rules" value="1" required>
                                        <span>{{ __('J’accepte le règlement de la session privée.') }}</span>
                                    </label>
                                    <button class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white">{{ __('Commencer la reprise') }}</button>
                                </form>
                            @elseif ($retakePurchase)
                                <p>{{ __('Votre paiement est en attente de validation.') }}</p>
                                @if ($retakePurchase->payment_method === 'stripe' && filled($retakePurchase->stripe_checkout_url))
                                    <a href="{{ $retakePurchase->stripe_checkout_url }}" class="inline-flex font-semibold underline">{{ __('Reprendre le paiement par carte') }}</a>
                                @endif
                            @else
                                <p>{{ __('Vous pouvez acheter une nouvelle tentative pour :price.', ['price' => \Illuminate\Support\Number::currency((float) $assessment->retake_price, $assessment->retake_currency ?: 'USD', locale: app()->getLocale())]) }}</p>
                                <form method="POST" action="{{ route('assessments.retake.checkout', $assessment) }}" class="space-y-3">
                                    @csrf
                                    <label class="block">{{ __('Bon de réduction (facultatif)') }}
                                        <input name="coupon" maxlength="64" value="{{ old('coupon') }}" class="mt-1 block w-full rounded-lg border border-amber-500/30 bg-white px-3 py-2 text-zinc-900">
                                    </label>
                                    <label class="block">{{ __('Mode de paiement') }}
                                        <select name="method" class="mt-1 block w-full rounded-lg border border-amber-500/30 bg-white px-3 py-2 text-zinc-900">
                                            @if (app(\App\Services\PaymentGatewayService::class)->isStripeConfigured())
                                                <option value="stripe">{{ __('Carte bancaire') }}</option>
                                            @endif
                                            <option value="manual">{{ __('Paiement manuel à valider') }}</option>
                                        </select>
                                    </label>
                                    <label class="block">{{ __('Référence pour un paiement manuel') }}
                                        <input name="reference" maxlength="120" class="mt-1 block w-full rounded-lg border border-amber-500/30 bg-white px-3 py-2 text-zinc-900">
                                    </label>
                                    @foreach ($errors->all() as $error)
                                        <p role="alert" class="text-red-700 dark:text-red-300">{{ $error }}</p>
                                    @endforeach
                                    <button class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white">{{ __('Acheter une reprise') }}</button>
                                </form>
                            @endif
                        </div>
                    @elseif ($attemptCount >= $attemptsLimit && ! $canResume)
                        <p class="mt-3 text-sm text-amber-800 dark:text-amber-300">{{ __('Vous avez utilisé toutes vos tentatives.') }}</p>
                    @endif
                    <a href="{{ route('assessments.index') }}" wire:navigate class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 hover:underline dark:text-emerald-300">{{ __('Voir mes évaluations') }} <flux:icon.arrow-right class="size-4" /></a>
                </section>
                <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <h2 class="font-semibold">{{ __('Attestation de réussite') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ __('La validation de l’examen peut ouvrir votre attestation nominative dans la formation.') }}</p>
                </section>
            </aside>
        </div>

        <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-7" aria-labelledby="exam-rules-title">
            <h2 id="exam-rules-title" class="text-xl font-semibold">{{ __('Règlement de l’examen') }}</h2>
            <ul class="mt-4 grid gap-3 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">
                @foreach (['L’examen est individuel : aucune aide extérieure n’est autorisée.', 'Le chronomètre démarre à l’ouverture et ne s’arrête pas.', 'Vos réponses sont enregistrées automatiquement au fil de l’examen.', 'En cas de coupure de connexion, vous reprenez là où vous vous étiez arrêté tant que le temps n’est pas écoulé.', 'Une fois l’examen terminé, la note et la correction sont publiées dès que la correction est complète.'] as $rule)
                    <li wire:key="exam-rule-{{ $loop->index }}" class="flex items-start gap-3"><flux:icon.check class="mt-1 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />{{ $rule }}</li>
                @endforeach
            </ul>
        </section>
    </div>
</flux:main>
