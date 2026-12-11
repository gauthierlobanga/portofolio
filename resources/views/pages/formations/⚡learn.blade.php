<?php

use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Models\UserModuleNote;
use App\Models\UserModuleProgress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Transition;
use Livewire\Component;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

new #[Title('Espace d’apprentissage')] #[Layout('layouts::main')] class extends Component
{
    public Formation $formation;

    #[Locked]
    public ?string $activeModuleId = null;

    #[Locked]
    public array $completedModuleKeys = [];

    #[Locked]
    public bool $assessmentAccessEnabled = false;

    public string $lessonNote = '';

    public bool $lessonNoteSaved = false;

    public function mount(Formation $formation): void
    {
        abort_unless($formation->is_active && $formation->published_at?->isPast(), 404);

        $this->formation = $formation;
        $this->loadLearningRelations();

        if (! $this->formation->canAccessLearningContent(Auth::user())) {
            $this->redirectRoute('formations.show', ['formation' => $formation->slug], navigate: true);

            return;
        }

        $user = Auth::user();

        if ($user instanceof User) {
            $this->completedModuleKeys = UserModuleProgress::query()
                ->where('user_id', $user->getKey())
                ->where('status', 'completed')
                ->whereIn('formation_module_id', $this->formation->modules->modelKeys())
                ->pluck('formation_module_id')
                ->map(fn (mixed $id): string => (string) $id)
                ->all();

            $this->assessmentAccessEnabled = $this->formation->canAccessLearningContent($user);
        }

        $requestedModuleSlug = request()->query('module');
        $requestedModule = is_string($requestedModuleSlug)
            ? $this->formation->modules->firstWhere('slug', $requestedModuleSlug)
            : null;

        if ($requestedModule && ! $this->isModuleLocked($requestedModule)) {
            $this->activeModuleId = (string) $requestedModule->getKey();
        }

        if (! $this->activeModuleId) {
            $this->restoreLastModule();
        }

        if (! $this->activeModuleId) {
            $this->activeModuleId = $this->formation->modules
                ->first(fn (FormationModule $module): bool => ! $this->isModuleLocked($module))
                ?->getKey();
        }

        if ($module = $this->selectedModule()) {
            $this->rememberModuleVisit($module);
            $this->loadLessonNote($module);
        }
    }

    public function hydrate(): void
    {
        $this->loadLearningRelations();
    }

    private function loadLearningRelations(): void
    {
        $this->formation->load([
            'user.media',
            'modules' => function (Builder|HasMany $query): void {
                $query
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->with([
                        'skills',
                        'prerequisiteModule',
                        'projects',
                        'media',
                        'assessments' => function (Builder|HasMany $assessmentQuery): void {
                            $assessmentQuery
                                ->where('is_active', true)
                                ->orderBy('created_at');
                        },
                    ]);
            },
            'assessments' => function (Builder|HasMany $query): void {
                $query
                    ->where('is_active', true)
                    ->orderBy('created_at');
            },
        ]);
    }

    public function modules(): Collection
    {
        return $this->formation->modules;
    }

    public function selectedModule(): ?FormationModule
    {
        if (blank($this->activeModuleId)) {
            return null;
        }

        return $this->formation->modules->firstWhere('id', $this->activeModuleId);
    }

    public function completedModuleIds(): array
    {
        return $this->completedModuleKeys;
    }

    public function isModuleCompleted(FormationModule $module): bool
    {
        return in_array((string) $module->getKey(), $this->completedModuleIds(), true);
    }

    public function isModuleLocked(FormationModule $module): bool
    {
        $prerequisite = $module->prerequisiteModule;

        if (! $module->prerequisite_module_id) {
            return false;
        }

        if (! $prerequisite || $prerequisite->formation_id !== $this->formation->getKey()) {
            return true;
        }

        if (! $prerequisite->is_active) {
            return false;
        }

        return ! in_array((string) $prerequisite->getKey(), $this->completedModuleIds(), true);
    }

    public function canAccessModule(FormationModule $module): bool
    {
        return $this->formation->canAccessModuleContent($module, Auth::user());
    }

    #[Transition(skip: true)]
    public function selectModule(string $moduleId): void
    {
        $module = $this->formation->modules->firstWhere('id', $moduleId);

        abort_unless($module instanceof FormationModule, 404);

        if ($this->isModuleLocked($module)) {
            return;
        }

        $this->activeModuleId = (string) $module->getKey();
        $this->loadLessonNote($module);
        $this->rememberModuleVisit($module);
    }

    public function saveLessonNote(): void
    {
        $user = Auth::user();
        $module = $this->selectedModule();

        abort_unless($user instanceof User && $module instanceof FormationModule, 403);
        abort_unless($module->formation_id === $this->formation->getKey() && $this->canAccessModule($module), 403);

        $validated = $this->validate([
            'lessonNote' => ['nullable', 'string', 'max:10000'],
        ]);
        $content = trim($validated['lessonNote'] ?? '');

        if ($content === '') {
            UserModuleNote::query()
                ->where('user_id', $user->getKey())
                ->where('formation_module_id', $module->getKey())
                ->delete();
        } else {
            UserModuleNote::query()->updateOrCreate(
                [
                    'user_id' => $user->getKey(),
                    'formation_module_id' => $module->getKey(),
                ],
                ['content' => $content],
            );
        }

        $this->lessonNote = $content;
        $this->lessonNoteSaved = true;
    }

    public function updatedLessonNote(): void
    {
        $this->lessonNoteSaved = false;
    }

    private function loadLessonNote(FormationModule $module): void
    {
        $this->lessonNoteSaved = false;
        $this->resetValidation('lessonNote');
        $user = Auth::user();

        $this->lessonNote = $user instanceof User && $this->canAccessModule($module)
            ? (string) UserModuleNote::query()
                ->where('user_id', $user->getKey())
                ->where('formation_module_id', $module->getKey())
                ->value('content')
            : '';
    }

    public function assessmentRows(): Collection
    {
        $assessments = $this->formation->modules
            ->flatMap(fn (FormationModule $module): Collection => $module->assessments)
            ->concat($this->formation->assessments)
            ->unique('id')
            ->values();

        $user = Auth::user();
        $latestAttempts = $user instanceof User && $assessments->isNotEmpty()
            ? $user->assessmentAttempts()
                ->whereIn('assessment_id', $assessments->pluck('id')->all())
                ->latest('started_at')
                ->get()
                ->unique('assessment_id')
                ->keyBy('assessment_id')
            : collect();

        return $assessments->map(fn (Assessment $assessment): array => [
            'assessment' => $assessment,
            'attempt' => $latestAttempts->get($assessment->getKey()),
        ]);
    }

    public function canAttemptAssessment(Assessment $assessment): bool
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->hasVerifiedEmail() || ! $assessment->is_active) {
            return false;
        }

        if ($assessment->formation_id !== null && $assessment->formation_id !== $this->formation->getKey()) {
            return false;
        }

        if ($assessment->formation_module_id !== null) {
            $module = $this->formation->modules->firstWhere('id', $assessment->formation_module_id);

            if (! $module || $this->isModuleLocked($module) || ! $this->canAccessModule($module)) {
                return false;
            }
        }

        if ($assessment->type === 'admission') {
            return true;
        }

        return $this->assessmentAccessEnabled;
    }

    public function sanitizedModuleDescription(?string $description): string
    {
        if (blank($description)) {
            return '';
        }

        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks();

        return (new HtmlSanitizer($config))->sanitize($description);
    }

    private function restoreLastModule(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $progress = UserModuleProgress::query()
            ->where('user_id', $user->getKey())
            ->whereNotNull('last_accessed_at')
            ->whereIn('formation_module_id', $this->formation->modules->modelKeys())
            ->latest('last_accessed_at')
            ->first();

        $module = $progress
            ? $this->formation->modules->firstWhere('id', $progress->formation_module_id)
            : null;

        if ($module instanceof FormationModule && ! $this->isModuleLocked($module)) {
            $this->activeModuleId = (string) $module->getKey();
        }
    }

    private function rememberModuleVisit(FormationModule $module): void
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->canAccessModule($module)) {
            return;
        }

        $progress = UserModuleProgress::query()->firstOrNew([
            'user_id' => $user->getKey(),
            'formation_module_id' => $module->getKey(),
        ]);

        if ($progress->status !== 'completed') {
            $progress->status = 'in_progress';
        }

        $progress->started_at ??= now();
        $progress->last_accessed_at = now();
        $progress->save();
    }
};
?>

