<?php

use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserProjectSubmission;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Exercice pratique')] #[Layout('layouts::app.sidebar')] class extends Component
{
    #[Locked]
    public string $formationId;

    #[Locked]
    public string $projectId;

    #[Url(as: 'evaluation')]
    public ?string $assessmentAttemptId = null;

    public string $activeTab = 'statement';

    public function mount(Formation $formation, ModuleProject $project): void
    {
        $this->formationId = (string) $formation->getKey();
        $this->projectId = (string) $project->getKey();
        $this->authorizeProjectAccess();

        if (filled($this->assessmentAttemptId)) {
            $this->activeTab = 'submission';
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['statement', 'submission', 'correction'], true) ? $tab : 'statement';
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $project = ModuleProject::query()
            ->with(['module.formation'])
            ->whereKey($this->projectId)
            ->firstOrFail();

        $formation = $project->module->formation;
        abort_unless((string) $formation->getKey() === $this->formationId, 404);
        $this->authorizeProjectAccess($project->module, $formation);

        $user = auth()->user();
        $registration = FormationRegistration::query()
            ->where('user_id', $user->getKey())
            ->where('formation_id', $formation->getKey())
            ->withActiveAccess()
            ->first();

        $submission = UserProjectSubmission::query()
            ->with(['media', 'versions', 'reviews.reviewer'])
            ->where('user_id', $user->getKey())
            ->where('module_project_id', $project->getKey())
            ->latest('submitted_at')
            ->first();

        $assessmentAttempt = filled($this->assessmentAttemptId) && Str::isUuid($this->assessmentAttemptId)
            ? UserAssessmentAttempt::query()
                ->with('assessment')
                ->whereKey($this->assessmentAttemptId)
                ->where('user_id', $user->getKey())
                ->whereNull('competition_announcement_id')
                ->whereIn('status', ['completed', 'graded'])
                ->whereHas('assessment', fn ($query) => $query->where('formation_module_id', $project->formation_module_id))
                ->first()
            : null;
        $remainingRequiredProjects = $assessmentAttempt
            ? $project->module->projects()
                ->where('is_mandatory', true)
                ->whereDoesntHave('submissions', fn ($query) => $query
                    ->where('user_id', $user->getKey())
                    ->whereIn('status', [UserProjectSubmission::STATUS_SUBMITTED, UserProjectSubmission::STATUS_GRADED]))
                ->orderBy('created_at')
                ->get(['id', 'title', 'slug'])
            : collect();

        $deadlineAt = $project->deadline_days && $registration?->created_at
            ? $registration->created_at->copy()->addDays($project->deadline_days)
            : null;

        return [
            'project' => $project,
            'formation' => $formation,
            'module' => $project->module,
            'registration' => $registration,
            'submission' => $submission,
            'assessmentAttempt' => $assessmentAttempt,
            'remainingRequiredProjects' => $remainingRequiredProjects,
            'deadlineAt' => $deadlineAt,
        ];
    }

    private function authorizeProjectAccess(?FormationModule $module = null, ?Formation $formation = null): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $module ??= ModuleProject::query()->with('module.formation')->findOrFail($this->projectId)->module;
        $formation ??= $module->formation;
        abort_unless($module->is_active && $formation->is_active && $formation->published_at?->isPast(), 404);
        abort_unless(
            $formation->canAccessLearningContent($user)
                && $formation->canAccessModuleContent($module, $user)
                && $module->prerequisitesSatisfiedFor((string) $user->getKey()),
            403,
        );
    }
};
?>

