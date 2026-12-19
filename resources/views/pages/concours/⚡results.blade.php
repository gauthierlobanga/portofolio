<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\CompetitionReviewRequest;
use App\Models\CompetitionRewardClaim;
use App\Models\Formation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Résultats du concours | GauDev')] #[Layout('layouts::main')] class extends Component
{
    #[Locked]
    public string $announcementId;

    public string $formationId = '';

    public string $mentoringMode = 'online';

    public string $availability = '';

    public string $appealMessage = '';

    public bool $claimSaved = false;

    public bool $appealSaved = false;

    public function mount(Announcement $announcement): void
    {
        abort_unless($announcement->isCompetition() && $announcement->target_audience === 'all' && $announcement->is_active, 404);
        abort_unless($announcement->competition_results_published_at !== null, 404);
        $this->announcementId = (string) $announcement->getKey();
    }

    public function claimReward(): void
    {
        $user = $this->authorizedUser();
        $announcement = $this->announcement();
        [$registration] = $this->registrationContext($user, $announcement);
        abort_unless((int) $registration->competition_rank <= (int) $announcement->competition_max_laureates, 403);
        abort_unless($announcement->competition_reward_claim_deadline === null || $announcement->competition_reward_claim_deadline->isFuture(), 410);
        $validated = $this->validate([
            'formationId' => ['required', 'uuid', 'exists:formations,id'],
            'mentoringMode' => ['required', 'in:online,in_person,hybrid'],
            'availability' => ['nullable', 'string', 'max:2000'],
        ]);
        abort_unless(Formation::query()->whereKey($validated['formationId'])->where('is_active', true)->whereNotNull('published_at')->exists(), 422);

        DB::transaction(function () use ($registration, $user, $announcement, $validated): void {
            AnnouncementRegistration::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();
            $claim = CompetitionRewardClaim::query()
                ->where('announcement_registration_id', $registration->getKey())
                ->lockForUpdate()
                ->first();
            abort_unless($claim === null || $claim->status === 'requested', 409, __('Votre demande de récompense est déjà prise en charge.'));

            if ($claim === null) {
                $claim = CompetitionRewardClaim::query()->create([
                    'announcement_registration_id' => $registration->getKey(),
                    'announcement_id' => $announcement->getKey(),
                    'user_id' => $user->getKey(),
                    'formation_id' => $validated['formationId'],
                    'mentoring_mode' => $validated['mentoringMode'],
                    'availability' => trim((string) ($validated['availability'] ?? '')) ?: null,
                    'status' => 'requested',
                    'requested_at' => now(),
                ]);
            } else {
                $claim->forceFill([
                    'formation_id' => $validated['formationId'],
                    'mentoring_mode' => $validated['mentoringMode'],
                    'availability' => trim((string) ($validated['availability'] ?? '')) ?: null,
                    'requested_at' => now(),
                ])->save();
            }

            if ($claim->meetings()->doesntExist()) {
                $sessionCount = max(0, (int) $announcement->competition_reward_sessions);
                for ($index = 0; $index < $sessionCount; $index++) {
                    $claim->meetings()->create([
                        'modality' => $validated['mentoringMode'],
                        'status' => 'requested',
                    ]);
                }
            }
        });
        $this->claimSaved = true;
    }

    public function requestAppeal(): void
    {
        $user = $this->authorizedUser();
        $announcement = $this->announcement();
        [$registration] = $this->registrationContext($user, $announcement);
        $validated = $this->validate(['appealMessage' => ['required', 'string', 'min:15', 'max:3000']]);
        abort_unless(! $registration->reviewRequests()->where('request_type', 'appeal')->exists(), 409, __('Une demande de révision a déjà été envoyée pour cette copie.'));

        CompetitionReviewRequest::query()->create([
            'announcement_registration_id' => $registration->getKey(),
            'submitted_by' => $user->getKey(),
            'request_type' => 'appeal',
            'message' => trim($validated['appealMessage']),
            'status' => 'pending',
        ]);
        $this->appealSaved = true;
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $announcement = $this->announcement();
        $podium = $announcement->competition_show_leaderboard
            ? $announcement->registrations()
                ->whereNotNull('competition_rank')
                ->whereNotNull('competition_submission_submitted_at')
                ->where('competition_public_consent', true)
                ->whereNotNull('competition_pseudonym')
                ->orderBy('competition_rank')
                ->orderByDesc('competition_score')
                ->limit(3)
                ->get()
            : collect();
        $user = Auth::user();
        $registration = $user instanceof User ? $this->registrationFor($user, $announcement) : null;
        $registration?->loadMissing('competitionRewardCoupon');
        $claim = $registration instanceof AnnouncementRegistration ? $registration->rewardClaim : null;
        $appeal = $registration instanceof AnnouncementRegistration ? $registration->reviewRequests()->where('request_type', 'appeal')->first() : null;
        $winner = $registration instanceof AnnouncementRegistration && $registration->competition_rank !== null
            && $registration->competition_rank <= $announcement->competition_max_laureates;
        $finalist = $registration instanceof AnnouncementRegistration
            && $registration->competition_rank !== null
            && $registration->competition_rank > $announcement->competition_max_laureates
            && $registration->competition_rank <= $announcement->competition_finalist_places;
        $claimOpen = $winner && ($announcement->competition_reward_claim_deadline === null || $announcement->competition_reward_claim_deadline->isFuture());

        if ($claim instanceof CompetitionRewardClaim && $claim->status === 'requested') {
            $this->formationId = (string) ($claim->formation_id ?? '');
            $this->mentoringMode = (string) $claim->mentoring_mode;
            $this->availability = (string) ($claim->availability ?? '');
        }

        return [
            'announcement' => $announcement,
            'podium' => $podium,
            'registration' => $registration,
            'claim' => $claim,
            'appeal' => $appeal,
            'isWinner' => $winner,
            'isFinalist' => $finalist,
            'claimOpen' => $claimOpen,
            'formations' => Formation::query()->where('is_active', true)->whereNotNull('published_at')->orderBy('title')->get(['id', 'title', 'delivery_mode', 'duration']),
            'rubric' => $announcement->competition_rubric ?: [],
            'steps' => $this->rewardSteps($claim, $winner),
        ];
    }

    private function rewardSteps(?CompetitionRewardClaim $claim, bool $winner): array
    {
        return [
            ['title' => __('Résultats publiés'), 'description' => __('Les notes et le classement sont disponibles.'), 'done' => true],
            ['title' => __('Demande de récompense'), 'description' => $winner ? __('Choisissez une formation et vos disponibilités.') : __('Cette étape concerne les lauréats.'), 'done' => $claim !== null],
            ['title' => __('Soutenance orale'), 'description' => __('Un créneau de 5 minutes sera communiqué par e-mail.'), 'done' => $claim?->oral_verified_at !== null],
            ['title' => __('Récompense confirmée'), 'description' => __('La demande est traitée par le formateur.'), 'done' => in_array($claim?->status, ['confirmed', 'completed'], true)],
            ['title' => __('Cours activé et séances planifiées'), 'description' => __('Le cours est ajouté à votre espace de formation.'), 'done' => $claim?->status === 'completed'],
        ];
    }

    private function registrationContext(User $user, Announcement $announcement): array
    {
        $registration = $this->registrationFor($user, $announcement);
        abort_unless(
            $registration instanceof AnnouncementRegistration
                && in_array($registration->payment_status, [AnnouncementRegistration::PAYMENT_FREE, AnnouncementRegistration::PAYMENT_PAID], true)
                && ($registration->user_id === null || (string) $registration->user_id === (string) $user->getKey())
                && mb_strtolower(trim($registration->email)) === mb_strtolower(trim($user->email)),
            403,
        );

        return [$registration];
    }

    private function registrationFor(User $user, Announcement $announcement): ?AnnouncementRegistration
    {
        return $announcement->registrations()
            ->where(fn ($query) => $query->where('user_id', $user->getKey())
                ->orWhere(fn ($guestQuery) => $guestQuery->whereNull('user_id')->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($user->email))])))
            ->latest('created_at')
            ->first();
    }

    private function announcement(): Announcement
    {
        return Announcement::query()->where('event_type', 'competition')->where('target_audience', 'all')
            ->whereNotNull('competition_results_published_at')->whereKey($this->announcementId)->firstOrFail();
    }

    private function authorizedUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        return $user;
    }
};
?>

