<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Services\CompetitionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Épreuve chronométrée | Concours')] #[Layout('layouts::main')] class extends Component
{
    #[Locked]
    public string $announcementId;

    public bool $agreementAccepted = false;

    public bool $showInLeaderboard = false;

    public function mount(Announcement $announcement): void
    {
        $this->announcementId = (string) $announcement->getKey();
        $user = $this->participantContext();
        $this->showInLeaderboard = (bool) $announcement->registrationFor($user)?->competition_public_consent;
        abort_unless($announcement->competition_assessment_id !== null, 404);
        abort_unless($announcement->is_active && ($announcement->event_starts_at === null || $announcement->event_starts_at->isPast()), 403);
        abort_unless(($announcement->competition_submission_deadline ?? $announcement->event_ends_at)?->isFuture() ?? true, 410);
        abort_if($announcement->competition_results_published_at !== null, 410);
        abort_unless($announcement->competitionAssessment?->is_active, 404);
        abort_unless($announcement->competitionAssessment->questions()->count() >= max(1, (int) $announcement->competition_question_count), 409, __('La banque de questions n’est pas suffisante pour cette épreuve.'));
    }

    public function startExam(): void
    {
        $user = $this->participantContext();
        $validated = $this->validate([
            'agreementAccepted' => ['accepted'],
            'showInLeaderboard' => ['boolean'],
        ]);
        $announcement = $this->announcement();
        $assessment = $announcement->competitionAssessment;
        abort_unless($assessment instanceof \App\Models\Assessment && $assessment->is_active, 404);

        $attempt = DB::transaction(function () use ($announcement, $assessment, $user): UserAssessmentAttempt {
            $lockedAnnouncement = Announcement::query()->whereKey($announcement->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedAnnouncement->is_active && ($lockedAnnouncement->event_starts_at === null || $lockedAnnouncement->event_starts_at->isPast()), 403);
            abort_unless(($lockedAnnouncement->competition_submission_deadline ?? $lockedAnnouncement->event_ends_at)?->isFuture() ?? true, 410);

            $existing = UserAssessmentAttempt::query()
                ->where('user_id', $user->getKey())
                ->where('assessment_id', $assessment->getKey())
                ->where('competition_announcement_id', $lockedAnnouncement->getKey())
                ->lockForUpdate()
                ->latest('started_at')
                ->first();
            if ($existing instanceof UserAssessmentAttempt) {
                abort_unless($existing->status === 'started', 409, __('Vous avez déjà soumis cette épreuve.'));

                return $existing;
            }

            $registration = $lockedAnnouncement->registrationFor($user);
            abort_unless(
                $registration instanceof AnnouncementRegistration
                    && in_array($registration->payment_status, [AnnouncementRegistration::PAYMENT_FREE, AnnouncementRegistration::PAYMENT_PAID], true)
                    && ($registration->user_id === null || (string) $registration->user_id === (string) $user->getKey())
                    && mb_strtolower(trim($registration->email)) === mb_strtolower(trim($user->email)),
                403,
            );

            $questionIds = $assessment->questions()->inRandomOrder()->limit(max(1, (int) $lockedAnnouncement->competition_question_count))->pluck('id')->all();
            abort_unless(count($questionIds) === max(1, (int) $lockedAnnouncement->competition_question_count), 409);

            return UserAssessmentAttempt::query()->create([
                'user_id' => $user->getKey(),
                'assessment_id' => $assessment->getKey(),
                'competition_announcement_id' => $lockedAnnouncement->getKey(),
                'status' => 'started',
                'started_at' => now(),
                'question_order' => $questionIds,
            ]);
        }, attempts: 3);

        $registration = $announcement->registrationFor($user);
        if ($registration instanceof AnnouncementRegistration && blank($registration->competition_pseudonym)) {
            $registration->forceFill([
                'competition_pseudonym' => app(CompetitionService::class)->pseudonym(),
                'competition_public_consent' => (bool) $validated['showInLeaderboard'],
            ])->save();
        } elseif ($registration instanceof AnnouncementRegistration) {
            $registration->forceFill(['competition_public_consent' => (bool) $validated['showInLeaderboard']])->save();
        }

        $this->redirectRoute('assessments.take', ['assessment' => $assessment, 'competition' => $announcement->getKey()], navigate: true);
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $announcement = $this->announcement();
        $user = Auth::user();
        $assessment = $announcement->competitionAssessment;
        $attempt = $assessment instanceof \App\Models\Assessment
            ? UserAssessmentAttempt::query()->where('user_id', $user->getKey())->where('assessment_id', $assessment->getKey())->where('competition_announcement_id', $announcement->getKey())->latest('started_at')->first()
            : null;

        return [
            'announcement' => $announcement,
            'assessment' => $assessment,
            'attempt' => $attempt,
            'questionCount' => $attempt?->question_order ? count($attempt->question_order) : min((int) $announcement->competition_question_count, $assessment?->questions()->count() ?? 0),
            'durationMinutes' => (int) ($announcement->competition_duration_minutes ?: $assessment?->duration_minutes ?: 30),
        ];
    }

    private function participantContext(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403, __('Connectez-vous avec une adresse vérifiée pour participer.'));
        $announcement = $this->announcement();
        $registration = $announcement->registrationFor($user);
        abort_unless(
            $registration instanceof AnnouncementRegistration
                && in_array($registration->payment_status, [AnnouncementRegistration::PAYMENT_FREE, AnnouncementRegistration::PAYMENT_PAID], true)
                && ($registration->user_id === null || (string) $registration->user_id === (string) $user->getKey())
                && mb_strtolower(trim($registration->email)) === mb_strtolower(trim($user->email)),
            403,
            __('Une inscription confirmée avec cette adresse e-mail est nécessaire.'),
        );

        return $user;
    }

    private function announcement(): Announcement
    {
        return Announcement::query()
            ->where('event_type', 'competition')
            ->where('target_audience', 'all')
            ->whereKey($this->announcementId)
            ->firstOrFail();
    }
};
?>