<flux:main data-no-global-animations class="gaudev-shared-design min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <div @if ($submission?->status === UserProjectSubmission::STATUS_SUBMITTED) wire:poll.20s @endif x-data x-on:portfolio-notification-received.window="$wire.$refresh()" class="mx-auto w-full max-w-7xl space-y-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
            <a href="{{ route('formations.suivi') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Mes formations') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <a href="{{ route('formations.learn', ['formation' => $formation->slug, 'module' => $module->slug]) }}" wire:navigate class="max-w-48 truncate hover:text-emerald-700 dark:hover:text-emerald-300">{{ $formation->localized('title') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <span aria-current="page">{{ __('Exercice') }}</span>
        </nav>

        @php
            [$submissionStatusLabel, $submissionStatusIcon, $submissionStatusColor] = match ($submission?->status) {
                UserProjectSubmission::STATUS_GRADED => [__('Corrigé'), 'check-circle', 'green'],
                UserProjectSubmission::STATUS_SUBMITTED => [__('En attente de correction'), 'clock', 'amber'],
                UserProjectSubmission::STATUS_REJECTED => [__('Nouvelle version demandée'), 'arrow-path', 'amber'],
                default => [__('À remettre'), 'arrow-up-tray', 'zinc'],
            };
        @endphp

        <header class="relative isolate flex flex-col justify-between gap-5 overflow-hidden rounded-2xl border border-emerald-950/[0.08] bg-white p-5 shadow-sm shadow-emerald-950/[0.03] dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6 lg:flex-row lg:items-end">
            <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-24 size-64 rounded-full border border-emerald-500/10"></div>
            <div class="relative min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <flux:badge color="green" icon="code-bracket">{{ __('Exercice pratique · TP') }}</flux:badge>
                    <flux:badge :color="$project->is_mandatory ? 'amber' : 'zinc'" :icon="$project->is_mandatory ? 'exclamation-triangle' : 'information-circle'">
                        {{ $project->is_mandatory ? __('Remise obligatoire') : __('Remise facultative') }}
                    </flux:badge>
                </div>
                <p class="mt-4 text-xs font-bold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ $module->localized('title') }}</p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">{{ $project->localized('title') }}</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Consignes, dépôt et retour du formateur au même endroit.') }}</p>
            </div>
            <flux:badge :color="$submissionStatusColor" :icon="$submissionStatusIcon" class="relative w-fit">
                {{ $submissionStatusLabel }}
                @if ($submission?->status !== UserProjectSubmission::STATUS_SUBMITTED && $deadlineAt && $submission?->status !== UserProjectSubmission::STATUS_GRADED)
                    · {{ $deadlineAt->translatedFormat('j M, H:i') }}
                @endif
            </flux:badge>
        </header>

        @if ($assessmentAttempt)
            @php
                $projectSubmissionIsReceived = in_array($submission?->status, [UserProjectSubmission::STATUS_SUBMITTED, UserProjectSubmission::STATUS_GRADED], true);
                $projectNeedsRevision = $submission?->status === UserProjectSubmission::STATUS_REJECTED;
                $currentProjectNeedsSubmission = ! $projectSubmissionIsReceived;
                $nextRequiredProject = $remainingRequiredProjects->first(fn (ModuleProject $requiredProject): bool => (string) $requiredProject->getKey() !== (string) $project->getKey());
                $hasOtherRequiredProjects = $nextRequiredProject instanceof ModuleProject;
                $allRequiredProjectsRemitted = $remainingRequiredProjects->isEmpty();
            @endphp
            <flux:callout
                :variant="$allRequiredProjectsRemitted ? 'success' : 'warning'"
                :icon="$allRequiredProjectsRemitted ? 'check-circle' : 'exclamation-triangle'"
                :heading="$projectNeedsRevision ? __('Une nouvelle version est attendue') : ($currentProjectNeedsSubmission ? __('Projet obligatoire à remettre') : ($hasOtherRequiredProjects ? __('Projet remis · :count restant(s)', ['count' => $remainingRequiredProjects->count()]) : __('Remises obligatoires effectuées')))"
                class="shadow-sm"
            >
                <flux:callout.text>
                    @if ($projectNeedsRevision)
                        {{ __('Le formateur demande une nouvelle version. Déposez-la ici pour poursuivre votre parcours.') }}
                    @elseif ($currentProjectNeedsSubmission)
                        {{ __('Votre évaluation est terminée. Le formateur a rendu ce projet obligatoire : transmettez votre travail depuis l’onglet « Ma soumission ».') }}
                    @elseif ($hasOtherRequiredProjects)
                        {{ __('Votre dépôt est enregistré. Remettez aussi les autres projets obligatoires du module pour poursuivre.') }}
                    @else
                        {{ __('Tous les projets obligatoires de ce module ont été transmis. Vous pouvez consulter le résultat de votre évaluation et suivre les retours du formateur.') }}
                    @endif
                </flux:callout.text>
                <x-slot name="actions">
                    <div class="flex flex-wrap items-center gap-2.5">
                    @if ($currentProjectNeedsSubmission)
                        <flux:button type="button" variant="primary" color="emerald" size="sm" icon="arrow-down-tray" wire:click="setTab('submission')" class="w-fit">
                            {{ $projectNeedsRevision ? __('Déposer une nouvelle version') : __('Accéder à la remise du projet') }}
                        </flux:button>
                    @endif
                    @if ($hasOtherRequiredProjects)
                        <a href="{{ route('formations.projects.show', ['formation' => $formation->slug, 'project' => $nextRequiredProject->slug, 'evaluation' => $assessmentAttempt->getKey()]) }}" wire:navigate class="inline-flex min-h-9 items-center gap-2 rounded-xl border border-amber-700/20 bg-white px-3.5 text-sm font-semibold text-amber-900 transition hover:border-amber-600/40 hover:bg-amber-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2 dark:border-amber-300/20 dark:bg-[#0c1815] dark:text-amber-200 dark:hover:bg-amber-400/10">
                            <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                            {{ __('Projet suivant :title', ['title' => $nextRequiredProject->localized('title')]) }}
                        </a>
                    @endif
                    @if ($allRequiredProjectsRemitted)
                        <a href="{{ route('dashboard.assessments.result', ['assessment' => $assessmentAttempt->assessment, 'resultAttempt' => $assessmentAttempt]) }}" wire:navigate class="inline-flex min-h-9 items-center gap-2 rounded-xl border border-emerald-700/20 bg-white px-3.5 text-sm font-semibold text-emerald-800 transition hover:border-emerald-600/40 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-emerald-300/20 dark:bg-[#0c1815] dark:text-emerald-300 dark:hover:bg-emerald-400/10">
                            <flux:icon.chart-bar class="size-4" aria-hidden="true" />
                            {{ __('Consulter le résultat') }}
                        </a>
                    @endif
                    </div>
                </x-slot>
            </flux:callout>
        @endif

        <section class="rounded-2xl border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5" aria-label="{{ __('Étapes de l’exercice') }}">
            <ol class="grid gap-3 sm:grid-cols-3">
                @foreach ([['statement', 'Énoncé'], ['submission', 'Soumis'], ['correction', 'Corrigé']] as [$step, $label])
                    @php
                        $stepComplete = match ($step) {
                            'statement' => true,
                            'submission' => $submission !== null && $submission->status !== UserProjectSubmission::STATUS_PENDING,
                            'correction' => in_array($submission?->status, [UserProjectSubmission::STATUS_GRADED, UserProjectSubmission::STATUS_REJECTED], true),
                        };
                    @endphp
                    <li class="flex items-center gap-3">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg border font-mono text-xs font-bold {{ $stepComplete ? 'border-emerald-600/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'border-emerald-950/[0.1] text-[#5c7d71] dark:border-white/[0.1] dark:text-[#8ea99e]' }}">@if ($stepComplete)<flux:icon.check class="size-4" />@else{{ $loop->iteration }}@endif</span>
                        <div><p class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ $label }}</p><p class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ match ($step) { 'statement' => 'Consultez les consignes', 'submission' => $stepComplete ? 'Dépôt enregistré' : 'En attente du dépôt', 'correction' => $stepComplete ? 'Retour disponible' : ($submission?->status === UserProjectSubmission::STATUS_SUBMITTED ? 'En attente du formateur' : 'Après le dépôt') } }}</p></div>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="min-w-0">
            <nav class="flex gap-3 overflow-x-auto border-b border-emerald-950/[0.08] dark:border-white/[0.08] sm:gap-6" aria-label="{{ __('Contenu de l’exercice') }}">
                    @foreach (['statement' => 'Énoncé', 'submission' => 'Ma soumission', 'correction' => 'Correction'] as $tab => $label)
                    <button type="button" wire:click="setTab('{{ $tab }}')" aria-current="{{ $activeTab === $tab ? 'page' : 'false' }}" class="min-h-12 shrink-0 border-b-2 px-2 text-sm font-semibold {{ $activeTab === $tab ? 'border-emerald-600 text-emerald-700 dark:border-emerald-400 dark:text-emerald-300' : 'border-transparent text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white' }}">{{ $label }}</button>
                    @endforeach
                </nav>

                @if ($activeTab === 'statement')
                    <div class="mt-5 space-y-5">
                        <section class="rounded-2xl border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                            <h2 class="text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Contexte') }}</h2>
                            <p class="mt-2.5 whitespace-pre-line text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">{{ $project->localized('description') ?: __('Aucune consigne détaillée n’a encore été publiée pour cet exercice.') }}</p>
                            @if (is_array($module->localized('objectives')) && count($module->localized('objectives')) > 0)
                                <h3 class="mt-5 text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Objectifs du module') }}</h3>
                                <ul class="mt-2.5 space-y-2">
                                    @foreach ($module->localized('objectives') as $objective)
                                        <li wire:key="project-objective-{{ $module->getKey() }}-{{ $loop->index }}" class="flex items-start gap-2 text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]"><flux:icon.check-circle class="mt-1 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />{{ $objective }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>

                        <section class="rounded-2xl border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                            <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Travail demandé') }}</h2><span class="rounded-lg border border-emerald-600/25 bg-emerald-500/10 px-2.5 py-1 font-mono text-xs font-semibold text-emerald-800 dark:text-emerald-300">{{ $project->points }} points</span></div>
                            <p class="mt-2.5 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Suivez les consignes ci-dessus puis transmettez un lien, du code source ou des fichiers de preuve. Le formateur publiera sa note et son commentaire dans l’onglet « Ma soumission ».') }}</p>
                            <flux:button type="button" variant="primary" icon="arrow-up-tray" class="mt-4 rounded-lg" wire:click="setTab('submission')">{{ $submission ? 'Consulter ma soumission' : 'Remettre mon travail' }}</flux:button>
                            @if ($project->hasPublicCorrection())
                                <a href="{{ route('formations.corrections.show', ['formation' => $formation->slug, 'project' => $project->slug]) }}" class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-lg border border-emerald-700/25 px-4 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-emerald-300 dark:hover:bg-emerald-950/30">
                                    <flux:icon.book-open class="size-4" /> {{ __('Voir la correction de démonstration') }} <flux:icon.arrow-up-right class="size-4" />
                                </a>
                            @endif
                        </section>
                    </div>
                @elseif ($activeTab === 'submission')
                    <section class="mt-5 rounded-2xl border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        <h2 class="text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Ma soumission') }}</h2>
                        <p class="mt-1.5 text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Un lien, un extrait de code ou un fichier suffit pour transmettre votre travail.') }}</p>
                        <div class="mt-4"><livewire:formations.submit-module-project :project="$project" :key="'project-submission-'.$project->getKey()" @project-submitted="$refresh" /></div>
                    </section>
                @else
                    <section class="mt-5 rounded-2xl border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        <h2 class="text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Correction') }}</h2>
                        @if ($submission?->status === UserProjectSubmission::STATUS_GRADED || $submission?->status === UserProjectSubmission::STATUS_REJECTED)
                            <p class="mt-3 inline-flex rounded-lg border border-emerald-600/25 bg-emerald-500/10 px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:text-emerald-300">{{ $submission->status === UserProjectSubmission::STATUS_GRADED ? number_format((float) $submission->grade, 1, ',', ' ').' / '.$project->points.' points' : 'Une nouvelle version est demandée' }}</p>
                            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">{{ $submission->feedback ?: 'Aucun commentaire du formateur n’a été ajouté.' }}</p>
                        @elseif ($submission?->status === UserProjectSubmission::STATUS_SUBMITTED)
                            <div class="mt-4 rounded-lg border border-sky-600/25 bg-sky-500/10 p-4 dark:border-sky-400/25" role="status">
                                <p class="text-sm font-semibold text-sky-950 dark:text-sky-100">Dépôt reçu le {{ $submission->submitted_at?->translatedFormat('j F Y à H:i') ?? 'date indisponible' }}</p>
                                <p class="mt-1.5 text-xs leading-6 text-sky-900/80 dark:text-sky-100/80">{{ __('Votre travail attend encore la correction du formateur. La note et son commentaire apparaîtront ici dès leur publication.') }}</p>
                            </div>
                        @else
                            <p class="mt-3 text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('La correction apparaîtra ici lorsque vous aurez transmis votre travail.') }}</p>
                        @endif
                    </section>
                @endif
            </div>

            <aside class="space-y-4">
                <section class="rounded-2xl border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <h2 class="text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Informations') }}</h2>
                    <dl class="mt-4 space-y-3.5 text-sm">
                        <div class="flex items-center gap-3"><span class="grid size-9 place-items-center rounded-lg border border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-300"><flux:icon.calendar class="size-4" /></span><div><dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Échéance') }}</dt><dd class="font-semibold text-[#0b1f1a] dark:text-white">{{ $deadlineAt?->translatedFormat('j M, H:i') ?? 'Aucune date fixée' }}</dd></div></div>
                        <div class="flex items-center gap-3"><span class="grid size-9 place-items-center rounded-lg border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon.trophy class="size-4" /></span><div><dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Barème') }}</dt><dd class="font-semibold text-[#0b1f1a] dark:text-white">{{ $project->points }} points</dd></div></div>
                        <div class="flex items-center gap-3"><span class="grid size-9 place-items-center rounded-lg border border-sky-600/20 bg-sky-500/10 text-sky-700 dark:text-sky-400"><flux:icon.clock class="size-4" /></span><div><dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Statut') }}</dt><dd class="font-semibold text-[#0b1f1a] dark:text-white">{{ $submission?->status ? UserProjectSubmission::statusOptions()[$submission->status] ?? $submission->status : 'À remettre' }}</dd></div></div>
                    </dl>
                </section>
                <section class="rounded-2xl border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <h2 class="text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Ressources') }}</h2>
                    <a href="{{ route('formations.learn', ['formation' => $formation->slug, 'module' => $module->slug]) }}" wire:navigate class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Revoir la leçon du module') }} <flux:icon.arrow-right class="size-3.5" /></a>
                </section>
                @if ($submission && ($submission->versions->isNotEmpty() || $submission->reviews->isNotEmpty()))
                    <section class="rounded-2xl border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <h2 class="text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Historique des remises') }}</h2>
                        <ol class="mt-4 space-y-3.5 text-xs">
                            @foreach ($submission->versions->sortBy('attempt_number') as $version)
                                @php($versionEvidence = $submission->getMedia('evidence')->filter(fn ($media) => (int) $media->getCustomProperty('submission_attempt', 1) === (int) $version->attempt_number))
                                <li wire:key="learner-submission-version-{{ $version->getKey() }}" class="border-l-2 border-emerald-600/50 pl-3.5">
                                    <p class="font-semibold text-[#0b1f1a] dark:text-white">Version {{ $version->attempt_number }}</p>
                                    <p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ $version->submitted_at?->translatedFormat('j F Y · H:i') ?? 'Date indisponible' }}</p>
                                    @if (filled($version->submission_url))<a href="{{ $version->submission_url }}" target="_blank" rel="noopener noreferrer" class="mt-1.5 block break-all font-medium text-emerald-700 underline dark:text-emerald-400">{{ __('Ouvrir le dépôt') }}</a>@endif
                                    @foreach ($versionEvidence as $evidence)
                                        <a href="{{ route('formations.project-evidence', [$submission, $evidence]) }}" class="mt-1.5 block break-all font-medium text-emerald-700 underline dark:text-emerald-400">{{ $evidence->file_name }}</a>
                                    @endforeach
                                </li>
                            @endforeach
                            @foreach ($submission->reviews as $review)
                                <li wire:key="learner-submission-review-{{ $review->getKey() }}" class="border-l-2 {{ $review->status === UserProjectSubmission::STATUS_GRADED ? 'border-emerald-600' : 'border-amber-500' }} pl-3.5">
                                    <p class="font-semibold text-[#0b1f1a] dark:text-white">{{ $review->status === UserProjectSubmission::STATUS_GRADED ? 'Note publiée' : 'Reprise demandée' }}{{ $review->reviewer ? ' · '.$review->reviewer->name : '' }}</p>
                                    <p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ $review->published_at?->translatedFormat('j F Y · H:i') ?? 'Date indisponible' }}{{ $review->grade !== null ? ' · '.number_format((float) $review->grade, 1, ',', ' ').' / '.$project->points.' points' : '' }}</p>
                                    @if (filled($review->feedback))<p class="mt-1.5 whitespace-pre-line leading-6 text-[#345448] dark:text-[#b8cdc4]">{{ $review->feedback }}</p>@endif
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
                <section class="rounded-2xl border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <h2 class="text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Un blocage ?') }}</h2>
                    <p class="mt-1.5 text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Posez une question au formateur ou à la communauté.') }}</p>
                    <a href="{{ route('questions.index') }}" wire:navigate class="mt-3 inline-flex h-9 items-center gap-1.5 rounded-lg border border-emerald-950/[0.12] px-3 text-xs font-semibold text-[#173d31] hover:border-emerald-600/40 dark:border-white/[0.12] dark:text-[#d5e7df]">{{ __('Poser une question') }} <flux:icon.arrow-right class="size-3.5" /></a>
                </section>
            </aside>
        </div>
    </div>
</flux:main>
