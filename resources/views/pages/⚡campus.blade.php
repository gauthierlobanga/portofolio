<?php

use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Espace Campus')] #[Layout('layouts::app.sidebar')] class extends Component
{
    public string $university = '';

    public string $faculty = '';

    public string $program = '';

    public string $promotion = '';

    public string $campusEmail = '';

    public string $semesterGoal = '';

    public bool $consent = false;

    public bool $saved = false;

    public function mount(): void
    {
        $user = $this->authorizedUser();
        $this->university = (string) ($user->campus_university ?? '');
        $this->faculty = (string) ($user->campus_faculty ?? '');
        $this->program = (string) ($user->campus_program ?? '');
        $this->promotion = (string) ($user->campus_promotion ?? '');
        $this->campusEmail = (string) ($user->campus_email ?? '');
        $this->semesterGoal = (string) ($user->campus_semester_goal ?? '');
        $this->consent = $user->campus_consent_at !== null;
    }

    public function saveApplication(): void
    {
        $user = $this->authorizedUser();
        $validated = $this->validate([
            'university' => ['required', 'string', 'max:180'],
            'faculty' => ['required', 'string', 'max:180'],
            'program' => ['required', 'string', 'max:180'],
            'promotion' => ['required', 'string', 'max:80'],
            'campusEmail' => ['nullable', 'email:rfc', 'max:255'],
            'semesterGoal' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => __('Veuillez confirmer que ces informations peuvent être utilisées pour vérifier votre accès Campus.'),
        ]);

        $values = [
            'campus_university' => Str::squish($validated['university']),
            'campus_faculty' => Str::squish($validated['faculty']),
            'campus_program' => Str::squish($validated['program']),
            'campus_promotion' => Str::squish($validated['promotion']),
            'campus_email' => filled($validated['campusEmail'] ?? null) ? Str::lower(trim($validated['campusEmail'])) : null,
        ];

        $identityChanged = false;

        foreach ($values as $field => $value) {
            if ((string) ($user->{$field} ?? '') !== (string) ($value ?? '')) {
                $identityChanged = true;
                break;
            }
        }

        $campusStatus = $user->campus_status;

        if ($identityChanged || ! in_array($campusStatus, ['pending', 'verified'], true)) {
            $campusStatus = 'pending';
        }

        $user->forceFill([
            ...$values,
            'campus_semester_goal' => Str::squish((string) ($validated['semesterGoal'] ?? '')),
            'campus_status' => $campusStatus,
            'campus_consent_at' => now(),
            'campus_verified_at' => $campusStatus === 'verified' ? $user->campus_verified_at : null,
        ])->save();

        $this->saved = true;
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['university', 'faculty', 'program', 'promotion', 'campusEmail', 'semesterGoal', 'consent'], true)) {
            $this->saved = false;
        }
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $user = $this->authorizedUser();

        return [
            'campusStatusLabel' => User::campusStatuses()[$user->campus_status ?? 'not_requested'] ?? __('Aucune demande'),
            'campusIsVerified' => $user->isCampusVerified(),
        ];
    }

    private function authorizedUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        return $user;
    }
};
?>

