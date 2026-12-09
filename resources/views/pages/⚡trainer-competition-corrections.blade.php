<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\CompetitionReviewRequest;
use App\Models\User;
use App\Services\CompetitionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Corrections du jury | Concours')] #[Layout('layouts::app.sidebar')] class extends Component
{
    #[Locked]
    public string $announcementId;

    public string $selectedRegistrationId = '';

    public array $scores = [];

    public string $feedback = '';

    public string $juryNote = '';

    public string $appealResponse = '';

    public string $appealDecision = 'resolved';

    public bool $saved = false;

    public function mount(Announcement $announcement): void
    {
        $this->manageableAnnouncement($announcement);
        $this->announcementId = (string) $announcement->getKey();
        $this->selectNextSubmission();
    }

    public function selectSubmission(string $registrationId): void
    {
        $registration = $this->submissions()->findOrFail($registrationId);
        $this->selectedRegistrationId = (string) $registration->getKey();
        $breakdown = $registration->competition_score_breakdown ?? [];
        $this->scores = $breakdown === []
            ? array_fill(0, count($this->rubric()), 0)
            : array_values(array_map(fn (array $criterion): int => (int) ($criterion['score'] ?? 0), $breakdown));
        $this->feedback = (string) ($registration->competition_feedback ?? '');
        $this->saved = false;
    }

    public function saveCorrection(bool $advance = false): void
    {
        $actor = $this->authorizeTrainer();
        $announcement = $this->announcement();
        abort_unless($announcement->event_ends_at?->isPast() ?? true, 409, __('Les corrections sont ouvertes après la clôture de l’épreuve.'));
        abort_unless(blank($announcement->competition_results_published_at), 409, __('Les résultats sont déjà publiés.'));
        $registration = $this->submissions()->findOrFail($this->selectedRegistrationId);
        $validated = $this->validate([
            'scores' => ['required', 'array', 'size:'.count($this->rubric())],
            'scores.*' => ['required', 'integer', 'min:0'],
            'feedback' => ['required', 'string', 'min:3', 'max:5000'],
        ]);
        $total = app(CompetitionService::class)->totalScore($announcement, array_values($validated['scores']));
        $breakdown = [];
        foreach ($this->rubric() as $index => $criterion) {
            $breakdown[] = [
                'label' => $criterion['label'],
                'score' => (int) $validated['scores'][$index],
                'max_points' => (int) $criterion['max_points'],
            ];
        }

        DB::transaction(function () use ($actor, $announcement, $registration, $total, $breakdown, $validated): void {
            $lockedAnnouncement = Announcement::query()
                ->whereKey($announcement->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($lockedAnnouncement->competition_results_published_at === null, 409, __('Les résultats sont déjà publiés.'));
            $lockedRegistration = AnnouncementRegistration::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();
            $lockedRegistration->forceFill([
                'competition_score' => $total,
                'competition_score_breakdown' => $breakdown,
                'competition_feedback' => trim($validated['feedback']),
                'competition_correction_status' => 'corrected',
            ])->save();

            CompetitionReviewRequest::query()
                ->where('announcement_registration_id', $lockedRegistration->getKey())
                ->where('request_type', 'jury_doubt')
                ->where('status', 'pending')
                ->update([
                    'status' => 'resolved',
                    'response' => filled($this->juryNote) ? trim($this->juryNote) : __('Copie relue et corrigée.'),
                    'reviewed_by' => $actor->getKey(),
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ]);
        });

        $this->saved = true;
        if ($advance) {
            $this->selectNextSubmission();
        }
    }

    public function flagDoubt(): void
    {
        $this->authorizeTrainer();
        $announcement = $this->announcement();
        abort_unless($announcement->event_ends_at?->isPast() ?? true, 409);
        abort_unless($announcement->competition_results_published_at === null, 409);
        $registration = $this->submissions()->findOrFail($this->selectedRegistrationId);
        $validated = $this->validate(['juryNote' => ['required', 'string', 'min:8', 'max:2000']]);

        CompetitionReviewRequest::query()->firstOrCreate(
            [
                'announcement_registration_id' => $registration->getKey(),
                'request_type' => 'jury_doubt',
            ],
            [
                'submitted_by' => auth()->id(),
                'message' => trim($validated['juryNote']),
                'status' => 'pending',
            ],
        );
        $registration->forceFill(['competition_correction_status' => 'flagged'])->save();
        $this->saved = true;
    }

    public function publishResults(): void
    {
        $announcement = $this->announcement();
        abort_unless($announcement->event_ends_at?->isPast() ?? true, 409);
        app(CompetitionService::class)->publishResults($announcement);
        $this->saved = true;
    }

    public function resolveAppeal(string $appealId): void
    {
        $actor = $this->authorizeTrainer();
        $validated = $this->validate([
            'appealResponse' => ['required', 'string', 'min:8', 'max:3000'],
            'appealDecision' => ['required', 'in:resolved,rejected'],
        ]);
        $appeal = CompetitionReviewRequest::query()
            ->whereKey($appealId)
            ->where('request_type', 'appeal')
            ->where('status', 'pending')
            ->whereIn('announcement_registration_id', $this->announcement()->registrations()->select('id'))
            ->firstOrFail();
        $appeal->forceFill([
            'status' => $validated['appealDecision'],
            'response' => trim($validated['appealResponse']),
            'reviewed_by' => $actor->getKey(),
            'reviewed_at' => now(),
        ])->save();
        $this->appealResponse = '';
        $this->saved = true;
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $announcement = $this->announcement();
        $submissions = $this->submissions()->orderByRaw("CASE competition_correction_status WHEN 'flagged' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")
            ->orderBy('created_at')
            ->get();
        $selected = blank($this->selectedRegistrationId) ? null : $submissions->firstWhere('id', $this->selectedRegistrationId);
        $appeals = CompetitionReviewRequest::query()
            ->whereIn('announcement_registration_id', $announcement->registrations()->whereNotNull('competition_submission_submitted_at')->select('id'))
            ->where('request_type', 'appeal')
            ->where('status', 'pending')
            ->with('registration')
            ->latest()
            ->get();

        return [
            'announcement' => $announcement,
            'submissions' => $submissions,
            'selected' => $selected,
            'rubric' => $this->rubric(),
            'correctedCount' => $submissions->where('competition_correction_status', 'corrected')->count(),
            'submissionCount' => $submissions->count(),
            'flaggedCount' => $submissions->where('competition_correction_status', 'flagged')->count(),
            'appeals' => $appeals,
            'appealCount' => $appeals->count(),
            'canPublish' => $submissions->isNotEmpty()
                && $submissions->every(fn (AnnouncementRegistration $submission): bool => $submission->competition_correction_status === 'corrected' && $submission->competition_score !== null)
                && $announcement->competition_results_published_at === null,
        ];
    }

    private function selectNextSubmission(): void
    {
        $next = $this->submissions()
            ->where('competition_correction_status', '!=', 'corrected')
            ->orderByRaw("CASE competition_correction_status WHEN 'flagged' THEN 0 ELSE 1 END")
            ->orderBy('created_at')
            ->first();
        $next ??= $this->submissions()->first();

        if ($next instanceof AnnouncementRegistration) {
            $this->selectSubmission((string) $next->getKey());
        } else {
            $this->selectedRegistrationId = '';
        }
    }

    /** @return list<array{label: string, max_points: int}> */
    private function rubric(): array
    {
        return $this->announcement()->competition_rubric ?: app(CompetitionService::class)->defaultRubric();
    }

    private function submissions()
    {
        return $this->announcement()->registrations()
            ->whereNotNull('competition_submission_submitted_at')
            ->whereIn('payment_status', [AnnouncementRegistration::PAYMENT_FREE, AnnouncementRegistration::PAYMENT_PAID]);
    }

    private function announcement(): Announcement
    {
        return $this->manageableAnnouncement(Announcement::query()->findOrFail($this->announcementId));
    }

    private function manageableAnnouncement(Announcement $announcement): Announcement
    {
        $user = $this->authorizeTrainer();
        abort_unless($announcement->event_type === 'competition', 404);
        abort_unless(
            $user->hasAnyRole(['super_admin', 'admin', 'Manager']) || (string) $announcement->created_by === (string) $user->getKey(),
            403,
        );

        return $announcement;
    }

    private function authorizeTrainer(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail() && $user->canAccessTrainerDashboard(), 403);

        return $user;
    }
};
?>

