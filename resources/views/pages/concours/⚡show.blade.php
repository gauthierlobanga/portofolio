<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\User;
use App\Services\WebRiskUrlReputation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Détail du concours | GauDev')] #[Layout('layouts::main')] class extends Component
{
    #[Locked]
    public string $announcementId;

    public string $submissionTitle = '';

    public string $submissionUrl = '';

    public string $submissionDescription = '';

    public bool $showInLeaderboard = false;

    public bool $entrySaved = false;

    public bool $consentWithdrawn = false;

    public function mount(Announcement $announcement): void
    {
        abort_unless(
            $announcement->isCompetition()
                && $announcement->target_audience === 'all'
                && $announcement->is_active
                && ! $announcement->starts_at?->isFuture(),
            404,
        );

        $this->announcementId = (string) $announcement->getKey();
    }

    public function rendering(View $view): void
    {
        $announcement = $this->announcement();

        $view->layoutData([
            'title' => $announcement->localized('title').' | Concours GauDev',
            'seoDescription' => Str::limit(Str::squish(strip_tags((string) $announcement->localized('message'))), 160),
            'seoUrl' => route('concours.show', $announcement),
        ]);
    }

    #[Computed]
    public function announcement(): Announcement
    {
        return Announcement::query()
            ->where('event_type', 'competition')
            ->where('target_audience', 'all')
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->findOrFail($this->announcementId);
    }

    public function submitEntry(): void
    {
        [$user, $announcement, $registration] = $this->verifiedRegistrationContext();
        $deadline = $announcement->competition_submission_deadline ?? $announcement->event_ends_at;
        abort_unless($deadline === null || ! $deadline->isPast(), 410, __('La période de dépôt est terminée.'));

        $key = 'competition-entry:'.$announcement->getKey().':'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'submissionTitle' => __('Trop de modifications ont été envoyées. Réessayez dans une minute.'),
            ]);
        }

        $validated = $this->validate([
            'submissionTitle' => ['required', 'string', 'max:160'],
            'submissionUrl' => ['nullable', 'url:http,https', 'max:2048'],
            'submissionDescription' => ['nullable', 'string', 'max:5000'],
            'showInLeaderboard' => ['boolean'],
        ]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'submissionUrl' => $validated['submissionUrl'] ?? null,
            'submissionDescription' => $validated['submissionDescription'] ?? null,
        ]);

        RateLimiter::hit($key, 60);

        $registration->forceFill([
            'user_id' => $user->getKey(),
            'competition_submission_title' => Str::squish($validated['submissionTitle']),
            'competition_submission_url' => filled($validated['submissionUrl'] ?? null) ? trim($validated['submissionUrl']) : null,
            'competition_submission_description' => Str::squish((string) ($validated['submissionDescription'] ?? '')),
            'competition_submission_submitted_at' => now(),
            'competition_public_consent' => (bool) $validated['showInLeaderboard'],
        ])->save();

        $this->entrySaved = true;
        $this->consentWithdrawn = false;
    }

    public function withdrawLeaderboardConsent(): void
    {
        [$user, $announcement, $registration] = $this->verifiedRegistrationContext();
        $key = 'competition-entry:'.$announcement->getKey().':'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'submissionTitle' => __('Trop de modifications ont été envoyées. Réessayez dans une minute.'),
            ]);
        }

        RateLimiter::hit($key, 60);
        $registration->forceFill(['competition_public_consent' => false])->save();
        $this->showInLeaderboard = false;
        $this->entrySaved = false;
        $this->consentWithdrawn = true;
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $announcement = $this->announcement();
        $user = Auth::user();
        $registration = $user instanceof User ? $announcement->registrationFor($user) : null;
        $canSubmit = $user instanceof User
            && $user->is_active
            && $user->hasVerifiedEmail()
            && $registration instanceof AnnouncementRegistration
            && in_array($registration->payment_status, [AnnouncementRegistration::PAYMENT_FREE, AnnouncementRegistration::PAYMENT_PAID], true)
            && ($registration->user_id === null || (string) $registration->user_id === (string) $user->getKey())
            && mb_strtolower(trim($registration->email)) === mb_strtolower(trim($user->email))
            && $announcement->competition_assessment_id === null;

        $attempt = $user instanceof User && $announcement->competition_assessment_id !== null
            ? \App\Models\UserAssessmentAttempt::query()
                ->where('user_id', $user->getKey())
                ->where('assessment_id', $announcement->competition_assessment_id)
                ->where('competition_announcement_id', $announcement->getKey())
                ->latest('started_at')
                ->first()
            : null;

        if ($canSubmit && $registration instanceof AnnouncementRegistration && $registration->competition_submission_submitted_at !== null) {
            $this->submissionTitle = (string) $registration->competition_submission_title;
            $this->submissionUrl = (string) ($registration->competition_submission_url ?? '');
            $this->submissionDescription = (string) ($registration->competition_submission_description ?? '');
            $this->showInLeaderboard = $registration->competition_public_consent;
        }

        $leaderboard = $announcement->competition_show_leaderboard
            ? $announcement->registrations()
                ->whereNotNull('competition_rank')
                ->whereNotNull('competition_submission_submitted_at')
                ->where('competition_public_consent', true)
                ->orderBy('competition_rank')
                ->limit(20)
                ->whereNotNull('competition_pseudonym')
                ->get(['competition_pseudonym', 'competition_submission_title', 'competition_score', 'competition_rank'])
            : collect();

        return [
            'competition' => $announcement,
            'registration' => $registration,
            'canSubmit' => $canSubmit,
            'attempt' => $attempt,
            'canStartExam' => ! $canSubmit
                && $user instanceof User
                && $registration instanceof AnnouncementRegistration
                && $announcement->competition_assessment_id !== null
                && $user->is_active
                && $user->hasVerifiedEmail()
                && in_array($registration->payment_status, [AnnouncementRegistration::PAYMENT_FREE, AnnouncementRegistration::PAYMENT_PAID], true)
                && ($registration->user_id === null || (string) $registration->user_id === (string) $user->getKey())
                && mb_strtolower(trim($registration->email)) === mb_strtolower(trim($user->email))
                && $announcement->competition_results_published_at === null,
            'leaderboard' => $leaderboard,
            'registrationWindowOpen' => $announcement->acceptsRegistrations(),
            'submissionWindowOpen' => ($announcement->competition_submission_deadline ?? $announcement->event_ends_at)?->isFuture() ?? true,
            'formats' => Announcement::competitionFormats(),
        ];
    }

    /** @return array{0: User, 1: Announcement, 2: AnnouncementRegistration} */
    private function verifiedRegistrationContext(): array
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        $announcement = $this->announcement();
        $registration = $announcement->registrationFor($user);

        abort_unless(
            $registration instanceof AnnouncementRegistration
                && in_array($registration->payment_status, [AnnouncementRegistration::PAYMENT_FREE, AnnouncementRegistration::PAYMENT_PAID], true)
                && ($registration->user_id === null || (string) $registration->user_id === (string) $user->getKey())
                && mb_strtolower(trim($registration->email)) === mb_strtolower(trim($user->email)),
            403,
            __('Une inscription confirmée avec votre adresse e-mail est nécessaire pour gérer votre dépôt.'),
        );

        return [$user, $announcement, $registration];
    }
};
?>

