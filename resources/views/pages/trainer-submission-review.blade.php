<?php

use App\Models\FormationModule;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use App\Actions\Formations\ReviewProjectSubmission;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Correction de projet')] #[Layout('layouts::app.sidebar')] class extends Component {
    #[Locked]
    public string $submissionId;

    public string $grade = '';

    public string $feedback = '';

    public bool $embedded = false;

    public function mount(string $submission, bool $embedded = false): void
    {
        $this->submissionId = $submission;
        $this->embedded = $embedded;
        $record = $this->submission();
        $this->grade = (string) ($record->grade ?? '');
        $this->feedback = (string) ($record->feedback ?? '');
    }

    public function publishGrade(): void
    {
        $this->saveReview(UserProjectSubmission::STATUS_GRADED);
    }

    public function requestCorrection(): void
    {
        $this->saveReview(UserProjectSubmission::STATUS_REJECTED);
    }

    public function saveDraft(): void
    {
        $submission = $this->submission();
        abort_unless($submission->status === UserProjectSubmission::STATUS_SUBMITTED, 409);

        $validated = $this->validate([
            'grade' => ['nullable', 'numeric', 'min:0', 'max:' . $submission->project->points],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($validated): void {
            $submission = UserProjectSubmission::query()
                ->with(['project.module.formation.user'])
                ->lockForUpdate()
                ->findOrFail($this->submissionId);

            $this->authorizeSubmission($submission);

            if ($submission->status !== UserProjectSubmission::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'feedback' => 'Cette remise a déjà été corrigée par un autre formateur.',
                ]);
            }

            $submission->grade = filled($validated['grade'] ?? null) ? $validated['grade'] : null;
            $submission->feedback = filled($validated['feedback'] ?? null) ? $validated['feedback'] : null;
            $submission->save();
        });

        Flux::toast(heading: 'Brouillon enregistré', text: 'Votre correction est enregistrée sans être publiée.', variant: 'success');
    }

    public function submission(): UserProjectSubmission
    {
        $submission = UserProjectSubmission::query()
            ->with(['user.media', 'project.module.formation.user.media', 'versions', 'reviews.reviewer.media', 'media'])
            ->findOrFail($this->submissionId);

        $this->authorizeSubmission($submission);

        return $submission;
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $submission = $this->submission();
        $currentEvidence = $submission->getMedia('evidence')->filter(fn($media): bool => (int) $media->getCustomProperty('submission_attempt', 1) === (int) $submission->attempt_number);
        $module = $submission->project->module;
        $formationId = $module->formation->getKey();
        $totalModules = FormationModule::query()->where('formation_id', $formationId)->count();
        $currentModuleNumber = max(1, FormationModule::query()->where('formation_id', $formationId)->where('sort_order', '<=', $module->sort_order)->count());
        $moduleProgress = UserModuleProgress::query()->where('user_id', $submission->user_id)->where('formation_module_id', $module->getKey())->first();
        $deadline = $moduleProgress?->started_at && $submission->project->deadline_days ? $moduleProgress->started_at->copy()->addDays($submission->project->deadline_days) : null;
        $latestQuizScore = UserAssessmentAttempt::query()->where('user_id', $submission->user_id)->whereNotNull('score')->whereHas('assessment', fn($query) => $query->where('formation_module_id', $module->getKey()))->latest('completed_at')->value('score');

        return [
            'embedded' => $this->embedded,
            'submission' => $submission,
            'currentEvidence' => $currentEvidence,
            'canReview' => $submission->status === UserProjectSubmission::STATUS_SUBMITTED,
            'currentModuleNumber' => $currentModuleNumber,
            'totalModules' => $totalModules,
            'moduleProgressPercent' => $totalModules > 0 ? min(100, (int) round(($currentModuleNumber / $totalModules) * 100)) : 0,
            'latestQuizScore' => $latestQuizScore,
            'correctionDeadline' => $deadline,
        ];
    }

    private function saveReview(string $status): void
    {
        $submission = $this->submission();
        abort_unless($submission->status === UserProjectSubmission::STATUS_SUBMITTED, 409);

        $validationRules = [
            'feedback' => ['required', 'string', 'max:5000'],
        ];

        if ($status === UserProjectSubmission::STATUS_GRADED) {
            $validationRules['grade'] = ['required', 'numeric', 'min:0', 'max:' . $submission->project->points];
        }

        $validated = $this->validate($validationRules);

        $reviewer = auth()->user();
        abort_unless($reviewer instanceof User, 403);

        app(ReviewProjectSubmission::class)(
            $submission,
            $reviewer,
            $status,
            $status === UserProjectSubmission::STATUS_GRADED ? (string) $validated['grade'] : null,
            (string) $validated['feedback'],
        );

        $this->dispatch('project-submission-review-updated', submissionId: $this->submissionId);

        Flux::toast(heading: $status === UserProjectSubmission::STATUS_GRADED ? 'Note publiée' : 'Correction demandée', text: 'L’apprenant sera averti par notification et par e-mail.', variant: 'success');
    }

    private function authorizeSubmission(UserProjectSubmission $submission): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $formation = $submission->project?->module?->formation;
        abort_unless($formation !== null, 404);

        $canManageAllSubmissions = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
        $isAssignedTrainer = $user->hasAnyRole(['trainer', 'formateur']) && (string) $formation->user_id === (string) $user->getKey();

        abort_unless($canManageAllSubmissions || $isAssignedTrainer, 403);
    }
};
?>

