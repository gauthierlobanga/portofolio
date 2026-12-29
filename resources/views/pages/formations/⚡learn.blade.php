<?php

use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationChapter;
use App\Models\FormationLesson;
use App\Models\FormationLessonProgress;
use App\Models\FormationLessonBookmark;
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

    #[Locked]
    public ?string $activeLessonId = null;

    public int $lessonPositionSeconds = 0;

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
                                ->with('formation')
                                ->orderBy('created_at');
                        },
                    ]);
            },
            'chapters' => function (Builder|HasMany $query): void {
                $query
                    ->where('is_published', true)
                    ->orderBy('sort_order')
                    ->with(['lessons' => function (Builder|HasMany $lessonQuery): void {
                        $lessonQuery->where('is_published', true)->orderBy('sort_order');
                    }]);
            },
            'assessments' => function (Builder|HasMany $query): void {
                $query
                    ->where('is_active', true)
                    ->with('formation')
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

    public function selectedLesson(): ?FormationLesson
    {
        if (blank($this->activeLessonId)) {
            return null;
        }

        return $this->formation->chapters
            ->flatMap(fn (FormationChapter $chapter): Collection => $chapter->lessons)
            ->firstWhere('id', $this->activeLessonId);
    }

    public function lessonBookmarks(): Collection
    {
        $user = Auth::user();

        if (! $user instanceof User || blank($this->activeLessonId)) {
            return collect();
        }

        return FormationLessonBookmark::query()
            ->where('user_id', $user->getKey())
            ->where('formation_lesson_id', $this->activeLessonId)
            ->orderBy('position_seconds')
            ->get();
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

    public function selectLesson(string $lessonId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $lesson = FormationLesson::query()
            ->with(['chapter.module', 'chapter.formation'])
            ->whereKey($lessonId)
            ->where('is_published', true)
            ->firstOrFail();

        abort_unless((string) $lesson->chapter?->formation_id === (string) $this->formation->getKey(), 404);
        abort_unless($this->formation->canAccessLearningContent($user), 403);

        if ($lesson->formation_module_id !== null) {
            $module = $this->formation->modules->firstWhere('id', $lesson->formation_module_id);

            if (! $module instanceof FormationModule || $this->isModuleLocked($module) || ! $this->canAccessModule($module)) {
                abort(403);
            }

            $this->activeModuleId = (string) $module->getKey();
        }

        $progress = FormationLessonProgress::query()->firstOrNew([
            'user_id' => $user->getKey(),
            'formation_lesson_id' => $lesson->getKey(),
        ]);
        $progress->started_at ??= now();
        $progress->last_accessed_at = now();
        $progress->save();

        $this->activeLessonId = (string) $lesson->getKey();
        $this->lessonPositionSeconds = (int) $progress->position_seconds;
    }

    public function openPaidModule(string $moduleId): void
    {
        $module = $this->formation->modules->firstWhere('id', $moduleId);

        abort_unless(
            $module instanceof FormationModule
            && $module->is_active
            && $module->is_paid
            && (float) ($this->formation->price ?? 0) <= 0
            && ! $this->isModuleLocked($module),
            404,
        );

        $this->redirectRoute(
            'formations.show',
            [
                'formation' => $this->formation->slug,
                'module' => $module->slug,
            ],
            navigate: true,
        );
    }

    public function updateLessonPosition(int $positionSeconds, ?int $durationSeconds = null): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && filled($this->activeLessonId), 403);

        $lesson = FormationLesson::query()
            ->whereKey($this->activeLessonId)
            ->where('is_published', true)
            ->firstOrFail();

        $duration = max(0, (int) ($durationSeconds ?? $lesson->duration_seconds ?? 0));
        $position = max(0, min($positionSeconds, $duration > 0 ? $duration : $positionSeconds));
        $completion = $duration > 0
            ? min(100, round(($position / $duration) * 100, 2))
            : 0;

        FormationLessonProgress::query()->updateOrCreate(
            [
                'user_id' => $user->getKey(),
                'formation_lesson_id' => $lesson->getKey(),
            ],
            [
                'position_seconds' => $position,
                'duration_seconds' => $duration > 0 ? $duration : null,
                'completion_percent' => $completion,
                'started_at' => now(),
                'completed_at' => $completion >= 90 ? now() : null,
                'last_accessed_at' => now(),
            ],
        );

        $this->lessonPositionSeconds = $position;
    }

    public function toggleLessonBookmark(?int $positionSeconds = null): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && filled($this->activeLessonId), 403);

        $lesson = FormationLesson::query()->whereKey($this->activeLessonId)->firstOrFail();
        $position = $positionSeconds !== null ? max(0, $positionSeconds) : $this->lessonPositionSeconds;

        $bookmark = FormationLessonBookmark::query()
            ->where('user_id', $user->getKey())
            ->where('formation_lesson_id', $lesson->getKey())
            ->where('position_seconds', $position)
            ->first();

        if ($bookmark) {
            $bookmark->delete();
        } else {
            FormationLessonBookmark::query()->create([
                'user_id' => $user->getKey(),
                'formation_lesson_id' => $lesson->getKey(),
                'position_seconds' => $position,
                'label' => __('Repère à :time', ['time' => gmdate('i:s', $position)]),
            ]);
        }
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
        $user = Auth::user();
        $assessments = $this->formation->modules
            ->flatMap(fn (FormationModule $module): Collection => $module->assessments)
            ->concat($this->formation->assessments)
            ->filter(fn (Assessment $assessment): bool => ! $assessment->requiresRegisteredParticipants()
                || $assessment->hasActiveParticipant($user instanceof User ? $user : null))
            ->unique('id')
            ->values();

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
            return $assessment->availabilityState() === 'available';
        }

        return $this->assessmentAccessEnabled && $assessment->isAvailableFor($user);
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