@php
    $modules = $this->modules();
    $selectedModule = $this->selectedModule();
    $completedModuleIds = $this->completedModuleIds();
    $completedModuleCount = count($completedModuleIds);
    $moduleCount = $modules->count();
    $progressPercent = $moduleCount > 0 ? (int) round(($completedModuleCount / $moduleCount) * 100) : 0;
    $assessmentRows = $this->assessmentRows();
    $selectedAssessmentRows = $assessmentRows->filter(fn (array $row): bool => $selectedModule && $row['assessment']->formation_module_id === $selectedModule->getKey());
    $nextModule = $selectedModule
        ? $modules->first(fn (FormationModule $module): bool => $module->sort_order > $selectedModule->sort_order)
        : null;
    $moduleNumber = $selectedModule ? $modules->search(fn (FormationModule $module): bool => $module->is($selectedModule)) + 1 : null;
    $canReadSelectedModule = $selectedModule && $this->canAccessModule($selectedModule);
    $moduleVideo = $canReadSelectedModule ? $selectedModule->getFirstMedia('videos') : null;
    $formationVideos = $formation->getMedia('videos');
    $courseStatus = match ($formation->status) {
        'planned' => 'À venir',
        'ongoing' => 'En cours',
        'completed' => 'Terminée',
        default => ucfirst((string) $formation->status),
    };
@endphp

