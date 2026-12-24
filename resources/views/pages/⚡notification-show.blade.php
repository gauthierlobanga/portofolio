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
        $this->dispatch('portfolio-notification-visited', id: (string) $this->notification->getKey());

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
            'learning_activity_available' => 'Une activité de formation vous attend',
            'formation_registration_submitted' => 'Demande d’inscription reçue',
            'formation_registration_admin_alert' => 'Nouvelle demande d’inscription',
            'formation_registration_status_changed' => 'Statut d’inscription mis à jour',
            'community_member_mentioned' => 'Vous avez été mentionné dans la communauté',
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

        $hiddenDetails = ['type', 'title', 'message', 'url', 'action_url', 'action_text', 'workflow_status', 'workflow_updated_at', 'registration_id', 'certificate_id', 'submission_id', 'attempt_id', 'assessment_id', 'activity_id', 'activity_type', 'activity_title', 'available_at', 'project_id', 'formation_id', 'question_id', 'announcement_id'];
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
                $type === 'learning_activity_available' => 'À commencer',
                $type === 'project_submission_received' && $isTrainer => 'Soumissions à corriger',
                in_array($type, ['project_submission_received', 'assessment_attempt_submitted'], true) => 'Travail à corriger',
                in_array($type, ['project_submission_reviewed', 'assessment_attempt_reviewed'], true) => 'Retour de correction',
                str_contains($type, 'question') => 'Questions-réponses',
                $type === 'community_member_mentioned' => 'Communauté',
                $type === 'campus_update' && ($data['update_type'] ?? null) === 'group_invitation' => 'Invitation à un groupe',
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
            'assessmentAttemptLimit' => min(2, (int) ($assessment?->attempts_limit ?? 2)),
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

