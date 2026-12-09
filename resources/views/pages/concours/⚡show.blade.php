<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\User;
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

<div class="concours-page min-h-dvh bg-[#f4faf8] text-[#10231c] dark:bg-[#050d0b] dark:text-[#edf7f3]">
    <section class="relative isolate overflow-hidden border-b border-[#dce9e4] dark:border-[#1a332c]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,rgba(16,185,129,0.17),transparent_50%)]"></div>
        <div class="mx-auto w-full max-w-7xl px-5 py-10 sm:px-8 sm:py-14 lg:px-10">
            <a href="{{ route('concours.index') }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                <flux:icon.arrow-left class="size-4" />{{ __('Tous les concours') }}
            </a>

            <div class="mt-8 grid gap-10 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-end">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-2 rounded-full border border-emerald-600/20 bg-emerald-50 px-3 py-1.5 text-xs font-bold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-950/50 dark:text-emerald-300">
                            <flux:icon.trophy class="size-4" />{{ $formats[$competition->competition_format] ?? __('Concours') }}
                        </span>
                        @if ($competition->price === null || (float) $competition->price === 0.0)
                            <span class="rounded-full border border-emerald-600/20 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:border-emerald-400/20 dark:text-emerald-300">{{ __('Participation gratuite') }}</span>
                        @endif
                    </div>
                    <h1 class="mt-5 max-w-4xl text-4xl font-black tracking-tight sm:text-5xl">{{ $competition->title }}</h1>
                    <p class="mt-5 max-w-3xl whitespace-pre-line text-lg leading-8 text-[#597068] dark:text-[#a4b9b1]">{{ $competition->message }}</p>
                </div>

                <div class="rounded-2xl border border-[#dce9e4] bg-white/85 p-5 dark:border-[#1a332c] dark:bg-[#0c1815]/90">
                    <dl class="space-y-4">
                        <div class="flex items-start gap-3">
                            <flux:icon.calendar-days class="mt-0.5 size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-[#789087]">{{ __('Début') }}</dt><dd class="mt-1 font-semibold">{{ $competition->event_starts_at?->translatedFormat('d F Y · H:i') ?? __('Date à annoncer') }}</dd></div>
                        </div>
                        @if ($competition->competition_registration_deadline)
                            <div class="flex items-start gap-3">
                                <flux:icon.user-plus class="mt-0.5 size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <div><dt class="text-xs font-semibold uppercase tracking-wide text-[#789087]">{{ __('Fin des inscriptions') }}</dt><dd class="mt-1 font-semibold">{{ $competition->competition_registration_deadline->translatedFormat('d F Y · H:i') }}</dd></div>
                            </div>
                        @endif
                        @if ($competition->competition_submission_deadline)
                            <div class="flex items-start gap-3">
                                <flux:icon.clock class="mt-0.5 size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <div><dt class="text-xs font-semibold uppercase tracking-wide text-[#789087]">{{ __('Dépôt avant le') }}</dt><dd class="mt-1 font-semibold">{{ $competition->competition_submission_deadline->translatedFormat('d F Y · H:i') }}</dd></div>
                            </div>
                        @endif
                        @if (filled($competition->event_location))
                            <div class="flex items-start gap-3">
                                <flux:icon.map-pin class="mt-0.5 size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <div><dt class="text-xs font-semibold uppercase tracking-wide text-[#789087]">{{ __('Lieu ou accès') }}</dt><dd class="mt-1 break-words font-semibold">{{ $competition->event_location }}</dd></div>
                            </div>
                        @endif
                    </dl>
                    <div class="mt-5 border-t border-[#e5efeb] pt-4 dark:border-[#1a332c]">
                        @if ($canStartExam)
                            @if ($attempt?->status === 'started')
                                <a href="{{ route('concours.exam.start', $competition) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 font-bold text-white transition hover:bg-emerald-500 dark:bg-emerald-500 dark:text-[#042016]">{{ __('Reprendre mon épreuve') }}<flux:icon.arrow-right class="size-4" /></a>
                            @elseif ($attempt)
                                <p class="rounded-xl bg-[#f2f6f4] px-4 py-3 text-center text-sm font-semibold text-[#71877f] dark:bg-[#10231c] dark:text-[#a4b9b1]">{{ __('Votre épreuve a été envoyée au jury.') }}</p>
                            @else
                                <a href="{{ route('concours.exam.start', $competition) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 font-bold text-white transition hover:bg-emerald-500 dark:bg-emerald-500 dark:text-[#042016]">{{ __('Commencer l’épreuve') }}<flux:icon.arrow-right class="size-4" /></a>
                            @endif
                        @elseif ($canSubmit)
                            <a href="#depot" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 font-bold text-white transition hover:bg-emerald-500 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('Déposer mon projet') }}<flux:icon.arrow-down class="size-4" /></a>
                        @elseif ($registrationWindowOpen)
                            <a href="{{ route('announcements.registration.start', $competition) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 font-bold text-white transition hover:bg-emerald-500 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('M’inscrire au concours') }}<flux:icon.arrow-right class="size-4" /></a>
                        @else
                            <p class="rounded-xl bg-[#f2f6f4] px-4 py-3 text-center text-sm font-semibold text-[#71877f] dark:bg-[#10231c] dark:text-[#a4b9b1]">{{ __('Les inscriptions sont closes') }}</p>
                        @endif
                        @if ($competition->competition_results_published_at)
                            <a href="{{ route('concours.results', $competition) }}" class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-emerald-500/30 px-4 py-3 font-semibold text-emerald-700 dark:text-emerald-300">{{ __('Voir les résultats') }}<flux:icon.arrow-right class="size-4" /></a>
                        @endif
                        <p class="mt-3 text-center text-xs text-[#789087]">{{ __('Les informations et règles du concours sont publiques.') }}</p>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(route('concours.show', $competition)) }}" target="_blank" rel="noopener noreferrer" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-[#dce9e4] px-3 py-2.5 text-sm font-semibold text-[#597068] transition hover:border-emerald-500/50 hover:text-emerald-700 dark:border-[#243b34] dark:text-[#a4b9b1] dark:hover:text-emerald-300">
                            {{ __('Partager sur LinkedIn') }}<flux:icon.arrow-top-right-on-square class="size-4" />
                        </a>
                        <a href="https://wa.me/?text={{ urlencode($competition->title.' — '.route('concours.show', $competition)) }}" target="_blank" rel="noopener noreferrer" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-[#dce9e4] px-3 py-2.5 text-sm font-semibold text-[#597068] transition hover:border-emerald-500/50 hover:text-emerald-700 dark:border-[#243b34] dark:text-[#a4b9b1] dark:hover:text-emerald-300">
                            {{ __('Partager sur WhatsApp') }}<flux:icon.arrow-top-right-on-square class="size-4" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto grid w-full max-w-7xl gap-6 px-5 py-10 sm:px-8 lg:grid-cols-[minmax(0,1fr)_22rem] lg:px-10 lg:py-14">
        <div class="space-y-6">
            @if (filled($competition->competition_rules))
                <article class="rounded-2xl border border-[#dce9e4] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
                    <div class="flex items-center gap-3"><span class="flex size-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300"><flux:icon.clipboard-document-list class="size-5" /></span><h2 class="text-xl font-bold">{{ __('Règlement et consignes') }}</h2></div>
                    <p id="reglement" class="mt-5 whitespace-pre-line break-words text-sm leading-7 text-[#597068] dark:text-[#a4b9b1]">{{ $competition->competition_rules }}</p>
                </article>
            @endif

            @if (filled($competition->competition_judging_criteria))
                <article class="rounded-2xl border border-[#dce9e4] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
                    <div class="flex items-center gap-3"><span class="flex size-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300"><flux:icon.scale class="size-5" /></span><h2 class="text-xl font-bold">{{ __('Critères d’évaluation') }}</h2></div>
                    <p class="mt-5 whitespace-pre-line break-words text-sm leading-7 text-[#597068] dark:text-[#a4b9b1]">{{ $competition->competition_judging_criteria }}</p>
                </article>
            @endif

            @if (filled($competition->competition_prize))
                <article class="rounded-2xl border border-amber-600/20 bg-amber-50/70 p-6 dark:border-amber-300/15 dark:bg-amber-950/20 sm:p-8">
                    <div class="flex items-center gap-3"><span class="flex size-10 items-center justify-center rounded-xl bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200"><flux:icon.gift class="size-5" /></span><h2 class="text-xl font-bold">{{ __('Récompense') }}</h2></div>
                    <p class="mt-5 whitespace-pre-line break-words text-sm leading-7 text-[#597068] dark:text-[#c7c4ae]">{{ $competition->competition_prize }}</p>
                </article>
            @endif

            @if ($canSubmit)
                <article id="depot" class="scroll-mt-24 rounded-2xl border border-emerald-600/25 bg-white p-6 shadow-sm dark:border-emerald-400/20 dark:bg-[#0c1815] sm:p-8">
                    <div class="flex items-start gap-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300"><flux:icon.arrow-up-tray class="size-6" /></span>
                        <div><h2 class="text-xl font-bold">{{ __('Déposer votre réalisation') }}</h2><p class="mt-1 text-sm leading-6 text-[#71877f] dark:text-[#a4b9b1]">{{ __('Soumettez un lien vers votre projet et une courte présentation. Vous pourrez modifier le dépôt avant la clôture.') }}</p></div>
                    </div>

                    @if ($entrySaved)
                        <div role="status" class="mt-5 flex items-start gap-3 rounded-xl border border-emerald-600/20 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/40 dark:text-emerald-200"><flux:icon.check-circle class="mt-0.5 size-5 shrink-0" />{{ __('Votre dépôt a été enregistré.') }}</div>
                    @endif
                    @if ($consentWithdrawn)
                        <div role="status" class="mt-5 flex items-start gap-3 rounded-xl border border-emerald-600/20 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/40 dark:text-emerald-200"><flux:icon.shield-check class="mt-0.5 size-5 shrink-0" />{{ __('Votre résultat ne sera plus affiché dans le classement public.') }}</div>
                    @endif

                    @if ($submissionWindowOpen)
                        <form wire:submit="submitEntry" class="mt-6 space-y-5">
                            <div>
                                <label for="submission-title" class="mb-2 block text-sm font-semibold">{{ __('Titre du projet') }}</label>
                                <input id="submission-title" type="text" wire:model="submissionTitle" maxlength="160" required class="w-full rounded-xl border border-[#d4e3dd] bg-white px-4 py-3 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#243b34] dark:bg-[#08120f] dark:text-white" />
                                @error('submissionTitle') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="submission-url" class="mb-2 block text-sm font-semibold">{{ __('Lien du projet') }} <span class="font-normal text-[#71877f]">{{ __('(facultatif)') }}</span></label>
                                <input id="submission-url" type="url" wire:model="submissionUrl" maxlength="2048" placeholder="https://…" class="w-full rounded-xl border border-[#d4e3dd] bg-white px-4 py-3 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#243b34] dark:bg-[#08120f] dark:text-white" />
                                @error('submissionUrl') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="submission-description" class="mb-2 block text-sm font-semibold">{{ __('Présentez votre réalisation') }}</label>
                                <textarea id="submission-description" wire:model="submissionDescription" rows="5" maxlength="5000" placeholder="{{ __('Expliquez ce que vous avez créé et les choix techniques réalisés…') }}" class="w-full resize-y rounded-xl border border-[#d4e3dd] bg-white px-4 py-3 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#243b34] dark:bg-[#08120f] dark:text-white"></textarea>
                                @error('submissionDescription') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                            </div>
                            <div class="rounded-xl border border-[#e2eee9] bg-[#f7fbf9] p-4 dark:border-[#1a332c] dark:bg-[#08120f]">
                                <label for="leaderboard-consent" class="flex cursor-pointer items-start gap-3 text-sm leading-6">
                                    <input id="leaderboard-consent" type="checkbox" wire:model="showInLeaderboard" class="mt-1 size-4 rounded border-[#9bb4aa] text-emerald-600 focus:ring-emerald-500" />
                                    <span>{{ __('J’accepte que mon pseudonyme, le titre de mon projet, mon score et mon rang soient affichés dans le classement public de ce concours.') }}</span>
                                </label>
                                <p class="mt-2 pl-7 text-xs leading-5 text-[#71877f] dark:text-[#8ca39a]">{{ __('Ce choix est facultatif. Vous pouvez retirer votre accord à tout moment.') }}</p>
                            </div>
                            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 font-bold text-white transition hover:bg-emerald-500 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/30 disabled:cursor-wait disabled:opacity-70 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400" wire:loading.attr="disabled">
                                <flux:icon.arrow-up-tray wire:loading.remove wire:target="submitEntry" class="size-4" />
                                <flux:icon.arrow-path wire:loading wire:target="submitEntry" class="size-4 animate-spin" />
                                {{ __('Enregistrer mon dépôt') }}
                            </button>
                        </form>
                    @else
                        <p class="mt-6 rounded-xl bg-[#f2f6f4] px-4 py-3 text-sm font-semibold text-[#71877f] dark:bg-[#10231c] dark:text-[#a4b9b1]">{{ __('La période de dépôt est terminée.') }}</p>
                        @if ($registration?->competition_public_consent)
                            <form wire:submit="withdrawLeaderboardConsent" class="mt-4">
                                <button type="submit" class="text-sm font-semibold text-emerald-700 underline-offset-4 hover:underline dark:text-emerald-400" wire:loading.attr="disabled">{{ __('Retirer mon accord de publication') }}</button>
                            </form>
                        @endif
                    @endif
                </article>
            @elseif (Auth::check() && $registration)
                <article id="depot" class="rounded-2xl border border-amber-600/20 bg-amber-50/70 p-6 dark:border-amber-300/15 dark:bg-amber-950/20">
                    <h2 class="font-bold">{{ __('Votre inscription n’est pas encore confirmée') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-[#597068] dark:text-[#c7c4ae]">{{ __('Le dépôt sera disponible lorsque votre inscription sera gratuite ou que le paiement aura été confirmé.') }}</p>
                </article>
            @endif
        </div>

        <aside class="space-y-5">
            <section class="rounded-2xl border border-[#dce9e4] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815]">
                <div class="flex items-center gap-3"><flux:icon.shield-check class="size-6 text-emerald-600 dark:text-emerald-400" /><h2 class="font-bold">{{ __('Résultats confidentiels par défaut') }}</h2></div>
                <p class="mt-3 text-sm leading-6 text-[#597068] dark:text-[#a4b9b1]">{{ __('Votre participation et votre score ne sont publiés que si vous l’autorisez. Seuls le nom, le titre du projet, le score et le rang sont affichés.') }}</p>
            </section>

            @if ($competition->competition_show_leaderboard)
                <section class="rounded-2xl border border-[#dce9e4] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <div class="flex items-center gap-3"><flux:icon.trophy class="size-6 text-emerald-600 dark:text-emerald-400" /><h2 class="font-bold">{{ __('Classement') }}</h2></div>
                    @if ($leaderboard->isNotEmpty())
                        <ol class="mt-5 space-y-3">
                            @foreach ($leaderboard as $entry)
                                <li wire:key="leaderboard-{{ $loop->index }}" class="flex items-center gap-3 rounded-xl bg-[#f7fbf9] p-3 dark:bg-[#08120f]">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-sm font-black text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300">{{ $entry->competition_rank }}</span>
                                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold">{{ $entry->competition_pseudonym }}</p><p class="truncate text-xs text-[#71877f] dark:text-[#a4b9b1]">{{ $entry->competition_submission_title }}</p></div>
                                    @if ($entry->competition_score !== null)
                                        <span class="shrink-0 text-sm font-bold text-emerald-700 dark:text-emerald-300">{{ rtrim(rtrim(number_format((float) $entry->competition_score, 2, '.', ''), '0'), '.') }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <p class="mt-4 text-sm leading-6 text-[#71877f] dark:text-[#a4b9b1]">{{ __('Le classement sera publié après évaluation des dépôts.') }}</p>
                    @endif
                </section>
            @endif
        </aside>
    </section>
</div>