<div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
    <header class="relative isolate overflow-hidden rounded-3xl border border-emerald-700/15 bg-white p-6 shadow-sm dark:border-emerald-300/15 dark:bg-[#0c1815] sm:p-9">
        <div aria-hidden="true" class="pointer-events-none absolute -right-20 -top-28 -z-10 size-80 rounded-full border-[36px] border-emerald-500/10"></div>
        <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400"><flux:icon.academic-cap class="size-4" />{{ __('Espace privé des étudiants') }}</p>
                <h1 class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">{{ __('Espace Campus') }}</h1>
                <p class="mt-3 text-base leading-7 text-[#597068] dark:text-[#a4b9b1]">{{ __('Faites vérifier votre statut étudiant et partagez un objectif pour le semestre. Votre établissement et vos objectifs restent visibles uniquement par l’équipe de vérification.') }}</p>
            </div>
            <div @class([
                'inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold',
                'border-emerald-600/20 bg-emerald-50 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-950/50 dark:text-emerald-300' => $campusIsVerified,
                'border-amber-600/20 bg-amber-50 text-amber-900 dark:border-amber-400/20 dark:bg-amber-950/40 dark:text-amber-200' => ! $campusIsVerified,
            ])>
                <flux:icon :name="$campusIsVerified ? 'check-badge' : 'clock'" class="size-5" />
                {{ $campusStatusLabel }}
            </div>
        </div>
    </header>

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="rounded-3xl border border-[#dce9e4] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
            <div>
                <h2 class="text-xl font-bold">{{ __('Votre profil étudiant') }}</h2>
                <p class="mt-1 text-sm text-[#71877f] dark:text-[#a4b9b1]">{{ __('Tous les champs marqués sont requis pour traiter votre demande.') }}</p>
            </div>

            @if ($saved)
                <div role="status" class="mt-5 flex items-start gap-3 rounded-xl border border-emerald-600/20 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/40 dark:text-emerald-200">
                    <flux:icon.check-circle class="mt-0.5 size-5 shrink-0" />
                    <span>{{ __('Votre demande Campus a été enregistrée. Le statut sera actualisé après vérification.') }}</span>
                </div>
            @endif

            <form wire:submit="saveApplication" class="mt-6 space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="campus-university" class="mb-2 block text-sm font-semibold">{{ __('Établissement') }}</label>
                        <input id="campus-university" type="text" wire:model="university" autocomplete="organization" maxlength="180" required class="w-full rounded-xl border border-[#d4e3dd] bg-white px-4 py-3 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#243b34] dark:bg-[#08120f] dark:text-white" />
                        @error('university') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="campus-faculty" class="mb-2 block text-sm font-semibold">{{ __('Faculté') }}</label>
                        <input id="campus-faculty" type="text" wire:model="faculty" maxlength="180" required class="w-full rounded-xl border border-[#d4e3dd] bg-white px-4 py-3 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#243b34] dark:bg-[#08120f] dark:text-white" />
                        @error('faculty') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="campus-program" class="mb-2 block text-sm font-semibold">{{ __('Filière ou programme') }}</label>
                        <input id="campus-program" type="text" wire:model="program" maxlength="180" required class="w-full rounded-xl border border-[#d4e3dd] bg-white px-4 py-3 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#243b34] dark:bg-[#08120f] dark:text-white" />
                        @error('program') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="campus-promotion" class="mb-2 block text-sm font-semibold">{{ __('Promotion ou année académique') }}</label>
                        <input id="campus-promotion" type="text" wire:model="promotion" maxlength="80" placeholder="{{ __('Ex. 2026–2027, L2') }}" required class="w-full rounded-xl border border-[#d4e3dd] bg-white px-4 py-3 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#243b34] dark:bg-[#08120f] dark:text-white" />
                        @error('promotion') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="campus-email" class="mb-2 block text-sm font-semibold">{{ __('E-mail étudiant') }} <span class="font-normal text-[#71877f]">{{ __('(facultatif)') }}</span></label>
                        <input id="campus-email" type="email" wire:model="campusEmail" autocomplete="email" maxlength="255" placeholder="{{ __('vous@universite.cd') }}" class="w-full rounded-xl border border-[#d4e3dd] bg-white px-4 py-3 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#243b34] dark:bg-[#08120f] dark:text-white" />
                        @error('campusEmail') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="campus-goal" class="mb-2 block text-sm font-semibold">{{ __('Mon objectif pour ce semestre') }} <span class="font-normal text-[#71877f]">{{ __('(facultatif)') }}</span></label>
                        <textarea id="campus-goal" wire:model="semesterGoal" rows="3" maxlength="1000" placeholder="{{ __('Ex. Terminer mon premier projet Laravel en équipe…') }}" class="w-full resize-y rounded-xl border border-[#d4e3dd] bg-white px-4 py-3 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#243b34] dark:bg-[#08120f] dark:text-white"></textarea>
                        @error('semesterGoal') <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="rounded-2xl border border-[#e2eee9] bg-[#f7fbf9] p-4 dark:border-[#1a332c] dark:bg-[#08120f]">
                    <label for="campus-consent" class="flex cursor-pointer items-start gap-3 text-sm leading-6">
                        <input id="campus-consent" type="checkbox" wire:model="consent" class="mt-1 size-4 rounded border-[#9bb4aa] text-emerald-600 focus:ring-emerald-500" />
                        <span>{{ __('J’accepte que l’équipe GauDev utilise ces informations pour vérifier mon statut étudiant et gérer mon accès Campus.') }}</span>
                    </label>
                    @error('consent') <p class="mt-2 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                    <p class="mt-3 pl-7 text-xs leading-5 text-[#71877f] dark:text-[#8ca39a]">{{ __('Nous ne demandons ni relevé de notes, ni numéro étudiant, ni copie de pièce d’identité. Les informations de Campus ne sont pas affichées sur votre profil public.') }}</p>
                </div>

                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3.5 font-bold text-white transition hover:bg-emerald-500 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/30 disabled:cursor-wait disabled:opacity-70 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400 sm:w-auto" wire:loading.attr="disabled">
                    <flux:icon.paper-airplane wire:loading.remove wire:target="saveApplication" class="size-4" />
                    <flux:icon.arrow-path wire:loading wire:target="saveApplication" class="size-4 animate-spin" />
                    {{ __('Enregistrer ma demande') }}
                </button>
            </form>
        </section>

        <aside class="space-y-5">
            <section class="rounded-3xl border border-[#dce9e4] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815]">
                <div class="flex size-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300"><flux:icon.shield-check class="size-6" /></div>
                <h2 class="mt-4 text-lg font-bold">{{ __('Vérification manuelle') }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#597068] dark:text-[#a4b9b1]">{{ __('Un membre de l’équipe examinera votre demande et mettra à jour son statut dans votre espace.') }}</p>
            </section>

            <section class="rounded-3xl border border-[#dce9e4] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815]">
                <div class="flex size-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300"><flux:icon.user-group class="size-6" /></div>
                <h2 class="mt-4 text-lg font-bold">{{ __('Apprendre ensemble') }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#597068] dark:text-[#a4b9b1]">{{ __('Le statut Campus vous donne accès aux initiatives étudiantes lorsqu’elles seront proposées. Vos informations scolaires restent privées.') }}</p>
                <a href="{{ route('concours.index') }}" wire:navigate class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Découvrir les concours') }}<flux:icon.arrow-right class="size-4" /></a>
                <a href="{{ route('support') }}" wire:navigate class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Contacter l’équipe GauDev') }}<flux:icon.arrow-right class="size-4" /></a>
            </section>
        </aside>
    </div>
</div>