<flux:main data-no-global-animations wire:transition.navigate class="min-h-dvh w-full min-w-0 max-w-full overflow-x-clip bg-[#f4faf8] px-4 py-7 text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1] sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto w-full min-w-0 max-w-7xl space-y-6">
        <header class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
            <nav class="mb-4 flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]" aria-label="{{ __('Fil d’Ariane') }}">
                <a href="{{ route('notifications') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Notifications') }}</a>
                <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Détail') }}</span>
            </nav>

            <div class="flex flex-col justify-between gap-5 xl:flex-row xl:items-end">
                <div class="min-w-0">
                    <div class="mb-2.5 flex flex-wrap items-center gap-2">
                        <flux:badge size="sm" :color="$notificationTypeBadge['color']" :icon="$notificationTypeBadge['icon']" class="rounded-xs!">{{ $notificationTypeBadge['label'] }}</flux:badge>
                        <span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-0.5 text-[11px] font-medium text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]">
                            {{ $notificationCategory }}
                        </span>
                        <span class="font-mono text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                            {{ $notification->created_at?->translatedFormat('j F Y à H:i') }}
                        </span>
                    </div>
                    <h1 class="max-w-5xl text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">{{ $notificationTitle }}</h1>
                </div>

                <div class="flex min-w-0 max-w-full flex-wrap items-center gap-2">
                    <flux:button :href="route('notifications')" variant="outline" size="sm" icon="arrow-left" wire:navigate class="rounded-xs!">
                        {{ __('Toutes les notifications') }}
                    </flux:button>
                    @if ($isRead)
                        <flux:button type="button" variant="outline" size="sm" icon="envelope" wire:click="markUnread" class="rounded-xs!">
                            {{ __('Marquer comme non lue') }}
                        </flux:button>
                    @else
                        <flux:badge color="green" icon="envelope" class="rounded-xs!">{{ __('Non lue') }}</flux:badge>
                    @endif
                    @unless ($isTrainer)
                        <flux:button type="button" variant="outline" size="sm" icon="trash" class="rounded-xs! text-rose-600 dark:text-rose-400"
                            x-data
                            @click="$dispatch('gaudev-confirm', {
                                componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                method: 'deleteNotification',
                                kicker: @js(__('Notification')),
                                title: @js(__('Supprimer cette notification ?')),
                                message: @js(__('Cette notification sera définitivement retirée de votre historique.')),
                                confirmLabel: @js(__('Supprimer')),
                                cancelLabel: @js(__('Annuler')),
                                variant: 'danger'
                            })">
                            {{ __('Supprimer') }}
                        </flux:button>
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
                class="mx-auto w-full max-w-5xl overflow-hidden rounded-sm border border-emerald-600/25 bg-white p-6 dark:border-emerald-400/25 dark:bg-[#0c1815] sm:p-8">
                <div>
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                        <span class="grid size-14 shrink-0 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 text-emerald-700 dark:border-emerald-400/25 dark:text-emerald-300">
                            <flux:icon.check-circle class="size-7" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <flux:badge :color="$reviewOutcome === 'graded' ? 'green' : 'amber'" icon="check-circle" class="rounded-xs!">
                                {{ $reviewOutcome === \App\Models\UserProjectSubmission::STATUS_GRADED ? __('Correction publiée') : __('Demande de reprise transmise') }}
                            </flux:badge>
                            <h2 class="mt-3 text-xl font-semibold tracking-tight sm:text-2xl">
                                {{ $reviewOutcome === \App\Models\UserProjectSubmission::STATUS_GRADED ? __('Correction publiée avec succès') : __('Retour envoyé à l’apprenant') }}
                            </h2>
                            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                {{ $reviewOutcome === \App\Models\UserProjectSubmission::STATUS_GRADED
                                    ? __('La note et votre commentaire sont enregistrés. L’apprenant peut maintenant consulter son résultat.')
                                    : __('Votre demande de reprise et votre commentaire sont enregistrés. L’apprenant pourra déposer une nouvelle version.') }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <p class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Projet corrigé') }}</p>
                            <p class="mt-1 font-semibold">{{ $notification->data['project_title'] ?? __('Projet de formation') }}</p>
                            <p class="mt-0.5 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">{{ $notification->data['participant_name'] ?? __('Apprenant') }}</p>
                        </div>
                        <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <p class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Résultat enregistré') }}</p>
                            <p class="mt-1 font-semibold">
                                {{ $reviewOutcome === \App\Models\UserProjectSubmission::STATUS_GRADED
                                    ? number_format((float) $grade, 1, ',', ' ').' points'
                                    : __('Nouvelle version demandée') }}
                            </p>
                            <p class="mt-0.5 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">{{ $notification->data['formation_title'] ?? __('Formation') }}</p>
                        </div>
                    </div>

                    <div class="mt-6 border-t border-emerald-950/[0.08] pt-5 dark:border-white/[0.08]">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Retour automatique aux notifications') }}</span>
                            <span class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('La page va se fermer dans un instant') }}</span>
                        </div>
                        <div class="mt-2.5 h-1.5 overflow-hidden rounded-xs bg-emerald-950/[0.08] dark:bg-white/[0.08]" role="progressbar" aria-label="{{ __('Retour automatique aux notifications') }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full bg-emerald-600 transition-[width] duration-[2800ms] ease-linear dark:bg-emerald-400" :style="'width: ' + progress + '%'" aria-hidden="true"></div>
                        </div>
                        <div class="mt-4 flex flex-wrap justify-end gap-2.5">
                            <flux:button :href="route('trainer.submissions.index')" variant="outline" size="sm" icon="clipboard-document-check" wire:navigate x-on:click="window.clearTimeout(redirectTimer)" class="rounded-xs!">
                                {{ __('Voir les remises et corrections') }}
                            </flux:button>
                            <flux:button type="button" variant="primary" size="sm" icon="arrow-left" wire:click="redirectAfterReview" class="rounded-xs!">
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
            <div class="grid min-w-0 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="min-w-0 space-y-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <flux:badge color="green" icon="check-circle" class="rounded-xs!">{{ $assessmentAttempt->passed ? __('Évaluation validée') : __('Résultat disponible') }}</flux:badge>
                        <flux:badge color="zinc" class="rounded-xs!">{{ $isRead ? __('Lue') : __('Non lue') }}</flux:badge>
                        @if ($assessmentModuleTitle)
                            <flux:badge color="zinc" class="max-w-full !whitespace-normal break-words rounded-xs! font-mono">Module {{ $assessmentModuleNumber }} · {{ $assessmentModuleTitle }}</flux:badge>
                        @endif
                    </div>

                    <section class="flex min-w-0 items-start gap-4 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]" role="status">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 text-emerald-700 dark:border-emerald-400/25 dark:text-emerald-300">
                            <flux:icon.clipboard-document-check class="size-5" />
                        </span>
                        <p class="min-w-0 flex-1 break-words text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                            {{ $notificationMessage }}
                            @if ($assessmentAttempt->score !== null)
                                {{ __('Votre note est désormais visible dans vos évaluations.') }}
                            @endif
                        </p>
                    </section>

                    <section class="min-w-0 space-y-6 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6" aria-labelledby="assessment-result-heading">
                        <h2 id="assessment-result-heading" class="text-lg font-semibold text-[#0b1f1a] dark:text-white">{{ __('Votre résultat') }}</h2>
                        <div class="grid min-w-0 gap-5 lg:grid-cols-[9.5rem_minmax(0,1fr)] lg:items-center">
                            <div class="mx-auto grid size-36 place-items-center rounded-full p-2.5" style="background: conic-gradient(#10b981 {{ min(100, max(0, $assessmentScore)) }}%, rgba(16,185,129,0.12) 0);">
                                <div class="grid size-full place-items-center rounded-full bg-white text-2xl font-bold tabular-nums text-[#0b1f1a] dark:bg-[#0c1815] dark:text-white">
                                    {{ number_format($assessmentScore, 0, ',', ' ') }} %
                                </div>
                            </div>
                            <div class="grid min-w-0 gap-3 sm:grid-cols-3">
                                <div class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <p class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Bonnes réponses') }}</p>
                                    <p class="mt-1 text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $assessmentCorrectCount }} / {{ $assessmentQuestions->count() }}</p>
                                </div>
                                <div class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <p class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Seuil de réussite') }}</p>
                                    <p class="mt-1 text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ number_format($assessmentPassingScore, 0, ',', ' ') }} %</p>
                                </div>
                                <div class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <p class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Tentative') }}</p>
                                    <p class="mt-1 text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $assessmentAttemptNumber }} / {{ $assessmentAttemptLimit }}</p>
                                </div>
                                <div class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 dark:border-white/[0.08] dark:bg-[#08120e] sm:col-span-3">
                                    <p class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Durée de passation') }}</p>
                                    <p class="mt-1 text-base font-semibold text-[#0b1f1a] dark:text-white">{{ $assessmentDuration !== null ? $assessmentDuration.' min' : '—' }}</p>
                                </div>
                            </div>
                        </div>

                        @if ($assessmentQuestions->isNotEmpty())
                            <div>
                                <p class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Détail par question') }}</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($assessmentQuestions as $index => $question)
                                        @php($answer = $assessmentAnswers->get($question->getKey()))
                                        <span wire:key="assessment-question-result-{{ $question->getKey() }}"
                                            class="inline-flex items-center gap-1.5 rounded-xs border px-2.5 py-1 text-xs font-semibold {{ $answer?->is_correct ? 'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' : 'border-rose-500/35 bg-rose-500/10 text-rose-700 dark:border-rose-400/35 dark:text-rose-300' }}">
                                            Q{{ $index + 1 }}
                                            @if ($answer?->is_correct)
                                                <flux:icon.check class="size-3.5" />
                                            @else
                                                <flux:icon.x-mark class="size-3.5" />
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (is_array($assessmentAttempt->automated_feedback) && filled($assessmentAttempt->automated_feedback['message'] ?? null))
                            @php($automatedFeedback = $assessmentAttempt->automated_feedback)
                            <section class="rounded-sm border {{ $assessmentAttempt->passed ? 'border-emerald-600/25 bg-emerald-50/70 dark:border-emerald-400/20 dark:bg-emerald-950/20' : 'border-amber-500/30 bg-amber-50/70 dark:border-amber-400/20 dark:bg-amber-950/15' }} p-5" aria-labelledby="notification-automated-feedback-title">
                                <div class="flex items-start gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xs {{ $assessmentAttempt->passed ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#05120d]' : 'bg-amber-500/15 text-amber-800 dark:text-amber-300' }}"><flux:icon.sparkles class="size-4" /></span>
                                    <div class="min-w-0">
                                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.18em] {{ $assessmentAttempt->passed ? 'text-emerald-800 dark:text-emerald-300' : 'text-amber-800 dark:text-amber-300' }}">{{ __('Bilan pédagogique automatique') }}</p>
                                        <h3 id="notification-automated-feedback-title" class="mt-1 font-semibold text-[#0b1f1a] dark:text-white">{{ $automatedFeedback['headline'] ?? __('Votre analyse de résultat') }}</h3>
                                        <p class="mt-2 text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">{{ $automatedFeedback['message'] }}</p>
                                    </div>
                                </div>
                                @if (filled($automatedFeedback['next_step'] ?? null))
                                    <p class="mt-4 border-t border-emerald-950/10 pt-3 text-sm leading-6 text-[#345448] dark:border-white/10 dark:text-[#b8cdc4]"><span class="font-semibold text-[#18372c] dark:text-[#e3eee9]">{{ __('Prochaine étape') }} :</span> {{ $automatedFeedback['next_step'] }}</p>
                                @endif
                                @if (! $assessmentAttempt->passed && filled($automatedFeedback['focus_areas'] ?? []))
                                    <div class="mt-4 border-t border-amber-950/10 pt-3 dark:border-white/10">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-amber-900 dark:text-amber-200">{{ __('À retravailler') }}</p>
                                        <ul class="mt-2 space-y-1.5 text-sm leading-5 text-[#345448] dark:text-[#b8cdc4]">
                                            @foreach ($automatedFeedback['focus_areas'] as $focusArea)
                                                <li wire:key="notification-focus-{{ $loop->index }}">{{ $focusArea }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </section>
                        @endif

                        @if (filled($assessmentAttempt->feedback))
                            <section class="rounded-sm border border-sky-600/20 bg-sky-50/60 p-5 dark:border-sky-400/20 dark:bg-sky-950/15" aria-labelledby="notification-trainer-feedback-title">
                                <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.18em] text-sky-800 dark:text-sky-300">{{ __('Retour humain') }}</p>
                                <h3 id="notification-trainer-feedback-title" class="mt-1 font-semibold text-[#0b1f1a] dark:text-white">{{ __('Message du formateur') }}</h3>
                                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">{{ $assessmentAttempt->feedback }}</p>
                            </section>
                        @endif

                        <div class="flex min-w-0 flex-wrap gap-2.5 border-t border-emerald-950/[0.08] pt-5 dark:border-white/[0.08]">
                            <flux:button :href="$this->destination()" variant="primary" size="sm" icon="arrow-up-right" class="rounded-xs!">{{ __('Voir la correction détaillée') }}</flux:button>
                            <flux:button :href="route('assessments.index')" variant="outline" size="sm" wire:navigate class="rounded-xs!">{{ __('Retour aux évaluations') }}</flux:button>
                        </div>
                    </section>

                    <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6" aria-labelledby="next-steps-heading">
                        <h2 id="next-steps-heading" class="text-base font-semibold text-[#0b1f1a] dark:text-white">{{ __('Prochaines étapes') }}</h2>
                        <div class="mt-4 grid min-w-0 gap-3 sm:grid-cols-2">
                            <a href="{{ route('assessments.index') }}" wire:navigate class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e]">
                                <span class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Consulter mes évaluations') }}</span>
                                <span class="mt-1 block text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Retrouvez vos résultats et corrections.') }}</span>
                            </a>
                            <a href="{{ route('formations.suivi') }}" wire:navigate class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e]">
                                <span class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Continuer ma formation') }}</span>
                                <span class="mt-1 block text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Reprenez votre parcours là où vous l’avez laissé.') }}</span>
                            </a>
                        </div>
                    </section>
                </div>

                <aside class="min-w-0 space-y-5 xl:sticky xl:top-5">
                    <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]" aria-labelledby="notification-history-heading">
                        <div class="flex items-center gap-2">
                            <flux:icon.clock class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                            <h2 id="notification-history-heading" class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Historique') }}</h2>
                        </div>
                        <ol class="mt-4 space-y-3.5">
                            @foreach ($assessmentTimeline as $event)
                                <li wire:key="assessment-timeline-{{ $loop->index }}" class="flex items-start gap-2.5 text-xs">
                                    <flux:icon.bell class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                    <div>
                                        <p class="font-semibold text-[#0b1f1a] dark:text-white">{{ $event['label'] }}</p>
                                        <p class="mt-0.5 text-[#5c7d71] dark:text-[#8ea99e]">{{ $event['at']->translatedFormat('j M., H:i') }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </section>

                    <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]" aria-labelledby="other-notifications-heading">
                        <h2 id="other-notifications-heading" class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Autres notifications') }}</h2>
                        <ul class="mt-4 space-y-3">
                            @forelse ($relatedNotifications as $relatedNotification)
                                @php($relatedTypeBadge = NotificationBadge::forData($relatedNotification->data ?? []))
                                <li wire:key="related-notification-{{ $relatedNotification->getKey() }}">
                                    <a href="{{ route('notifications.show', ['notificationId' => $relatedNotification->getKey()]) }}" wire:navigate
                                        class="flex gap-2.5 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3 transition-colors hover:border-emerald-600/30 dark:border-white/[0.06] dark:bg-[#08120e]">
                                        <flux:icon.bell class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                        <span class="min-w-0">
                                            <strong class="block truncate text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $relatedNotification->data['title'] ?? $relatedNotification->data['message'] ?? __('Mise à jour de votre parcours') }}</strong>
                                            <flux:badge size="sm" :color="$relatedTypeBadge['color']" class="mt-1 rounded-xs!">{{ $relatedTypeBadge['label'] }}</flux:badge>
                                            <span class="mt-1 block text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $relatedNotification->created_at?->translatedFormat('H:i · j M.') }}</span>
                                        </span>
                                    </a>
                                </li>
                            @empty
                                <li class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Aucune autre notification récente.') }}</li>
                            @endforelse
                        </ul>
                        <a href="{{ route('notifications') }}" wire:navigate class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                            {{ __('Toutes les notifications →') }}
                        </a>
                    </section>

                    <a href="{{ route('notifications') }}#notification-preferences" wire:navigate
                        class="flex h-10 items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.1] bg-white px-4 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df]">
                        <flux:icon.adjustments-horizontal class="size-4 text-emerald-600 dark:text-emerald-400" />
                        {{ __('Gérer mes préférences') }}
                    </a>
                </aside>
            </div>
        @else
            <div class="grid min-w-0 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="min-w-0 space-y-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <flux:badge color="green" icon="bell-alert" class="rounded-xs!">{{ $notificationCategory }}</flux:badge>
                        <flux:badge color="zinc" class="rounded-xs!">{{ $isRead ? __('Lue') : __('Non lue') }}</flux:badge>
                        @if (filled($notification->data['formation_title'] ?? null))
                            <flux:badge color="zinc" class="max-w-full !whitespace-normal break-words rounded-xs! font-mono">{{ $notification->data['formation_title'] }}</flux:badge>
                        @endif
                    </div>

                    <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                        <p class="break-words text-base leading-relaxed text-[#345448] dark:text-[#b8cdc4]">{{ $notificationMessage }}</p>
                        @if ($notificationDetails !== [])
                            <dl class="mt-6 divide-y divide-emerald-950/[0.06] rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] dark:divide-white/[0.06] dark:border-white/[0.08] dark:bg-[#08120e]">
                                @foreach ($notificationDetails as $label => $value)
                                    <div wire:key="notification-detail-{{ $label }}" class="grid gap-1 px-4 py-3 sm:grid-cols-[minmax(10rem,0.7fr)_minmax(0,1.3fr)] sm:gap-5">
                                        <dt class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ Str::of((string) $label)->replace('_', ' ')->ucfirst() }}</dt>
                                        <dd class="break-words text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                        <div class="mt-6 flex flex-wrap gap-2.5 border-t border-emerald-950/[0.08] pt-5 dark:border-white/[0.08]">
                            @if ($notificationType !== 'announcement_access_available' || filled($notification->data['action_url'] ?? null))
                                @if ($notificationType === 'announcement_access_available')
                                    <flux:button :href="$this->destination()" target="_blank" rel="noopener noreferrer" variant="primary" size="sm" icon="arrow-up-right" class="rounded-xs!">{{ $notification->data['action_text'] ?? __('Accéder à l’événement') }}</flux:button>
                                @else
                                    <flux:button :href="$this->destination()" variant="primary" size="sm" icon="arrow-up-right" class="rounded-xs!">{{ $notification->data['action_text'] ?? __('Ouvrir le contenu lié') }}</flux:button>
                                @endif
                            @endif
                            <flux:button :href="route('notifications')" variant="outline" size="sm" wire:navigate class="rounded-xs!">{{ __('Retour aux notifications') }}</flux:button>
                        </div>
                    </section>
                </div>

                <aside class="min-w-0 space-y-5 xl:sticky xl:top-5">
                    <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <div class="flex items-center gap-2">
                            <flux:icon.clock class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                            <h2 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Historique') }}</h2>
                        </div>
                        <div class="mt-4 flex gap-2.5 text-xs">
                            <flux:icon.paper-airplane class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                            <div>
                                <p class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Notification envoyée') }}</p>
                                <p class="mt-0.5 text-[#5c7d71] dark:text-[#8ea99e]">{{ $notification->created_at?->translatedFormat('j F Y à H:i') }}</p>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <h2 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Autres notifications') }}</h2>
                        <ul class="mt-4 space-y-3">
                            @forelse ($relatedNotifications as $relatedNotification)
                                @php($relatedTypeBadge = NotificationBadge::forData($relatedNotification->data ?? []))
                                <li wire:key="generic-related-notification-{{ $relatedNotification->getKey() }}">
                                    <a href="{{ route('notifications.show', ['notificationId' => $relatedNotification->getKey()]) }}" wire:navigate
                                        class="flex gap-2.5 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3 transition-colors hover:border-emerald-600/30 dark:border-white/[0.06] dark:bg-[#08120e]">
                                        <flux:icon.bell class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                        <span class="min-w-0">
                                            <strong class="block truncate text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $relatedNotification->data['title'] ?? $relatedNotification->data['message'] ?? __('Mise à jour de votre parcours') }}</strong>
                                            <flux:badge size="sm" :color="$relatedTypeBadge['color']" class="mt-1 rounded-xs!">{{ $relatedTypeBadge['label'] }}</flux:badge>
                                            <span class="mt-1 block text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $relatedNotification->created_at?->translatedFormat('H:i · j M.') }}</span>
                                        </span>
                                    </a>
                                </li>
                            @empty
                                <li class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Aucune autre notification récente.') }}</li>
                            @endforelse
                        </ul>
                        <a href="{{ route('notifications') }}" wire:navigate class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                            {{ __('Toutes les notifications →') }}
                        </a>
                    </section>
                </aside>
            </div>
        @endif
    </div>
</flux:main>