<div class="concours-page min-h-dvh bg-[#f7faf9] text-[#10231c] dark:bg-[#050c09] dark:text-[#edf7f3]">
    <section class="relative isolate overflow-hidden border-b border-emerald-950/[0.06] bg-white/70 dark:border-white/[0.06] dark:bg-[#07110d]/70">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute inset-x-0 top-0 h-full bg-[radial-gradient(ellipse_75%_60%_at_25%_0%,rgba(16,185,129,0.08),transparent_70%)] dark:bg-[radial-gradient(ellipse_75%_60%_at_25%_0%,rgba(16,185,129,0.10),transparent_70%)]"></div>
            <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(15,118,110,0.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(15,118,110,0.035)_1px,transparent_1px)] bg-[size:48px_48px] dark:bg-[linear-gradient(to_right,rgba(52,211,153,0.03)_1px,transparent_1px),linear-gradient(to_bottom,rgba(52,211,153,0.03)_1px,transparent_1px)]"></div>
        </div>

        <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-8 sm:py-12 lg:px-10 lg:py-14">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-950/[0.06] pb-4 dark:border-white/[0.06]">
                <a href="{{ route('concours.index') }}" wire:navigate class="inline-flex items-center gap-2 font-mono text-xs font-semibold uppercase tracking-[0.12em] text-emerald-700 transition hover:text-emerald-900 dark:text-emerald-400 dark:hover:text-emerald-200">
                    <flux:icon.arrow-left class="size-3.5" />{{ __('Tous les concours') }}
                </a>

                <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 font-mono text-[11px] font-semibold uppercase tracking-[0.12em] {{ $registrationWindowOpen ? 'border-emerald-700/15 bg-emerald-50 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-950/45 dark:text-emerald-300' : 'border-[#dce9e4] bg-white text-[#61776d] dark:border-white/10 dark:bg-[#0c1815] dark:text-zinc-400' }}">
                    @if ($registrationWindowOpen)
                        <flux:icon.check-circle class="size-4" />
                    @else
                        <flux:icon.lock-closed class="size-4" />
                    @endif
                    {{ $registrationWindowOpen ? __('Inscriptions ouvertes') : __('Inscriptions closes') }}
                </span>
            </div>

            <div class="mt-8 grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-10">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-2 rounded-lg border border-emerald-700/15 bg-emerald-50/70 px-3 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/15 dark:bg-emerald-950/40 dark:text-emerald-300">
                            <flux:icon.trophy class="size-3.5" />{{ $formats[$competition->competition_format] ?? __('Concours') }}
                        </span>
                        @if ($competition->price === null || (float) $competition->price === 0.0)
                            <span class="rounded-lg border border-emerald-950/[0.06] bg-white px-3 py-1 font-mono text-[11px] font-medium text-[#3b5248] dark:border-white/[0.06] dark:bg-[#0a1511] dark:text-zinc-300">{{ __('Participation gratuite') }}</span>
                        @else
                            <span class="rounded-lg border border-emerald-950/[0.06] bg-white px-3 py-1 font-mono text-[11px] font-medium text-[#3b5248] dark:border-white/[0.06] dark:bg-[#0a1511] dark:text-zinc-300">
                                {{ \Illuminate\Support\Number::currency((float) $competition->price, $competition->currency ?: 'USD') }}
                            </span>
                        @endif
                        @if ($competition->event_format)
                            <span class="rounded-lg border border-emerald-950/[0.06] bg-white px-3 py-1 text-xs font-medium text-[#4a6258] dark:border-white/[0.06] dark:bg-[#0a1511] dark:text-zinc-400">
                                {{ \App\Models\Announcement::eventFormats()[$competition->event_format] ?? $competition->event_format }}
                            </span>
                        @endif
                    </div>

                    <h1 class="mt-5 max-w-4xl text-balance text-3xl font-bold leading-[1.08] tracking-[-0.025em] text-[#0c2018] dark:text-white sm:text-5xl">{{ $competition->title }}</h1>
                    <p class="mt-4 max-w-3xl whitespace-pre-line text-base leading-7 text-[#486155] dark:text-[#a4b9b1] sm:text-lg">{{ $competition->message }}</p>

                    {{-- Repères essentiels du concours --}}
                    <dl class="mt-7 grid overflow-hidden rounded-2xl border border-emerald-950/[0.06] bg-white divide-y divide-emerald-950/[0.05] dark:border-white/[0.06] dark:bg-[#091410] dark:divide-white/[0.05] sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                        <div class="flex items-start gap-3 p-4 sm:p-5">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.squares-2x2 class="size-4.5" /></span>
                            <div><dt class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">{{ __('Format') }}</dt>
                            <dd class="mt-1.5 text-sm font-semibold text-[#10231c] dark:text-white">{{ $formats[$competition->competition_format] ?? __('Concours') }}</dd></div>
                        </div>
                        <div class="flex items-start gap-3 p-4 sm:p-5">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300"><flux:icon.trophy class="size-4.5" /></span>
                            <div><dt class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">{{ __('Lauréats & Places') }}</dt>
                            <dd class="mt-1.5 text-sm font-semibold tabular-nums text-[#10231c] dark:text-white">
                                {{ $competition->competition_max_laureates ? trans_choice(':count lauréat|:count lauréats', $competition->competition_max_laureates, ['count' => $competition->competition_max_laureates]) : __('Sélection du jury') }}
                                @if ($competition->competition_max_participants)
                                    · {{ $competition->competition_max_participants }} {{ __('places max') }}
                                @endif
                            </dd></div>
                        </div>
                        <div class="flex items-start gap-3 p-4 sm:p-5">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300"><flux:icon.shield-check class="size-4.5" /></span>
                            <div><dt class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">{{ __('Visibilité résultats') }}</dt>
                            <dd class="mt-1.5 text-sm font-semibold text-[#10231c] dark:text-white">{{ $competition->competition_show_leaderboard ? __('Classement pseudonymisé') : __('Confidentiel') }}</dd></div>
                        </div>
                    </dl>
                </div>

                <aside class="overflow-hidden rounded-2xl border border-emerald-950/[0.06] bg-white shadow-xl shadow-emerald-950/5 dark:border-white/[0.06] dark:bg-[#091410] dark:shadow-black/20">
                    <dl class="divide-y divide-emerald-950/[0.05] dark:divide-white/[0.05]">
                        <div class="flex items-start gap-3 p-4">
                            <flux:icon.calendar-days class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                            <div class="min-w-0">
                                <dt class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">{{ __('Début') }}</dt>
                                <dd class="mt-1 text-sm font-semibold">{{ $competition->event_starts_at?->translatedFormat('d F Y · H:i') ?? __('Date à annoncer') }}</dd>
                            </div>
                        </div>
                        @if ($competition->competition_registration_deadline)
                            <div class="flex items-start gap-3 p-4">
                                <flux:icon.user-plus class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                                <div class="min-w-0">
                                    <dt class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">{{ __('Fin des inscriptions') }}</dt>
                                    <dd class="mt-1 text-sm font-semibold">{{ $competition->competition_registration_deadline->translatedFormat('d F Y · H:i') }}</dd>
                                </div>
                            </div>
                        @endif
                        @if ($competition->competition_submission_deadline)
                            <div class="flex items-start gap-3 p-4">
                                <flux:icon.clock class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                                <div class="min-w-0">
                                    <dt class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">{{ __('Dépôt avant le') }}</dt>
                                    <dd class="mt-1 text-sm font-semibold">{{ $competition->competition_submission_deadline->translatedFormat('d F Y · H:i') }}</dd>
                                </div>
                            </div>
                        @endif
                        @if (filled($competition->event_location))
                            <div class="flex items-start gap-3 p-4">
                                <flux:icon.map-pin class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                                <div class="min-w-0">
                                    <dt class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">{{ __('Lieu ou accès') }}</dt>
                                    <dd class="mt-1 break-words text-sm font-semibold">{{ $competition->event_location }}</dd>
                                </div>
                            </div>
                        @endif
                    </dl>

                    <div class="border-t border-emerald-950/[0.06] p-4 dark:border-white/[0.06]">
                        @if ($canStartExam)
                            @if ($attempt?->status === 'started')
                                <a href="{{ route('concours.exam.start', $competition) }}" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('Reprendre mon épreuve') }}<flux:icon.arrow-right class="size-4" /></a>
                            @elseif ($attempt)
                                <p class="rounded-lg border border-emerald-950/[0.06] bg-[#f7faf9] px-4 py-3 text-center text-sm font-semibold text-[#5e746a] dark:border-white/[0.06] dark:bg-[#0d1c17] dark:text-[#a4b9b1]">{{ __('Votre épreuve a été envoyée au jury.') }}</p>
                            @else
                                <a href="{{ route('concours.exam.start', $competition) }}" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('Commencer l’épreuve') }}<flux:icon.arrow-right class="size-4" /></a>
                            @endif
                        @elseif ($canSubmit)
                            <a href="#depot" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('Déposer mon projet') }}<flux:icon.arrow-down class="size-4" /></a>
                        @elseif ($registrationWindowOpen)
                            <a href="{{ route('announcements.registration.start', $competition) }}" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('M’inscrire au concours') }}<flux:icon.arrow-right class="size-4" /></a>
                        @else
                            <p class="rounded-lg border border-emerald-950/[0.06] bg-[#f7faf9] px-4 py-3 text-center text-sm font-semibold text-[#5e746a] dark:border-white/[0.06] dark:bg-[#0d1c17] dark:text-[#a4b9b1]">{{ __('Les inscriptions sont closes') }}</p>
                        @endif
                        @if ($competition->competition_results_published_at)
                            <a href="{{ route('concours.results', $competition) }}" class="mt-2.5 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-emerald-700/20 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-400/20 dark:text-emerald-300 dark:hover:bg-emerald-950/40">{{ __('Voir les résultats') }}<flux:icon.arrow-right class="size-4" /></a>
                        @endif
                        <p class="mt-3 text-center text-xs text-[#6e847b] dark:text-zinc-400">{{ __('Les informations et règles du concours sont publiques.') }}</p>
                    </div>

                    <div x-data="{ copied: false, copy() { navigator.clipboard.writeText(@js(route('concours.show', $competition))); this.copied = true; setTimeout(() => this.copied = false, 1800); } }" class="grid grid-cols-3 border-t border-emerald-950/[0.06] divide-x divide-emerald-950/[0.05] text-xs font-semibold dark:border-white/[0.06] dark:divide-white/[0.05]">
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(route('concours.show', $competition)) }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-1.5 px-2 py-2.5 text-[#52695f] transition hover:bg-[#f7faf9] hover:text-emerald-700 dark:text-[#a4b9b1] dark:hover:bg-[#0d1c17] dark:hover:text-emerald-300">
                            <span>LinkedIn</span><flux:icon.arrow-top-right-on-square class="size-3.5 shrink-0" />
                        </a>
                        <a href="https://wa.me/?text={{ urlencode($competition->title.' — '.route('concours.show', $competition)) }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-1.5 px-2 py-2.5 text-[#52695f] transition hover:bg-[#f7faf9] hover:text-emerald-700 dark:text-[#a4b9b1] dark:hover:bg-[#0d1c17] dark:hover:text-emerald-300">
                            <span>WhatsApp</span><flux:icon.arrow-top-right-on-square class="size-3.5 shrink-0" />
                        </a>
                        <button type="button" @click="copy()" class="flex items-center justify-center gap-1.5 px-2 py-2.5 text-[#52695f] transition hover:bg-[#f7faf9] hover:text-emerald-700 dark:text-[#a4b9b1] dark:hover:bg-[#0d1c17] dark:hover:text-emerald-300">
                            <flux:icon.link class="size-3.5 shrink-0" />
                            <span x-text="copied ? '{{ __('Copié') }}' : '{{ __('Copier') }}'">{{ __('Copier') }}</span>
                        </button>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <section class="mx-auto grid w-full max-w-7xl items-start gap-6 px-4 py-10 sm:px-8 lg:grid-cols-[minmax(0,1fr)_22rem] lg:px-10 lg:py-12">
        <div class="min-w-0 space-y-6">
            @if (filled($competition->competition_rules))
                <article class="rounded-2xl border border-emerald-950/[0.06] bg-white p-6 shadow-sm shadow-emerald-950/5 dark:border-white/[0.06] dark:bg-[#091410] dark:shadow-black/10 sm:p-8">
                    <div class="flex items-center gap-3 border-b border-emerald-950/[0.06] pb-4 dark:border-white/[0.06]">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-emerald-700/15 bg-emerald-50/70 text-emerald-800 dark:border-emerald-400/15 dark:bg-emerald-950/50 dark:text-emerald-300">
                            <flux:icon.clipboard-document-list class="size-4.5" />
                        </span>
                        <div>
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">{{ __('Cadre officiel') }}</p>
                            <h2 class="text-lg font-bold tracking-tight sm:text-xl">{{ __('Règlement et consignes') }}</h2>
                        </div>
                    </div>
                    <p id="reglement" class="mt-5 whitespace-pre-line break-words text-sm leading-7 text-[#4c6459] dark:text-[#a4b9b1]">{{ $competition->competition_rules }}</p>
                </article>
            @endif

            @if (filled($competition->competition_judging_criteria))
                <article class="rounded-2xl border border-emerald-950/[0.06] bg-white p-6 shadow-sm shadow-emerald-950/5 dark:border-white/[0.06] dark:bg-[#091410] dark:shadow-black/10 sm:p-8">
                    <div class="flex items-center gap-3 border-b border-emerald-950/[0.06] pb-4 dark:border-white/[0.06]">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-emerald-700/15 bg-emerald-50/70 text-emerald-800 dark:border-emerald-400/15 dark:bg-emerald-950/50 dark:text-emerald-300">
                            <flux:icon.scale class="size-4.5" />
                        </span>
                        <div>
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#61776d] dark:text-zinc-400">{{ __('Notation du jury') }}</p>
                            <h2 class="text-lg font-bold tracking-tight sm:text-xl">{{ __('Critères d’évaluation') }}</h2>
                        </div>
                    </div>
                    <p class="mt-5 whitespace-pre-line break-words text-sm leading-7 text-[#4c6459] dark:text-[#a4b9b1]">{{ $competition->competition_judging_criteria }}</p>
                </article>
            @endif

            @if (filled($competition->competition_prize))
                <article class="rounded-2xl border border-amber-500/15 bg-amber-50/50 p-6 shadow-sm dark:border-amber-400/10 dark:bg-amber-950/15 sm:p-8">
                    <div class="flex items-center gap-3 border-b border-amber-500/15 pb-4 dark:border-amber-400/10">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-amber-500/20 bg-amber-100/70 text-amber-800 dark:border-amber-400/15 dark:bg-amber-900/40 dark:text-amber-200">
                            <flux:icon.gift class="size-4.5" />
                        </span>
                        <div>
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-amber-800/80 dark:text-amber-300/80">{{ __('Distinctions') }}</p>
                            <h2 class="text-lg font-bold tracking-tight sm:text-xl">{{ __('Récompense') }}</h2>
                        </div>
                    </div>
                    <p class="mt-5 whitespace-pre-line break-words text-sm leading-7 text-[#4c6459] dark:text-[#d5d0b8]">{{ $competition->competition_prize }}</p>
                </article>
            @endif

            @if ($canSubmit)
                <article id="depot" class="scroll-mt-24 overflow-hidden rounded-2xl border border-emerald-950/[0.06] bg-white shadow-sm shadow-emerald-950/5 dark:border-white/[0.06] dark:bg-[#091410] dark:shadow-black/10 [&_[data-flux-callout]]:!rounded-xl">
                    <div class="p-6 sm:p-8">
                        <div class="flex items-start gap-4 border-b border-emerald-950/[0.06] pb-5 dark:border-white/[0.06]">
                            <span class="grid size-10 shrink-0 place-items-center rounded-lg border border-emerald-700/15 bg-emerald-50/70 text-emerald-800 dark:border-emerald-400/15 dark:bg-emerald-950/50 dark:text-emerald-300">
                                <flux:icon.arrow-up-tray class="size-5" />
                            </span>
                            <div>
                                <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">{{ __('Espace participant') }}</p>
                                <h2 class="mt-0.5 text-xl font-bold">{{ __('Déposer votre réalisation') }}</h2>
                                <p class="mt-1 text-sm leading-6 text-[#5f766b] dark:text-[#a4b9b1]">{{ __('Soumettez un lien vers votre projet et une courte présentation. Vous pourrez modifier le dépôt avant la clôture.') }}</p>
                            </div>
                        </div>

                        @if ($entrySaved)
                            <div role="status" class="mt-5 flex items-start gap-3 rounded-lg border border-emerald-600/20 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/40 dark:text-emerald-200"><flux:icon.check-circle class="mt-0.5 size-5 shrink-0" />{{ __('Votre dépôt a été enregistré.') }}</div>
                        @endif
                        @if ($consentWithdrawn)
                            <div role="status" class="mt-5 flex items-start gap-3 rounded-lg border border-emerald-600/20 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/40 dark:text-emerald-200"><flux:icon.shield-check class="mt-0.5 size-5 shrink-0" />{{ __('Votre résultat ne sera plus affiché dans le classement public.') }}</div>
                        @endif

                        @if ($submissionWindowOpen)
                            <form wire:submit="submitEntry" novalidate class="mt-6 space-y-5">
                                @if ($errors->hasAny(['submissionTitle', 'submissionUrl', 'submissionDescription']))
                                    <flux:callout variant="danger" icon="exclamation-triangle" :heading="__('Vérifiez les champs de votre dépôt')">
                                        <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                                    </flux:callout>
                                @endif
                                <div>
                                    <label for="submission-title" class="mb-2 block text-sm font-semibold">{{ __('Titre du projet') }}</label>
                                    <input id="submission-title" type="text" wire:model="submissionTitle" maxlength="160" required class="w-full rounded-lg border border-emerald-950/[0.08] bg-white px-4 py-3 text-sm outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/15 dark:border-white/[0.08] dark:bg-[#07110d] dark:text-white" />
                                    @error('submissionTitle') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="submission-url" class="mb-2 block text-sm font-semibold">{{ __('Lien du projet') }} <span class="font-normal text-[#71877f]">{{ __('(facultatif)') }}</span></label>
                                    <input id="submission-url" type="url" wire:model="submissionUrl" maxlength="2048" placeholder="https://…" class="w-full rounded-lg border border-emerald-950/[0.08] bg-white px-4 py-3 text-sm outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/15 dark:border-white/[0.08] dark:bg-[#07110d] dark:text-white" />
                                    @error('submissionUrl') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="submission-description" class="mb-2 block text-sm font-semibold">{{ __('Présentez votre réalisation') }}</label>
                                    <textarea id="submission-description" wire:model="submissionDescription" rows="5" maxlength="5000" placeholder="{{ __('Expliquez ce que vous avez créé et les choix techniques réalisés…') }}" class="w-full resize-y rounded-lg border border-emerald-950/[0.08] bg-white px-4 py-3 text-sm outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/15 dark:border-white/[0.08] dark:bg-[#07110d] dark:text-white"></textarea>
                                    @error('submissionDescription') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                                </div>
                                <flux:checkbox.group variant="cards" indicator="start" class="flex-col">
                                    <flux:checkbox
                                        id="leaderboard-consent"
                                        wire:model="showInLeaderboard"
                                        class="!rounded-lg after:!rounded-lg !border-emerald-950/[0.08] dark:!border-white/[0.08] !bg-[#f8fbfa] dark:!bg-[#07110d]"
                                        :label="__('J’accepte que mon pseudonyme, le titre de mon projet, mon score et mon rang soient affichés dans le classement public de ce concours.')"
                                        :description="__('Ce choix est facultatif. Vous pouvez retirer votre accord à tout moment.')"
                                    />
                                </flux:checkbox.group>
                                <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-5 py-3 text-sm font-bold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40 disabled:cursor-wait disabled:opacity-70 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400" wire:loading.attr="disabled">
                                    <flux:icon.arrow-up-tray wire:loading.remove wire:target="submitEntry" class="size-4" />
                                    <flux:icon.arrow-path wire:loading wire:target="submitEntry" class="size-4 animate-spin" />
                                    {{ __('Enregistrer mon dépôt') }}
                                </button>
                            </form>
                        @else
                            <p class="mt-6 rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] px-4 py-3 text-sm font-semibold text-[#71877f] dark:border-white/[0.06] dark:bg-[#07110d] dark:text-[#a4b9b1]">{{ __('La période de dépôt est terminée.') }}</p>
                            @if ($registration?->competition_public_consent)
                                <form wire:submit="withdrawLeaderboardConsent" class="mt-4">
                                    <button type="submit" class="text-sm font-semibold text-emerald-700 underline-offset-4 hover:underline dark:text-emerald-400" wire:loading.attr="disabled">{{ __('Retirer mon accord de publication') }}</button>
                                </form>
                            @endif
                        @endif
                    </div>
                </article>
            @elseif (Auth::check() && $registration)
                <article id="depot" class="rounded-2xl border border-amber-500/15 bg-amber-50/50 p-6 dark:border-amber-400/10 dark:bg-amber-950/15">
                    <h2 class="font-bold">{{ __('Votre inscription n’est pas encore confirmée') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-[#597068] dark:text-[#c7c4ae]">{{ __('Le dépôt sera disponible lorsque votre inscription sera gratuite ou que le paiement aura été confirmé.') }}</p>
                </article>
            @endif
        </div>

        <aside class="min-w-0 space-y-5 lg:sticky lg:top-20">
            <section class="rounded-2xl border border-emerald-950/[0.06] bg-white p-6 shadow-sm shadow-emerald-950/5 dark:border-white/[0.06] dark:bg-[#091410] dark:shadow-black/10">
                <div class="flex items-center gap-3 border-b border-emerald-950/[0.06] pb-3.5 dark:border-white/[0.06]">
                    <flux:icon.shield-check class="size-5 shrink-0 text-emerald-700 dark:text-emerald-400" />
                    <h2 class="text-sm font-bold uppercase tracking-[0.06em]">{{ __('Résultats confidentiels par défaut') }}</h2>
                </div>
                <p class="mt-3.5 text-sm leading-6 text-[#4c6459] dark:text-[#a4b9b1]">{{ __('Votre participation et votre score ne sont publiés que si vous l’autorisez. Seuls le nom, le titre du projet, le score et le rang sont affichés.') }}</p>
            </section>

            @if ($competition->competition_show_leaderboard)
                <section class="rounded-2xl border border-emerald-950/[0.06] bg-white p-6 shadow-sm shadow-emerald-950/5 dark:border-white/[0.06] dark:bg-[#091410] dark:shadow-black/10">
                    <div class="flex items-center justify-between gap-3 border-b border-emerald-950/[0.06] pb-3.5 dark:border-white/[0.06]">
                        <div class="flex items-center gap-2.5">
                            <flux:icon.trophy class="size-5 shrink-0 text-emerald-700 dark:text-emerald-400" />
                            <h2 class="text-sm font-bold uppercase tracking-[0.06em]">{{ __('Classement') }}</h2>
                        </div>
                        <span class="font-mono text-[11px] text-[#61776d] dark:text-zinc-400">{{ $leaderboard->count() }}</span>
                    </div>
                    @if ($leaderboard->isNotEmpty())
                        <ol class="mt-4 divide-y divide-emerald-950/[0.05] rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] dark:divide-white/[0.05] dark:border-white/[0.06] dark:bg-[#07110d]">
                            @foreach ($leaderboard as $entry)
                                <li wire:key="leaderboard-{{ $loop->index }}" class="flex items-center gap-3 p-3">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-emerald-700/15 bg-emerald-50/70 font-mono text-xs font-bold text-emerald-800 dark:border-emerald-400/15 dark:bg-emerald-950/60 dark:text-emerald-300">{{ str_pad((string) $entry->competition_rank, 2, '0', STR_PAD_LEFT) }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold">{{ $entry->competition_pseudonym }}</p>
                                        <p class="truncate text-xs text-[#61776d] dark:text-[#a4b9b1]">{{ $entry->competition_submission_title }}</p>
                                    </div>
                                    @if ($entry->competition_score !== null)
                                        <span class="shrink-0 font-mono text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-300">{{ rtrim(rtrim(number_format((float) $entry->competition_score, 2, '.', ''), '0'), '.') }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <p class="mt-4 text-sm leading-6 text-[#61776d] dark:text-[#a4b9b1]">{{ __('Le classement sera publié après évaluation des dépôts.') }}</p>
                    @endif
                </section>
            @endif
        </aside>
    </section>
</div>
