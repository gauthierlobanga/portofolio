<?php

use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::main')] #[Title('Profil apprenant')] class extends Component
{
    #[Locked]
    public string $learnerId;

    #[Locked]
    public string $learnerName;

    #[Locked]
    public ?string $learnerAvatar = null;

    #[Locked]
    public string $memberSince = '';

    public function mount(User $user): void
    {
        abort_unless($user->public_learning_profile && $user->is_active && $user->email_verified_at !== null, 404);

        $this->learnerId = (string) $user->getKey();
        $this->learnerName = $user->name;
        $this->learnerAvatar = $user->hasMedia('avatar') ? $user->getFirstMediaUrl('avatar', 'medium') : null;
        $this->memberSince = $user->created_at?->translatedFormat('M Y') ?? '';
    }

    public function rendering(View $view): void
    {
        $person = [
            '@type' => 'Person',
            'name' => $this->learnerName,
            'url' => route('learners.show', $this->learnerId),
        ];

        if ($this->learnerAvatar !== null) {
            $person['image'] = $this->learnerAvatar;
        }

        $view->layoutData([
            'title' => __('Profil de :name', ['name' => $this->learnerName]),
            'seoDescription' => __('Découvrez le parcours public de :name sur GauDev.', ['name' => $this->learnerName]),
            'seoType' => 'profile',
            'seoUrl' => route('learners.show', $this->learnerId),
            'seoImage' => $this->learnerAvatar,
            'schema' => [
                '@context' => 'https://schema.org',
                '@type' => 'ProfilePage',
                'mainEntity' => $person,
            ],
        ]);
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $learnerId = $this->learnerId;
        $learner = User::query()
            ->whereKey($learnerId)
            ->where('public_learning_profile', true)
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->with([
                'media',
                'formationRegistrations' => function (HasMany $registrations) use ($learnerId): void {
                    $registrations
                        ->withActiveAccess()
                        ->whereHas('formation', fn (Builder $formation): Builder => $formation->published())
                        ->with([
                            'certificate',
                            'formation' => function (BelongsTo $formation): void {
                                $formation->select(['id', 'title', 'slug', 'subtitle'])
                                    ->withCount([
                                        'modules as active_modules_count' => fn (Builder $m): Builder => $m->where('is_active', true),
                                    ]);
                            },
                            'formation.modules' => function (HasMany $modules) use ($learnerId): void {
                                $modules
                                    ->where('is_active', true)
                                    ->without('projects')
                                    ->with('skills:id,name')
                                    ->withCount([
                                        'userProgress as completed_by_learner_count' => fn (Builder $progress): Builder => $progress
                                            ->where('user_id', $learnerId)
                                            ->where('status', 'completed'),
                                    ]);
                            },
                        ])
                        ->latest();
                },
                'pinnedProjects' => function (BelongsToMany $projects): void {
                    $projects
                        ->active()
                        ->with(['media', 'skills:id,name'])
                        ->withCount('stars')
                        ->orderByPivot('position');
                },
            ])
            ->firstOrFail();

        $registrations = $learner->formationRegistrations;
        $pinnedProjects = $learner->pinnedProjects;
        $formationSkills = $registrations->flatMap(
            fn (FormationRegistration $registration): Collection => $registration->formation?->modules
                ->flatMap(fn (FormationModule $module): Collection => $module->skills)
                ?? collect(),
        );
        $skills = $formationSkills
            ->merge($pinnedProjects->flatMap(fn (Project $project): Collection => $project->skills))
            ->unique('id')
            ->sortBy(fn (Skill $skill): string => Str::lower((string) $skill->localized('name')))
            ->take(18)
            ->values();

        $certificates = $registrations
            ->map(fn (FormationRegistration $registration) => $registration->certificate)
            ->filter(fn ($certificate): bool => $certificate !== null && $certificate->published_at !== null && $certificate->revoked_at === null)
            ->values();

        return [
            'learner' => $learner,
            'registrations' => $registrations,
            'certificates' => $certificates,
            'pinnedProjects' => $pinnedProjects,
            'skills' => $skills,
        ];
    }
}; ?>