<div id="formation-learning-workspace" data-no-global-animations class="no-transition min-h-screen bg-slate-50 text-slate-900 dark:bg-zinc-950 dark:text-zinc-100">
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/95">
        <div class="mx-auto flex min-h-16 max-w-[1680px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <a href="{{ route('formations.show', $formation) }}" wire:navigate aria-label="{{ __('Retour à la présentation de la formation') }}" class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 hover:border-emerald-300 hover:text-emerald-800 dark:border-zinc-700 dark:text-zinc-300 dark:hover:border-emerald-700 dark:hover:text-emerald-300">
                    <flux:icon.arrow-left class="size-4" />
                </a>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">{{ __('Espace d’apprentissage') }}</p>
                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $formation->localized('title') }}</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                @auth
                    <a href="{{ route('formations.suivi') }}" wire:navigate class="hidden min-h-10 items-center gap-2 rounded-xl px-3 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-950 sm:inline-flex dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">
                        <flux:icon.chart-bar class="size-4" /> {{ __('Mon suivi') }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="hidden min-h-10 items-center gap-2 rounded-xl px-3 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-950 sm:inline-flex dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">{{ __('Se connecter') }}</a>
                @endauth
                <div class="hidden min-w-40 sm:block">
                    <div class="flex items-center justify-between gap-3 text-xs"><span class="font-semibold text-slate-700 dark:text-zinc-300">{{ $progressPercent }} % terminé</span><span class="text-slate-500 dark:text-zinc-400">{{ $completedModuleCount }} sur {{ $moduleCount }}</span></div>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-zinc-800" role="progressbar" aria-label="{{ __('Progression de la formation') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progressPercent }}"><div class="h-full rounded-full bg-emerald-700 dark:bg-emerald-400" style="width: {{ $progressPercent }}%"></div></div>
                </div>
            </div>
        </div>
    </header>

    <main class="grid w-full lg:grid-cols-[minmax(0,1fr)_minmax(19rem,23rem)]">
        <aside class="order-2 max-h-[34rem] overflow-y-auto border-t border-slate-200 bg-white lg:col-start-2 lg:row-start-1 lg:order-2 lg:sticky lg:top-16 lg:h-[calc(100vh-4rem)] lg:max-h-none lg:border-l lg:border-t-0 dark:border-zinc-800 dark:bg-zinc-900/70" aria-label="{{ __('Contenu du cours') }}">
            <div class="border-b border-slate-200 p-5 dark:border-zinc-800 sm:p-6">
                <p class="text-xs font-semibold uppercase tracking-[0.13em] text-emerald-700 dark:text-emerald-300">{{ __('Formation') }}</p>
                <h1 class="mt-1.5 text-lg font-semibold tracking-tight text-slate-950 dark:text-white">{{ __('Contenu du cours') }}</h1>
                <div class="mt-5 flex items-end justify-between gap-3">
                    <div><p class="text-sm font-medium text-slate-700 dark:text-zinc-300">{{ $completedModuleCount }} sur {{ $moduleCount }} leçons terminées</p><p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">{{ $formation->localized('title') }}</p></div>
                    <span class="text-sm font-semibold tabular-nums text-emerald-800 dark:text-emerald-300">{{ $progressPercent }} %</span>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-zinc-800" role="progressbar" aria-label="{{ __('Progression de la formation') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progressPercent }}">
                    <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-400" style="width: {{ $progressPercent }}%"></div>
                </div>
            </div>

            <ol class="divide-y divide-slate-100 dark:divide-zinc-800">
                @forelse ($modules as $module)
                    @php
                        $isCompleted = in_array((string) $module->getKey(), $completedModuleIds, true);
                        $isLocked = $this->isModuleLocked($module);
                        $isSelected = $selectedModule?->is($module) ?? false;
                        $moduleProject = $module->projects->first();
                    @endphp
                    <li wire:key="learning-path-module-{{ $module->getKey() }}">
                        <button type="button" wire:click="selectModule('{{ $module->getKey() }}')" @disabled($isLocked) aria-current="{{ $isSelected ? 'step' : 'false' }}" class="flex w-full gap-3 px-5 py-4 text-left sm:px-6 {{ $isSelected ? 'bg-emerald-50/80 dark:bg-emerald-950/30' : 'hover:bg-slate-50 dark:hover:bg-zinc-800/60' }} {{ $isLocked ? 'cursor-not-allowed opacity-60' : '' }}">
                            <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full {{ $isCompleted ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200' : ($isSelected ? 'bg-emerald-700 text-white dark:bg-emerald-400 dark:text-emerald-950' : 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300') }}">
                                @if ($isCompleted)<flux:icon.check class="size-4" />@elseif ($isLocked)<flux:icon.lock-closed class="size-4" />@else<span class="text-xs font-semibold tabular-nums">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>@endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold leading-5 text-slate-900 dark:text-white">{{ $module->localized('title') }}</span>
                                <span class="mt-1 block text-xs font-medium {{ $isCompleted ? 'text-emerald-700 dark:text-emerald-300' : ($isLocked ? 'text-slate-500 dark:text-zinc-400' : 'text-slate-500 dark:text-zinc-400') }}">
                                    {{ $isCompleted ? 'Module terminé' : ($isLocked ? 'Prérequis à terminer' : ($module->projects->isNotEmpty() ? $module->projects->count().' atelier'.($module->projects->count() > 1 ? 's' : '').' pratique'.($module->projects->count() > 1 ? 's' : '') : 'Leçon guidée')) }}
                                </span>
                                @if ($moduleProject)
                                    <span class="mt-2 block text-xs leading-5 text-slate-600 dark:text-zinc-400">{{ $moduleProject->localized('title') }}</span>
                                @endif
                            </span>
                        </button>
                    </li>
                @empty
                    <li class="p-6 text-sm text-slate-600 dark:text-zinc-400">{{ __('Le programme de cette formation sera bientôt disponible.') }}</li>
                @endforelse
            </ol>
            <section class="m-5 rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-zinc-800 dark:bg-zinc-950/60 sm:m-6 sm:p-5" aria-labelledby="learning-certificate-title">
                <span class="grid size-11 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.trophy class="size-5" /></span>
                <h2 id="learning-certificate-title" class="mt-4 font-semibold text-slate-950 dark:text-white">{{ __('Certificat de réussite') }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-zinc-400">{{ __('Terminez toutes les leçons et le projet final pour l’obtenir.') }}</p>
            </section>
        </aside>

        <section class="order-1 w-full min-w-0 px-3 py-6 sm:px-6 sm:py-8 lg:col-start-1 lg:row-start-1 lg:order-1 lg:px-8" aria-labelledby="module-title">
            @if ($selectedModule)
                @php
                    $selectedModuleCompleted = $this->isModuleCompleted($selectedModule);
                    $selectedModuleLocked = $this->isModuleLocked($selectedModule);
                    $selectedModuleAccessible = $this->canAccessModule($selectedModule);
                @endphp
                <div class="w-full min-w-0">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">
                        <span>Module {{ str_pad((string) $moduleNumber, 2, '0', STR_PAD_LEFT) }}</span>
                        <span aria-hidden="true" class="size-1 rounded-full bg-slate-300 dark:bg-zinc-600"></span>
                        <span>{{ $selectedModuleAccessible ? 'Leçon guidée' : 'Accès au module' }}</span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
                        <h2 id="module-title" class="max-w-3xl text-2xl font-semibold leading-tight tracking-tight text-slate-950 dark:text-white sm:text-[1.8rem]">{{ $selectedModule->localized('title') }}</h2>
                        <button type="button" data-share-url="{{ route('formations.learn', ['formation' => $formation->slug, 'module' => $selectedModule->slug]) }}" x-data="{ copied: false, async copy() { try { await navigator.clipboard.writeText(this.$el.dataset.shareUrl); this.copied = true; } catch { this.copied = false; } } }" x-on:click="copy" class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-600 hover:border-emerald-300 hover:text-emerald-800 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:text-emerald-300">
                            <flux:icon.share class="size-4" /> <span x-text="copied ? 'Lien copié' : 'Partager'">{{ __('Partager') }}</span>
                        </button>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600 dark:text-zinc-400">
                        @if ($selectedModule->projects->isNotEmpty())<span class="inline-flex items-center gap-2"><flux:icon.document-text class="size-4 text-emerald-700 dark:text-emerald-300" />{{ $selectedModule->projects->count() }} atelier{{ $selectedModule->projects->count() > 1 ? 's' : '' }} pratique{{ $selectedModule->projects->count() > 1 ? 's' : '' }}</span>@endif
                        @if ($selectedModule->skills->isNotEmpty())<span class="inline-flex items-center gap-2"><flux:icon.sparkles class="size-4 text-emerald-700 dark:text-emerald-300" />{{ $selectedModule->skills->count() }} compétences ciblées</span>@endif
                        @if ($selectedModuleCompleted)<span class="inline-flex items-center gap-2 font-medium text-emerald-700 dark:text-emerald-300"><flux:icon.check-circle class="size-4" /> {{ __('Module validé') }}</span>@endif
                    </div>

                    @if ($selectedModuleLocked)
                        <div class="mt-9 border-l-2 border-amber-400 pl-4" role="status">
                            <h3 class="text-base font-semibold text-slate-950 dark:text-white">{{ __('Un prérequis reste à valider') }}</h3>
                            <p class="mt-1 text-sm leading-6 text-slate-600 dark:text-zinc-400">{{ __('Terminez le module précédent pour ouvrir cette étape et ses ressources.') }}</p>
                        </div>
                    @elseif (! $selectedModuleAccessible)
                        <div class="mt-9 rounded-2xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-900/70 dark:bg-amber-950/30 sm:p-6">
                            <div class="flex items-start gap-3"><span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white text-amber-800 dark:bg-zinc-900 dark:text-amber-300"><flux:icon.lock-closed class="size-5" /></span><div><h3 class="font-semibold text-amber-950 dark:text-amber-100">{{ $selectedModule->is_paid ? 'Module à accès payant' : 'Accès à la formation requis' }}</h3><p class="mt-1 text-sm leading-6 text-amber-900 dark:text-amber-200">{{ __('Le contenu, les objectifs et les projets de cette étape s’afficheront lorsque votre accès sera activé.') }}</p><a href="{{ route('formations.show', $formation) }}" wire:navigate class="mt-3 inline-flex min-h-10 items-center gap-2 rounded-lg bg-amber-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-amber-800 dark:bg-amber-200 dark:text-amber-950">{{ __('Voir les options d’accès') }} <flux:icon.arrow-right class="size-4" /></a></div></div>
                        </div>
                    @else
                        @php
                            $moduleDescription = $this->sanitizedModuleDescription($selectedModule->localized('description'));
                        @endphp

                        @if ($moduleVideo && $selectedModule->slug)
                            <figure class="mt-8 w-full overflow-hidden rounded-2xl bg-slate-950 ring-1 ring-slate-900/10 dark:ring-white/10">
                                <video wire:key="module-video-{{ $selectedModule->getKey() }}-{{ $moduleVideo->getKey() }}" controls playsinline preload="metadata" @if ($moduleVideo->getCustomProperty('poster')) poster="{{ $moduleVideo->getCustomProperty('poster') }}" @endif class="block aspect-video w-full bg-slate-950">
                                    <source src="{{ route('formations.modules.media', [$formation->slug, $selectedModule->slug, $moduleVideo->getKey()]) }}" type="{{ $moduleVideo->mime_type }}">
                                    {{ __('Votre navigateur ne prend pas en charge la lecture vidéo.') }}
                                </video>
                                <figcaption class="px-4 py-3 text-xs text-slate-300">{{ __('Tutoriel vidéo · :title', ['title' => $selectedModule->localized('title')]) }}</figcaption>
                            </figure>
                        @else
                            <flux:callout variant="secondary" icon="information-circle" :heading="__('Aucune vidéo pour ce module')" class="mt-8">
                                <flux:callout.text>{{ __('Ouvrez l’onglet « Résumé » juste en dessous pour lire le contenu du cours.') }}</flux:callout.text>
                            </flux:callout>
                        @endif

                        <div class="mt-7" x-data="{
                            activeTab: 'summary',
                            focusTab(direction) {
                                const tabs = Array.from(this.$el.querySelectorAll('[role=tab]'));
                                const currentIndex = tabs.indexOf(document.activeElement);
                                const nextIndex = direction === 'first' ? 0 : direction === 'last' ? tabs.length - 1 : (currentIndex + direction + tabs.length) % tabs.length;
                                const nextTab = tabs[nextIndex];

                                if (!nextTab) {
                                    return;
                                }

                                nextTab.focus();
                                this.activeTab = nextTab.dataset.tab;
                            },
                        }" wire:key="lesson-tabs-{{ $selectedModule->getKey() }}">
                            <div class="flex gap-1 overflow-x-auto bg-slate-100/70 px-2 pt-2 dark:bg-zinc-900/70" role="tablist" aria-orientation="horizontal" aria-label="{{ __('Contenu de la leçon') }}">
                                <button type="button" role="tab" data-tab="overview" id="lesson-tab-overview" aria-controls="lesson-panel-overview" x-bind:aria-selected="activeTab === 'overview'" x-bind:tabindex="activeTab === 'overview' ? 0 : -1" x-on:click="activeTab = 'overview'" x-on:keydown.right.prevent="focusTab(1)" x-on:keydown.left.prevent="focusTab(-1)" x-on:keydown.home.prevent="focusTab('first')" x-on:keydown.end.prevent="focusTab('last')" x-bind:class="activeTab === 'overview' ? 'border-emerald-600 bg-white text-emerald-800 shadow-sm dark:border-emerald-400 dark:bg-zinc-800 dark:text-emerald-200' : 'border-transparent text-slate-600 hover:bg-white/70 hover:text-slate-950 dark:text-zinc-400 dark:hover:bg-zinc-800/70 dark:hover:text-white'" class="inline-flex min-h-12 shrink-0 items-center gap-2 border-b-2 border-transparent px-4 text-sm font-semibold transition-all duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600/50"><flux:icon.document-text class="size-4" />{{ __('Aperçu') }}</button>
                                <button type="button" role="tab" data-tab="summary" id="lesson-tab-summary" aria-controls="lesson-panel-summary" x-bind:aria-selected="activeTab === 'summary'" x-bind:tabindex="activeTab === 'summary' ? 0 : -1" x-on:click="activeTab = 'summary'" x-on:keydown.right.prevent="focusTab(1)" x-on:keydown.left.prevent="focusTab(-1)" x-on:keydown.home.prevent="focusTab('first')" x-on:keydown.end.prevent="focusTab('last')" x-bind:class="activeTab === 'summary' ? 'border-emerald-600 bg-white text-emerald-800 shadow-sm dark:border-emerald-400 dark:bg-zinc-800 dark:text-emerald-200' : 'border-transparent text-slate-600 hover:bg-white/70 hover:text-slate-950 dark:text-zinc-400 dark:hover:bg-zinc-800/70 dark:hover:text-white'" class="inline-flex min-h-12 shrink-0 items-center gap-2 border-b-2 border-transparent px-4 text-sm font-semibold transition-all duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600/50"><flux:icon.book-open-text class="size-4" />{{ __('Résumé') }}</button>
                                <button type="button" role="tab" data-tab="notes" id="lesson-tab-notes" aria-controls="lesson-panel-notes" x-bind:aria-selected="activeTab === 'notes'" x-bind:tabindex="activeTab === 'notes' ? 0 : -1" x-on:click="activeTab = 'notes'" x-on:keydown.right.prevent="focusTab(1)" x-on:keydown.left.prevent="focusTab(-1)" x-on:keydown.home.prevent="focusTab('first')" x-on:keydown.end.prevent="focusTab('last')" x-bind:class="activeTab === 'notes' ? 'border-emerald-600 bg-white text-emerald-800 shadow-sm dark:border-emerald-400 dark:bg-zinc-800 dark:text-emerald-200' : 'border-transparent text-slate-600 hover:bg-white/70 hover:text-slate-950 dark:text-zinc-400 dark:hover:bg-zinc-800/70 dark:hover:text-white'" class="inline-flex min-h-12 shrink-0 items-center gap-2 border-b-2 border-transparent px-4 text-sm font-semibold transition-all duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600/50"><flux:icon.pencil-square class="size-4" />{{ __('Notes') }}</button>
                                <button type="button" role="tab" data-tab="resources" id="lesson-tab-resources" aria-controls="lesson-panel-resources" x-bind:aria-selected="activeTab === 'resources'" x-bind:tabindex="activeTab === 'resources' ? 0 : -1" x-on:click="activeTab = 'resources'" x-on:keydown.right.prevent="focusTab(1)" x-on:keydown.left.prevent="focusTab(-1)" x-on:keydown.home.prevent="focusTab('first')" x-on:keydown.end.prevent="focusTab('last')" x-bind:class="activeTab === 'resources' ? 'border-emerald-600 bg-white text-emerald-800 shadow-sm dark:border-emerald-400 dark:bg-zinc-800 dark:text-emerald-200' : 'border-transparent text-slate-600 hover:bg-white/70 hover:text-slate-950 dark:text-zinc-400 dark:hover:bg-zinc-800/70 dark:hover:text-white'" class="inline-flex min-h-12 shrink-0 items-center gap-2 border-b-2 border-transparent px-4 text-sm font-semibold transition-all duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600/50"><flux:icon.paper-clip class="size-4" />{{ __('Ressources') }}</button>
                                <button type="button" role="tab" data-tab="discussion" id="lesson-tab-discussion" aria-controls="lesson-panel-discussion" x-bind:aria-selected="activeTab === 'discussion'" x-bind:tabindex="activeTab === 'discussion' ? 0 : -1" x-on:click="activeTab = 'discussion'" x-on:keydown.right.prevent="focusTab(1)" x-on:keydown.left.prevent="focusTab(-1)" x-on:keydown.home.prevent="focusTab('first')" x-on:keydown.end.prevent="focusTab('last')" x-bind:class="activeTab === 'discussion' ? 'border-emerald-600 bg-white text-emerald-800 shadow-sm dark:border-emerald-400 dark:bg-zinc-800 dark:text-emerald-200' : 'border-transparent text-slate-600 hover:bg-white/70 hover:text-slate-950 dark:text-zinc-400 dark:hover:bg-zinc-800/70 dark:hover:text-white'" class="inline-flex min-h-12 shrink-0 items-center gap-2 border-b-2 border-transparent px-4 text-sm font-semibold transition-all duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600/50"><flux:icon.chat-bubble-left-right class="size-4" />{{ __('Discussion') }}</button>
                            </div>

                            <section id="lesson-panel-overview" role="tabpanel" aria-labelledby="lesson-tab-overview" x-cloak x-show="activeTab === 'overview'" x-transition.opacity.duration.150ms class="mx-auto w-full max-w-5xl px-4 pt-6 sm:px-8 lg:px-10">
                        @if (is_array($selectedModule->objectives) && count($selectedModule->objectives) > 0)
                            <section class="mt-8" aria-labelledby="module-objectives-title">
                                <h3 id="module-objectives-title" class="text-base font-semibold text-slate-950 dark:text-white">{{ __('Objectifs d’apprentissage') }}</h3>
                                <ul class="mt-3 grid gap-x-8 gap-y-2.5 sm:grid-cols-2">
                                    @foreach ($selectedModule->objectives as $objective)
                                        <li wire:key="learning-objective-{{ $selectedModule->getKey() }}-{{ $loop->index }}" class="flex items-start gap-2.5 text-sm leading-6 text-slate-700 dark:text-zinc-300"><flux:icon.check class="mt-1 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" /><span>{{ $objective }}</span></li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif

                        @if ($selectedModule->skills->isNotEmpty())
                            <section class="mt-8" aria-labelledby="module-skills-title">
                                <h3 id="module-skills-title" class="text-base font-semibold text-slate-950 dark:text-white">{{ __('Compétences travaillées') }}</h3>
                                <ul class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($selectedModule->skills as $skill)
                                        <li wire:key="learning-skill-{{ $selectedModule->getKey() }}-{{ $skill->getKey() }}" class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">{{ $skill->localized('name') }}</li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif

                        @if ($selectedModule->projects->isNotEmpty())
                            <section class="mt-9" aria-labelledby="module-project-title">
                                <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-300">{{ __('Mise en pratique') }}</p><h3 id="module-project-title" class="mt-1 text-base font-semibold text-slate-950 dark:text-white">{{ __('Projets de ce module') }}</h3></div><span class="text-xs text-slate-500 dark:text-zinc-400">{{ $selectedModule->projects->count() }} atelier{{ $selectedModule->projects->count() > 1 ? 's' : '' }}</span></div>
                                <div class="mt-4 divide-y divide-slate-200 border-y border-slate-200 dark:divide-zinc-800 dark:border-zinc-800">
                                    @foreach ($selectedModule->projects as $project)
                                        <article wire:key="learning-project-{{ $project->getKey() }}" class="py-5" x-data="{ openSubmission: false }">
                                            <div class="flex flex-wrap items-start justify-between gap-3"><h4 class="font-semibold text-slate-950 dark:text-white">{{ $project->localized('title') }}</h4><div class="flex flex-wrap gap-1.5">@if ($project->deadline_days)<span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600 dark:bg-zinc-800 dark:text-zinc-300">{{ $project->deadline_days }} j</span>@endif @if ($project->points)<span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600 dark:bg-zinc-800 dark:text-zinc-300">{{ $project->points }} pts</span>@endif @if ($project->is_mandatory)<span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">{{ __('Obligatoire') }}</span>@endif</div></div>
                                            @if (filled($project->localized('description')))<p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600 dark:text-zinc-400">{{ $project->localized('description') }}</p>@endif
                                            <a href="{{ route('formations.projects.show', ['formation' => $formation->slug, 'project' => $project->slug]) }}" wire:navigate class="mt-3 inline-flex min-h-9 items-center gap-2 rounded-lg text-sm font-semibold text-emerald-800 hover:text-emerald-700 dark:text-emerald-300 dark:hover:text-emerald-200">{{ __('Consulter l’énoncé complet') }} <flux:icon.arrow-right class="size-4" /></a>
                                            <button type="button" x-on:click="openSubmission = ! openSubmission" x-bind:aria-expanded="openSubmission.toString()" class="mt-3 inline-flex min-h-9 items-center gap-2 rounded-lg text-sm font-semibold text-emerald-800 hover:text-emerald-700 dark:text-emerald-300 dark:hover:text-emerald-200">
                                                <flux:icon.arrow-up-tray class="size-4" /> <span x-text="openSubmission ? 'Fermer la remise' : 'Remettre mon projet'">{{ __('Remettre mon projet') }}</span>
                                            </button>
                                            <div x-cloak x-show="openSubmission" class="mt-3 border-t border-slate-200 pt-1 dark:border-zinc-800">
                                                <livewire:formations.submit-module-project :project="$project" :key="'learning-project-submission-'.$project->getKey()" />
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </section>
                        @endif

                            </section>

                            <section id="lesson-panel-summary" role="tabpanel" aria-labelledby="lesson-tab-summary" x-cloak x-show="activeTab === 'summary'" x-transition.opacity.duration.150ms class="mx-auto w-full max-w-5xl px-4 pt-6 sm:px-8 lg:px-10">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200"><flux:icon.book-open-text class="size-5" /></span>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-300">{{ __('Module :number sur :total', ['number' => str_pad((string) $moduleNumber, 2, '0', STR_PAD_LEFT), 'total' => $moduleCount]) }}</p>
                                        <h3 id="module-lesson-content-title" class="mt-1 text-lg font-semibold text-slate-950 dark:text-white">{{ __('Contenu du cours') }}</h3>
                                    </div>
                                </div>

                                <div
                                    class="mt-4 grid gap-6 lg:gap-10"
                                    x-bind:class="headings.length > 0 ? 'lg:grid-cols-[13rem_minmax(0,1fr)]' : 'lg:grid-cols-1'"
                                    wire:key="module-summary-layout-{{ $selectedModule->getKey() }}"
                                    x-data="{
                                        headings: [],
                                        activeHeading: null,
                                        observer: null,
                                        init() {
                                            const article = this.$refs.article;
                                            const elements = Array.from(article.querySelectorAll('h1, h2, h3, h4, h5, h6'));

                                            this.headings = elements.map((element, index) => {
                                                const label = element.textContent.trim();

                                                if (!label) {
                                                    return null;
                                                }

                                                if (!element.id) {
                                                    element.id = 'module-summary-{{ $selectedModule->getKey() }}-' + index;
                                                }

                                                return {
                                                    id: element.id,
                                                    label,
                                                    level: Number(element.tagName.substring(1)),
                                                };
                                            }).filter(Boolean);

                                            this.activeHeading = this.headings[0]?.id ?? null;

                                            if (!this.headings.length || !('IntersectionObserver' in window)) {
                                                return;
                                            }

                                            this.observer = new IntersectionObserver((entries) => {
                                                const visibleEntries = entries.filter((entry) => entry.isIntersecting);

                                                if (!visibleEntries.length) {
                                                    return;
                                                }

                                                const activationLine = window.innerHeight * 0.18;
                                                const activeEntry = visibleEntries.reduce((closest, entry) => {
                                                    const entryDistance = Math.abs(entry.boundingClientRect.top - activationLine);
                                                    const closestDistance = Math.abs(closest.boundingClientRect.top - activationLine);

                                                    return entryDistance < closestDistance ? entry : closest;
                                                });

                                                this.activeHeading = activeEntry.target.id;
                                            }, { rootMargin: '-18% 0px -72% 0px', threshold: 0 });

                                            elements.forEach((element) => this.observer.observe(element));
                                        },
                                        goToHeading(headingId) {
                                            this.activeHeading = headingId;
                                            const heading = document.getElementById(headingId);

                                            if (!heading) {
                                                return;
                                            }

                                            window.history.replaceState(null, '', '#' + headingId);
                                            heading.scrollIntoView({
                                                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                                                block: 'start',
                                            });
                                        },
                                        destroy() {
                                            this.observer?.disconnect();
                                        },
                                    }"
                                >
                                    <aside x-show="headings.length > 0" x-cloak class="min-w-0 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:self-start lg:overflow-y-auto lg:border-r lg:border-slate-200/70 lg:pr-6 dark:border-zinc-800/70">
                                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500 dark:text-zinc-500">{{ __('Sur cette page') }}</p>
                                        <nav class="mt-3" aria-label="{{ __('Sections du résumé') }}">
                                            <ol class="flex w-full gap-2 overflow-x-auto overscroll-x-contain pb-2 lg:flex-col lg:gap-0 lg:overflow-x-visible lg:pb-0">
                                                <template x-for="heading in headings" :key="heading.id">
                                                    <li class="min-w-0 shrink-0 lg:shrink">
                                                        <a
                                                            :href="'#' + heading.id"
                                                            x-on:click.prevent="goToHeading(heading.id)"
                                                            :aria-current="activeHeading === heading.id ? 'location' : null"
                                                            :class="{
                                                                'border-emerald-500 bg-emerald-50 text-emerald-950 dark:border-emerald-400 dark:bg-emerald-950/40 dark:text-emerald-200': activeHeading === heading.id,
                                                                'border-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-950 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-white': activeHeading !== heading.id,
                                                                'lg:pl-3': heading.level <= 2,
                                                                'lg:pl-6': heading.level === 3,
                                                                'lg:pl-9': heading.level >= 4,
                                                            }"
                                                            class="block min-h-10 rounded-lg border px-3 py-2 text-left text-sm leading-5 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/50 lg:min-h-0 lg:w-full lg:rounded-none lg:border-y-0 lg:border-r-0 lg:border-l-2"
                                                        >
                                                            <span x-text="heading.label"></span>
                                                        </a>
                                                    </li>
                                                </template>
                                            </ol>
                                        </nav>
                                    </aside>

                                    <article x-ref="article" class="min-w-0 border-y border-slate-200/60 bg-transparent py-6 dark:border-zinc-800/60 sm:py-8">
                                        @if (filled($moduleDescription))
                                            <div class="prose prose-slate max-w-none text-[0.95rem] leading-7 dark:prose-invert prose-p:my-4 prose-ul:my-4 prose-ol:my-4 prose-li:my-1.5 prose-headings:scroll-mt-24">{!! $moduleDescription !!}</div>
                                        @else
                                            <flux:callout variant="warning" icon="book-open" :heading="__('Le contenu de cette leçon n’est pas encore disponible')">
                                                <flux:callout.text>{{ __('Le formateur ajoutera ici le cours à lire pour ce module. Vous pouvez poursuivre avec les objectifs, les ressources et les activités disponibles.') }}</flux:callout.text>
                                            </flux:callout>
                                        @endif
                                    </article>
                                </div>
                            </section>

                            <section id="lesson-panel-notes" role="tabpanel" aria-labelledby="lesson-tab-notes" x-cloak x-show="activeTab === 'notes'" x-transition.opacity.duration.150ms class="mx-auto w-full max-w-5xl px-4 pt-6 sm:px-8 lg:px-10">
                                <div class="mx-auto max-w-3xl border-y border-slate-200/60 py-5 dark:border-zinc-800/60 sm:py-6">
                                    <div class="flex items-start gap-3">
                                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200"><flux:icon.pencil-square class="size-5" /></span>
                                        <div><h3 class="font-semibold text-slate-950 dark:text-white">{{ __('Mes notes sur cette leçon') }}</h3><p class="mt-1 text-sm leading-6 text-slate-600 dark:text-zinc-400">{{ __('Vos notes sont enregistrées pour ce module et vous les retrouverez à votre prochaine visite.') }}</p></div>
                                    </div>
                                    @if (auth()->check())
                                        <form wire:submit="saveLessonNote" class="mt-5">
                                            <label for="lesson-note-{{ $selectedModule->getKey() }}" class="mb-2 block text-sm font-medium text-slate-800 dark:text-zinc-200">{{ __('Notes personnelles') }}</label>
                                            <textarea id="lesson-note-{{ $selectedModule->getKey() }}" wire:model="lessonNote" rows="7" maxlength="10000" placeholder="{{ __('Notez ici les notions à retenir, vos questions ou vos exemples…') }}" class="block w-full resize-y rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm leading-6 text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white dark:placeholder:text-zinc-500"></textarea>
                                            @error('lessonNote')<p class="mt-2 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                                            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                                <p class="text-xs text-slate-500 dark:text-zinc-400">{{ __('10 000 caractères maximum.') }} @if ($lessonNoteSaved)<span class="ml-1 inline-flex items-center gap-1 font-medium text-emerald-700 dark:text-emerald-300"><flux:icon.check-circle class="size-4" />{{ __('Enregistré') }}</span>@endif</p>
                                                <button type="submit" wire:loading.attr="disabled" wire:target="saveLessonNote" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-60 dark:bg-emerald-400 dark:text-emerald-950 dark:hover:bg-emerald-300"><flux:icon.arrow-down-tray wire:loading.remove wire:target="saveLessonNote" class="size-4" /><flux:icon.arrow-path wire:loading wire:target="saveLessonNote" class="size-4 animate-spin" />{{ __('Enregistrer mes notes') }}</button>
                                            </div>
                                        </form>
                                    @else
                                        <a href="{{ route('login') }}" wire:navigate class="mt-5 inline-flex min-h-10 items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-400 dark:text-emerald-950">{{ __('Connectez-vous pour enregistrer vos notes') }} <flux:icon.arrow-right class="size-4" /></a>
                                    @endif
                                </div>
                            </section>

                            <section id="lesson-panel-resources" role="tabpanel" aria-labelledby="lesson-tab-resources" x-cloak x-show="activeTab === 'resources'" x-transition.opacity.duration.150ms class="mx-auto w-full max-w-5xl px-4 pt-6 sm:px-8 lg:px-10">
                                <div class="mx-auto max-w-3xl">
                                    <h3 class="font-semibold text-slate-950 dark:text-white">{{ __('Ressources de la formation') }}</h3>
                                    @if ($formationVideos->isNotEmpty())
                                        <ul class="mt-4 divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-900">
                                            @foreach ($formationVideos as $formationVideo)
                                                <li wire:key="formation-learning-resource-{{ $formationVideo->getKey() }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-4">
                                                    <span class="flex min-w-0 items-center gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200"><flux:icon.video-camera class="size-5" /></span><span class="min-w-0"><span class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $formationVideo->name ?: __('Vidéo de la formation') }}</span><span class="mt-0.5 block text-xs text-slate-500 dark:text-zinc-400">{{ __('Ressource vidéo') }}</span></span></span>
                                                    <a href="{{ route('formations.media', [$formation->slug, $formationVideo->getKey()]) }}" target="_blank" rel="noopener" class="inline-flex min-h-9 shrink-0 items-center gap-2 rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-700 hover:border-emerald-400 hover:text-emerald-800 dark:border-zinc-700 dark:text-zinc-200 dark:hover:text-emerald-300">{{ __('Ouvrir') }} <flux:icon.arrow-top-right-on-square class="size-4" /></a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="mt-3 rounded-xl border border-dashed border-slate-300 p-5 text-sm text-slate-600 dark:border-zinc-700 dark:text-zinc-400">{{ __('Aucune ressource supplémentaire n’est disponible pour le moment.') }}</p>
                                    @endif
                                </div>
                            </section>

                            <section id="lesson-panel-discussion" role="tabpanel" aria-labelledby="lesson-tab-discussion" x-cloak x-show="activeTab === 'discussion'" x-transition.opacity.duration.150ms class="mx-auto w-full max-w-5xl px-4 pt-6 sm:px-8 lg:px-10">
                                <div class="mx-auto max-w-3xl border-y border-slate-200/60 py-5 dark:border-zinc-800/60 sm:py-6">
                                    <span class="grid size-10 place-items-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200"><flux:icon.chat-bubble-left-right class="size-5" /></span>
                                    <h3 class="mt-4 font-semibold text-slate-950 dark:text-white">{{ __('Échangez avec le formateur et les apprenants') }}</h3>
                                    <p class="mt-1 text-sm leading-6 text-slate-600 dark:text-zinc-400">{{ __('Posez une question sur cette leçon et retrouvez les réponses dans l’espace Questions-réponses.') }}</p>
                                    <a href="{{ route('questions.index', ['module' => $selectedModule->getKey()]) }}" wire:navigate class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-lg border border-emerald-700/20 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-100 dark:border-emerald-300/20 dark:bg-emerald-400/10 dark:text-emerald-200 dark:hover:bg-emerald-400/15">{{ __('Ouvrir la discussion de ce module') }} <flux:icon.arrow-right class="size-4" /></a>
                                </div>
                            </section>
                        </div>

                        <section class="mt-9 border-t border-slate-200 pt-7 dark:border-zinc-800" aria-labelledby="module-assessment-title">
                            <div class="flex items-start gap-3"><span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200"><flux:icon.clipboard-document-check class="size-5" /></span><div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-300">{{ __('Étape de validation') }}</p><h3 id="module-assessment-title" class="mt-1 text-base font-semibold text-slate-950 dark:text-white">{{ __('Évaluation du module') }}</h3><p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600 dark:text-zinc-400">{{ __('Répondez aux questions sur cette leçon. La progression est mise à jour après la réussite de l’évaluation et l’approbation des projets obligatoires.') }}</p></div></div>
                            <div class="mt-4 divide-y divide-slate-200 border-y border-slate-200 dark:divide-zinc-800 dark:border-zinc-800">
                                <?php if ($selectedAssessmentRows->isNotEmpty()): ?>
                                    <?php foreach ($selectedAssessmentRows as $assessmentRow): ?>
                                    @php
                                        $assessment = $assessmentRow['assessment'];
                                        $attempt = $assessmentRow['attempt'];
                                        $assessmentStatus = match (true) {
                                            $attempt?->status === 'completed' => ['Correction en cours', 'text-amber-800 dark:text-amber-200'],
                                            $attempt?->status === 'graded' && $attempt->passed => ['Réussie', 'text-emerald-800 dark:text-emerald-200'],
                                            $attempt?->status === 'graded' => ['À retenter', 'text-rose-800 dark:text-rose-200'],
                                            $attempt?->status === 'started' => ['En cours', 'text-sky-800 dark:text-sky-200'],
                                            default => ['À commencer', 'text-slate-500 dark:text-zinc-400'],
                                        };
                                        $assessmentAction = $attempt?->status === 'graded' && ! $attempt->passed ? 'Recommencer' : ($attempt?->status === 'graded' ? 'Voir le résultat' : 'Commencer');
                                    @endphp
                                    <article wire:key="learning-assessment-{{ $assessment->getKey() }}" class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <h4 class="text-sm font-semibold text-slate-950 dark:text-white">{{ $assessment->localized('title') }}</h4>
                                            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">
                                                {{ ucfirst($assessment->type) }} · seuil de réussite {{ number_format((float) $assessment->passing_score, 0) }}%
                                                <?php if ($assessment->duration_minutes): ?> · {{ $assessment->duration_minutes }} min<?php endif; ?>
                                            </p>
                                            <?php if ($attempt?->score !== null): ?>
                                                <p class="mt-1 text-xs font-medium {{ $assessmentStatus[1] }}">{{ $assessmentStatus[0] }} · score {{ number_format((float) $attempt->score, 0) }}%</p>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($this->canAttemptAssessment($assessment)): ?>
                                            <a href="{{ route('assessments.take', $assessment) }}" wire:navigate class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-slate-950 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-800 dark:bg-white dark:text-slate-950 dark:hover:bg-emerald-200">{{ $assessmentAction }} <flux:icon.arrow-right class="size-4" /></a>
                                        <?php elseif (! auth()->check()): ?>
                                            <a href="{{ route('login') }}" class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-semibold text-slate-700 dark:border-zinc-700 dark:text-zinc-200">{{ __('Se connecter') }}</a>
                                        <?php else: ?>
                                            <span class="text-xs font-medium text-slate-500 dark:text-zinc-400">{{ __('Accès apprenant requis') }}</span>
                                        <?php endif; ?>
                                    </article>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="py-4 text-sm text-slate-600 dark:text-zinc-400">{{ __('L’évaluation de ce module n’est pas encore publiée.') }}</p>
                                <?php endif; ?>
                            </div>
                        </section>

                        @if ($nextModule && ! $this->isModuleLocked($nextModule))
                            <div class="mt-7 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-100 px-4 py-4 dark:bg-zinc-900"><div class="min-w-0"><p class="text-xs font-medium text-slate-500 dark:text-zinc-400">{{ __('Étape suivante') }}</p><p class="mt-1 truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $nextModule->localized('title') }}</p></div><button type="button" wire:click="selectModule('{{ $nextModule->getKey() }}')" class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-lg bg-white px-3.5 py-2 text-sm font-semibold text-slate-800 ring-1 ring-slate-200 hover:ring-emerald-300 dark:bg-zinc-800 dark:text-white dark:ring-zinc-700"><flux:icon.arrow-right class="size-4" /> {{ __('Continuer') }}</button></div>
                        @endif
                    @endif
                </div>
            @endif
            @if (! $selectedModule)
                <div class="mx-auto max-w-2xl py-16 text-center"><span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200"><flux:icon.academic-cap class="size-6" /></span><h2 class="mt-4 text-xl font-semibold text-slate-950 dark:text-white">{{ __('Le programme est en préparation') }}</h2><p class="mt-2 text-sm leading-6 text-slate-600 dark:text-zinc-400">{{ __('Aucun module actif n’est encore disponible pour cette formation.') }}</p></div>
            @endif
        </section>


    </main>
</div>