<div id="formation-learning-workspace" data-no-global-animations class="no-transition min-h-dvh bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]" x-data="{ sidebarHidden: false }">
    <header class="sticky top-0 z-10 border-b border-emerald-950/[0.08] bg-white/95 backdrop-blur-sm dark:border-white/[0.08] dark:bg-[#0c1815]/95 lg:z-40">
        <div class="mx-auto flex min-h-14 max-w-[1680px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <a href="{{ route('formations.show', $formation) }}" wire:navigate aria-label="{{ __('Retour à la présentation de la formation') }}"
                    class="inline-flex size-9 shrink-0 items-center justify-center rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:text-emerald-300">
                    <flux:icon.arrow-left class="size-4" />
                </a>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Espace d’apprentissage') }}</p>
                    <p class="truncate text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ $formation->localized('title') }}</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <button type="button" @click="sidebarHidden = !sidebarHidden"
                    class="hidden h-9 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-2.5 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 lg:inline-flex dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                    <flux:icon.bars-3-bottom-right class="size-4 text-emerald-600 dark:text-emerald-400" />
                    <span x-text="sidebarHidden ? '{{ __('Afficher le sommaire') }}' : '{{ __('Mode focus') }}'"></span>
                </button>
                @auth
                    <a href="{{ route('formations.suivi') }}" wire:navigate
                        class="hidden h-9 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 sm:inline-flex dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                        <flux:icon.chart-bar class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                        {{ __('Mon suivi') }}
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="hidden h-9 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 text-xs font-semibold text-[#173d31] sm:inline-flex dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                        {{ __('Se connecter') }}
                    </a>
                @endauth
                <div class="hidden min-w-40 sm:block">
                    <div class="flex items-center justify-between gap-3 text-[11px]">
                        <span class="font-semibold text-[#0b1f1a] dark:text-white">{{ $progressPercent }} % terminé</span>
                        <span class="font-mono text-[#5c7d71] dark:text-[#8ea99e]">{{ $completedModuleCount }}/{{ $moduleCount }}</span>
                    </div>
                    <x-progress-bar :value="$progressPercent" :label="__('Progression de la formation')" height="h-1.5" radius="rounded-xs" class="mt-1.5" />
                </div>
            </div>
        </div>
    </header>

    <main class="grid w-full lg:grid-cols-[minmax(0,1fr)_22rem]" :style="sidebarHidden ? 'grid-template-columns:minmax(0,1fr)' : ''">
        <aside x-show="!sidebarHidden"
            class="formation-learn-sidebar order-2 border-t border-emerald-950/[0.08] bg-white lg:col-start-2 lg:row-start-1 lg:order-2 lg:sticky lg:top-14 lg:h-[calc(100dvh-3.5rem)] lg:max-h-none lg:overflow-y-auto lg:border-l lg:border-t-0 dark:border-white/[0.08] dark:bg-[#0c1815]"
            aria-label="{{ __('Contenu du cours') }}">
            <div class="border-b border-emerald-950/[0.08] p-5 dark:border-white/[0.08]">
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Sommaire du cours') }}</p>
                <h1 class="mt-1 text-base font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Contenu du cours') }}</h1>
                <div class="mt-4 flex items-end justify-between gap-3">
                    <p class="text-xs font-medium text-[#4f6d63] dark:text-[#9cb2a9]">{{ $completedModuleCount }} sur {{ $moduleCount }} leçons terminées</p>
                    <span class="font-mono text-xs font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $progressPercent }} %</span>
                </div>
                <x-progress-bar :value="$progressPercent" :label="__('Progression de la formation')" height="h-1.5" radius="rounded-xs" class="mt-2" />
            </div>

            <ol class="divide-y divide-emerald-950/[0.06] dark:divide-white/[0.06]">
                @forelse ($modules as $module)
                    @php
                        $isCompleted = in_array((string) $module->getKey(), $completedModuleIds, true);
                        $isLocked = $this->isModuleLocked($module);
                        $isSelected = $selectedModule?->is($module) ?? false;
                        $moduleProject = $module->projects->first();
                    @endphp
                    <li wire:key="learning-path-module-{{ $module->getKey() }}">
                        <button type="button" wire:click="selectModule('{{ $module->getKey() }}')" x-on:click="if (window.innerWidth < 1024) { window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); }" @disabled($isLocked) aria-current="{{ $isSelected ? 'step' : 'false' }}"
                            class="flex w-full gap-3 border-l-2 px-4 py-3.5 text-left transition-colors sm:px-5 {{ $isSelected ? 'border-l-emerald-600 bg-emerald-500/[0.07] dark:border-l-emerald-400 dark:bg-emerald-500/[0.09]' : 'border-l-transparent hover:bg-[#f8fbf9] dark:hover:bg-[#08120e]' }} {{ $isLocked ? 'cursor-not-allowed opacity-60' : '' }}">
                            <span class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-xs border text-xs font-semibold {{ $isCompleted ? 'border-emerald-600/30 bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : ($isSelected ? 'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#05120d]' : 'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#4f6d63] dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#9cb2a9]') }}">
                                @if ($isCompleted)
                                    <flux:icon.check class="size-3.5" />
                                @elseif ($isLocked)
                                    <flux:icon.lock-closed class="size-3.5" />
                                @else
                                    <span class="font-mono text-[11px] tabular-nums">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-xs font-semibold leading-5 text-[#0b1f1a] dark:text-white">{{ $module->localized('title') }}</span>
                                <span class="mt-0.5 block text-[11px] font-medium {{ $isCompleted ? 'text-emerald-700 dark:text-emerald-400' : 'text-[#5c7d71] dark:text-[#8ea99e]' }}">
                                    {{ $isCompleted ? 'Module terminé' : ($isLocked ? 'Prérequis à terminer' : ($module->projects->isNotEmpty() ? $module->projects->count().' atelier'.($module->projects->count() > 1 ? 's' : '').' pratique'.($module->projects->count() > 1 ? 's' : '') : 'Leçon guidée')) }}
                                </span>
                                @if ($moduleProject)
                                    <span class="mt-1 inline-flex items-center gap-1 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-1.5 py-0.5 text-[10px] text-[#345448] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                                        <flux:icon.code-bracket class="size-3 text-emerald-600 dark:text-emerald-400" />
                                        {{ \Illuminate\Support\Str::limit($moduleProject->localized('title'), 32) }}
                                    </span>
                                @endif
                            </span>
                        </button>
                    </li>
                @empty
                    <li class="p-6 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Le programme de cette formation sera bientôt disponible.') }}</li>
                @endforelse
            </ol>
            <section class="m-4 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]" aria-labelledby="learning-certificate-title">
                <span class="grid size-9 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon.trophy class="size-4" /></span>
                <h2 id="learning-certificate-title" class="mt-3 text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Certificat de réussite') }}</h2>
                <p class="mt-1 text-xs leading-5 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Terminez toutes les leçons et les projets obligatoires pour le débloquer.') }}</p>
            </section>
        </aside>

        <section class="order-1 w-full min-w-0 px-3 py-6 sm:px-6 sm:py-8 lg:col-start-1 lg:row-start-1 lg:order-1 lg:px-8" aria-labelledby="module-title">
            @if ($selectedModule)
                @php
                    $selectedModuleCompleted = $this->isModuleCompleted($selectedModule);
                    $selectedModuleLocked = $this->isModuleLocked($selectedModule);
                    $selectedModuleAccessible = $this->canAccessModule($selectedModule);
                @endphp
                <div class="mx-auto w-full max-w-5xl min-w-0">
                    <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 sm:p-6 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">
                                <span>Module {{ str_pad((string) $moduleNumber, 2, '0', STR_PAD_LEFT) }}</span>
                                <span aria-hidden="true" class="text-[#5c7d71]">·</span>
                                <span>{{ $selectedModuleAccessible ? __('Leçon guidée') : __('Accès au module') }}</span>
                                @if ($selectedModuleCompleted)
                                    <span class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/30 bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold tracking-normal text-emerald-700 dark:text-emerald-300">
                                        <flux:icon.check-circle class="size-3" /> {{ __('Validé') }}
                                    </span>
                                @endif
                            </div>
                            <button type="button" data-share-url="{{ route('formations.learn', ['formation' => $formation->slug, 'module' => $selectedModule->slug]) }}"
                                x-data="{ copied: false, async copy() { try { await navigator.clipboard.writeText(this.$el.dataset.shareUrl); this.copied = true; setTimeout(() => { this.copied = false; }, 2000); } catch { this.copied = false; } } }"
                                x-on:click="copy"
                                class="inline-flex h-8 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-2.5 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                                <flux:icon.share class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                <span x-text="copied ? '{{ __('Lien copié') }}' : '{{ __('Partager') }}'">{{ __('Partager') }}</span>
                            </button>
                        </div>

                        <h2 id="module-title" class="mt-2.5 text-xl font-bold leading-snug tracking-tight text-[#0b1f1a] dark:text-white sm:text-2xl">
                            {{ $selectedModule->localized('title') }}
                        </h2>

                        <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                            @if ($selectedModule->projects->isNotEmpty())
                                <span class="inline-flex items-center gap-1.5"><flux:icon.code-bracket class="size-3.5 text-emerald-600 dark:text-emerald-400" />{{ $selectedModule->projects->count() }} atelier{{ $selectedModule->projects->count() > 1 ? 's' : '' }} pratique{{ $selectedModule->projects->count() > 1 ? 's' : '' }}</span>
                            @endif
                            @if ($selectedModule->skills->isNotEmpty())
                                <span class="inline-flex items-center gap-1.5"><flux:icon.sparkles class="size-3.5 text-emerald-600 dark:text-emerald-400" />{{ $selectedModule->skills->count() }} compétences ciblées</span>
                            @endif
                        </div>
                    </div>

                    @if ($selectedModuleLocked)
                        <div class="mt-5 rounded-sm border border-amber-500/30 bg-white p-5 dark:border-amber-400/25 dark:bg-[#0c1815]" role="status">
                            <h3 class="text-sm font-bold text-[#0b1f1a] dark:text-white">{{ __('Un prérequis reste à valider') }}</h3>
                            <p class="mt-1 text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Terminez le module précédent pour ouvrir cette étape et ses ressources.') }}</p>
                        </div>
                    @elseif (! $selectedModuleAccessible)
                        <div class="mt-5 rounded-sm border border-amber-500/30 bg-amber-500/10 p-5 sm:p-6">
                            <div class="flex items-start gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xs bg-white text-amber-800 dark:bg-[#0c1815] dark:text-amber-300"><flux:icon.lock-closed class="size-4" /></span>
                                <div>
                                    <h3 class="text-sm font-bold text-amber-950 dark:text-amber-100">{{ $selectedModule->is_paid ? 'Module à accès payant' : 'Accès à la formation requis' }}</h3>
                                    <p class="mt-1 text-xs leading-6 text-amber-900 dark:text-amber-200">{{ __('Le contenu, les objectifs et les projets de cette étape s’afficheront lorsque votre accès sera activé.') }}</p>
                                    @if ($selectedModule->is_paid && (float) ($formation->price ?? 0) <= 0)
                                        <button type="button" wire:click="openPaidModule('{{ $selectedModule->getKey() }}')" class="mt-3 inline-flex h-9 items-center gap-1.5 rounded-xs bg-amber-900 px-3.5 text-xs font-semibold text-white hover:bg-amber-800 dark:bg-amber-300 dark:text-amber-950">{{ __('Acheter ce module') }} <flux:icon.arrow-right class="size-3.5" /></button>
                                    @else
                                        <a href="{{ route('formations.show', $formation) }}" wire:navigate class="mt-3 inline-flex h-9 items-center gap-1.5 rounded-xs bg-amber-900 px-3.5 text-xs font-semibold text-white hover:bg-amber-800 dark:bg-amber-300 dark:text-amber-950">{{ __('Voir les options d’accès') }} <flux:icon.arrow-right class="size-3.5" /></a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @else
                        @php
                            $moduleDescription = $this->sanitizedModuleDescription($selectedModule->localized('description'));
                            $selectedLesson = $this->selectedLesson();
                            $lessonBookmarks = $this->lessonBookmarks();
                        @endphp

                        @if ($formation->chapters->isNotEmpty())
                            <section class="mt-5 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5"
                                aria-label="{{ __('Chapitres et leçons') }}">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Structure du cours') }}</p>
                                        <h3 class="mt-1 text-sm font-bold">{{ __('Chapitres et leçons') }}</h3>
                                    </div>
                                    <span class="rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2 py-1 font-mono text-[10px] text-emerald-800 dark:text-emerald-300">
                                        {{ $formation->chapters->sum(fn (FormationChapter $chapter): int => $chapter->lessons->count()) }} {{ __('leçons') }}
                                    </span>
                                </div>
                                <div class="mt-4 space-y-3">
                                    @foreach ($formation->chapters as $chapter)
                                        @if ($chapter->formation_module_id === null || $chapter->formation_module_id === $selectedModule->getKey())
                                            <article wire:key="learning-chapter-{{ $chapter->getKey() }}" class="rounded-xs border border-emerald-950/[0.07] bg-[#f8fbf9] p-3 dark:border-white/[0.07] dark:bg-[#08120e]">
                                                <p class="text-xs font-bold">{{ $chapter->title }}</p>
                                                @if (filled($chapter->description))
                                                    <p class="mt-1 text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ $chapter->description }}</p>
                                                @endif
                                                <div class="mt-2 space-y-1.5">
                                                    @foreach ($chapter->lessons as $lesson)
                                                        @if ($lesson->formation_module_id === null || $lesson->formation_module_id === $selectedModule->getKey())
                                                            <button type="button" wire:click="selectLesson('{{ $lesson->getKey() }}')"
                                                                @class([
                                                                    'flex min-h-10 w-full items-center gap-2 rounded-xs border px-3 text-left text-xs font-semibold transition',
                                                                    'border-emerald-600/35 bg-emerald-50 text-emerald-900 dark:border-emerald-400/30 dark:bg-emerald-400/[0.08] dark:text-emerald-200' => $selectedLesson?->is($lesson),
                                                                    'border-transparent text-[#345448] hover:border-emerald-600/20 hover:bg-white dark:text-[#b8cdc4] dark:hover:border-emerald-400/20 dark:hover:bg-white/[0.04]' => ! $selectedLesson?->is($lesson),
                                                                ])>
                                                                <flux:icon.play-circle class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                                                <span class="min-w-0 flex-1 truncate">{{ $lesson->title }}</span>
                                                                @if ($lesson->duration_seconds)
                                                                    <span class="shrink-0 font-mono text-[10px] opacity-70">{{ gmdate('i:s', $lesson->duration_seconds) }}</span>
                                                                @endif
                                                            </button>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </article>
                                        @endif
                                    @endforeach
                                </div>

                                @if ($selectedLesson)
                                    <div class="mt-4 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.06] p-3">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold">{{ $selectedLesson->title }}</p>
                                                @if (filled($selectedLesson->summary))
                                                    <p class="mt-1 text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ $selectedLesson->summary }}</p>
                                                @endif
                                            </div>
                                            <button type="button" wire:click="toggleLessonBookmark({{ $lessonPositionSeconds }})"
                                                class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-white text-emerald-700 dark:border-emerald-400/20 dark:bg-[#08120e] dark:text-emerald-300"
                                                aria-label="{{ __('Ajouter un signet') }}" title="{{ __('Ajouter un signet') }}">
                                                <flux:icon.bookmark class="size-4" aria-hidden="true" />
                                            </button>
                                        </div>
                                        @if ($selectedLesson->transcript_path)
                                            <a href="{{ \Illuminate\Support\Facades\Storage::url($selectedLesson->transcript_path) }}" target="_blank" rel="noopener"
                                                class="mt-2 inline-flex h-8 items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-white px-2.5 text-[11px] font-semibold text-emerald-800 dark:border-emerald-400/20 dark:bg-[#08120e] dark:text-emerald-300">
                                                <flux:icon.document-text class="size-3.5" />{{ __('Voir la transcription') }}
                                            </a>
                                        @endif
                                        @if (filled($selectedLesson->video_url))
                                            <video controls playsinline preload="metadata"
                                                wire:key="formation-lesson-video-{{ $selectedLesson->getKey() }}"
                                                x-on:loadedmetadata="$wire.lessonPositionSeconds > 0 && ($el.currentTime = $wire.lessonPositionSeconds)"
                                                x-on:timeupdate.throttle.5s="$wire.updateLessonPosition(Math.floor($el.currentTime), Number.isFinite($el.duration) ? Math.floor($el.duration) : null)"
                                                class="mt-3 aspect-video w-full rounded-xs bg-black">
                                                <source src="{{ $selectedLesson->video_url }}">
                                            </video>
                                        @endif
                                        @if ($lessonBookmarks->isNotEmpty())
                                            <div class="mt-3 flex flex-wrap gap-1.5">
                                                @foreach ($lessonBookmarks as $bookmark)
                                                    <button type="button" wire:click="updateLessonPosition({{ $bookmark->position_seconds }}, {{ $selectedLesson->duration_seconds ?? 'null' }})"
                                                        class="rounded-full border border-emerald-600/20 bg-white px-2 py-1 font-mono text-[10px] text-emerald-800 dark:border-emerald-400/20 dark:bg-[#08120e] dark:text-emerald-300">
                                                        {{ gmdate('i:s', $bookmark->position_seconds) }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </section>
                        @endif

                        @if ($moduleVideo && $selectedModule->slug)
                            <figure class="mt-5 w-full overflow-hidden rounded-sm border border-emerald-950/[0.1] bg-[#06140f] dark:border-white/[0.1]">
                                <video wire:key="module-video-{{ $selectedModule->getKey() }}-{{ $moduleVideo->getKey() }}" controls playsinline preload="metadata"
                                    x-on:timeupdate.throttle.5s="$wire.updateLessonPosition(Math.floor($el.currentTime), Number.isFinite($el.duration) ? Math.floor($el.duration) : null)"
                                    @if ($moduleVideo->getCustomProperty('poster')) poster="{{ $moduleVideo->getCustomProperty('poster') }}" @endif class="block aspect-video w-full bg-[#06140f]">
                                    <source src="{{ route('formations.modules.media', [$formation->slug, $selectedModule->slug, $moduleVideo->getKey()]) }}" type="{{ $moduleVideo->mime_type }}">
                                    {{ __('Votre navigateur ne prend pas pas en charge la lecture vidéo.') }}
                                </video>
                                <figcaption class="border-t border-white/[0.08] px-4 py-2.5 text-xs text-emerald-100/80">{{ __('Tutoriel vidéo · :title', ['title' => $selectedModule->localized('title')]) }}</figcaption>
                            </figure>
                        @endif

                        <div class="mt-5 rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]"
                            x-data="{
                                activeTab: '{{ $selectedModule->projects->isNotEmpty() && request()->query('tab') === 'projects' ? 'projects' : 'summary' }}',
                                focusTab(direction) {
                                    const tabs = Array.from(this.$el.querySelectorAll('[role=tab]'));
                                    const currentIndex = tabs.indexOf(document.activeElement);
                                    const nextIndex = direction === 'first' ? 0 : direction === 'last' ? tabs.length - 1 : (currentIndex + direction + tabs.length) % tabs.length;
                                    const nextTab = tabs[nextIndex];
                                    if (!nextTab) { return; }
                                    nextTab.focus();
                                    this.activeTab = nextTab.dataset.tab;
                                },
                            }" wire:key="lesson-tabs-{{ $selectedModule->getKey() }}">
                            <div class="flex gap-1 overflow-x-auto border-b border-emerald-950/[0.08] bg-[#f8fbf9] px-3 pt-2 dark:border-white/[0.08] dark:bg-[#08120e]" role="tablist" aria-orientation="horizontal" aria-label="{{ __('Contenu de la leçon') }}">
                                <button type="button" role="tab" data-tab="overview" id="lesson-tab-overview" aria-controls="lesson-panel-overview" x-bind:aria-selected="activeTab === 'overview'" x-bind:tabindex="activeTab === 'overview' ? 0 : -1" x-on:click="activeTab = 'overview'" x-on:keydown.right.prevent="focusTab(1)" x-on:keydown.left.prevent="focusTab(-1)" x-on:keydown.home.prevent="focusTab('first')" x-on:keydown.end.prevent="focusTab('last')" x-bind:class="activeTab === 'overview' ? 'border-emerald-600 bg-white text-emerald-800 dark:border-emerald-400 dark:bg-[#0c1815] dark:text-emerald-300' : 'border-transparent text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-t-xs border-b-2 px-3.5 text-xs font-semibold transition-colors"><flux:icon.document-text class="size-4" />{{ __('Aperçu') }}</button>
                                <button type="button" role="tab" data-tab="summary" id="lesson-tab-summary" aria-controls="lesson-panel-summary" x-bind:aria-selected="activeTab === 'summary'" x-bind:tabindex="activeTab === 'summary' ? 0 : -1" x-on:click="activeTab = 'summary'" x-on:keydown.right.prevent="focusTab(1)" x-on:keydown.left.prevent="focusTab(-1)" x-on:keydown.home.prevent="focusTab('first')" x-on:keydown.end.prevent="focusTab('last')" x-bind:class="activeTab === 'summary' ? 'border-emerald-600 bg-white text-emerald-800 dark:border-emerald-400 dark:bg-[#0c1815] dark:text-emerald-300' : 'border-transparent text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-t-xs border-b-2 px-3.5 text-xs font-semibold transition-colors"><flux:icon.book-open-text class="size-4" />{{ __('Cours & résumé') }}</button>
                                @if ($selectedModule->projects->isNotEmpty())
                                    <button type="button" role="tab" data-tab="projects" id="lesson-tab-projects" aria-controls="lesson-panel-projects" x-bind:aria-selected="activeTab === 'projects'" x-bind:tabindex="activeTab === 'projects' ? 0 : -1" x-on:click="activeTab = 'projects'" x-on:keydown.right.prevent="focusTab(1)" x-on:keydown.left.prevent="focusTab(-1)" x-on:keydown.home.prevent="focusTab('first')" x-on:keydown.end.prevent="focusTab('last')" x-bind:class="activeTab === 'projects' ? 'border-emerald-600 bg-white text-emerald-800 dark:border-emerald-400 dark:bg-[#0c1815] dark:text-emerald-300' : 'border-transparent text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-t-xs border-b-2 px-3.5 text-xs font-semibold transition-colors"><flux:icon.code-bracket class="size-4" />{{ __('Remise de projet') }}<span class="rounded-xs bg-emerald-500/15 px-1.5 py-0.5 font-mono text-[10px] text-emerald-800 dark:text-emerald-300">{{ $selectedModule->projects->count() }}</span></button>
                                @endif
                                <button type="button" role="tab" data-tab="notes" id="lesson-tab-notes" aria-controls="lesson-panel-notes" x-bind:aria-selected="activeTab === 'notes'" x-bind:tabindex="activeTab === 'notes' ? 0 : -1" x-on:click="activeTab = 'notes'" x-on:keydown.right.prevent="focusTab(1)" x-on:keydown.left.prevent="focusTab(-1)" x-on:keydown.home.prevent="focusTab('first')" x-on:keydown.end.prevent="focusTab('last')" x-bind:class="activeTab === 'notes' ? 'border-emerald-600 bg-white text-emerald-800 dark:border-emerald-400 dark:bg-[#0c1815] dark:text-emerald-300' : 'border-transparent text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-t-xs border-b-2 px-3.5 text-xs font-semibold transition-colors"><flux:icon.pencil-square class="size-4" />{{ __('Notes') }}</button>
                                <button type="button" role="tab" data-tab="resources" id="lesson-tab-resources" aria-controls="lesson-panel-resources" x-bind:aria-selected="activeTab === 'resources'" x-bind:tabindex="activeTab === 'resources' ? 0 : -1" x-on:click="activeTab = 'resources'" x-on:keydown.right.prevent="focusTab(1)" x-on:keydown.left.prevent="focusTab(-1)" x-on:keydown.home.prevent="focusTab('first')" x-on:keydown.end.prevent="focusTab('last')" x-bind:class="activeTab === 'resources' ? 'border-emerald-600 bg-white text-emerald-800 dark:border-emerald-400 dark:bg-[#0c1815] dark:text-emerald-300' : 'border-transparent text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-t-xs border-b-2 px-3.5 text-xs font-semibold transition-colors"><flux:icon.paper-clip class="size-4" />{{ __('Ressources') }}</button>
                                <button type="button" role="tab" data-tab="discussion" id="lesson-tab-discussion" aria-controls="lesson-panel-discussion" x-bind:aria-selected="activeTab === 'discussion'" x-bind:tabindex="activeTab === 'discussion' ? 0 : -1" x-on:click="activeTab = 'discussion'" x-on:keydown.right.prevent="focusTab(1)" x-on:keydown.left.prevent="focusTab(-1)" x-on:keydown.home.prevent="focusTab('first')" x-on:keydown.end.prevent="focusTab('last')" x-bind:class="activeTab === 'discussion' ? 'border-emerald-600 bg-white text-emerald-800 dark:border-emerald-400 dark:bg-[#0c1815] dark:text-emerald-300' : 'border-transparent text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-t-xs border-b-2 px-3.5 text-xs font-semibold transition-colors"><flux:icon.chat-bubble-left-right class="size-4" />{{ __('Discussion') }}</button>
                            </div>

                            <section id="lesson-panel-overview" role="tabpanel" aria-labelledby="lesson-tab-overview" x-cloak x-show="activeTab === 'overview'" x-transition.opacity.duration.150ms class="p-5 sm:p-7">
                                @if (is_array($selectedModule->objectives) && count($selectedModule->objectives) > 0)
                                    <section aria-labelledby="module-objectives-title">
                                        <h3 id="module-objectives-title" class="text-sm font-bold text-[#0b1f1a] dark:text-white">{{ __('Objectifs d’apprentissage') }}</h3>
                                        <ul class="mt-3 grid gap-x-8 gap-y-2.5 sm:grid-cols-2">
                                            @foreach ($selectedModule->objectives as $objective)
                                                <li wire:key="learning-objective-{{ $selectedModule->getKey() }}-{{ $loop->index }}" class="flex items-start gap-2.5 text-xs leading-6 text-[#345448] dark:text-[#b8cdc4]"><flux:icon.check-circle class="mt-1 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" /><span>{{ $objective }}</span></li>
                                            @endforeach
                                        </ul>
                                    </section>
                                @endif

                                @if ($selectedModule->skills->isNotEmpty())
                                    <section class="mt-7" aria-labelledby="module-skills-title">
                                        <h3 id="module-skills-title" class="text-sm font-bold text-[#0b1f1a] dark:text-white">{{ __('Compétences travaillées') }}</h3>
                                        <ul class="mt-3 flex flex-wrap gap-1.5">
                                            @foreach ($selectedModule->skills as $skill)
                                                <li wire:key="learning-skill-{{ $selectedModule->getKey() }}-{{ $skill->getKey() }}" class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 text-xs font-medium text-[#173d31] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#d5e7df]">{{ $skill->localized('name') }}</li>
                                            @endforeach
                                        </ul>
                                    </section>
                                @endif

                                @if ($selectedModule->projects->isNotEmpty())
                                    <div class="mt-7 flex flex-wrap items-center justify-between gap-3 rounded-sm border border-emerald-600/25 bg-emerald-500/[0.06] p-4">
                                        <div>
                                            <p class="text-xs font-bold text-[#0b1f1a] dark:text-white">{{ __('Ateliers pratiques à remettre') }}</p>
                                            <p class="mt-0.5 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Ce module comporte :count projet(s) à soumettre au formateur.', ['count' => $selectedModule->projects->count()]) }}</p>
                                        </div>
                                        <button type="button" @click="activeTab = 'projects'"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-xs bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                            <flux:icon.arrow-up-tray class="size-3.5" />
                                            {{ __('Ouvrir la remise de projet') }}
                                        </button>
                                    </div>
                                @endif
                            </section>

                            @if ($selectedModule->projects->isNotEmpty())
                                <section id="lesson-panel-projects" role="tabpanel" aria-labelledby="lesson-tab-projects" x-cloak x-show="activeTab === 'projects'" x-transition.opacity.duration.150ms class="p-5 sm:p-7">
                                    <div class="flex flex-wrap items-end justify-between gap-3 border-b border-emerald-950/[0.08] pb-4 dark:border-white/[0.08]">
                                        <div>
                                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-400">{{ __('Mise en pratique') }}</p>
                                            <h3 id="module-project-title" class="mt-1 text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Projets de ce module') }}</h3>
                                        </div>
                                        <span class="font-mono text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ $selectedModule->projects->count() }} atelier{{ $selectedModule->projects->count() > 1 ? 's' : '' }}</span>
                                    </div>
                                    <div class="divide-y divide-emerald-950/[0.08] dark:divide-white/[0.08]">
                                        @foreach ($selectedModule->projects as $project)
                                            <article wire:key="learning-project-{{ $project->getKey() }}" class="py-5" x-data="{ openSubmission: {{ $loop->first ? 'true' : 'false' }} }">
                                                <div class="flex flex-wrap items-start justify-between gap-3">
                                                    <div>
                                                        <h4 class="text-sm font-bold text-[#0b1f1a] dark:text-white">{{ $project->localized('title') }}</h4>
                                                        @if (filled($project->localized('description')))
                                                            <p class="mt-1.5 max-w-3xl text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ $project->localized('description') }}</p>
                                                        @endif
                                                    </div>
                                                    <div class="flex flex-wrap gap-1.5">
                                                        @if ($project->deadline_days)<span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-0.5 font-mono text-[11px] font-medium text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]">{{ $project->deadline_days }} j</span>@endif
                                                        @if ($project->points)<span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-0.5 font-mono text-[11px] font-medium text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]">{{ $project->points }} pts</span>@endif
                                                        @if ($project->is_mandatory)<span class="rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Obligatoire') }}</span>@endif
                                                    </div>
                                                </div>
                                                <div class="mt-3 flex flex-wrap items-center gap-3">
                                                    <a href="{{ route('formations.projects.show', ['formation' => $formation->slug, 'project' => $project->slug]) }}" wire:navigate
                                                        class="inline-flex h-8 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                                                        {{ __('Page complète de l’exercice') }} <flux:icon.arrow-up-right class="size-3.5" />
                                                    </a>
                                                    <button type="button" x-on:click="openSubmission = ! openSubmission" x-bind:aria-expanded="openSubmission.toString()"
                                                        class="inline-flex h-8 items-center gap-1.5 rounded-xs bg-emerald-600 px-3 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                                        <flux:icon.arrow-up-tray class="size-3.5" />
                                                        <span x-text="openSubmission ? '{{ __('Masquer la remise') }}' : '{{ __('Remettre mon projet') }}'"></span>
                                                    </button>
                                                </div>
                                                <div x-cloak x-show="openSubmission" class="mt-3">
                                                    <livewire:formations.submit-module-project :project="$project" :key="'learning-project-submission-'.$project->getKey()" />
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                </section>
                            @endif

                            <section id="lesson-panel-summary" role="tabpanel" aria-labelledby="lesson-tab-summary" x-cloak x-show="activeTab === 'summary'" x-transition.opacity.duration.150ms class="p-5 sm:p-7">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon.book-open-text class="size-5" /></span>
                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-400">{{ __('Module :number sur :total', ['number' => str_pad((string) $moduleNumber, 2, '0', STR_PAD_LEFT), 'total' => $moduleCount]) }}</p>
                                        <h3 id="module-lesson-content-title" class="mt-0.5 text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Contenu du cours') }}</h3>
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

                            <section id="lesson-panel-notes" role="tabpanel" aria-labelledby="lesson-tab-notes" x-cloak x-show="activeTab === 'notes'" x-transition.opacity.duration.150ms class="p-5 sm:p-7">
                                <div class="mx-auto max-w-3xl">
                                    <div class="flex items-start gap-3">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon.pencil-square class="size-4" /></span>
                                        <div><h3 class="text-sm font-bold text-[#0b1f1a] dark:text-white">{{ __('Mes notes sur cette leçon') }}</h3><p class="mt-1 text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Vos notes sont enregistrées pour ce module et vous les retrouverez à votre prochaine visite.') }}</p></div>
                                    </div>
                                    @if (auth()->check())
                                        <form wire:submit="saveLessonNote" class="mt-4">
                                            <flux:textarea id="lesson-note-{{ $selectedModule->getKey() }}" wire:model="lessonNote" rows="7" maxlength="10000"
                                                label="{{ __('Notes personnelles') }}"
                                                placeholder="{{ __('Notez ici les notions à retenir, vos questions ou vos exemples…') }}" />
                                            <flux:error name="lessonNote" />
                                            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                                <p class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('10 000 caractères maximum.') }} @if ($lessonNoteSaved)<span class="ml-1 inline-flex items-center gap-1 font-medium text-emerald-700 dark:text-emerald-300"><flux:icon.check-circle class="size-4" />{{ __('Enregistré') }}</span>@endif</p>
                                                <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="saveLessonNote" class="rounded-xs">
                                                    <span wire:loading.remove wire:target="saveLessonNote">{{ __('Enregistrer mes notes') }}</span>
                                                    <span wire:loading wire:target="saveLessonNote">{{ __('Enregistrement…') }}</span>
                                                </flux:button>
                                            </div>
                                        </form>
                                    @else
                                        <a href="{{ route('login') }}" wire:navigate class="mt-4 inline-flex h-9 items-center gap-1.5 rounded-xs bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">{{ __('Connectez-vous pour enregistrer vos notes') }} <flux:icon.arrow-right class="size-3.5" /></a>
                                    @endif
                                </div>
                            </section>

                            <section id="lesson-panel-resources" role="tabpanel" aria-labelledby="lesson-tab-resources" x-cloak x-show="activeTab === 'resources'" x-transition.opacity.duration.150ms class="p-5 sm:p-7">
                                <div class="mx-auto max-w-3xl">
                                    <h3 class="text-sm font-bold text-[#0b1f1a] dark:text-white">{{ __('Ressources de la formation') }}</h3>
                                    @if ($formationVideos->isNotEmpty())
                                        <ul class="mt-4 divide-y divide-emerald-950/[0.08] rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] dark:divide-white/[0.08] dark:border-white/[0.08] dark:bg-[#08120e]">
                                            @foreach ($formationVideos as $formationVideo)
                                                <li wire:key="formation-learning-resource-{{ $formationVideo->getKey() }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5">
                                                    <span class="flex min-w-0 items-center gap-3"><span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon.video-camera class="size-4" /></span><span class="min-w-0"><span class="block truncate text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $formationVideo->name ?: __('Vidéo de la formation') }}</span><span class="mt-0.5 block text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Ressource vidéo') }}</span></span></span>
                                                    <a href="{{ route('formations.media', [$formation->slug, $formationVideo->getKey()]) }}" target="_blank" rel="noopener" class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-white px-3 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df]">{{ __('Ouvrir') }} <flux:icon.arrow-top-right-on-square class="size-3.5" /></a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="mt-3 rounded-xs border border-dashed border-emerald-950/[0.15] p-5 text-xs text-[#4f6d63] dark:border-white/[0.15] dark:text-[#9cb2a9]">{{ __('Aucune ressource supplémentaire n’est disponible pour le moment.') }}</p>
                                    @endif
                                </div>
                            </section>

                            <section id="lesson-panel-discussion" role="tabpanel" aria-labelledby="lesson-tab-discussion" x-cloak x-show="activeTab === 'discussion'" x-transition.opacity.duration.150ms class="p-5 sm:p-7">
                                <div class="mx-auto max-w-3xl">
                                    <span class="grid size-9 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon.chat-bubble-left-right class="size-4" /></span>
                                    <h3 class="mt-3 text-sm font-bold text-[#0b1f1a] dark:text-white">{{ __('Échangez avec le formateur et les apprenants') }}</h3>
                                    <p class="mt-1 text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Posez une question sur cette leçon et retrouvez les réponses dans l’espace Questions-réponses.') }}</p>
                                    <a href="{{ route('questions.index', ['module' => $selectedModule->getKey()]) }}" wire:navigate class="mt-3.5 inline-flex h-9 items-center gap-1.5 rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-3.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-500/15 dark:text-emerald-300">{{ __('Ouvrir la discussion de ce module') }} <flux:icon.arrow-right class="size-3.5" /></a>
                                </div>
                            </section>
                        </div>

                        <section class="mt-5 rounded-sm border border-emerald-950/[0.08] bg-white p-5 sm:p-6 dark:border-white/[0.08] dark:bg-[#0c1815]" aria-labelledby="module-assessment-title">
                            <div class="flex items-start gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon.clipboard-document-check class="size-4" /></span>
                                <div>
                                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-400">{{ __('Étape de validation') }}</p>
                                    <h3 id="module-assessment-title" class="mt-0.5 text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Évaluation du module') }}</h3>
                                    <p class="mt-1 max-w-2xl text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Répondez aux questions sur cette leçon. La progression est mise à jour après la réussite de l’évaluation et l’approbation des projets obligatoires.') }}</p>
                                </div>
                            </div>
                            <div class="mt-4 divide-y divide-emerald-950/[0.08] border-t border-emerald-950/[0.08] dark:divide-white/[0.08] dark:border-white/[0.08]">
                                <?php if ($selectedAssessmentRows->isNotEmpty()): ?>
                                    <?php foreach ($selectedAssessmentRows as $assessmentRow): ?>
                                    @php
                                        $assessment = $assessmentRow['assessment'];
                                        $attempt = $assessmentRow['attempt'];
                                        $availabilityState = $assessment->availabilityState();
                                        $assessmentStatus = match (true) {
                                            $attempt?->status === 'graded' && $attempt->passed => ['Réussie', 'text-emerald-700 dark:text-emerald-300'],
                                            $attempt?->status === 'graded' => ['À retenter', 'text-rose-700 dark:text-rose-300'],
                                            $attempt?->status === 'completed' => ['Correction en cours', 'text-amber-700 dark:text-amber-300'],
                                            $availabilityState === 'upcoming' => ['Ouverture programmée', 'text-sky-700 dark:text-sky-300'],
                                            $availabilityState === 'closed' => ['Évaluation clôturée', 'text-[#5c7d71] dark:text-[#8ea99e]'],
                                            $availabilityState === 'unscheduled' => ['Dates à définir', 'text-amber-700 dark:text-amber-300'],
                                            $attempt?->status === 'started' => ['En cours', 'text-sky-700 dark:text-sky-300'],
                                            default => ['À commencer', 'text-[#5c7d71] dark:text-[#8ea99e]'],
                                        };
                                        $assessmentAction = match (true) {
                                            $attempt?->status === 'started' => __('Reprendre'),
                                            $attempt?->status === 'completed' => __('Voir la correction'),
                                            $attempt?->status === 'graded' && ! $attempt->passed => __('Recommencer'),
                                            $attempt?->status === 'graded' => __('Voir le résultat'),
                                            default => __('Commencer'),
                                        };
                                        $canResumeExpiredAttempt = $attempt?->status === 'started' && $availabilityState === 'closed';
                                        $canViewAssessmentResult = in_array($attempt?->status, ['completed', 'graded'], true);
                                    @endphp
                                    <article wire:key="learning-assessment-{{ $assessment->getKey() }}" class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <h4 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ $assessment->localized('title') }}</h4>
                                            <p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                                                {{ ucfirst($assessment->type) }} · seuil de réussite {{ number_format((float) $assessment->passing_score, 0) }}%
                                                <?php if ($assessment->duration_minutes): ?> · {{ $assessment->duration_minutes }} min<?php endif; ?>
                                            </p>
                                            @if ($assessment->opens_at && $availabilityState === 'upcoming')
                                                <p class="mt-1 text-xs font-medium text-sky-700 dark:text-sky-300">{{ __('Ouverture le :date', ['date' => $assessment->opens_at->translatedFormat('d M Y à H:i')]) }}</p>
                                            @elseif ($assessment->closes_at && $availabilityState === 'available')
                                                <p class="mt-1 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Accessible jusqu’au :date', ['date' => $assessment->closes_at->translatedFormat('d M Y à H:i')]) }}</p>
                                            @elseif ($availabilityState === 'closed')
                                                <p class="mt-1 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('La période de passation est terminée.') }}</p>
                                            @elseif ($availabilityState === 'unscheduled')
                                                <p class="mt-1 text-xs text-amber-700 dark:text-amber-300">{{ __('Les dates de cette évaluation en présentiel seront communiquées par le formateur.') }}</p>
                                            @elseif ($assessment->requiresRegisteredParticipants() && ! $assessment->hasActiveParticipant(auth()->user()))
                                                <p class="mt-1 text-xs text-amber-700 dark:text-amber-300">{{ __('Réservée aux inscriptions confirmées de cette formation.') }}</p>
                                            @endif
                                            <?php if ($attempt?->score !== null): ?>
                                                <p class="mt-1 text-xs font-semibold {{ $assessmentStatus[1] }}">{{ $assessmentStatus[0] }} · score {{ number_format((float) $attempt->score, 0) }}%</p>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($this->canAttemptAssessment($assessment) || $canViewAssessmentResult || $canResumeExpiredAttempt): ?>
                                            <a href="{{ route('assessments.take', $assessment) }}" wire:navigate class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-xs bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">{{ $assessmentAction }} <flux:icon.arrow-right class="size-3.5" /></a>
                                        <?php elseif (! auth()->check()): ?>
                                            <a href="{{ route('login') }}" class="inline-flex h-9 shrink-0 items-center justify-center rounded-xs border border-emerald-950/[0.12] px-3.5 text-xs font-semibold text-[#173d31] dark:border-white/[0.12] dark:text-[#d5e7df]">{{ __('Se connecter') }}</a>
                                        <?php else: ?>
                                            <span class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Accès apprenant requis') }}</span>
                                        <?php endif; ?>
                                    </article>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="py-4 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('L’évaluation de ce module n’est pas encore publiée.') }}</p>
                                <?php endif; ?>
                            </div>
                        </section>

                        @if ($nextModule && ! $this->isModuleLocked($nextModule))
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-sm border border-emerald-950/[0.08] bg-white px-5 py-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Étape suivante') }}</p>
                                    <p class="mt-0.5 truncate text-sm font-bold text-[#0b1f1a] dark:text-white">{{ $nextModule->localized('title') }}</p>
                                </div>
                                <button type="button" wire:click="selectModule('{{ $nextModule->getKey() }}')" class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3.5 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]"><flux:icon.arrow-right class="size-3.5 text-emerald-600 dark:text-emerald-400" /> {{ __('Continuer') }}</button>
                            </div>
                        @endif
                    @endif
                </div>
            @endif
            @if (! $selectedModule)
                <div class="mx-auto max-w-2xl rounded-sm border border-emerald-950/[0.08] bg-white py-14 px-6 text-center dark:border-white/[0.08] dark:bg-[#0c1815]"><span class="mx-auto flex size-11 items-center justify-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon.academic-cap class="size-5" /></span><h2 class="mt-4 text-lg font-bold text-[#0b1f1a] dark:text-white">{{ __('Le programme est en préparation') }}</h2><p class="mt-1.5 text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Aucun module actif n’est encore disponible pour cette formation.') }}</p></div>
            @endif
        </section>
    </main>
</div>
