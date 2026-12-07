<?php

use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserProjectSubmission;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Exercice pratique')] #[Layout('layouts::app.sidebar')] class extends Component
{
    #[Locked]
    public string $formationId;

    #[Locked]
    public string $projectId;

    public string $activeTab = 'statement';

    public function mount(Formation $formation, ModuleProject $project): void
    {
        $this->formationId = (string) $formation->getKey();
        $this->projectId = (string) $project->getKey();
        $this->authorizeProjectAccess();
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

        $deadlineAt = $project->deadline_days && $registration?->created_at
            ? $registration->created_at->copy()->addDays($project->deadline_days)
            : null;

        return [
            'project' => $project,
            'formation' => $formation,
            'module' => $project->module,
            'registration' => $registration,
            'submission' => $submission,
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

<flux:main data-no-global-animations class="min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <div @if ($submission?->status === UserProjectSubmission::STATUS_SUBMITTED) wire:poll.20s @endif x-data x-on:portfolio-notification-received.window="$wire.$refresh()" class="mx-auto w-full max-w-7xl space-y-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
            <a href="{{ route('formations.suivi') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Mes formations') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <a href="{{ route('formations.learn', ['formation' => $formation->slug, 'module' => $module->slug]) }}" wire:navigate class="max-w-48 truncate hover:text-emerald-700 dark:hover:text-emerald-300">{{ $formation->localized('title') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <span aria-current="page">{{ __('Exercice') }}</span>
        </nav>

        <header class="flex flex-col justify-between gap-5 lg:flex-row lg:items-end">
            <div class="min-w-0">
                <p class="text-sm text-[#587068] dark:text-[#8aa39c]">{{ $module->localized('title') }}</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">{{ $project->localized('title') }}</h1>
                <p class="mt-2 text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ __('Consignes, dépôt et retour du formateur au même endroit.') }}</p>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full border border-amber-500/40 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-900 dark:border-amber-500/40 dark:bg-amber-950/50 dark:text-amber-300">
                <flux:icon.clock class="size-4" />
                @if ($submission?->status === UserProjectSubmission::STATUS_GRADED)
                    Corrigé
                @elseif ($submission?->status === UserProjectSubmission::STATUS_SUBMITTED)
                    Soumis · correction en attente
                @elseif ($submission?->status === UserProjectSubmission::STATUS_REJECTED)
                    À reprendre
                @else
                    À rendre @if ($deadlineAt) · {{ $deadlineAt->translatedFormat('j M, H:i') }} @endif
                @endif
            </span>
        </header>

        <section class="rounded-2xl border border-[#cfe3dc] bg-white p-4 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-5" aria-label="{{ __('Étapes de l’exercice') }}">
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
                        <span class="grid size-9 shrink-0 place-items-center rounded-full border {{ $stepComplete ? 'border-emerald-600 bg-emerald-50 text-emerald-800 dark:border-emerald-500 dark:bg-emerald-950/50 dark:text-emerald-300' : 'border-[#cfe3dc] text-[#71877f] dark:border-[#1a332c] dark:text-[#8aa39c]' }}">@if ($stepComplete)<flux:icon.check class="size-4" />@else{{ $loop->iteration }}@endif</span>
                        <div><p class="font-semibold">{{ $label }}</p><p class="text-xs text-[#71877f] dark:text-[#8aa39c]">{{ match ($step) { 'statement' => 'Consultez les consignes', 'submission' => $stepComplete ? 'Dépôt enregistré' : 'En attente du dépôt', 'correction' => $stepComplete ? 'Retour disponible' : ($submission?->status === UserProjectSubmission::STATUS_SUBMITTED ? 'En attente du formateur' : 'Après le dépôt') } }}</p></div>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="min-w-0">
                <nav class="flex gap-6 border-b border-[#cfe3dc] dark:border-[#1a332c]" aria-label="{{ __('Contenu de l’exercice') }}">
                    @foreach (['statement' => 'Énoncé', 'submission' => 'Ma soumission', 'correction' => 'Correction'] as $tab => $label)
                        <button type="button" wire:click="setTab('{{ $tab }}')" aria-current="{{ $activeTab === $tab ? 'page' : 'false' }}" class="min-h-12 border-b-2 px-1 text-sm font-semibold {{ $activeTab === $tab ? 'border-emerald-600 text-emerald-800 dark:border-emerald-400 dark:text-emerald-300' : 'border-transparent text-[#71877f] hover:text-[#0b1a16] dark:text-[#8aa39c] dark:hover:text-white' }}">{{ $label }}</button>
                    @endforeach
                </nav>

                @if ($activeTab === 'statement')
                    <div class="mt-5 space-y-5">
                        <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-7">
                            <h2 class="text-xl font-semibold">{{ __('Contexte') }}</h2>
                            <p class="mt-3 whitespace-pre-line text-sm leading-7 text-[#587068] dark:text-[#a6b9b1]">{{ $project->localized('description') ?: __('Aucune consigne détaillée n’a encore été publiée pour cet exercice.') }}</p>
                            @if (is_array($module->localized('objectives')) && count($module->localized('objectives')) > 0)
                                <h3 class="mt-6 font-semibold">{{ __('Objectifs du module') }}</h3>
                                <ul class="mt-3 space-y-2">
                                    @foreach ($module->localized('objectives') as $objective)
                                        <li wire:key="project-objective-{{ $module->getKey() }}-{{ $loop->index }}" class="flex items-start gap-2 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]"><flux:icon.check class="mt-1 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />{{ $objective }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>

                        <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-7">
                            <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-xl font-semibold">{{ __('Travail demandé') }}</h2><span class="rounded-full border border-emerald-700/30 px-3 py-1 font-mono text-xs text-emerald-800 dark:text-emerald-300">{{ $project->points }} points</span></div>
                            <p class="mt-3 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Suivez les consignes ci-dessus puis transmettez un lien, du code source ou des fichiers de preuve. Le formateur publiera sa note et son commentaire dans l’onglet « Ma soumission ».') }}</p>
                            <flux:button type="button" variant="primary" icon="arrow-up-tray" class="mt-5" wire:click="setTab('submission')">{{ $submission ? 'Consulter ma soumission' : 'Remettre mon travail' }}</flux:button>
                        </section>
                    </div>
                @elseif ($activeTab === 'submission')
                    <section class="mt-5 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-7">
                        <h2 class="text-xl font-semibold">{{ __('Ma soumission') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ __('Un lien, un extrait de code ou un fichier suffit pour transmettre votre travail.') }}</p>
                        <div class="mt-5"><livewire:formations.submit-module-project :project="$project" :key="'project-submission-'.$project->getKey()" /></div>
                    </section>
                @else
                    <section class="mt-5 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-7">
                        <h2 class="text-xl font-semibold">{{ __('Correction') }}</h2>
                        @if ($submission?->status === UserProjectSubmission::STATUS_GRADED || $submission?->status === UserProjectSubmission::STATUS_REJECTED)
                            <p class="mt-3 inline-flex rounded-full bg-emerald-100 px-3 py-1.5 text-sm font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">{{ $submission->status === UserProjectSubmission::STATUS_GRADED ? number_format((float) $submission->grade, 1, ',', ' ').' / '.$project->points.' points' : 'Une nouvelle version est demandée' }}</p>
                            <p class="mt-4 whitespace-pre-line text-sm leading-7 text-[#587068] dark:text-[#a6b9b1]">{{ $submission->feedback ?: 'Aucun commentaire du formateur n’a été ajouté.' }}</p>
                        @elseif ($submission?->status === UserProjectSubmission::STATUS_SUBMITTED)
                            <div class="mt-4 rounded-xl border border-sky-700/20 bg-sky-50 p-4 dark:border-sky-400/20 dark:bg-sky-950/25" role="status">
                                <p class="font-semibold text-sky-950 dark:text-sky-100">Dépôt reçu le {{ $submission->submitted_at?->translatedFormat('j F Y à H:i') ?? 'date indisponible' }}</p>
                                <p class="mt-2 text-sm leading-6 text-sky-900/80 dark:text-sky-100/80">{{ __('Votre travail attend encore la correction du formateur. La note et son commentaire apparaîtront ici dès leur publication.') }}</p>
                            </div>
                        @else
                            <p class="mt-3 text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ __('La correction apparaîtra ici lorsque vous aurez transmis votre travail.') }}</p>
                        @endif
                    </section>
                @endif
            </div>

            <aside class="space-y-4">
                <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <h2 class="font-semibold">{{ __('Informations') }}</h2>
                    <dl class="mt-4 space-y-4">
                        <div class="flex items-center gap-3"><span class="grid size-10 place-items-center rounded-xl bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300"><flux:icon.calendar class="size-5" /></span><div><dt class="text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Échéance') }}</dt><dd class="font-semibold">{{ $deadlineAt?->translatedFormat('j M, H:i') ?? 'Aucune date fixée' }}</dd></div></div>
                        <div class="flex items-center gap-3"><span class="grid size-10 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.trophy class="size-5" /></span><div><dt class="text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Barème') }}</dt><dd class="font-semibold">{{ $project->points }} points</dd></div></div>
                        <div class="flex items-center gap-3"><span class="grid size-10 place-items-center rounded-xl bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300"><flux:icon.clock class="size-5" /></span><div><dt class="text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Statut') }}</dt><dd class="font-semibold">{{ $submission?->status ? UserProjectSubmission::statusOptions()[$submission->status] ?? $submission->status : 'À remettre' }}</dd></div></div>
                    </dl>
                </section>
                <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <h2 class="font-semibold">{{ __('Ressources') }}</h2>
                    <a href="{{ route('formations.learn', ['formation' => $formation->slug, 'module' => $module->slug]) }}" wire:navigate class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 hover:underline dark:text-emerald-300">{{ __('Revoir la leçon du module') }} <flux:icon.arrow-right class="size-4" /></a>
                </section>
                @if ($submission && ($submission->versions->isNotEmpty() || $submission->reviews->isNotEmpty()))
                    <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <h2 class="font-semibold">{{ __('Historique des remises') }}</h2>
                        <ol class="mt-4 space-y-4">
                            @foreach ($submission->versions->sortBy('attempt_number') as $version)
                                @php($versionEvidence = $submission->getMedia('evidence')->filter(fn ($media) => (int) $media->getCustomProperty('submission_attempt', 1) === (int) $version->attempt_number))
                                <li wire:key="learner-submission-version-{{ $version->getKey() }}" class="border-l-2 border-emerald-500/50 pl-4">
                                    <p class="font-semibold">Version {{ $version->attempt_number }}</p>
                                    <p class="mt-1 text-xs text-[#71877f] dark:text-[#8aa39c]">{{ $version->submitted_at?->translatedFormat('j F Y · H:i') ?? 'Date indisponible' }}</p>
                                    @if (filled($version->submission_url))<a href="{{ $version->submission_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 block break-all text-sm font-medium text-emerald-800 underline dark:text-emerald-300">{{ __('Ouvrir le dépôt') }}</a>@endif
                                    @foreach ($versionEvidence as $evidence)
                                        <a href="{{ route('formations.project-evidence', [$submission, $evidence]) }}" class="mt-2 block break-all text-sm font-medium text-emerald-800 underline dark:text-emerald-300">{{ $evidence->file_name }}</a>
                                    @endforeach
                                </li>
                            @endforeach
                            @foreach ($submission->reviews as $review)
                                <li wire:key="learner-submission-review-{{ $review->getKey() }}" class="border-l-2 {{ $review->status === UserProjectSubmission::STATUS_GRADED ? 'border-emerald-500' : 'border-amber-500' }} pl-4">
                                    <p class="font-semibold">{{ $review->status === UserProjectSubmission::STATUS_GRADED ? 'Note publiée' : 'Reprise demandée' }}{{ $review->reviewer ? ' · '.$review->reviewer->name : '' }}</p>
                                    <p class="mt-1 text-xs text-[#71877f] dark:text-[#8aa39c]">{{ $review->published_at?->translatedFormat('j F Y · H:i') ?? 'Date indisponible' }}{{ $review->grade !== null ? ' · '.number_format((float) $review->grade, 1, ',', ' ').' / '.$project->points.' points' : '' }}</p>
                                    @if (filled($review->feedback))<p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ $review->feedback }}</p>@endif
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
                <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <h2 class="font-semibold">{{ __('Un blocage ?') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ __('Posez une question au formateur ou à la communauté.') }}</p>
                    <a href="{{ route('questions.index') }}" wire:navigate class="mt-3 inline-flex min-h-10 items-center gap-2 rounded-lg border border-[#cfe3dc] px-3.5 text-sm font-semibold hover:border-emerald-500 dark:border-[#1a332c]">{{ __('Poser une question') }} <flux:icon.arrow-right class="size-4" /></a>
                </section>
            </aside>
        </div>
    </div>
</flux:main>