<flux:main data-no-global-animations class="competition-interface min-h-dvh bg-[#f4faf8] dark:bg-[#050d0b] px-4 py-6 text-[#10231c] dark:text-[#e8f2ef] sm:px-7 lg:px-10">
    <div class="mx-auto max-w-[1600px] space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4"><div><p class="font-mono text-xs uppercase tracking-[.18em] text-emerald-700 dark:text-emerald-400">{{ __('Candidat masqué · Jury') }}</p><h1 class="mt-2 text-3xl font-black">{{ __('Corrections du jury') }}</h1><p class="mt-2 text-[#566b62] dark:text-[#a4b9b1]">{{ $announcement->title }} · {{ __('Les noms des candidats ne sont pas affichés pendant la correction.') }}</p></div><a href="{{ route('trainer.competitions') }}" wire:navigate class="rounded-xl border border-[#d7e4dd] dark:border-white/10 px-4 py-2.5 font-semibold">{{ __('Retour aux concours') }}</a></header>
        @if ($saved)<p role="status" class="rounded-xl border border-emerald-600/20 dark:border-emerald-400/20 bg-emerald-50 dark:bg-emerald-950/30 p-4 text-emerald-800 dark:text-emerald-200">{{ __('La copie a été enregistrée.') }}</p>@endif
        <section class="rounded-2xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-5"><div class="flex items-center justify-between gap-4"><h2 class="font-bold">{{ __('Progression de la correction') }}</h2><p class="font-mono text-[#566b62] dark:text-[#a4b9b1]">{{ $correctedCount }} / {{ $submissionCount }} {{ __('corrigées') }}</p></div><div class="mt-4 h-2 rounded-full bg-emerald-50 dark:bg-[#15251f]"><div class="h-2 rounded-full bg-emerald-400" style="width: {{ $submissionCount > 0 ? round($correctedCount / $submissionCount * 100) : 0 }}%"></div></div><p class="mt-3 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Copies signalées') }} : {{ $flaggedCount }} · {{ __('Réclamations en attente') }} : {{ $appealCount }}</p></section>

        <div class="grid gap-6 xl:grid-cols-[19rem_minmax(0,1fr)]">
            <aside class="space-y-3">@forelse ($submissions as $submission)<button wire:key="copy-{{ $submission->id }}" wire:click="selectSubmission('{{ $submission->id }}')" @class(['w-full rounded-2xl border p-4 text-left', 'border-emerald-600/40 dark:border-emerald-400/50 bg-emerald-50 dark:bg-emerald-950/30' => $selected?->is($submission), 'border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815]' => ! $selected?->is($submission)])><div class="flex items-center justify-between gap-2"><span class="font-semibold">{{ $submission->publicPseudonym() }}</span><span class="text-xs text-[#566b62] dark:text-[#a4b9b1]">{{ $submission->competition_correction_status }}</span></div><p class="mt-1 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Similarité') }} {{ $submission->competition_similarity_percent ?? 0 }}%</p></button>@empty<div class="rounded-2xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-5 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucune copie déposée.') }}</div>@endforelse</aside>

            @if ($selected)
                <div class="space-y-6">
                    <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6 sm:p-8"><div class="flex flex-wrap items-start justify-between gap-4"><div><p class="font-mono text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ $selected->publicPseudonym() }}</p><h2 class="mt-2 text-2xl font-bold">{{ __('Copie') }} {{ strtoupper(substr(str_replace('-', '', (string) $selected->getKey()), 0, 5)) }}</h2><p class="mt-2 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Reçue le') }} {{ $selected->competition_submission_submitted_at?->translatedFormat('d/m/Y · H:i') }}</p></div><span class="rounded-full bg-emerald-100 dark:bg-[#14261f] px-3 py-1.5 text-sm">{{ __('Similarité') }} {{ $selected->competition_similarity_percent ?? 0 }}%</span></div>@if ($selected->competition_submission_url)<a href="{{ $selected->competition_submission_url }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex text-sm font-semibold text-emerald-800 dark:text-emerald-300 underline">{{ __('Ouvrir le dépôt externe') }}</a>@endif@if ($selected->competition_submission_description)<p class="mt-4 whitespace-pre-line text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $selected->competition_submission_description }}</p>@endif<div class="mt-5 overflow-auto rounded-2xl border border-[#d7e4dd] dark:border-white/10 bg-[#f4faf8] dark:bg-[#050d0b] p-5"><pre class="whitespace-pre-wrap break-words font-mono text-sm leading-6">{{ $selected->competition_submission_source ?: __('Cette copie ne contient pas de code source.') }}</pre></div></section>

                    <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6 sm:p-8"><div class="flex items-center justify-between gap-3"><h2 class="text-2xl font-bold">{{ __('Barème') }}</h2><p class="font-mono text-xl font-bold">{{ array_sum(array_map(fn ($score) => (int) $score, $scores)) }} <span class="text-sm text-[#64776f] dark:text-[#91a89f]">/100</span></p></div><form wire:submit="saveCorrection" class="mt-6 space-y-6">@foreach ($rubric as $index => $criterion)<label wire:key="rubric-{{ $index }}" class="block"><span class="flex justify-between gap-3 text-sm font-semibold"><span>{{ $criterion['label'] }}</span><span class="font-mono text-emerald-800 dark:text-emerald-300">{{ $scores[$index] ?? 0 }} / {{ $criterion['max_points'] }}</span></span><input type="range" min="0" max="{{ $criterion['max_points'] }}" step="1" wire:model.live="scores.{{ $index }}" class="mt-3 w-full accent-emerald-400" />@error('scores.'.$index)<span class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</span>@enderror</label>@endforeach<label class="block text-sm font-semibold">{{ __('Commentaire pour le candidat') }}<textarea wire:model="feedback" rows="5" required maxlength="5000" placeholder="{{ __('Points forts, axes d’amélioration. Ce texte sera visible dans les résultats.') }}" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f4faf8] dark:bg-[#050d0b] p-4 text-[#10231c] dark:text-white"></textarea></label>@error('feedback')<p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror<div class="flex flex-wrap gap-3"><button class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-5 py-3 font-bold text-white dark:text-[#032016]">{{ __('Enregistrer la correction') }}</button><button type="button" wire:click="saveCorrection(true)" class="rounded-xl border border-[#d7e4dd] dark:border-white/10 px-5 py-3 font-semibold">{{ __('Enregistrer et passer à la suivante') }}</button></div></form><div class="mt-6 border-t border-[#d7e4dd] dark:border-white/10 pt-5"><label class="block text-sm font-semibold">{{ __('Signaler un doute au jury') }}<textarea wire:model="juryNote" rows="2" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f4faf8] dark:bg-[#050d0b] p-3 text-[#10231c] dark:text-white"></textarea></label><button wire:click="flagDoubt" class="mt-3 rounded-xl border border-amber-600/30 dark:border-amber-300/30 px-4 py-2.5 font-semibold text-amber-900 dark:text-amber-100">{{ __('Signaler cette copie') }}</button></div></section>
                </div>
            @else
                <div class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-8 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Aucune copie à corriger pour ce concours.') }}</div>
            @endif
        </div>
        @if ($appeals->isNotEmpty())
            <section class="rounded-3xl border border-sky-600/20 dark:border-sky-300/20 bg-white dark:bg-[#0c1815] p-6 sm:p-8"><h2 class="text-2xl font-bold">{{ __('Demandes de révision') }}</h2><div class="mt-5 space-y-4">@foreach ($appeals as $appeal)<article wire:key="appeal-{{ $appeal->id }}" class="rounded-2xl bg-[#eaf5ef] dark:bg-[#10211b] p-5"><div class="flex flex-wrap justify-between gap-3"><h3 class="font-semibold">{{ $appeal->registration?->publicPseudonym() }}</h3><time class="text-sm text-[#64776f] dark:text-[#91a89f]">{{ $appeal->created_at->translatedFormat('d/m/Y') }}</time></div><p class="mt-3 whitespace-pre-line text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $appeal->message }}</p><div class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto]"><textarea wire:model="appealResponse" rows="2" placeholder="{{ __('Réponse motivée du jury') }}" class="rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f4faf8] dark:bg-[#050d0b] p-3 text-[#10231c] dark:text-white"></textarea><select wire:model="appealDecision" class="rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f4faf8] dark:bg-[#050d0b] p-3"><option value="resolved">{{ __('Révision étudiée') }}</option><option value="rejected">{{ __('Révision refusée') }}</option></select><button wire:click="resolveAppeal('{{ $appeal->id }}')" class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-4 py-2 font-bold text-white dark:text-[#032016]">{{ __('Répondre') }}</button></div>@error('appealResponse')<p class="mt-2 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror</article>@endforeach</div></section>
        @endif
        <div class="flex flex-wrap justify-end gap-3"><a href="{{ route('trainer.competitions') }}" class="rounded-xl border border-[#d7e4dd] dark:border-white/10 px-5 py-3 font-semibold">{{ __('Retour') }}</a>@if ($canPublish)<button wire:click="publishResults" wire:confirm="{{ __('Publier les résultats pour les candidats ?') }}" class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-5 py-3 font-bold text-white dark:text-[#032016]">{{ __('Publier les résultats') }}</button>@endif</div>
    </div>
</flux:main>