@unless ($embedded ?? true)
    <flux:main data-no-global-animations
        class="min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    @endunless
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        @if (session('status'))
            <flux:callout variant="success" color="emerald" icon="check-circle" :heading="session('status')" role="status" />
        @endif

        @unless ($embedded ?? true)
            <flux:button :href="route('trainer.submissions.index')" variant="ghost" icon="arrow-left" wire:navigate>
                {{ __('Retour aux remises') }}
            </flux:button>

            <header class="rounded-3xl border border-[#cfe3dc] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <flux:badge color="green" icon="code-bracket">{{ __('Exercice pratique · TP') }}</flux:badge>
                    <flux:badge color="amber" icon="clock">
                        {{ $canReview ? 'À corriger' : ($submission->status === \App\Models\UserProjectSubmission::STATUS_GRADED ? 'Note publiée' : ($submission->status === \App\Models\UserProjectSubmission::STATUS_REJECTED ? 'Correction demandée' : 'En attente de remise')) }}
                    </flux:badge><span
                        class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ $submission->submitted_at?->translatedFormat('j F Y · H:i') }}</span>
                </div>
                <p class="mt-5 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-400">
                    {{ $submission->project->module->formation->title }} · {{ $submission->project->module->title }}</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">Remise de {{ $submission->user->name }}
                </h1>
                <p class="mt-2 text-[#587068] dark:text-[#8aa39c]">{{ $submission->project->title }} · barème sur
                    {{ $submission->project->points }} points</p>
            </header>
        @else
            <div class="flex flex-wrap items-center gap-2.5">
                <flux:badge color="green" icon="code-bracket">{{ __('Exercice pratique · TP') }}</flux:badge>
                <flux:badge color="amber" icon="clock">
                    {{ $canReview ? 'À corriger' : ($submission->status === \App\Models\UserProjectSubmission::STATUS_GRADED ? 'Note publiée' : ($submission->status === \App\Models\UserProjectSubmission::STATUS_REJECTED ? 'Correction demandée' : 'En attente de remise')) }}
                </flux:badge>
                <flux:badge color="green">
                    {{ $correctionDeadline && $submission->submitted_at && $submission->submitted_at->lte($correctionDeadline) ? 'Dans les délais' : 'Remise reçue' }}
                </flux:badge>
                <flux:badge color="zinc" class="font-mono">{{ $submission->project->module->title }}</flux:badge>
            </div>
        @endunless

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-5">
                <section
                    class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6"
                    aria-labelledby="submitted-work-heading">
                    <div class="flex flex-wrap items-center gap-4">
                        <x-user-avatar :user="$submission->user" size="size-14"
                            class="border-emerald-700/50 dark:border-emerald-500/50" />
                        <div class="min-w-0 flex-1">
                            <h2 id="submitted-work-heading" class="text-lg font-semibold">{{ $submission->user->name }}
                            </h2>
                            <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">Apprenant ·
                                {{ $submission->project->module->formation->title }} · en ligne</p>
                        </div>
                        <span
                            class="text-sm font-medium text-[#71877f] dark:text-[#8aa39c]">{{ $submission->project->title }}</span>
                    </div>

                    <div class="mt-5 grid gap-3 sm:grid-cols-3">
                        <div
                            class="rounded-2xl border border-[#cfe3dc] bg-[#f4faf8] p-4 dark:border-[#1a332c] dark:bg-[#12251f]">
                            <p class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Soumis le') }}</p>
                            <p class="mt-1 text-xl font-semibold">
                                {{ $submission->submitted_at?->translatedFormat('j M.') ?? '—' }}</p>
                            <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">
                                {{ $submission->submitted_at?->translatedFormat('à H:i') }}</p>
                        </div>
                        <div
                            class="rounded-2xl border border-[#cfe3dc] bg-[#f4faf8] p-4 dark:border-[#1a332c] dark:bg-[#12251f]">
                            <p class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Barème') }}</p>
                            <p class="mt-1 text-xl font-semibold">{{ $submission->project->points }} points</p>
                            <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('pour ce projet') }}</p>
                        </div>
                        <div
                            class="rounded-2xl border border-[#cfe3dc] bg-[#f4faf8] p-4 dark:border-[#1a332c] dark:bg-[#12251f]">
                            <p class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Échéance') }}</p>
                            <p class="mt-1 text-xl font-semibold">
                                {{ $correctionDeadline?->translatedFormat('j M.') ?? 'Non définie' }}</p>
                            <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">
                                {{ $correctionDeadline?->translatedFormat('H:i') }}</p>
                        </div>
                    </div>

                    @if ($currentEvidence->isNotEmpty())
                        <ul
                            class="mt-5 divide-y divide-[#e3eee9] rounded-xl border border-[#cfe3dc] dark:divide-[#1a332c] dark:border-[#1a332c]">
                            @foreach ($currentEvidence as $evidence)
                                <li wire:key="trainer-evidence-{{ $evidence->getKey() }}"
                                    class="flex items-center justify-between gap-3 px-4 py-3 text-sm"><span
                                        class="flex min-w-0 items-center gap-3"><span
                                            class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                                            <flux:icon.document class="size-5" />
                                        </span><span class="min-w-0"><strong
                                                class="block truncate">{{ $evidence->file_name }}</strong><span
                                                class="text-[#71877f] dark:text-[#8aa39c]">{{ number_format($evidence->size / 1024 / 1024, 1, ',', ' ') }}
                                                Mo</span></span></span><a
                                        href="{{ route('formations.project-evidence', [$submission, $evidence]) }}"
                                        class="shrink-0 rounded-lg border border-[#cfe3dc] px-3 py-2 font-semibold dark:border-[#1a332c]">{{ __('Télécharger') }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if (filled($submission->submission_url))
                        <div class="mt-5">
                            <p class="text-sm font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Dépôt') }}</p><a
                                href="{{ $submission->submission_url }}" target="_blank" rel="noopener noreferrer"
                                class="mt-1 block break-all font-mono text-sm text-emerald-700 hover:underline dark:text-emerald-400">{{ $submission->submission_url }}</a>
                        </div>
                    @endif
                    @if (filled($submission->notes))
                        <div class="mt-5">
                            <p class="text-sm font-medium text-[#71877f] dark:text-[#8aa39c]">
                                {{ __('Commentaire de l’apprenant') }}</p>
                            <p class="mt-2 whitespace-pre-line text-base leading-7">{{ $submission->notes }}</p>
                        </div>
                    @endif
                    @if (filled($submission->source_code))
                        <details class="group mt-5 overflow-hidden rounded-xl border border-[#303542]">
                            <summary class="cursor-pointer bg-[#20242d] px-4 py-3 text-sm font-semibold text-[#e3e6eb]">
                                {{ __('Voir le code source remis') }}</summary>
                            <div class="border-t border-[#303542]">
                                <x-code-source-viewer :code="$submission->source_code" />
                            </div>
                        </details>
                    @endif
                </section>

                @if ($canReview)
                    <section
                        class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6"
                        aria-labelledby="review-submission-heading">
                        <div
                            class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e3eee9] pb-4 dark:border-[#1a332c]">
                            <div>
                                <h2 id="review-submission-heading" class="text-xl font-semibold">{{ __('Correction') }}
                                </h2>
                                <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">Attribuez une note sur
                                    {{ $submission->project->points }} points et laissez un commentaire.</p>
                            </div>
                            <flux:badge color="green" class="font-mono">Barème sur {{ $submission->project->points }}
                                points</flux:badge>
                        </div>
                        @php($formGrade = old('grade', $grade))
                        <form method="POST" action="{{ route('trainer.submissions.review.store', $submission) }}" class="mt-5"
                            x-data="{ submittingAction: null }"
                            x-on:submit="submittingAction = $event.submitter?.value ?? 'publish'">
                            @csrf
                            <input type="hidden" name="action" x-bind:value="submittingAction ?? ''">
                            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_10rem] lg:items-end">
                                <flux:field>
                                    <flux:label>{{ __('Note totale') }}</flux:label>
                                    <flux:input type="number" name="grade" :value="$formGrade" min="0"
                                        max="{{ $submission->project->points }}" step="0.5"
                                        placeholder="{{ __('Ex. 16') }}" />
                                    <flux:error name="grade" />
                                </flux:field>
                                <p class="text-2xl font-semibold">
                                    {{ filled($formGrade) ? number_format((float) $formGrade, 1, ',', ' ') : '0' }} /
                                    {{ $submission->project->points }}</p>
                            </div>
                            <div class="mt-4 h-2 overflow-hidden rounded-full bg-[#e5eee9] dark:bg-[#142820]" aria-hidden="true">
                                <div class="h-full rounded-full bg-emerald-500"
                                    style="width: {{ $submission->project->points > 0 ? min(100, max(0, ((float) $formGrade / $submission->project->points) * 100)) : 0 }}%">
                                </div>
                            </div>
                            <flux:field class="mt-5">
                                <flux:label>{{ __('Commentaire pour l’apprenant') }}</flux:label>
                                <flux:textarea name="feedback" rows="5" maxlength="5000"
                                    placeholder="{{ __('Points forts, axes d’amélioration, conseils pour la suite…') }}">{{ old('feedback', $feedback) }}</flux:textarea>
                                <flux:error name="feedback" />
                            </flux:field>
                            <div class="mt-5 flex flex-wrap gap-3">
                                <button type="submit" name="action" value="publish"
                                    x-bind:disabled="submittingAction !== null"
                                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:cursor-wait disabled:opacity-70 dark:bg-emerald-500 dark:text-[#052e22] dark:hover:bg-emerald-400">
                                    <flux:icon.paper-airplane x-show="submittingAction !== 'publish'" class="size-4" />
                                    <flux:icon.arrow-path x-show="submittingAction === 'publish'" x-cloak class="size-4 animate-spin" />
                                    <span x-show="submittingAction !== 'publish'">{{ __('Publier la correction') }}</span>
                                    <span x-show="submittingAction === 'publish'" x-cloak>{{ __('Publication…') }}</span>
                                </button>
                                <button type="submit" name="action" value="draft"
                                    x-bind:disabled="submittingAction !== null"
                                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-[#cfe3dc] bg-white px-4 py-2.5 text-sm font-semibold text-[#20372f] shadow-sm transition hover:bg-[#f4faf8] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:cursor-wait disabled:opacity-70 dark:border-[#29453b] dark:bg-[#0c1815] dark:text-[#e8f2ef] dark:hover:bg-[#12251f]">
                                    <span x-show="submittingAction !== 'draft'">{{ __('Enregistrer le brouillon') }}</span>
                                    <flux:icon.arrow-path x-show="submittingAction === 'draft'" x-cloak class="size-4 animate-spin" />
                                    <span x-show="submittingAction === 'draft'" x-cloak>{{ __('Enregistrement…') }}</span>
                                </button>
                                <button type="submit" name="action" value="request_correction"
                                    x-bind:disabled="submittingAction !== null"
                                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-[#cfe3dc] bg-white px-4 py-2.5 text-sm font-semibold text-[#20372f] shadow-sm transition hover:bg-[#f4faf8] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:cursor-wait disabled:opacity-70 dark:border-[#29453b] dark:bg-[#0c1815] dark:text-[#e8f2ef] dark:hover:bg-[#12251f]">
                                    <flux:icon.arrow-path x-show="submittingAction !== 'request_correction'" class="size-4" />
                                    <flux:icon.arrow-path x-show="submittingAction === 'request_correction'" x-cloak class="size-4 animate-spin" />
                                    <span x-show="submittingAction !== 'request_correction'">{{ __('Demander une correction') }}</span>
                                    <span x-show="submittingAction === 'request_correction'" x-cloak>{{ __('Envoi…') }}</span>
                                </button>
                            </div>
                        </form>
                    </section>
                @else
                    <section
                        class="rounded-2xl border border-emerald-700/40 bg-emerald-50 p-5 dark:border-emerald-500/30 dark:bg-emerald-950/25"
                        role="status">
                        <h2 class="font-semibold">
                            {{ $submission->status === \App\Models\UserProjectSubmission::STATUS_GRADED ? 'Note publiée' : ($submission->status === \App\Models\UserProjectSubmission::STATUS_REJECTED ? 'Correction demandée' : 'En attente de remise') }}
                        </h2>
                        <p class="mt-2 text-sm text-[#36524a] dark:text-[#b8c9c2]">
                            {{ $submission->status === \App\Models\UserProjectSubmission::STATUS_GRADED ? number_format((float) $submission->grade, 1, ',', ' ') . ' / ' . $submission->project->points . ' points' : ($submission->status === \App\Models\UserProjectSubmission::STATUS_REJECTED ? 'L’apprenant peut transmettre une nouvelle version.' : 'Aucun travail n’a encore été remis.') }}
                        </p>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">
                            {{ $submission->feedback }}</p>
                    </section>
                @endif
            </div>

            <aside class="space-y-4 xl:sticky xl:top-5">
                <section
                    class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <h2 class="text-lg font-semibold">{{ __('Progression de l’apprenant') }}</h2>
                    <div class="mt-4 flex justify-between gap-3 text-sm"><span
                            class="text-[#71877f] dark:text-[#8aa39c]">{{ __('Cours en ligne') }}</span><strong>Module
                            {{ $currentModuleNumber }} sur {{ $totalModules }}</strong></div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-[#e5eee9] dark:bg-[#142820]">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ $moduleProgressPercent }}%">
                        </div>
                    </div>
                    @if ($latestQuizScore !== null)
                        <div class="mt-4 flex justify-between gap-3 text-sm"><span
                                class="text-[#71877f] dark:text-[#8aa39c]">{{ __('Dernier quiz du module') }}</span><strong
                                class="text-emerald-700 dark:text-emerald-400">{{ number_format((float) $latestQuizScore, 0, ',', ' ') }}
                                %</strong></div>
                    @endif
                    <p class="mt-4 text-sm font-semibold text-emerald-700 dark:text-emerald-400">
                        {{ $submission->project->module->formation->title }}</p>
                </section>

                <section
                    class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <h2 class="text-lg font-semibold">{{ __('Historique du projet') }}</h2>
                    <ol class="mt-4 space-y-4">
                        @foreach ($submission->versions as $version)
                            <li wire:key="submission-version-{{ $version->getKey() }}" class="flex gap-3">
                                <flux:icon.document-text
                                    class="mt-0.5 size-5 shrink-0 text-emerald-600 dark:text-emerald-400"
                                    aria-hidden="true" />
                                <div class="min-w-0">
                                    <p class="font-semibold">Version {{ $version->attempt_number }} remise</p>
                                    <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">
                                        {{ $version->submitted_at?->translatedFormat('j M., H:i') ?? 'Date indisponible' }}
                                    </p>
                                </div>
                            </li>
                        @endforeach
                        @foreach ($submission->reviews as $review)
                            <li wire:key="submission-review-{{ $review->getKey() }}" class="flex gap-3">
                                <flux:icon
                                    :name="$review->status === \App\Models\UserProjectSubmission::STATUS_GRADED ? 'check-circle' : 'arrow-path'"
                                    class="mt-0.5 size-5 shrink-0 {{ $review->status === \App\Models\UserProjectSubmission::STATUS_GRADED ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}"
                                    aria-hidden="true" />
                                <div class="min-w-0">
                                    <p class="font-semibold">
                                        {{ $review->status === \App\Models\UserProjectSubmission::STATUS_GRADED ? 'Note publiée' : 'Reprise demandée' }}{{ $review->reviewer ? ' · ' . $review->reviewer->name : '' }}
                                    </p>
                                    <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">
                                        {{ $review->published_at?->translatedFormat('j M., H:i') ?? 'Date indisponible' }}{{ $review->grade !== null ? ' · ' . $review->grade . ' / ' . $submission->project->points : '' }}
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>

                <section
                    class="flex items-center gap-4 rounded-2xl border border-amber-700/40 bg-amber-50 p-5 dark:border-amber-500/30 dark:bg-amber-950/25">
                    <span
                        class="grid size-12 shrink-0 place-items-center rounded-xl border border-amber-600/50 bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400">
                        <flux:icon.clock class="size-6" />
                    </span>
                    <div>
                        <h2 class="font-semibold">{{ __('Délai de remise') }}</h2>
                        <p class="mt-1 text-sm text-[#71877f] dark:text-[#a4b8b0]">
                            {{ $correctionDeadline ? 'Échéance le ' . $correctionDeadline->translatedFormat('j M. à H:i') : 'Aucune échéance définie pour cette remise.' }}
                        </p>
                    </div>
                </section>
            </aside>
        </div>
    </div>
    @unless ($embedded ?? true)
    </flux:main>
@endunless