<main class="min-h-screen min-w-0 bg-white text-zinc-800 dark:bg-zinc-950 dark:text-zinc-200">
    <section class="border-b border-emerald-950/10 bg-slate-50 dark:border-zinc-800 dark:bg-zinc-950">
        <div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            <nav class="mb-7 flex flex-wrap items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400" aria-label="{{ __('Fil d’Ariane') }}">
                <a href="{{ route('learners.index') }}" wire:navigate class="rounded-sm underline-offset-4 hover:text-emerald-700 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400">{{ __('Apprenants') }}</a>
                <flux:icon.chevron-right class="size-4" aria-hidden="true" />
                <span class="min-w-0 break-words font-medium text-zinc-800 dark:text-zinc-200" aria-current="page">{{ $learner->name }}</span>
            </nav>

            <div class="flex min-w-0 flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-center gap-4 sm:gap-6">
                    <x-user-avatar :user="$learner" size="size-20 sm:size-24" shape="rounded-2xl" class="ring-1 ring-zinc-200 dark:ring-zinc-700" />
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.15em] text-emerald-800 dark:text-emerald-300">
                            {{ $learner->canAccessTrainerDashboard() ? __('Profil Formateur & Membre') : __('Profil public apprenant') }}
                        </p>
                        <h1 class="mt-2 break-words text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">{{ $learner->name }}</h1>
                        <p class="mt-1 text-sm font-medium text-emerald-700 dark:text-emerald-400">
                            {{ filled($learner->professional_title) ? $learner->professional_title : __('Apprenant GauDev') }}
                            @if ($memberSince !== '') <span aria-hidden="true">·</span> {{ __('Membre depuis :date', ['date' => $memberSince]) }}@endif
                        </p>
                        @if (filled($learner->bio))
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $learner->bio }}</p>
                        @endif
                        @php
                            $socialLinks = $learner->safeSocialLinks();
                        @endphp
                        @if ($socialLinks !== [])
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($socialLinks as $platform => $url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 hover:border-emerald-500 hover:text-emerald-800 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                                        <flux:icon.globe-alt class="size-3.5" /> {{ ucfirst($platform) }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
                <a href="{{ route('learners.index') }}" wire:navigate class="inline-flex min-h-11 max-w-full items-center justify-center gap-2 self-start rounded-xl border border-zinc-300 bg-white px-4 py-2.5 text-center text-sm font-semibold text-zinc-800 hover:border-emerald-600 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:border-emerald-500 dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400 sm:self-center">
                    <flux:icon.arrow-left class="size-4" /> {{ __('Retour à la communauté') }}
                </a>
            </div>
        </div>
    </section>

    <div class="mx-auto grid w-full max-w-6xl min-w-0 gap-5 px-4 py-7 sm:px-6 sm:py-10 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,0.75fr)] lg:gap-7 lg:px-8">
        <section class="min-w-0 space-y-5" aria-label="{{ __('Parcours public') }}">
            @if ($certificates->isNotEmpty())
                <article class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900/60 sm:p-6">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Certifications vérifiées') }}</p>
                            <h2 class="mt-1 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Certificats obtenus') }}</h2>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">{{ $certificates->count() }}</span>
                    </div>
                    <ul class="mt-4 space-y-3">
                        @foreach ($certificates as $certificate)
                            <li wire:key="public-profile-cert-{{ $certificate->getKey() }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-500/20 bg-emerald-50/40 p-3.5 dark:bg-emerald-950/20">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                        <flux:icon.check-badge class="size-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-zinc-950 dark:text-white">{{ $certificate->formation?->localized('title') }}</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">N° {{ $certificate->certificate_number }}@if ($certificate->issued_at) · {{ $certificate->issued_at->translatedFormat('d M Y') }}@endif</p>
                                    </div>
                                </div>
                                <a href="{{ route('formations.certificates.show', $certificate->certificate_number) }}" wire:navigate
                                    class="inline-flex items-center gap-1 rounded-lg border border-emerald-500/30 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 dark:bg-zinc-900 dark:text-emerald-300">
                                    {{ __('Vérifier') }} <flux:icon.arrow-up-right class="size-3.5" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endif

            <article class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900/60 sm:p-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Parcours de formation') }}</p>
                        <h2 class="mt-1 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Formations suivies') }}</h2>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">{{ trans_choice(':count formation|:count formations', $registrations->count(), ['count' => $registrations->count()]) }}</span>
                </div>

                @if ($registrations->isNotEmpty())
                    <ul class="mt-5 divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach ($registrations as $registration)
                            @if ($registration->formation)
                                <li wire:key="public-profile-formation-{{ $registration->getKey() }}" class="py-4 first:pt-0 last:pb-0">
                                    <a href="{{ route('formations.show', $registration->formation) }}" wire:navigate class="group flex min-w-0 items-start gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:focus-visible:ring-emerald-400">
                                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300"><flux:icon.academic-cap class="size-5" /></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block break-words text-sm font-semibold text-zinc-900 group-hover:text-emerald-800 dark:text-zinc-100 dark:group-hover:text-emerald-300">{{ $registration->formation->localized('title') }}</span>
                                            @if (filled($registration->formation->subtitle))
                                                <span class="mt-1 block break-words text-sm leading-5 text-zinc-600 dark:text-zinc-400">{{ $registration->formation->subtitle }}</span>
                                            @endif
                                            @php
                                                $activeModules = $registration->formation->modules->count();
                                                $doneModules = $registration->formation->modules->filter(fn ($m): bool => (int) ($m->completed_by_learner_count ?? 0) > 0)->count();
                                                $pct = $activeModules > 0 ? min(100, (int) round(($doneModules / $activeModules) * 100)) : 0;
                                            @endphp
                                            @if ($activeModules > 0)
                                                <span class="mt-2 inline-flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                                                    <span class="rounded-full px-2 py-0.5 font-semibold {{ $pct >= 100 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' }}">
                                                        {{ $pct >= 100 ? __('Formation terminée') : $pct.'%' }}
                                                    </span>
                                                    <span>{{ $doneModules }}/{{ $activeModules }} modules</span>
                                                </span>
                                            @endif
                                        </span>
                                        <flux:icon.arrow-up-right class="mt-1 size-4 shrink-0 text-zinc-400 group-hover:text-emerald-700 dark:group-hover:text-emerald-300" />
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <p class="mt-4 rounded-xl border border-dashed border-zinc-300 px-4 py-6 text-sm leading-6 text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">{{ __('Aucune formation publique pour le moment.') }}</p>
                @endif
            </article>

            @if ($certificates->isNotEmpty())
                <article class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900/60 sm:p-6">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Certifications vérifiées') }}</p>
                            <h2 class="mt-1 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Certificats obtenus') }}</h2>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">{{ $certificates->count() }}</span>
                    </div>
                    <ul class="mt-4 space-y-3">
                        @foreach ($certificates as $certificate)
                            <li wire:key="public-profile-cert-{{ $certificate->getKey() }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-500/20 bg-emerald-50/40 p-3.5 dark:bg-emerald-950/20">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                        <flux:icon.check-badge class="size-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-zinc-950 dark:text-white">{{ $certificate->formation?->localized('title') }}</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">N° {{ $certificate->certificate_number }}@if ($certificate->issued_at) · {{ $certificate->issued_at->translatedFormat('d M Y') }}@endif</p>
                                    </div>
                                </div>
                                <a href="{{ route('formations.certificates.show', $certificate->certificate_number) }}" wire:navigate
                                    class="inline-flex items-center gap-1 rounded-lg border border-emerald-500/30 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 dark:bg-zinc-900 dark:text-emerald-300">
                                    {{ __('Vérifier') }} <flux:icon.arrow-up-right class="size-3.5" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endif

            <article class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900/60 sm:p-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Savoir-faire') }}</p>
                    <h2 class="mt-1 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Compétences du parcours') }}</h2>
                </div>
                @if ($skills->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-2" aria-label="{{ __('Compétences associées aux formations et projets publics') }}">
                        @foreach ($skills as $skill)
                            <li wire:key="public-profile-skill-{{ $skill->getKey() }}" class="max-w-full rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-sm font-medium text-emerald-950 dark:border-emerald-900/70 dark:bg-emerald-950/30 dark:text-emerald-200">{{ $skill->localized('name') }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-4 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Les compétences apparaîtront avec les formations et projets publics.') }}</p>
                @endif
            </article>
        </section>

        <aside class="min-w-0 space-y-5" aria-label="{{ __('Projets épinglés et informations publiques') }}">
            <article class="grid grid-cols-2 gap-3 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900/60 sm:p-5">
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-zinc-950/70">
                    <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Formations') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ $registrations->count() }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-zinc-950/70">
                    <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Projets épinglés') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-zinc-950 dark:text-white">{{ $pinnedProjects->count() }}</p>
                </div>
            </article>

            @if ($certificates->isNotEmpty())
                <article class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900/60 sm:p-6">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Certifications vérifiées') }}</p>
                            <h2 class="mt-1 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Certificats obtenus') }}</h2>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">{{ $certificates->count() }}</span>
                    </div>
                    <ul class="mt-4 space-y-3">
                        @foreach ($certificates as $certificate)
                            <li wire:key="public-profile-cert-{{ $certificate->getKey() }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-500/20 bg-emerald-50/40 p-3.5 dark:bg-emerald-950/20">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                        <flux:icon.check-badge class="size-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-zinc-950 dark:text-white">{{ $certificate->formation?->localized('title') }}</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">N° {{ $certificate->certificate_number }}@if ($certificate->issued_at) · {{ $certificate->issued_at->translatedFormat('d M Y') }}@endif</p>
                                    </div>
                                </div>
                                <a href="{{ route('formations.certificates.show', $certificate->certificate_number) }}" wire:navigate
                                    class="inline-flex items-center gap-1 rounded-lg border border-emerald-500/30 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 dark:bg-zinc-900 dark:text-emerald-300">
                                    {{ __('Vérifier') }} <flux:icon.arrow-up-right class="size-3.5" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endif

            <article class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900/60 sm:p-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Sélection du profil') }}</p>
                    <h2 class="mt-1 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Projets épinglés') }}</h2>
                </div>
                @if ($pinnedProjects->isNotEmpty())
                    <ul class="mt-4 space-y-3">
                        @foreach ($pinnedProjects as $project)
                            <li wire:key="public-profile-project-{{ $project->getKey() }}" class="min-w-0 rounded-xl border border-zinc-200 bg-slate-50 p-4 dark:border-zinc-800 dark:bg-zinc-950/70">
                                <a href="{{ route('projects.show', $project) }}" wire:navigate class="group flex min-w-0 items-start justify-between gap-3 rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:focus-visible:ring-emerald-400">
                                    <span class="min-w-0 break-words text-sm font-semibold leading-5 text-zinc-900 group-hover:text-emerald-800 dark:text-zinc-100 dark:group-hover:text-emerald-300">{{ $project->localized('title') }}</span>
                                    <span class="inline-flex shrink-0 items-center gap-1 text-xs font-medium text-amber-700 dark:text-amber-300"><flux:icon.star class="size-3.5 fill-current" /> {{ number_format((int) $project->stars_count) }}</span>
                                </a>
                                <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $project->localizedPlainText('excerpt', 180) ?: $project->localizedPlainText('content', 180) }}</p>
                                @if ($project->skills->isNotEmpty())
                                    <ul class="mt-3 flex flex-wrap gap-1.5" aria-label="{{ __('Compétences du projet') }}">
                                        @foreach ($project->skills->take(4) as $skill)
                                            <li wire:key="public-project-{{ $project->getKey() }}-skill-{{ $skill->getKey() }}" class="rounded-full bg-white px-2 py-1 text-xs text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">{{ $skill->localized('name') }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-4 rounded-xl border border-dashed border-zinc-300 px-4 py-6 text-sm leading-6 text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">{{ __('Aucun projet épinglé sur ce profil.') }}</p>
                @endif
            </article>

            <p class="rounded-xl border border-zinc-200 bg-slate-50 px-4 py-3 text-xs leading-5 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900/60 dark:text-zinc-400">{{ __('Seuls les éléments choisis pour ce profil public apparaissent ici. Les coordonnées et les résultats d’évaluation restent privés.') }}</p>
        </aside>
    </div>
</main>