<div class="competition-interface min-h-dvh bg-[#f4faf8] dark:bg-[#050d0b] text-[#10231c] dark:text-[#e8f2ef]"><header class="border-b border-[#d7e4dd] dark:border-white/10"><div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-6 sm:px-8"><div><a href="{{ route('concours.show', $announcement) }}" wire:navigate class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">← {{ __('Retour au concours') }}</a><h1 class="mt-3 text-3xl font-black sm:text-4xl">{{ __('Résultats') }} : {{ $announcement->title }}</h1><p class="mt-2 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Publiés le') }} {{ $announcement->competition_results_published_at->translatedFormat('d/m/Y') }} · {{ $announcement->registrations()->whereNotNull('competition_submission_submitted_at')->count() }} {{ __('copies corrigées') }}</p></div><a href="{{ route('concours.leaderboard', ['season' => $announcement->competition_season_id]) }}" class="rounded-xl border border-[#d7e4dd] dark:border-white/10 px-4 py-3 font-semibold">{{ __('Voir le classement de la saison') }}</a></div></header>
    <main class="mx-auto grid max-w-7xl gap-6 px-5 py-8 sm:px-8 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-6"><section class="grid gap-4 md:grid-cols-3">@foreach ($podium as $index => $entry)<article @class(['rounded-3xl border p-6 text-center', 'border-emerald-600/35 dark:border-emerald-400/40 bg-emerald-50 dark:bg-emerald-950/25 md:-mt-5' => $entry->competition_rank === 1, 'border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815]' => $entry->competition_rank !== 1])><p class="font-mono text-xs uppercase tracking-[.15em] text-[#64776f] dark:text-[#91a89f]">{{ __(':ranke place', ['ranke' => $entry->competition_rank]) }}</p><div class="mx-auto mt-4 flex size-16 items-center justify-center rounded-full border border-emerald-600/30 dark:border-emerald-400/30 bg-emerald-50 dark:bg-emerald-950/50 text-xl font-bold text-emerald-800 dark:text-emerald-300">{{ substr($entry->publicPseudonym(), -2) }}</div><p class="mt-3 font-bold">{{ $entry->publicPseudonym() }}</p><p class="mt-2 text-3xl font-black">{{ rtrim(rtrim(number_format((float) $entry->competition_score, 2, '.', ''), '0'), '.') }}<span class="ml-1 text-sm text-[#64776f] dark:text-[#91a89f]">pts</span></p><p class="mt-3 rounded-full bg-[#eaf5ef] dark:bg-[#10211b] px-3 py-1.5 text-sm text-emerald-800 dark:text-emerald-300">{{ __('Récompense prévue') }}</p></article>@endforeach</section>

            @if ($registration instanceof AnnouncementRegistration)
                <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6 sm:p-8"><div class="flex flex-wrap items-start justify-between gap-4"><div><p class="font-mono text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ __('Votre résultat') }}</p><h2 class="mt-2 text-2xl font-bold">{{ $registration->publicPseudonym() }}</h2></div><span class="rounded-full border border-emerald-600/30 dark:border-emerald-400/30 px-3 py-1.5 text-sm text-emerald-800 dark:text-emerald-300">{{ $isWinner ? __('Lauréat') : ($isFinalist ? __('Finaliste') : __('Participant')) }}</span></div><div class="mt-6 flex flex-wrap gap-8"><div><p class="text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Classement') }}</p><p class="mt-1 text-3xl font-black">{{ $registration->competition_rank ? $registration->competition_rank.'e' : '—' }} / {{ $announcement->registrations()->whereNotNull('competition_submission_submitted_at')->count() }}</p></div><div><p class="text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Note du jury') }}</p><p class="mt-1 text-3xl font-black">{{ $registration->competition_score ?? '—' }} <span class="text-base text-[#64776f] dark:text-[#91a89f]">/100</span></p></div></div><div class="mt-6 space-y-4">@foreach ($registration->competition_score_breakdown ?? [] as $criterion)<div><div class="flex justify-between gap-4 text-sm"><span>{{ $criterion['label'] }}</span><span class="font-mono">{{ $criterion['score'] }} / {{ $criterion['max_points'] }}</span></div><div class="mt-2 h-2 rounded-full bg-emerald-50 dark:bg-[#15251f]"><div class="h-2 rounded-full bg-emerald-400" style="width: {{ $criterion['max_points'] > 0 ? round($criterion['score'] / $criterion['max_points'] * 100) : 0 }}%"></div></div></div>@endforeach</div>@if ($registration->competition_feedback)<div class="mt-6 rounded-2xl bg-[#eaf5ef] dark:bg-[#10211b] p-5"><p class="font-semibold">{{ __('Commentaire du jury') }}</p><p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $registration->competition_feedback }}</p></div>@endif</section>

                @if ($isFinalist && $registration->competitionRewardCoupon)<section class="rounded-3xl border border-sky-600/20 dark:border-sky-300/20 bg-white dark:bg-[#0c1815] p-6"><h2 class="text-xl font-bold">{{ __('Votre avantage finaliste') }}</h2><p class="mt-2 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Utilisez ce coupon personnel pour obtenir :percent % sur une formation.', ['percent' => $announcement->competition_finalist_discount_percent]) }}</p><p class="mt-4 font-mono text-xl font-bold text-emerald-800 dark:text-emerald-300">{{ $registration->competitionRewardCoupon->code }}</p><p class="mt-2 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Ce coupon est valable une fois et expire 90 jours après sa création.') }}</p></section>@endif
                @if ($isWinner && $claimOpen)
                    <section class="rounded-3xl border border-emerald-600/30 dark:border-emerald-400/30 bg-white dark:bg-[#0c1815] p-6 sm:p-8"><h2 class="text-2xl font-black">{{ __('Réclamez votre récompense') }}</h2><p class="mt-2 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('À demander avant le') }} {{ $announcement->competition_reward_claim_deadline?->translatedFormat('d/m/Y') }}</p>@if ($claimSaved)<p role="status" class="mt-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 p-3 text-emerald-800 dark:text-emerald-200">{{ __('Votre demande a été envoyée au formateur.') }}</p>@endif<form wire:submit="claimReward" class="mt-6 space-y-5"><fieldset><legend class="font-semibold">1. {{ __('Choisissez votre cours offert') }}</legend><div class="mt-3 space-y-2">@foreach ($formations as $formation)<label class="flex cursor-pointer items-center gap-3 rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-4 has-[:checked]:border-emerald-600/40 dark:border-emerald-400/50"><input type="radio" wire:model="formationId" value="{{ $formation->id }}" class="size-4 accent-emerald-400" /><span><strong>{{ $formation->title }}</strong><small class="mt-1 block text-[#64776f] dark:text-[#91a89f]">{{ $formation->duration ?? __('Formation en ligne') }}</small></span></label>@endforeach</div>@error('formationId')<p class="mt-2 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror</fieldset><fieldset><legend class="font-semibold">2. {{ __('Choisissez votre mode d’encadrement') }}</legend><div class="mt-3 grid gap-2 sm:grid-cols-3">@foreach (['online' => __('Séances en ligne'), 'in_person' => __('Présentiel'), 'hybrid' => __('Un mélange des deux')] as $key => $label)<label class="flex cursor-pointer items-center gap-2 rounded-xl border border-[#d7e4dd] dark:border-white/10 p-3 has-[:checked]:border-emerald-600/40 dark:border-emerald-400/50"><input type="radio" wire:model="mentoringMode" value="{{ $key }}" class="accent-emerald-400" />{{ $label }}</label>@endforeach</div></fieldset><label class="block font-semibold">3. {{ __('Vos disponibilités (facultatif)') }}<textarea wire:model="availability" rows="3" maxlength="2000" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-4 text-[#10231c] dark:text-white"></textarea></label><p class="rounded-xl border border-sky-600/20 dark:border-sky-300/20 bg-sky-50 dark:bg-sky-950/25 p-4 text-sm leading-6 text-sky-900 dark:text-sky-100">{{ __('Une soutenance orale de 5 minutes peut vérifier que le travail est bien le vôtre. Le créneau sera communiqué par e-mail.') }}</p><button class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-5 py-3 font-bold text-white dark:text-[#032016]">{{ __('Réclamer ma récompense') }}</button></form></section>
                @elseif ($claim)<section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h2 class="text-xl font-bold">{{ __('Suivi de la récompense') }}</h2><p class="mt-2 text-[#566b62] dark:text-[#a4b9b1]">{{ $claim->status }} · {{ $claim->formation?->title }}</p></section>@endif

                @if ($appeal)<section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h2 class="font-bold">{{ __('Votre demande de révision') }}</h2><p class="mt-2 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $appeal->status }} · {{ $appeal->message }}</p>@if ($appeal->response)<p class="mt-3 rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-3 text-sm">{{ $appeal->response }}</p>@endif</section>@elseif ($registration->competition_score !== null)<section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h2 class="text-xl font-bold">{{ __('Un doute sur votre note ?') }}</h2><form wire:submit="requestAppeal" class="mt-4 space-y-3"><textarea wire:model="appealMessage" required minlength="15" maxlength="3000" rows="3" placeholder="{{ __('Expliquez les critères que vous souhaitez faire réexaminer…') }}" class="w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3 text-[#10231c] dark:text-white"></textarea>@error('appealMessage')<p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror@if ($appealSaved)<p role="status" class="text-sm text-emerald-800 dark:text-emerald-300">{{ __('Votre demande a été transmise au jury.') }}</p>@endif<button class="rounded-xl border border-emerald-600/30 dark:border-emerald-300/30 px-4 py-2.5 font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Demander une révision') }}</button></form></section>@endif
            @else
                <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h2 class="text-xl font-bold">{{ __('Résultats publiés') }}</h2><p class="mt-2 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Le classement et les copies des candidats sont masqués. Connectez-vous avec l’adresse utilisée lors de votre inscription pour consulter votre résultat.') }}</p></section>
            @endif
        </div>

        <aside class="space-y-5"><section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h2 class="font-mono text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ __('Étapes de votre récompense') }}</h2><ol class="mt-5 space-y-5">@foreach ($steps as $step)<li class="flex gap-3"><span @class(['mt-1 size-3 shrink-0 rounded-full border', 'border-emerald-400 bg-emerald-400' => $step['done'], 'border-[#334840]' => ! $step['done']])></span><span><strong>{{ $step['title'] }}</strong><small class="mt-1 block leading-5 text-[#64776f] dark:text-[#91a89f]">{{ $step['description'] }}</small></span></li>@endforeach</ol></section><section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h2 class="font-bold">{{ __('Solutions commentées') }}</h2><p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Comparez votre copie avec les notes et commentaires publiés par le jury.') }}</p><a href="{{ route('concours.show', $announcement) }}#reglement" class="mt-3 inline-flex font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Revoir le règlement →') }}</a></section></aside>
    </main>
</div>