<div class="competition-interface min-h-dvh bg-[#f4faf8] dark:bg-[#050d0b] px-4 py-8 text-[#10231c] dark:text-[#e8f2ef] sm:px-8">
    <header class="mx-auto flex max-w-6xl items-center justify-between border-b border-[#d7e4dd] dark:border-white/10 pb-5"><a href="{{ route('concours.show', $announcement) }}" wire:navigate class="inline-flex items-center gap-3"><span class="flex size-12 items-center justify-center rounded-2xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] text-xl font-black">G<span class="text-emerald-700 dark:text-emerald-400">.</span></span><span class="rounded-full border border-emerald-600/30 dark:border-emerald-400/30 px-4 py-2 font-mono text-sm text-emerald-800 dark:text-emerald-300">{{ $announcement->title }}</span></a><a href="{{ route('concours.show', $announcement) }}" wire:navigate class="font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Quitter') }}</a></header>
    <main class="mx-auto mt-10 max-w-6xl rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6 sm:p-10 lg:p-12">
        <span class="rounded-full border border-emerald-600/30 dark:border-emerald-400/30 bg-emerald-50 dark:bg-emerald-950/40 px-4 py-2 font-mono text-sm text-emerald-800 dark:text-emerald-300">{{ __('Épreuve chronométrée') }}</span>
        <h1 class="mt-7 text-4xl font-black sm:text-5xl">{{ $attempt?->status === 'started' ? __('Reprendre votre épreuve') : __('Avant de commencer') }}</h1>
        <p class="mt-4 max-w-3xl text-lg leading-8 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Le chronomètre démarre au lancement. Il ne peut pas être mis en pause. Vos réponses sont enregistrées pendant l’épreuve.') }}</p>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">@foreach ([__('Durée') => $durationMinutes.' '.__('minutes'), __('Questions') => $questionCount.' '.__('questions tirées au sort'), __('Tentatives') => __('Une seule'), __('Notation') => __('Barème public')] as $label => $value)<article class="rounded-2xl border border-[#d7e4dd] dark:border-white/10 bg-[#eaf5ef] dark:bg-[#10211b] p-5"><p class="font-mono text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ $label }}</p><p class="mt-3 text-xl font-bold">{{ $value }}</p></article>@endforeach</div>
        <ul class="mt-8 space-y-4 text-[#50665d] dark:text-[#dce9e4]">@foreach ([__('Votre série de questions est tirée au hasard.'), __('Vous pouvez revenir sur une question et la marquer pour la revoir.'), __('Répondez seul, sans aide extérieure ni outil de génération de réponses.'), __('Si vous quittez la page, le chronomètre continue et vos réponses enregistrées restent disponibles.')] as $rule)<li class="flex gap-3"><span class="font-bold text-emerald-700 dark:text-emerald-400">✓</span><span>{{ $rule }}</span></li>@endforeach</ul>
        @if (in_array($attempt?->status, ['completed', 'graded'], true))<p class="mt-8 rounded-xl border border-emerald-600/20 dark:border-emerald-400/20 bg-emerald-50 dark:bg-emerald-950/30 p-4 text-emerald-800 dark:text-emerald-200">{{ __('Votre épreuve a déjà été envoyée. Les résultats seront publiés après la correction du jury.') }}</p>@else<form wire:submit="startExam" class="mt-9 space-y-5"><label class="flex items-start gap-3 text-sm leading-6"><input type="checkbox" wire:model="agreementAccepted" class="mt-1 size-5 rounded border-[#cbded5] dark:border-white/20 bg-[#f8fbf9] dark:bg-[#08120f] text-emerald-700 dark:text-emerald-400" /><span>{{ __('Je m’engage à respecter le règlement du concours et à répondre personnellement.') }}</span></label>@error('agreementAccepted')<p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror<label class="flex items-start gap-3 text-sm leading-6"><input type="checkbox" wire:model="showInLeaderboard" class="mt-1 size-5 rounded border-[#cbded5] dark:border-white/20 bg-[#f8fbf9] dark:bg-[#08120f] text-emerald-700 dark:text-emerald-400" /><span>{{ __('J’accepte que mon pseudonyme, mon score et mon rang apparaissent dans le classement public. Ce choix est facultatif.') }}</span></label><button type="submit" class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-6 py-4 font-bold text-white dark:text-[#032016]">{{ $attempt?->status === 'started' ? __('Reprendre l’épreuve') : __('Commencer l’épreuve') }}</button></form>@endif
    </main>
</div>
