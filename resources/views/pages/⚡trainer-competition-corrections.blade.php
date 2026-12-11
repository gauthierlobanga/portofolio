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

<flux:main data-no-global-animations class="competition-interface min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-3 py-5 text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-7 sm:py-6 lg:px-10">
    @php
        $progressPercent = $submissionCount > 0 ? round(($correctedCount / $submissionCount) * 100) : 0;
        $correctionStatusMeta = fn (?string $status): array => match ($status) {
            'corrected' => ['label' => __('Corrigée'), 'color' => 'emerald'],
            'flagged' => ['label' => __('Signalée'), 'color' => 'amber'],
            default => ['label' => __('À corriger'), 'color' => 'blue'],
        };
    @endphp
    <div class="mx-auto w-full min-w-0 max-w-[1600px] space-y-6">
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div class="min-w-0">
                <p class="font-mono text-xs uppercase tracking-[.18em] text-emerald-700 dark:text-emerald-400">{{ __('Candidat masqué · Jury') }}</p>
                <h1 class="mt-2 text-2xl font-black sm:text-4xl">{{ __('Corrections du jury') }}</h1>
                <p class="mt-1.5 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $announcement->title }} · {{ __('Les noms des candidats ne sont pas affichés pendant la correction.') }}</p>
            </div>
            <flux:button :href="route('trainer.competitions')" wire:navigate icon="arrow-left" variant="outline" class="w-full sm:w-auto">
                {{ __('Retour aux concours') }}
            </flux:button>
        </header>

        @if ($saved)
            <flux:callout variant="success" color="emerald" icon="check-circle" :heading="__('La copie a été enregistrée.')" role="status" />
        @endif

        <section class="grid gap-4 sm:grid-cols-3">
            <x-stat-card :label="__('Progression')" :value="$correctedCount.' / '.$submissionCount" :badge="$progressPercent.'%'" icon="clipboard-document-check" tone="emerald" :series="[0, max(1, (int) round($submissionCount * 0.4)), max(1, $correctedCount)]" />
            <x-stat-card :label="__('Copies signalées')" :value="(string) $flaggedCount" :badge="$flaggedCount > 0 ? __('À relire') : __('Aucun doute')" icon="flag" tone="amber" :series="[0, 1, max(1, $flaggedCount)]" />
            <x-stat-card :label="__('Réclamations en attente')" :value="(string) $appealCount" :badge="$appealCount > 0 ? __('À traiter') : __('À jour')" icon="scale" tone="blue" :series="[0, 1, max(1, $appealCount)]" />
        </section>

        <section class="rounded-2xl border border-[#d7e4dd] bg-white p-5 dark:border-white/10 dark:bg-[#0c1815]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-bold">{{ __('Progression globale du jury') }}</h2>
                <p class="font-mono text-sm font-semibold text-emerald-700 dark:text-emerald-300">{{ $progressPercent }}% · {{ $correctedCount }} / {{ $submissionCount }} {{ __('corrigées') }}</p>
            </div>
            <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-emerald-50 dark:bg-[#15251f]">
                <div class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: {{ $progressPercent }}%"></div>
            </div>
        </section>

        <div class="grid min-w-0 gap-6 xl:grid-cols-[20rem_minmax(0,1fr)]">
            <aside class="min-w-0 space-y-2.5">
                @forelse ($submissions as $submission)
                    @php
                        $st = $correctionStatusMeta($submission->competition_correction_status);
                        $isSelectedSub = $selected?->is($submission);
                    @endphp
                    <button type="button" wire:key="copy-{{ $submission->id }}" wire:click="selectSubmission('{{ $submission->id }}')"
                        @class([
                            'w-full min-w-0 rounded-2xl border p-4 text-left transition',
                            'border-emerald-500 bg-emerald-50/70 ring-1 ring-emerald-500/30 dark:border-emerald-400/70 dark:bg-emerald-950/35' => $isSelectedSub,
                            'border-[#d7e4dd] bg-white hover:border-emerald-500/40 dark:border-white/10 dark:bg-[#0c1815]' => ! $isSelectedSub,
                        ])>
                        <div class="flex items-center justify-between gap-2">
                            <span class="min-w-0 truncate font-semibold">{{ $submission->publicPseudonym() }}</span>
                            <flux:badge size="sm" :color="$st['color']">{{ $st['label'] }}</flux:badge>
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2 text-xs text-[#64776f] dark:text-[#91a89f]">
                            <span>{{ __('Similarité') }} {{ $submission->competition_similarity_percent ?? 0 }}%</span>
                            @if ($submission->competition_score !== null)
                                <span class="font-mono font-semibold text-emerald-700 dark:text-emerald-300">{{ $submission->competition_score }}/100</span>
                            @endif
                        </div>
                    </button>
                @empty
                    <flux:callout variant="secondary" icon="document-text" :heading="__('Aucune copie déposée pour le moment.')" />
                @endforelse
            </aside>

            @if ($selected)
                <div class="min-w-0 space-y-6">
                    <section class="min-w-0 rounded-2xl border border-[#d7e4dd] bg-white p-5 dark:border-white/10 dark:bg-[#0c1815] sm:p-8">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="font-mono text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ $selected->publicPseudonym() }}</p>
                                <h2 class="mt-1.5 text-xl font-bold sm:text-2xl">{{ __('Copie') }} {{ strtoupper(substr(str_replace('-', '', (string) $selected->getKey()), 0, 5)) }}</h2>
                                <p class="mt-1.5 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Reçue le') }} {{ $selected->competition_submission_submitted_at?->translatedFormat('d/m/Y · H:i') }}</p>
                            </div>
                            <flux:badge color="emerald">{{ __('Similarité') }} {{ $selected->competition_similarity_percent ?? 0 }}%</flux:badge>
                        </div>

                        @if ($selected->competition_submission_url)
                            <div class="mt-4">
                                <flux:button as="a" href="{{ $selected->competition_submission_url }}" target="_blank" rel="noopener noreferrer" variant="outline" size="sm" icon="arrow-top-right-on-square">
                                    {{ __('Ouvrir le dépôt externe') }}
                                </flux:button>
                            </div>
                        @endif

                        @if ($selected->competition_submission_description)
                            <p class="mt-4 whitespace-pre-line text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $selected->competition_submission_description }}</p>
                        @endif

                        <div class="mt-5 overflow-auto rounded-2xl border border-[#d7e4dd] bg-[#f4faf8] p-4 dark:border-white/10 dark:bg-[#050d0b] sm:p-5">
                            <pre class="whitespace-pre-wrap break-words font-mono text-xs leading-6 sm:text-sm">{{ $selected->competition_submission_source ?: __('Cette copie ne contient pas de code source.') }}</pre>
                        </div>
                    </section>

                    <section class="min-w-0 rounded-2xl border border-[#d7e4dd] bg-white p-5 dark:border-white/10 dark:bg-[#0c1815] sm:p-8">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-xl font-bold sm:text-2xl">{{ __('Barème d’évaluation') }}</h2>
                            <p class="font-mono text-2xl font-bold text-emerald-700 dark:text-emerald-300">
                                {{ array_sum(array_map(fn ($score) => (int) $score, $scores)) }}
                                <span class="text-sm font-medium text-[#64776f] dark:text-[#91a89f]">/ 100</span>
                            </p>
                        </div>

                        @if ($errors->any())
                            <flux:callout class="mt-4" variant="danger" icon="x-circle" :heading="__('Vérifiez votre évaluation')">
                                <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                            </flux:callout>
                        @endif

                        <form wire:submit="saveCorrection" novalidate class="mt-6 space-y-5">
                            @foreach ($rubric as $index => $criterion)
                                <div wire:key="rubric-{{ $index }}" class="rounded-xl border border-[#e3eee9] bg-[#f7fbf9] p-4 dark:border-white/10 dark:bg-[#08120e]">
                                    <div class="flex justify-between gap-3 text-sm font-semibold">
                                        <span>{{ $criterion['label'] }}</span>
                                        <span class="font-mono text-emerald-700 dark:text-emerald-300">{{ $scores[$index] ?? 0 }} / {{ $criterion['max_points'] }}</span>
                                    </div>
                                    <input type="range" min="0" max="{{ $criterion['max_points'] }}" step="1" wire:model.live="scores.{{ $index }}" class="mt-3 w-full accent-emerald-500" />
                                    <flux:error name="scores.{{ $index }}" />
                                </div>
                            @endforeach

                            <flux:field>
                                <flux:label>{{ __('Commentaire pour le candidat') }}</flux:label>
                                <flux:textarea wire:model="feedback" rows="5" required maxlength="5000" :placeholder="__('Points forts, axes d’amélioration. Ce texte sera visible dans les résultats.')" />
                                <flux:error name="feedback" />
                            </flux:field>

                            <div class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap">
                                <flux:button type="submit" variant="primary" color="emerald" icon="check-circle" class="w-full sm:w-auto">
                                    {{ __('Enregistrer la correction') }}
                                </flux:button>
                                <flux:button type="button" wire:click="saveCorrection(true)" variant="outline" icon="arrow-right" class="w-full sm:w-auto">
                                    {{ __('Enregistrer et passer à la suivante') }}
                                </flux:button>
                            </div>
                        </form>

                        <div class="mt-6 space-y-3 border-t border-[#d7e4dd] pt-5 dark:border-white/10">
                            <flux:field>
                                <flux:label>{{ __('Signaler un doute au jury') }}</flux:label>
                                <flux:textarea wire:model="juryNote" rows="2" :placeholder="__('Décrivez le point à vérifier avec le reste du jury...')" />
                                <flux:error name="juryNote" />
                            </flux:field>
                            <flux:button type="button" wire:click="flagDoubt" variant="outline" icon="flag" class="w-full sm:w-auto">
                                {{ __('Signaler cette copie') }}
                            </flux:button>
                        </div>
                    </section>
                </div>
            @else
                <flux:callout variant="secondary" icon="inbox" :heading="__('Aucune copie à corriger pour ce concours.')" />
            @endif
        </div>

        @if ($appeals->isNotEmpty())
            <section class="min-w-0 rounded-2xl border border-sky-600/20 bg-white p-5 dark:border-sky-300/20 dark:bg-[#0c1815] sm:p-8">
                <h2 class="text-xl font-bold sm:text-2xl">{{ __('Demandes de révision') }}</h2>
                <div class="mt-5 space-y-4">
                    @foreach ($appeals as $appeal)
                        <article wire:key="appeal-{{ $appeal->id }}" class="rounded-2xl bg-[#eaf5ef] p-5 dark:bg-[#10211b]">
                            <div class="flex flex-wrap justify-between gap-3">
                                <h3 class="font-semibold">{{ $appeal->registration?->publicPseudonym() }}</h3>
                                <time class="text-sm text-[#64776f] dark:text-[#91a89f]">{{ $appeal->created_at->translatedFormat('d/m/Y') }}</time>
                            </div>
                            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $appeal->message }}</p>
                            <div class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_14rem_auto] sm:items-end">
                                <flux:field>
                                    <flux:textarea wire:model="appealResponse" rows="2" :placeholder="__('Réponse motivée du jury')" />
                                    <flux:error name="appealResponse" />
                                </flux:field>
                                <x-listbox-select
                                    wire:model="appealDecision"
                                    :label="__('Décision')"
                                    :options="['resolved' => __('Révision étudiée'), 'rejected' => __('Révision refusée')]"
                                />
                                <flux:button type="button" wire:click="resolveAppeal('{{ $appeal->id }}')" variant="primary" class="w-full sm:w-auto">
                                    {{ __('Répondre') }}
                                </flux:button>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="flex flex-wrap justify-end gap-3">
            <flux:button :href="route('trainer.competitions')" wire:navigate variant="outline">{{ __('Retour') }}</flux:button>
            @if ($canPublish)
                <flux:button
                    type="button"
                    x-data
                    @click="$dispatch('gaudev-confirm', {
                        componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                        method: 'publishResults',
                        kicker: @js(__('Publication officielle')),
                        title: @js(__('Publier les résultats ?')),
                        message: @js(__('Publier les résultats pour les candidats ?')),
                        note: @js(__('Le classement et vos remarques seront immédiatement visibles par les participants.')),
                        confirmLabel: @js(__('Publier les résultats')),
                        variant: 'primary',
                        icon: 'megaphone',
                    })"
                    variant="primary"
                    color="emerald"
                    icon="megaphone"
                >
                    {{ __('Publier les résultats') }}
                </flux:button>
            @endif
        </div>
    </div>
</flux:main>
