<?php

use App\Models\FormationModule;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserProjectSubmission;
use App\Actions\Formations\ReviewProjectSubmission;
use App\Support\Notifications\NotificationBadge;
use Flux\Flux;
use Illuminate\Http\RedirectResponse;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Détail de la notification')] #[Layout('layouts::app.sidebar')] class extends Component
{
    public DatabaseNotification $notification;

    public string $grade = '';

    public string $feedback = '';

    public bool $reviewCompleted = false;

    public string $reviewOutcome = '';

    public function mount(string $notificationId): void
    {
        $this->notification = Auth::user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $this->notification->markAsRead();

        if (($this->notification->data['type'] ?? null) === 'project_submission_received'
            && (Auth::user()?->canAccessTrainerDashboard() ?? false)) {
            $submission = $this->submissionForReview();
            $this->grade = (string) ($submission->grade ?? '');
            $this->feedback = (string) ($submission->feedback ?? '');
        }
    }

    public function publishGrade(): void
    {
        $this->saveReview(UserProjectSubmission::STATUS_GRADED, app(ReviewProjectSubmission::class));
    }

    public function requestCorrection(): void
    {
        $this->saveReview(UserProjectSubmission::STATUS_REJECTED, app(ReviewProjectSubmission::class));
    }

    #[On('project-submission-review-updated')]
    public function refreshReviewedNotification(string $submissionId): void
    {
        if ((string) ($this->notification->data['submission_id'] ?? '') !== $submissionId) {
            return;
        }

        $this->notification = Auth::user()
            ->notifications()
            ->whereKey($this->notification->getKey())
            ->firstOrFail();
    }

    public function saveDraft(): void
    {
        $submission = $this->submissionForReview();
        abort_unless($submission->status === UserProjectSubmission::STATUS_SUBMITTED, 409);

        $validated = $this->validate([
            'grade' => ['nullable', 'numeric', 'min:0', 'max:'.$submission->project->points],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($validated): void {
            $submission = $this->submissionForReview(lockForUpdate: true);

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

    public function redirectAfterReview(): void
    {
        abort_unless($this->reviewCompleted, 404);

        $this->redirectRoute('notifications', navigate: true);
    }

    public function markUnread(): void
    {
        $this->notification->markAsUnread();
    }

    public function deleteNotification(): RedirectResponse
    {
        $this->notification->delete();

        return redirect()->route('notifications');
    }

    private function saveReview(string $status, ReviewProjectSubmission $reviewProjectSubmission): void
    {
        $submission = $this->submissionForReview();
        abort_unless($submission->status === UserProjectSubmission::STATUS_SUBMITTED, 409);

        $validationRules = [
            'feedback' => ['required', 'string', 'max:5000'],
        ];

        if ($status === UserProjectSubmission::STATUS_GRADED) {
            $validationRules['grade'] = ['required', 'numeric', 'min:0', 'max:'.$submission->project->points];
        }

        $validated = $this->validate($validationRules);

        $reviewer = Auth::user();
        abort_unless($reviewer instanceof User, 403);
        $reviewProjectSubmission(
            $submission,
            $reviewer,
            $status,
            $status === UserProjectSubmission::STATUS_GRADED ? (string) $validated['grade'] : null,
            (string) $validated['feedback'],
        );

        $this->reviewCompleted = true;
        $this->reviewOutcome = $status;
        $this->notification->refresh();
    }

    private function submissionForReview(bool $lockForUpdate = false): UserProjectSubmission
    {
        $notification = Auth::user()
            ->notifications()
            ->whereKey($this->notification->getKey())
            ->firstOrFail();
        $submissionId = $notification->data['submission_id'] ?? null;
        $validatedSubmissionId = filter_var($submissionId, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        abort_unless(($notification->data['type'] ?? null) === 'project_submission_received'
            && $validatedSubmissionId !== false, 404);

        $query = UserProjectSubmission::query()
            ->with(['project.module.formation.user']);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $submission = $query->findOrFail($validatedSubmissionId);
        $this->authorizeSubmission($submission);

        return $submission;
    }

    private function authorizeSubmission(UserProjectSubmission $submission): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $formation = $submission->project?->module?->formation;
        abort_unless($formation !== null, 404);

        $canManageAllSubmissions = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
        $isAssignedTrainer = $user->hasAnyRole(['trainer', 'formateur'])
            && (string) $formation->user_id === (string) $user->getKey();

        abort_unless($canManageAllSubmissions || $isAssignedTrainer, 403);
    }

    public function destination(): string
    {
        $data = $this->notification->data ?? [];
        $candidate = $data['action_url'] ?? $data['url'] ?? null;

        if (! is_string($candidate) || trim($candidate) === '') {
            return route('notifications');
        }

        if (str_starts_with($candidate, '/')
            && ! str_starts_with($candidate, '//')
            && ! str_contains($candidate, '\\')
            && ! preg_match('/[\x00-\x1F]/', $candidate)) {
            return $candidate;
        }

        $parts = parse_url($candidate);
        $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
        $host = is_array($parts) ? ($parts['host'] ?? null) : null;

        $isTrustedEventAccessLink = ($data['type'] ?? null) === 'announcement_access_available';

        return in_array($scheme, ['http', 'https'], true)
            && is_string($host)
            && ($isTrustedEventAccessLink || hash_equals(request()->getHost(), $host))
            && ! isset($parts['user'], $parts['pass'])
            ? $candidate
            : route('notifications');
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $data = $this->notification->data ?? [];
        $type = (string) ($data['type'] ?? '');
        $notificationTypeBadge = NotificationBadge::forData($data);
        $user = Auth::user();
        $isTrainer = $user?->canAccessTrainerDashboard() ?? false;
        $assessmentAttempt = null;

        if ($type === 'assessment_attempt_reviewed' && filled($data['attempt_id'] ?? null)) {
            $assessmentAttempt = UserAssessmentAttempt::query()
                ->with(['assessment.module.formation', 'assessment.formation', 'assessment.questions', 'answers'])
                ->where('user_id', $user?->getKey())
                ->find($data['attempt_id']);
        }

        $assessment = $assessmentAttempt?->assessment;
        $assessmentQuestions = $assessment?->questions?->sortBy('sort_order')->values() ?? collect();
        $assessmentAnswers = $assessmentAttempt?->answers?->keyBy('assessment_question_id') ?? collect();
        $assessmentScore = (float) ($assessmentAttempt?->score ?? $data['score'] ?? 0);
        $attemptNumber = 1;
        $assessmentModuleNumber = $assessment?->module
            ? max(1, FormationModule::query()
                ->where('formation_id', $assessment->module->formation_id)
                ->where('sort_order', '<=', $assessment->module->sort_order)
                ->count())
            : null;

        if ($assessmentAttempt && $assessment) {
            $attemptNumber = max(1, $assessment->attempts()
                ->where('user_id', $user?->getKey())
                ->where('created_at', '<=', $assessmentAttempt->created_at)
                ->count());
        }

        $assessmentTimeline = $assessmentAttempt
            ? collect([
                ['label' => 'Quiz commencé', 'at' => $assessmentAttempt->started_at],
                ['label' => 'Quiz terminé', 'at' => $assessmentAttempt->completed_at],
                ['label' => 'Correction automatique', 'at' => $assessmentAttempt->completed_at],
                ['label' => 'Notification envoyée', 'at' => $this->notification->created_at],
            ])->filter(fn (array $event): bool => $event['at'] !== null)->values()
            : collect([
                ['label' => 'Notification reçue', 'at' => $this->notification->created_at],
            ]);

        $titles = [
            'account_created' => 'Nouveau compte créé',
            'certificate_ready_for_publication' => 'Certificat prêt à publier',
            'certificate_published' => 'Votre certificat est disponible',
            'project_submission_received' => 'Nouvelle remise à corriger',
            'project_deadline_reminder' => 'Échéance de projet à venir',
            'announcement_published' => 'Nouvelle annonce',
            'announcement_access_available' => 'Votre accès à un événement est prêt',
            'formation_question_asked' => 'Nouvelle question dans une formation',
            'formation_question_answered' => 'Votre question a reçu une réponse',
            'assessment_attempt_submitted' => 'Nouvelle évaluation à examiner',
            'formation_registration_submitted' => 'Demande d’inscription reçue',
            'formation_registration_admin_alert' => 'Nouvelle demande d’inscription',
            'formation_registration_status_changed' => 'Statut d’inscription mis à jour',
        ];

        $notificationTitle = $type === 'project_submission_received'
            ? match ($data['workflow_status'] ?? 'submitted') {
                'graded' => 'Correction publiée pour « '.($data['project_title'] ?? 'un projet').' »',
                'rejected' => 'Reprise demandée pour « '.($data['project_title'] ?? 'un projet').' »',
                default => ($data['participant_name'] ?? 'Un apprenant').' a rendu « '.($data['project_title'] ?? 'un projet').' »',
            }
            : ($data['title'] ?? match ($type) {
                'assessment_attempt_reviewed' => 'Votre quiz « '.($data['assessment_title'] ?? 'Évaluation').' » est corrigé',
                default => $titles[$type] ?? 'Mise à jour de votre parcours',
            });

        $notificationMessage = $data['message'] ?? match ($type) {
            'assessment_attempt_reviewed' => 'Votre résultat est de '.number_format($assessmentScore, 0, ',', ' ').' %. '.(($data['passed'] ?? $assessmentAttempt?->passed) ? 'Le seuil de réussite est atteint.' : 'Consultez votre résultat et les prochaines étapes.'),
            'project_submission_received' => match ($data['workflow_status'] ?? 'submitted') {
                'graded' => 'Correction publiée : '.($data['grade'] ?? 0).' / '.($data['points'] ?? 0).' points.',
                'rejected' => 'Une nouvelle version de ce projet est demandée.',
                default => 'Une nouvelle remise attend votre correction.',
            },
            'formation_registration_status_changed' => 'Votre inscription à « '.($data['formation_title'] ?? 'cette formation').' » a été '.(($data['status'] ?? '') === 'approved' ? 'approuvée' : 'mise à jour').'.',
            default => 'Une mise à jour est disponible dans votre espace.',
        };

        $hiddenDetails = ['type', 'title', 'message', 'url', 'action_url', 'action_text', 'workflow_status', 'workflow_updated_at', 'registration_id', 'certificate_id', 'submission_id', 'attempt_id', 'assessment_id', 'project_id', 'formation_id', 'question_id', 'announcement_id'];
        $details = collect($data)
            ->except($hiddenDetails)
            ->filter(fn (mixed $value): bool => is_scalar($value) && filled((string) $value))
            ->all();

        return [
            'notificationTitle' => $notificationTitle,
            'notificationMessage' => $notificationMessage,
            'notificationCategory' => match (true) {
                str_starts_with($type, 'certificate_') => 'Certificat',
                str_starts_with($type, 'formation_registration_') => 'Inscription',
                $type === 'project_deadline_reminder' => 'Échéance',
                $type === 'project_submission_received' && $isTrainer => 'Soumissions à corriger',
                in_array($type, ['project_submission_received', 'assessment_attempt_submitted'], true) => 'Travail à corriger',
                in_array($type, ['project_submission_reviewed', 'assessment_attempt_reviewed'], true) => 'Retour de correction',
                str_contains($type, 'question') => 'Questions-réponses',
                $type === 'campus_update' && ($data['update_type'] ?? null) === 'meeting_reminder' => 'Rendez-vous Campus',
                $type === 'announcement_published' => 'Annonce',
                $type === 'announcement_access_available' => 'Accès événement',
                $type === 'account_created' => 'Compte',
                default => 'Parcours',
            },
            'notificationDetails' => $details,
            'notificationType' => $type,
            'notificationTypeBadge' => $notificationTypeBadge,
            'isTrainer' => $isTrainer,
            'isRead' => $this->notification->read_at !== null,
            'assessmentAttempt' => $assessmentAttempt,
            'assessmentQuestions' => $assessmentQuestions,
            'assessmentAnswers' => $assessmentAnswers,
            'assessmentScore' => $assessmentScore,
            'assessmentCorrectCount' => $assessmentAnswers->where('is_correct', true)->count(),
            'assessmentPassingScore' => (float) ($assessment?->passing_score ?? 0),
            'assessmentDuration' => $assessmentAttempt?->started_at && $assessmentAttempt?->completed_at
                ? (int) $assessmentAttempt->started_at->diffInMinutes($assessmentAttempt->completed_at)
                : null,
            'assessmentAttemptNumber' => $attemptNumber,
            'assessmentAttemptLimit' => (int) ($assessment?->attempts_limit ?? 3),
            'assessmentFormationTitle' => $assessment?->module?->formation?->title ?? $assessment?->formation?->title,
            'assessmentModuleTitle' => $assessment?->module?->title,
            'assessmentModuleNumber' => $assessmentModuleNumber,
            'assessmentTimeline' => $assessmentTimeline,
            'relatedNotifications' => $user?->notifications()
                ->where('id', '!=', $this->notification->getKey())
                ->latest()
                ->limit(3)
                ->get() ?? collect(),
        ];
    }
};
?>

<flux:main data-no-global-animations wire:transition.navigate class="min-h-dvh w-full min-w-0 max-w-full overflow-x-clip bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto w-full min-w-0 max-w-7xl space-y-7">
        <header class="space-y-5">
            <nav class="flex items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
                <a href="{{ route('notifications') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Notifications') }}</a>
                <flux:icon.chevron-right class="size-4" />
                <span aria-current="page" class="text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Détail') }}</span>
            </nav>

            <div class="flex flex-col justify-between gap-5 xl:flex-row xl:items-end">
                <div class="min-w-0">
                    <h1 class="max-w-5xl text-3xl font-semibold tracking-tight sm:text-4xl xl:text-5xl">{{ $notificationTitle }}</h1>
                    <div class="mt-3 flex flex-wrap items-center gap-2.5">
                        <flux:badge size="sm" :color="$notificationTypeBadge['color']" :icon="$notificationTypeBadge['icon']">{{ $notificationTypeBadge['label'] }}</flux:badge>
                        <span class="text-sm text-[#587068] dark:text-[#8aa39c]">{{ $notificationCategory }} · {{ $notification->created_at?->translatedFormat('j F Y à H:i') }}</span>
                    </div>
                </div>
                <div class="flex min-w-0 max-w-full flex-wrap gap-3">
                    @if ($isTrainer)
                        <flux:button :href="route('notifications')" variant="outline" icon="arrow-left" wire:navigate>{{ __('Toutes les notifications') }}</flux:button>
                    @endif
                    @if ($isRead)
                        <flux:button type="button" variant="outline" icon="check" wire:click="markUnread">{{ __('Marquer comme non lue') }}</flux:button>
                    @else
                        <flux:badge color="green" icon="envelope">{{ __('Non lue') }}</flux:badge>
                    @endif
                    @unless ($isTrainer)
                        <flux:button type="button" variant="outline" icon="trash" class="text-rose-600 dark:text-rose-400" wire:click="deleteNotification">{{ __('Supprimer') }}</flux:button>
                    @endunless
                </div>
            </div>
        </header>

        @if ($notificationType === 'project_submission_received' && $isTrainer && $reviewCompleted)
            <section
                wire:key="project-review-success-{{ $notification->getKey() }}"
                wire:transition
                x-data="{ progress: 0, redirectTimer: null }"
                x-init="$nextTick(() => progress = 100); redirectTimer = window.setTimeout(() => $wire.redirectAfterReview(), 2800)"
                role="status"
                aria-live="polite"
                class="relative isolate mx-auto w-full max-w-5xl overflow-hidden rounded-3xl border border-emerald-200 bg-white p-6 shadow-sm dark:border-emerald-900/70 dark:bg-[#0c1815] sm:p-9">
                <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-24 size-64 rounded-full border border-emerald-500/15"></div>
                <div aria-hidden="true" class="pointer-events-none absolute -right-5 -top-14 size-40 rounded-full border border-emerald-500/10"></div>

                <div class="relative">
                    <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
                        <span class="grid size-16 shrink-0 place-items-center rounded-2xl border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                            <flux:icon.check-circle class="size-8" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <flux:badge :color="$reviewOutcome === 'graded' ? 'green' : 'amber'" icon="check-circle">
                                {{ $reviewOutcome === \App\Models\UserProjectSubmission::STATUS_GRADED ? 'Correction publiée' : 'Demande de reprise transmise' }}
                            </flux:badge>
                            <h2 class="mt-4 text-2xl font-semibold tracking-tight sm:text-3xl">
                                {{ $reviewOutcome === \App\Models\UserProjectSubmission::STATUS_GRADED ? 'Correction publiée avec succès' : 'Retour envoyé à l’apprenant' }}
                            </h2>
                            <p class="mt-3 max-w-2xl text-base leading-7 text-[#587068] dark:text-[#a4b8b0]">
                                {{ $reviewOutcome === \App\Models\UserProjectSubmission::STATUS_GRADED
                                    ? 'La note et votre commentaire sont enregistrés. L’apprenant peut maintenant consulter son résultat.'
                                    : 'Votre demande de reprise et votre commentaire sont enregistrés. L’apprenant pourra déposer une nouvelle version.' }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-7 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-2xl border border-[#dcebe5] bg-[#f5faf8] p-4 dark:border-[#1a332c] dark:bg-[#102019]">
                            <p class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Projet corrigé') }}</p>
                            <p class="mt-1 font-semibold">{{ $notification->data['project_title'] ?? 'Projet de formation' }}</p>
                            <p class="mt-1 text-sm text-[#587068] dark:text-[#a4b8b0]">{{ $notification->data['participant_name'] ?? 'Apprenant' }}</p>
                        </div>
                        <div class="rounded-2xl border border-[#dcebe5] bg-[#f5faf8] p-4 dark:border-[#1a332c] dark:bg-[#102019]">
                            <p class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Résultat enregistré') }}</p>
                            <p class="mt-1 font-semibold">
                                {{ $reviewOutcome === \App\Models\UserProjectSubmission::STATUS_GRADED
                                    ? number_format((float) $grade, 1, ',', ' ').' points'
                                    : 'Nouvelle version demandée' }}
                            </p>
                            <p class="mt-1 text-sm text-[#587068] dark:text-[#a4b8b0]">{{ $notification->data['formation_title'] ?? 'Formation' }}</p>
                        </div>
                    </div>

                    <div class="mt-7 border-t border-[#e3eee9] pt-5 dark:border-[#1a332c]">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="font-medium text-[#587068] dark:text-[#a4b8b0]">{{ __('Retour automatique aux notifications') }}</span>
                            <span class="text-[#71877f] dark:text-[#8aa39c]">{{ __('La page va se fermer dans un instant') }}</span>
                        </div>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-[#e6f0eb] dark:bg-[#172a22]" role="progressbar" aria-label="{{ __('Retour automatique aux notifications') }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full bg-emerald-500 transition-[width] duration-[2800ms] ease-linear" :style="'width: ' + progress + '%'" aria-hidden="true"></div>
                        </div>
                        <div class="mt-5 flex flex-wrap justify-end gap-3">
                            <flux:button :href="route('trainer.submissions.reviewed')" variant="outline" icon="clipboard-document-check" wire:navigate x-on:click="window.clearTimeout(redirectTimer)">
                                {{ __('Voir les projets corrigés') }}
                            </flux:button>
                            <flux:button type="button" variant="outline" icon="arrow-left" wire:click="redirectAfterReview">
                                {{ __('Retourner maintenant') }}
                            </flux:button>
                        </div>
                    </div>
                </div>
            </section>
        @elseif ($notificationType === 'project_submission_received' && $isTrainer && filled($notification->data['submission_id'] ?? null))
            <livewire:pages::trainer-submission-review
                :submission="$notification->data['submission_id']"
                :embedded="true"
                :wire:key="'notification-review-'.$notification->getKey()" />
        @elseif ($notificationType === 'assessment_attempt_reviewed' && $assessmentAttempt)
            <div class="grid min-w-0 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_23rem]">
                <div class="min-w-0 space-y-5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <flux:badge color="green" icon="check-circle">{{ $assessmentAttempt->passed ? 'Évaluation validée' : 'Résultat disponible' }}</flux:badge>
                        <flux:badge color="zinc">{{ $isRead ? 'Lue' : 'Non lue' }}</flux:badge>
                        @if ($assessmentModuleTitle)
                            <flux:badge color="zinc" class="max-w-full !whitespace-normal break-words font-mono">Module {{ $assessmentModuleNumber }} · {{ $assessmentModuleTitle }}</flux:badge>
                        @endif
                    </div>

                    <section class="flex min-w-0 gap-4 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-7" role="status">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl border border-emerald-700/40 bg-emerald-50 text-emerald-700 dark:border-emerald-500/40 dark:bg-emerald-950/50 dark:text-emerald-400"><flux:icon.clipboard-document-check class="size-6" /></span>
                        <p class="min-w-0 flex-1 break-words text-base leading-7 text-[#587068] dark:text-[#a4b8b0]">{{ $notificationMessage }}
                            @if ($assessmentAttempt->score !== null)
                                Votre note est désormais visible dans vos évaluations.
                            @endif
                        </p>
                    </section>

                    <section class="min-w-0 space-y-6 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-7" aria-labelledby="assessment-result-heading">
                        <h2 id="assessment-result-heading" class="text-2xl font-semibold">{{ __('Votre résultat') }}</h2>
                        <div class="grid min-w-0 gap-5 lg:grid-cols-[10rem_minmax(0,1fr)] lg:items-center">
                            <div class="mx-auto grid size-40 place-items-center rounded-full p-3" style="background: conic-gradient(#10b981 {{ min(100, max(0, $assessmentScore)) }}%, #143027 0);">
                                <div class="grid size-full place-items-center rounded-full bg-white text-3xl font-semibold text-[#0b1a16] dark:bg-[#0c1815] dark:text-[#e8f2ef]">{{ number_format($assessmentScore, 0, ',', ' ') }} %</div>
                            </div>
                            <div class="grid min-w-0 gap-3 sm:grid-cols-3">
                                <div class="min-w-0 rounded-2xl border border-[#cfe3dc] bg-[#f4faf8] p-4 dark:border-[#1a332c] dark:bg-[#12251f]"><p class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Bonnes réponses') }}</p><p class="mt-1 text-2xl font-semibold">{{ $assessmentCorrectCount }} sur {{ $assessmentQuestions->count() }}</p></div>
                                <div class="min-w-0 rounded-2xl border border-[#cfe3dc] bg-[#f4faf8] p-4 dark:border-[#1a332c] dark:bg-[#12251f]"><p class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Seuil de réussite') }}</p><p class="mt-1 text-2xl font-semibold">{{ number_format($assessmentPassingScore, 0, ',', ' ') }} %</p></div>
                                <div class="min-w-0 rounded-2xl border border-[#cfe3dc] bg-[#f4faf8] p-4 dark:border-[#1a332c] dark:bg-[#12251f]"><p class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Tentative') }}</p><p class="mt-1 text-2xl font-semibold">{{ $assessmentAttemptNumber }} sur {{ $assessmentAttemptLimit }}</p></div>
                                <div class="min-w-0 rounded-2xl border border-[#cfe3dc] bg-[#f4faf8] p-4 dark:border-[#1a332c] dark:bg-[#12251f] sm:col-span-3"><p class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Durée') }}</p><p class="mt-1 text-2xl font-semibold">{{ $assessmentDuration !== null ? $assessmentDuration.' min' : '—' }}</p></div>
                            </div>
                        </div>

                        @if ($assessmentQuestions->isNotEmpty())
                            <div>
                                <p class="mb-3 text-sm font-medium text-[#587068] dark:text-[#8aa39c]">{{ __('Détail par question') }}</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($assessmentQuestions as $index => $question)
                                        @php($answer = $assessmentAnswers->get($question->getKey()))
                                        <span wire:key="assessment-question-result-{{ $question->getKey() }}" class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-semibold {{ $answer?->is_correct ? 'border-emerald-700/60 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400' : 'border-rose-700/50 bg-rose-50 text-rose-700 dark:bg-rose-950/25 dark:text-rose-400' }}">Q{{ $index + 1 }}
                                            @if ($answer?->is_correct)
                                                <flux:icon.check class="size-4" />
                                            @else
                                                <flux:icon.x-mark class="size-4" />
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="flex min-w-0 flex-wrap gap-3 border-t border-[#cfe3dc] pt-5 dark:border-[#1a332c]">
                            <flux:button :href="$this->destination()" variant="primary" icon="arrow-up-right">{{ __('Voir la correction détaillée') }}</flux:button>
                            <flux:button :href="route('assessments.index')" variant="outline" wire:navigate>{{ __('Retour aux évaluations') }}</flux:button>
                        </div>
                    </section>

                    <section class="min-w-0 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-7" aria-labelledby="next-steps-heading">
                        <h2 id="next-steps-heading" class="text-xl font-semibold">{{ __('Prochaines étapes') }}</h2>
                        <div class="mt-5 grid min-w-0 gap-3 sm:grid-cols-2">
                            <a href="{{ route('assessments.index') }}" wire:navigate class="rounded-xl border border-[#cfe3dc] p-4 hover:border-emerald-600 dark:border-[#1a332c] dark:hover:border-emerald-500"><span class="font-semibold">{{ __('Consulter mes évaluations') }}</span><span class="mt-1 block text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Retrouvez vos résultats et corrections.') }}</span></a>
                            <a href="{{ route('formations.suivi') }}" wire:navigate class="rounded-xl border border-[#cfe3dc] p-4 hover:border-emerald-600 dark:border-[#1a332c] dark:hover:border-emerald-500"><span class="font-semibold">{{ __('Continuer ma formation') }}</span><span class="mt-1 block text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Reprenez votre parcours là où vous l’avez laissé.') }}</span></a>
                        </div>
                    </section>
                </div>

                <aside class="min-w-0 space-y-5 xl:sticky xl:top-5">
                    <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]" aria-labelledby="notification-history-heading">
                        <h2 id="notification-history-heading" class="text-xl font-semibold">{{ __('Historique') }}</h2>
                        <ol class="mt-5 space-y-5">
                            @foreach ($assessmentTimeline as $event)
                                <li wire:key="assessment-timeline-{{ $loop->index }}" class="relative flex gap-3">
                                    <flux:icon.bell class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                    <div><p class="font-semibold">{{ $event['label'] }}</p><p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ $event['at']->translatedFormat('j M., H:i') }}</p></div>
                                </li>
                            @endforeach
                        </ol>
                    </section>

                    <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]" aria-labelledby="other-notifications-heading">
                        <h2 id="other-notifications-heading" class="text-xl font-semibold">{{ __('Autres notifications') }}</h2>
                        <ul class="mt-4 space-y-4">
                            @forelse ($relatedNotifications as $relatedNotification)
                                @php($relatedTypeBadge = NotificationBadge::forData($relatedNotification->data ?? []))
                                <li wire:key="related-notification-{{ $relatedNotification->getKey() }}"><a href="{{ route('notifications.show', ['notificationId' => $relatedNotification->getKey()]) }}" wire:navigate class="flex gap-3"><flux:icon.bell class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" /><span class="min-w-0"><strong class="block text-sm">{{ $relatedNotification->data['title'] ?? $relatedNotification->data['message'] ?? 'Mise à jour de votre parcours' }}</strong><flux:badge size="sm" :color="$relatedTypeBadge['color']" class="mt-1">{{ $relatedTypeBadge['label'] }}</flux:badge><span class="mt-1 block text-sm text-[#71877f] dark:text-[#8aa39c]">{{ $relatedNotification->created_at?->translatedFormat('H:i · j M.') }}</span></span></a></li>
                            @empty
                                <li class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Aucune autre notification récente.') }}</li>
                            @endforelse
                        </ul>
                        <a href="{{ route('notifications') }}" wire:navigate class="mt-5 inline-flex font-semibold text-emerald-700 dark:text-emerald-400">{{ __('Toutes les notifications') }} <span class="ml-2" aria-hidden="true">→</span></a>
                    </section>

                    <a href="{{ route('notifications') }}#notification-preferences" wire:navigate class="flex min-h-12 items-center justify-center gap-2 rounded-xl border border-[#cfe3dc] bg-white px-4 text-sm font-semibold dark:border-[#1a332c] dark:bg-[#0c1815]"><flux:icon.sun class="size-4" /> {{ __('Gérer mes préférences') }}</a>
                </aside>
            </div>
        @else
            <div class="grid min-w-0 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_23rem]">
                <div class="min-w-0 space-y-5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <flux:badge color="green" icon="bell-alert">{{ $notificationCategory }}</flux:badge>
                        <flux:badge color="zinc">{{ $isRead ? 'Lue' : 'Non lue' }}</flux:badge>
                        @if (filled($notification->data['formation_title'] ?? null))
                            <flux:badge color="zinc" class="max-w-full !whitespace-normal break-words font-mono">{{ $notification->data['formation_title'] }}</flux:badge>
                        @endif
                    </div>
                    <section class="min-w-0 rounded-2xl border border-[#cfe3dc] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
                        <p class="break-words text-lg leading-8 text-[#587068] dark:text-[#a4b8b0]">{{ $notificationMessage }}</p>
                        @if ($notificationDetails !== [])
                            <dl class="mt-6 divide-y divide-[#e3eee9] rounded-xl border border-[#cfe3dc] dark:divide-[#1a332c] dark:border-[#1a332c]">
                                @foreach ($notificationDetails as $label => $value)
                                    <div wire:key="notification-detail-{{ $label }}" class="grid gap-1 px-4 py-3 sm:grid-cols-[minmax(10rem,0.7fr)_minmax(0,1.3fr)] sm:gap-5">
                                        <dt class="text-sm font-medium text-[#71877f] dark:text-[#8aa39c]">{{ Str::of((string) $label)->replace('_', ' ')->ucfirst() }}</dt>
                                        <dd class="break-words text-sm font-medium">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                        <div class="mt-6 flex flex-wrap gap-3 border-t border-[#cfe3dc] pt-6 dark:border-[#1a332c]">
                            @if ($notificationType !== 'announcement_access_available' || filled($notification->data['action_url'] ?? null))
                                @if ($notificationType === 'announcement_access_available')
                                    <flux:button :href="$this->destination()" target="_blank" rel="noopener noreferrer" variant="primary" icon="arrow-up-right">{{ $notification->data['action_text'] ?? 'Accéder à l’événement' }}</flux:button>
                                @else
                                    <flux:button :href="$this->destination()" variant="primary" icon="arrow-up-right">{{ $notification->data['action_text'] ?? 'Ouvrir le contenu lié' }}</flux:button>
                                @endif
                            @endif
                            <flux:button :href="route('notifications')" variant="outline" wire:navigate>{{ __('Retour aux notifications') }}</flux:button>
                        </div>
                    </section>
                </div>

                <aside class="min-w-0 space-y-5 xl:sticky xl:top-5">
                    <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <h2 class="text-xl font-semibold">{{ __('Historique') }}</h2>
                        <div class="mt-5 flex gap-3"><flux:icon.paper-airplane class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" /><div><p class="font-semibold">{{ __('Notification envoyée') }}</p><p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ $notification->created_at?->translatedFormat('j F Y à H:i') }}</p></div></div>
                    </section>
                    <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]"><h2 class="text-xl font-semibold">{{ __('Autres notifications') }}</h2><ul class="mt-4 space-y-4">@forelse ($relatedNotifications as $relatedNotification)@php($relatedTypeBadge = NotificationBadge::forData($relatedNotification->data ?? []))<li wire:key="generic-related-notification-{{ $relatedNotification->getKey() }}"><a href="{{ route('notifications.show', ['notificationId' => $relatedNotification->getKey()]) }}" wire:navigate class="flex gap-3"><flux:icon.bell class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" /><span class="min-w-0"><strong class="block text-sm">{{ $relatedNotification->data['title'] ?? $relatedNotification->data['message'] ?? 'Mise à jour de votre parcours' }}</strong><flux:badge size="sm" :color="$relatedTypeBadge['color']" class="mt-1">{{ $relatedTypeBadge['label'] }}</flux:badge><span class="mt-1 block text-sm text-[#71877f] dark:text-[#8aa39c]">{{ $relatedNotification->created_at?->translatedFormat('H:i · j M.') }}</span></span></a></li>@empty<li class="text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Aucune autre notification récente.') }}</li>@endforelse</ul><a href="{{ route('notifications') }}" wire:navigate class="mt-5 inline-flex font-semibold text-emerald-700 dark:text-emerald-400">{{ __('Toutes les notifications →') }}</a></section>
                </aside>
            </div>
        @endif
    </div>
</flux:main>
