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

new #[Layout('layouts::main')] #[Title('Profil apprenant')] class extends Component {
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
                        ->whereHas('formation', fn(Builder $formation): Builder => $formation->published())
                        ->with([
                            'certificate',
                            'formation' => function (BelongsTo $formation): void {
                                $formation->select(['id', 'title', 'slug', 'subtitle'])->withCount([
                                    'modules as active_modules_count' => fn(Builder $m): Builder => $m->where('is_active', true),
                                ]);
                            },
                            'formation.modules' => function (HasMany $modules) use ($learnerId): void {
                                $modules
                                    ->where('is_active', true)
                                    ->without('projects')
                                    ->with('skills:id,name')
                                    ->withCount([
                                        'userProgress as completed_by_learner_count' => fn(Builder $progress): Builder => $progress->where('user_id', $learnerId)->where('status', 'completed'),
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
        $formationSkills = $registrations->flatMap(fn(FormationRegistration $registration): Collection => $registration->formation?->modules->flatMap(fn(FormationModule $module): Collection => $module->skills) ?? collect());
        $skills = $formationSkills->merge($pinnedProjects->flatMap(fn(Project $project): Collection => $project->skills))->unique('id')->sortBy(fn(Skill $skill): string => Str::lower((string) $skill->localized('name')))->take(18)->values();

        $certificates = $registrations->map(fn(FormationRegistration $registration) => $registration->certificate)->filter(fn($certificate): bool => $certificate !== null && $certificate->published_at !== null && $certificate->revoked_at === null)->values();

        $formationPercentages = $registrations
            ->filter(fn (FormationRegistration $registration): bool => $registration->formation !== null && $registration->formation->modules->isNotEmpty())
            ->map(function (FormationRegistration $registration): int {
                $total = $registration->formation->modules->count();
                $done = $registration->formation->modules->filter(fn (FormationModule $module): bool => (int) ($module->completed_by_learner_count ?? 0) > 0)->count();

                return min(100, (int) round(($done / $total) * 100));
            });

        $averageProgress = $formationPercentages->isNotEmpty() ? (int) round($formationPercentages->avg()) : 0;
        $completedFormationsCount = $formationPercentages->filter(fn (int $pct): bool => $pct >= 100)->count();

        return [
            'learner' => $learner,
            'registrations' => $registrations,
            'certificates' => $certificates,
            'pinnedProjects' => $pinnedProjects,
            'skills' => $skills,
            'averageProgress' => $averageProgress,
            'completedFormationsCount' => $completedFormationsCount,
        ];
    }
}; ?>

<main class="min-h-screen min-w-0 bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]"
    x-data="{
        activeSection: 'all',
        copiedProfileUrl: false,
        copiedCertificate: null,
        copyText(value, target) {
            if (!navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(value);
            if (target === 'profile') {
                this.copiedProfileUrl = true;
                setTimeout(() => { this.copiedProfileUrl = false; }, 2200);
            } else {
                this.copiedCertificate = target;
                setTimeout(() => { if (this.copiedCertificate === target) { this.copiedCertificate = null; } }, 2200);
            }
        }
    }">
    {{-- Coursera-style Credential Profile Header --}}
    <section class="border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
        <div class="mx-auto w-full max-w-6xl px-4 py-7 sm:px-6 sm:py-10 lg:px-8">
            <nav class="mb-6 flex flex-wrap items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]"
                aria-label="{{ __('Fil d’Ariane') }}">
                <a href="{{ route('learners.index') }}" wire:navigate
                    class="rounded-xs transition-colors hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400">
                    {{ __('Apprenants') }}
                </a>
                <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                <span class="min-w-0 break-words font-semibold text-[#0b1f1a] dark:text-white" aria-current="page">
                    {{ $learner->name }}
                </span>
            </nav>

            <div class="flex min-w-0 flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
                <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-start sm:gap-6">
                    <x-user-avatar :user="$learner" size="size-20 sm:size-24" shape="rounded-sm"
                        class="shrink-0 ring-1 ring-emerald-950/10 dark:ring-white/15" />

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/25 bg-emerald-500/[0.08] px-2 py-0.5 text-[0.7rem] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/25 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <flux:icon.shield-check class="size-3.5" />
                                {{ $learner->canAccessTrainerDashboard() ? __('Formateur & Membre vérifié') : __('Profil public vérifié') }}
                            </span>

                            @if ($certificates->isNotEmpty())
                                <span
                                    class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/20 bg-emerald-600 px-2 py-0.5 text-[0.7rem] font-semibold uppercase tracking-[0.08em] text-white dark:border-emerald-400/20 dark:bg-emerald-500 dark:text-[#05120d]">
                                    <flux:icon.check-badge class="size-3.5" />
                                    {{ __('Certifié GauDev') }}
                                </span>
                            @endif

                            @if ($learner->isCampusVerified())
                                <span
                                    class="inline-flex items-center gap-1 rounded-xs border border-emerald-950/[0.1] bg-[#f4faf8] px-2 py-0.5 text-[0.7rem] font-medium text-[#3d5c50] dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
                                    <flux:icon.academic-cap class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                    {{ __('Parcours Campus') }}
                                </span>
                            @endif
                        </div>

                        <h1
                            class="mt-2.5 break-words text-2xl font-semibold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">
                            {{ $learner->name }}
                        </h1>

                        <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-medium text-emerald-700 dark:text-emerald-400">
                            <span>{{ filled($learner->professional_title) ? $learner->professional_title : __('Apprenant GauDev') }}</span>
                            @if ($memberSince !== '')
                                <span aria-hidden="true" class="text-[#8ba69c] dark:text-[#5c786e]">·</span>
                                <span class="text-[#5c7d71] dark:text-[#8ea99e]">
                                    {{ __('Membre depuis :date', ['date' => $memberSince]) }}
                                </span>
                            @endif
                        </p>

                        @if (filled($learner->bio))
                            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                {{ $learner->bio }}
                            </p>
                        @endif

                        @php
                            $socialLinks = $learner->safeSocialLinks();
                        @endphp
                        @if ($socialLinks !== [])
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($socialLinks as $platform => $url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 text-xs font-medium text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                                        <flux:icon.globe-alt class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                        {{ ucfirst($platform) }}
                                        <flux:icon.arrow-up-right class="size-3 opacity-60" />
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 lg:shrink-0">
                    <button type="button"
                        x-on:click="copyText('{{ route('learners.show', $learner->getKey()) }}', 'profile')"
                        class="inline-flex items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3.5 py-2 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:bg-emerald-500/[0.06] hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                        <template x-if="!copiedProfileUrl">
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.share class="size-4 text-emerald-600 dark:text-emerald-400" />
                                {{ __('Partager le profil') }}
                            </span>
                        </template>
                        <template x-if="copiedProfileUrl">
                            <span class="inline-flex items-center gap-1.5 text-emerald-700 dark:text-emerald-300">
                                <flux:icon.check class="size-4" />
                                {{ __('Lien copié !') }}
                            </span>
                        </template>
                    </button>

                    <a href="{{ route('learners.index') }}" wire:navigate
                        class="inline-flex items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.1] bg-white px-3.5 py-2 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/40 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:border-emerald-400/40 dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400">
                        <flux:icon.arrow-left class="size-4" />
                        {{ __('Retour à la communauté') }}
                    </a>
                </div>
            </div>

            {{-- 4-Column Coursera KPI Strip --}}
            <div class="mt-8 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div
                    class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div
                        class="flex items-center gap-1.5 text-[0.7rem] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                        <flux:icon.academic-cap class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                        <span>{{ __('Formations suivies') }}</span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <p class="text-2xl font-semibold tabular-nums tracking-tight text-[#0b1f1a] dark:text-white">
                            {{ $registrations->count() }}
                        </p>
                        @if ($completedFormationsCount > 0)
                            <span class="text-xs font-medium text-emerald-700 dark:text-emerald-400">
                                {{ trans_choice(':count terminée|:count terminées', $completedFormationsCount, ['count' => $completedFormationsCount]) }}
                            </span>
                        @endif
                    </div>
                </div>

                <div
                    class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div
                        class="flex items-center gap-1.5 text-[0.7rem] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                        <flux:icon.check-badge class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                        <span>{{ __('Certificats vérifiés') }}</span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <p class="text-2xl font-semibold tabular-nums tracking-tight text-[#0b1f1a] dark:text-white">
                            {{ $certificates->count() }}
                        </p>
                        <span class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                            {{ $certificates->isNotEmpty() ? __('Authentifiables') : __('En préparation') }}
                        </span>
                    </div>
                </div>

                <div
                    class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div
                        class="flex items-center gap-1.5 text-[0.7rem] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                        <flux:icon.chart-bar class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                        <span>{{ __('Progression moyenne') }}</span>
                    </div>
                    <div class="mt-2 flex items-center gap-3">
                        <p class="text-2xl font-semibold tabular-nums tracking-tight text-[#0b1f1a] dark:text-white">
                            {{ $averageProgress }}%
                        </p>
                        <div class="h-1.5 flex-1 overflow-hidden rounded-xs bg-emerald-950/[0.08] dark:bg-white/[0.08]">
                            <div class="h-full bg-emerald-600 transition-all duration-500 dark:bg-emerald-400"
                                style="width: {{ $averageProgress }}%"></div>
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div
                        class="flex items-center gap-1.5 text-[0.7rem] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                        <flux:icon.bolt class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                        <span>{{ __('Portfolio & savoir-faire') }}</span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <p class="text-2xl font-semibold tabular-nums tracking-tight text-[#0b1f1a] dark:text-white">
                            {{ $pinnedProjects->count() }}
                        </p>
                        <span class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                            {{ trans_choice(':count compétence|:count compétences', $skills->count(), ['count' => $skills->count()]) }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Section Focus Filter Tabs --}}
            <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-emerald-950/[0.06] pt-5 dark:border-white/[0.06]"
                role="tablist" aria-label="{{ __('Sections du profil') }}">
                <button type="button" role="tab" :aria-selected="activeSection === 'all'"
                    x-on:click="activeSection = 'all'"
                    :class="activeSection === 'all'
                        ? 'border-emerald-600/35 bg-emerald-600 text-white dark:border-emerald-400/35 dark:bg-emerald-500 dark:text-[#05120d]'
                        : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#3d5c50] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9] dark:hover:border-emerald-400/30'"
                    class="inline-flex items-center gap-1.5 rounded-xs border px-3 py-1.5 text-xs font-semibold transition-colors">
                    <flux:icon.squares-2x2 class="size-3.5" />
                    {{ __('Aperçu complet') }}
                </button>

                <button type="button" role="tab" :aria-selected="activeSection === 'certificates'"
                    x-on:click="activeSection = 'certificates'"
                    :class="activeSection === 'certificates'
                        ? 'border-emerald-600/35 bg-emerald-600 text-white dark:border-emerald-400/35 dark:bg-emerald-500 dark:text-[#05120d]'
                        : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#3d5c50] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9] dark:hover:border-emerald-400/30'"
                    class="inline-flex items-center gap-1.5 rounded-xs border px-3 py-1.5 text-xs font-semibold transition-colors">
                    <flux:icon.check-badge class="size-3.5" />
                    {{ __('Certificats') }}
                    <span class="rounded-xs bg-black/10 px-1.5 py-0.5 text-[0.65rem] tabular-nums dark:bg-white/15">
                        {{ $certificates->count() }}
                    </span>
                </button>

                <button type="button" role="tab" :aria-selected="activeSection === 'formations'"
                    x-on:click="activeSection = 'formations'"
                    :class="activeSection === 'formations'
                        ? 'border-emerald-600/35 bg-emerald-600 text-white dark:border-emerald-400/35 dark:bg-emerald-500 dark:text-[#05120d]'
                        : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#3d5c50] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9] dark:hover:border-emerald-400/30'"
                    class="inline-flex items-center gap-1.5 rounded-xs border px-3 py-1.5 text-xs font-semibold transition-colors">
                    <flux:icon.academic-cap class="size-3.5" />
                    {{ __('Formations') }}
                    <span class="rounded-xs bg-black/10 px-1.5 py-0.5 text-[0.65rem] tabular-nums dark:bg-white/15">
                        {{ $registrations->count() }}
                    </span>
                </button>

                <button type="button" role="tab" :aria-selected="activeSection === 'portfolio'"
                    x-on:click="activeSection = 'portfolio'"
                    :class="activeSection === 'portfolio'
                        ? 'border-emerald-600/35 bg-emerald-600 text-white dark:border-emerald-400/35 dark:bg-emerald-500 dark:text-[#05120d]'
                        : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#3d5c50] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9] dark:hover:border-emerald-400/30'"
                    class="inline-flex items-center gap-1.5 rounded-xs border px-3 py-1.5 text-xs font-semibold transition-colors">
                    <flux:icon.folder-open class="size-3.5" />
                    {{ __('Projets & Compétences') }}
                    <span class="rounded-xs bg-black/10 px-1.5 py-0.5 text-[0.65rem] tabular-nums dark:bg-white/15">
                        {{ $pinnedProjects->count() + $skills->count() }}
                    </span>
                </button>
            </div>
        </div>
    </section>

    <div
        class="mx-auto grid w-full max-w-6xl min-w-0 gap-6 px-4 py-8 sm:px-6 sm:py-10 lg:grid-cols-[minmax(0,1fr)_minmax(19rem,0.68fr)] lg:gap-7 lg:px-8">
        <section class="min-w-0 space-y-6" aria-label="{{ __('Parcours public') }}">
            {{-- Verified Credentials Showcase --}}
            @if ($certificates->isNotEmpty())
                <article x-show="activeSection === 'all' || activeSection === 'certificates'"
                    class="min-w-0 overflow-hidden rounded-sm border border-emerald-600/20 bg-white dark:border-emerald-500/20 dark:bg-[#0c1815]">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-950/[0.08] bg-[#f8fbf9] px-5 py-4 dark:border-white/[0.08] dark:bg-[#08120e] sm:px-6">
                        <div class="flex items-center gap-3">
                            <span
                                class="grid size-9 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 text-emerald-700 dark:border-emerald-400/25 dark:text-emerald-300">
                                <flux:icon.check-badge class="size-5" />
                            </span>
                            <div>
                                <p
                                    class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                                    {{ __('Certifications vérifiées') }}
                                </p>
                                <h2 class="text-base font-semibold tracking-tight text-[#0b1f1a] dark:text-white">
                                    {{ __('Certificats obtenus') }}
                                </h2>
                            </div>
                        </div>
                        <span
                            class="rounded-xs border border-emerald-600/25 bg-emerald-600 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-white dark:bg-emerald-500 dark:text-[#05120d]">
                            {{ $certificates->count() }}
                        </span>
                    </div>

                    <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                        @foreach ($certificates as $certificate)
                            <div wire:key="public-profile-cert-{{ $certificate->getKey() }}"
                                class="flex min-w-0 flex-col justify-between rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/35">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span
                                            class="inline-flex items-center gap-1 text-[0.68rem] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                                            <flux:icon.shield-check class="size-3.5" />
                                            {{ __('Certificat officiel') }}
                                        </span>
                                        @if ($certificate->issued_at)
                                            <span class="text-[0.7rem] text-[#5c7d71] dark:text-[#8ea99e]">
                                                {{ $certificate->issued_at->translatedFormat('d M Y') }}
                                            </span>
                                        @endif
                                    </div>

                                    <h3
                                        class="mt-2 break-words text-sm font-semibold leading-snug text-[#0b1f1a] dark:text-white">
                                        {{ $certificate->formation?->localized('title') }}
                                    </h3>

                                    <div class="mt-2.5 flex items-center gap-2">
                                        <span
                                            class="inline-flex items-center rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-0.5 font-mono text-[0.7rem] font-medium text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">
                                            N° {{ $certificate->certificate_number }}
                                        </span>
                                        <button type="button"
                                            x-on:click="copyText('{{ $certificate->certificate_number }}', '{{ $certificate->getKey() }}')"
                                            class="inline-flex items-center gap-1 rounded-xs px-1.5 py-0.5 text-[0.7rem] font-medium text-[#5c7d71] transition-colors hover:text-emerald-700 dark:text-[#8ea99e] dark:hover:text-emerald-300"
                                            title="{{ __('Copier le numéro') }}">
                                            <span x-show="copiedCertificate !== '{{ $certificate->getKey() }}'"
                                                class="inline-flex items-center gap-1">
                                                <flux:icon.clipboard class="size-3" />
                                                {{ __('Copier') }}
                                            </span>
                                            <span x-show="copiedCertificate === '{{ $certificate->getKey() }}'" x-cloak
                                                class="inline-flex items-center gap-1 text-emerald-700 dark:text-emerald-300">
                                                <flux:icon.check class="size-3" />
                                                {{ __('Copié') }}
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <div
                                    class="mt-4 flex flex-wrap items-center gap-2 border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.06]">
                                    <a href="{{ route('formations.certificates.show', $certificate->certificate_number) }}"
                                        wire:navigate
                                        class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xs border border-emerald-600/30 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-800 transition-colors hover:border-emerald-600 hover:bg-emerald-500/[0.06] dark:border-emerald-400/30 dark:bg-[#0c1815] dark:text-emerald-300 dark:hover:border-emerald-400">
                                        {{ __('Vérifier') }}
                                        <flux:icon.arrow-up-right class="size-3.5" />
                                    </a>
                                    <a href="{{ route('formations.certificates.download', $certificate->certificate_number) }}"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-2.5 py-1.5 text-xs font-medium text-[#3d5c50] transition-colors hover:border-emerald-600/30 hover:text-emerald-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9] dark:hover:border-emerald-400/30 dark:hover:text-emerald-300">
                                        <flux:icon.arrow-down-tray class="size-3.5" />
                                        {{ __('PDF') }}
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </article>
            @else
                <article x-show="activeSection === 'certificates'" x-cloak
                    class="min-w-0 rounded-sm border border-dashed border-emerald-950/[0.14] bg-white p-6 text-center dark:border-white/[0.14] dark:bg-[#0c1815]">
                    <div
                        class="mx-auto grid size-10 place-items-center rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] text-emerald-700 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-emerald-400">
                        <flux:icon.check-badge class="size-5" />
                    </div>
                    <h2 class="mt-3 text-sm font-semibold text-[#0b1f1a] dark:text-white">
                        {{ __('Aucun certificat publié pour le moment') }}
                    </h2>
                    <p class="mt-1 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                        {{ __('Les certificats validés et publiés apparaîtront automatiquement dans cet espace.') }}
                    </p>
                </article>
            @endif

            {{-- Formations suivies & Coursera Progress Cards --}}
            <article x-show="activeSection === 'all' || activeSection === 'formations'"
                class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p
                            class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            {{ __('Parcours de formation') }}
                        </p>
                        <h2 class="mt-0.5 text-lg font-semibold tracking-tight text-[#0b1f1a] dark:text-white">
                            {{ __('Formations suivies') }}
                        </h2>
                    </div>
                    <span
                        class="rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                        {{ trans_choice(':count formation|:count formations', $registrations->count(), ['count' => $registrations->count()]) }}
                    </span>
                </div>

                @if ($registrations->isNotEmpty())
                    <ul class="mt-5 space-y-3.5">
                        @foreach ($registrations as $registration)
                            @if ($registration->formation)
                                @php
                                    $activeModules = $registration->formation->modules->count();
                                    $doneModules = $registration->formation->modules
                                        ->filter(fn($m): bool => (int) ($m->completed_by_learner_count ?? 0) > 0)
                                        ->count();
                                    $pct =
                                        $activeModules > 0
                                            ? min(100, (int) round(($doneModules / $activeModules) * 100))
                                            : 0;
                                    $formationCert = $registration->certificate;
                                    $hasPublishedCert =
                                        $formationCert !== null &&
                                        $formationCert->published_at !== null &&
                                        $formationCert->revoked_at === null;
                                    $formationModuleSkills = $registration->formation->modules
                                        ->flatMap(fn($module) => $module->skills)
                                        ->unique('id')
                                        ->take(4);
                                @endphp
                                <li wire:key="public-profile-formation-{{ $registration->getKey() }}">
                                    <div
                                        class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/35">
                                        <div class="flex items-start gap-3">
                                            <span
                                                class="grid size-10 shrink-0 place-items-center rounded-xs border {{ $pct >= 100 ? 'border-emerald-600/30 bg-emerald-500/15 text-emerald-700 dark:border-emerald-400/30 dark:text-emerald-300' : 'border-emerald-950/[0.08] bg-white text-emerald-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-emerald-400' }}">
                                                @if ($pct >= 100)
                                                    <flux:icon.check-badge class="size-5" />
                                                @else
                                                    <flux:icon.academic-cap class="size-5" />
                                                @endif
                                            </span>

                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-start justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <a href="{{ route('formations.show', $registration->formation) }}"
                                                            wire:navigate
                                                            class="break-words text-sm font-semibold text-[#0b1f1a] transition-colors hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-white dark:hover:text-emerald-300">
                                                            {{ $registration->formation->localized('title') }}
                                                        </a>
                                                        @if (filled($registration->formation->subtitle))
                                                            <p
                                                                class="mt-0.5 break-words text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                                                {{ $registration->formation->subtitle }}
                                                            </p>
                                                        @endif
                                                    </div>

                                                    <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                                                        @if ($hasPublishedCert)
                                                            <span
                                                                class="inline-flex items-center gap-1 rounded-xs bg-emerald-600 px-2 py-0.5 text-[0.68rem] font-semibold text-white dark:bg-emerald-500 dark:text-[#05120d]">
                                                                <flux:icon.check-badge class="size-3" />
                                                                {{ __('Certifiée') }}
                                                            </span>
                                                        @elseif ($pct >= 100)
                                                            <span
                                                                class="inline-flex items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-2 py-0.5 text-[0.68rem] font-semibold text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">
                                                                {{ __('Terminée') }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>

                                                @if ($formationModuleSkills->isNotEmpty())
                                                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                                                        @foreach ($formationModuleSkills as $modSkill)
                                                            <span
                                                                class="rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-0.5 text-[0.68rem] font-medium text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">
                                                                {{ $modSkill->localized('name') }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                @if ($activeModules > 0)
                                                    <div class="mt-3 space-y-1.5">
                                                        <div class="flex items-center justify-between text-xs">
                                                            <span
                                                                class="font-medium {{ $pct >= 100 ? 'text-emerald-700 dark:text-emerald-300' : 'text-[#4f6d63] dark:text-[#9cb2a9]' }}">
                                                                {{ $pct >= 100 ? __('Formation terminée') : $doneModules . ' / ' . $activeModules . ' ' . __('modules complétés') }}
                                                            </span>
                                                            <span
                                                                class="font-semibold tabular-nums {{ $pct >= 100 ? 'text-emerald-700 dark:text-emerald-300' : 'text-[#0b1f1a] dark:text-white' }}">
                                                                {{ $pct }}%
                                                            </span>
                                                        </div>
                                                        <div class="relative h-1.5 w-full overflow-hidden rounded-xs bg-emerald-950/[0.08] dark:bg-white/[0.08]"
                                                            role="progressbar" aria-valuenow="{{ $pct }}"
                                                            aria-valuemin="0" aria-valuemax="100"
                                                            aria-label="{{ __('Progression de la formation') }}">
                                                            <div class="absolute inset-y-0 left-0 bg-emerald-600 transition-all duration-500 dark:bg-emerald-400"
                                                                style="width: {{ $pct }}%"></div>
                                                        </div>
                                                    </div>
                                                @endif

                                                <div
                                                    class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-emerald-950/[0.06] pt-2.5 dark:border-white/[0.06]">
                                                    <a href="{{ route('formations.show', $registration->formation) }}"
                                                        wire:navigate
                                                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 transition-colors hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300">
                                                        {{ __('Voir le programme') }}
                                                        <flux:icon.arrow-up-right class="size-3.5" />
                                                    </a>

                                                    @if ($hasPublishedCert)
                                                        <a href="{{ route('formations.certificates.show', $formationCert->certificate_number) }}"
                                                            wire:navigate
                                                            class="inline-flex items-center gap-1 text-xs font-medium text-[#4f6d63] transition-colors hover:text-emerald-700 dark:text-[#9cb2a9] dark:hover:text-emerald-300">
                                                            <flux:icon.shield-check class="size-3.5" />
                                                            {{ __('Voir le certificat') }}
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <p
                        class="mt-4 rounded-sm border border-dashed border-emerald-950/[0.14] px-4 py-6 text-sm leading-6 text-[#4f6d63] dark:border-white/[0.14] dark:text-[#9cb2a9]">
                        {{ __('Aucune formation publique pour le moment.') }}
                    </p>
                @endif
            </article>

            {{-- Skills Matrix --}}
            <article x-show="activeSection === 'all' || activeSection === 'portfolio'"
                class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span
                            class="grid size-9 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] text-emerald-700 dark:border-emerald-400/20 dark:text-emerald-300">
                            <flux:icon.bolt class="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <p
                                class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                                {{ __('Savoir-faire') }}
                            </p>
                            <h2 class="mt-0.5 text-lg font-semibold tracking-tight text-[#0b1f1a] dark:text-white">
                                {{ __('Compétences du parcours') }}
                            </h2>
                        </div>
                    </div>
                    @if ($skills->isNotEmpty())
                        <span
                            class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-0.5 text-xs font-semibold tabular-nums text-[#345448] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                            {{ $skills->count() }}
                        </span>
                    @endif
                </div>

                @if ($skills->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-2"
                        aria-label="{{ __('Compétences associées aux formations et projets publics') }}">
                        @foreach ($skills as $skill)
                            <li wire:key="public-profile-skill-{{ $skill->getKey() }}"
                                class="inline-flex max-w-full items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 text-xs font-medium text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                                <flux:icon.check-circle class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400"
                                    aria-hidden="true" />
                                {{ $skill->localized('name') }}
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-4 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">
                        {{ __('Les compétences apparaîtront avec les formations et projets publics.') }}
                    </p>
                @endif
            </article>
        </section>

        {{-- Right Aside: Pinned Projects + Trust & CTA --}}
        <aside class="min-w-0 space-y-6" aria-label="{{ __('Projets épinglés et informations publiques') }}">
            <article x-show="activeSection === 'all' || activeSection === 'portfolio'"
                class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p
                            class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            {{ __('Sélection du profil') }}
                        </p>
                        <h2 class="mt-0.5 text-lg font-semibold tracking-tight text-[#0b1f1a] dark:text-white">
                            {{ __('Projets épinglés') }}
                        </h2>
                    </div>
                    @if ($pinnedProjects->isNotEmpty())
                        <span
                            class="rounded-xs border border-amber-500/25 bg-amber-500/10 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-amber-800 dark:border-amber-400/25 dark:text-amber-300">
                            {{ $pinnedProjects->count() }}
                        </span>
                    @endif
                </div>

                @if ($pinnedProjects->isNotEmpty())
                    <ul class="mt-4 space-y-3">
                        @foreach ($pinnedProjects as $project)
                            <li wire:key="public-profile-project-{{ $project->getKey() }}"
                                class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/35">
                                <div class="flex min-w-0 items-start justify-between gap-3">
                                    <a href="{{ route('projects.show', $project) }}" wire:navigate
                                        class="min-w-0 break-words text-sm font-semibold leading-5 text-[#0b1f1a] transition-colors hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-white dark:hover:text-emerald-300">
                                        {{ $project->localized('title') }}
                                    </a>
                                    <span
                                        class="inline-flex shrink-0 items-center gap-1 rounded-xs border border-amber-500/20 bg-amber-500/10 px-1.5 py-0.5 text-[0.7rem] font-semibold tabular-nums text-amber-700 dark:text-amber-300">
                                        <flux:icon.star class="size-3 fill-current" />
                                        {{ number_format((int) $project->stars_count) }}
                                    </span>
                                </div>

                                <p class="mt-2 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                    {{ $project->localizedPlainText('excerpt', 180) ?: $project->localizedPlainText('content', 180) }}
                                </p>

                                @if ($project->skills->isNotEmpty())
                                    <ul class="mt-3 flex flex-wrap gap-1.5"
                                        aria-label="{{ __('Compétences du projet') }}">
                                        @foreach ($project->skills->take(4) as $skill)
                                            <li wire:key="public-project-{{ $project->getKey() }}-skill-{{ $skill->getKey() }}"
                                                class="rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-0.5 text-[0.68rem] font-medium text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">
                                                {{ $skill->localized('name') }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif

                                <div
                                    class="mt-3 border-t border-emerald-950/[0.06] pt-2.5 dark:border-white/[0.06]">
                                    <a href="{{ route('projects.show', $project) }}" wire:navigate
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 transition-colors hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300">
                                        {{ __('Explorer le projet') }}
                                        <flux:icon.arrow-up-right class="size-3.5" />
                                    </a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p
                        class="mt-4 rounded-sm border border-dashed border-emerald-950/[0.14] px-4 py-6 text-sm leading-6 text-[#4f6d63] dark:border-white/[0.14] dark:text-[#9cb2a9]">
                        {{ __('Aucun projet épinglé sur ce profil.') }}
                    </p>
                @endif
            </article>

            {{-- Confidentiality Trust Box --}}
            <div
                class="flex items-start gap-3 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                <flux:icon.lock-closed class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                <p class="text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                    {{ __('Seuls les éléments choisis pour ce profil public apparaissent ici. Les coordonnées et les résultats d’évaluation restent privés.') }}
                </p>
            </div>

            {{-- Coursera-style Learner Conversion Callout --}}
            <div
                class="rounded-sm border border-emerald-600/20 bg-white p-5 dark:border-emerald-500/20 dark:bg-[#0c1815]">
                <p
                    class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                    {{ __('Construisez votre parcours') }}
                </p>
                <h3 class="mt-1 text-sm font-semibold text-[#0b1f1a] dark:text-white">
                    {{ __('Développez des compétences vérifiables') }}
                </h3>
                <p class="mt-1.5 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                    {{ __('Rejoignez nos formations pratiques, publiez vos projets et obtenez des certificats authentifiables.') }}
                </p>
                <div class="mt-4 flex flex-col gap-2">
                    <a href="{{ route('formations.index') }}" wire:navigate
                        class="inline-flex items-center justify-center gap-1.5 rounded-xs bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400">
                        <flux:icon.academic-cap class="size-4" />
                        {{ __('Découvrir les formations') }}
                    </a>
                    @auth
                        <a href="{{ route('profile.edit') }}" wire:navigate
                            class="inline-flex items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3.5 py-2 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                            {{ __('Gérer mon profil public') }}
                        </a>
                    @endauth
                </div>
            </div>
        </aside>
    </div>
</main>
