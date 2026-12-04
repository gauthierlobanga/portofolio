<?php

use App\Models\CommentReport;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationQuestion;
use App\Models\FormationQuestionReply;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Notifications\FormationQuestionAnswered;
use App\Notifications\FormationQuestionAsked;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Questions-réponses')] #[Layout('layouts::app.sidebar')] class extends Component
{
    public string $search = '';

    public string $filter = 'all';

    public string $moduleId = '';

    #[Url(as: 'question')]
    public string $selectedQuestionId = '';

    public bool $showQuestionForm = false;

    public string $questionTitle = '';

    public string $questionBody = '';

    public string $questionModuleId = '';

    public string $replyBody = '';

    public bool $showReportForm = false;

    public string $reportTargetType = '';

    public string $reportTargetId = '';

    public string $reportReason = 'spam';

    public string $reportDetails = '';

    public function updatedModuleId(): void
    {
        $this->selectedQuestionId = '';
    }

    public function cancelQuestion(): void
    {
        $this->reset('questionTitle', 'questionBody', 'questionModuleId');
        $this->resetValidation();
        $this->showQuestionForm = false;
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'mine', 'unanswered', 'resolved'], true) ? $filter : 'all';
        $this->selectedQuestionId = '';
    }

    public function selectQuestion(string $questionId): void
    {
        abort_unless($this->questionQuery()->whereKey($questionId)->exists(), 404);

        $this->selectedQuestionId = $questionId;
        $this->replyBody = '';
        $this->cancelReport();
    }

    public function createQuestion(): void
    {
        $validated = $this->validate(
            [
                'questionModuleId' => ['required', 'uuid'],
                'questionTitle' => ['required', 'string', 'max:200'],
                'questionBody' => ['required', 'string', 'max:10000'],
            ],
            [],
            [
                'questionModuleId' => 'module',
                'questionTitle' => 'titre',
                'questionBody' => 'question',
            ],
        );

        $module = $this->accessibleModules()->firstWhere('id', $validated['questionModuleId']);
        abort_unless($module instanceof FormationModule, 403);

        $question = FormationQuestion::query()->create([
            'formation_module_id' => $module->getKey(),
            'user_id' => auth()->id(),
            'title' => Str::squish($validated['questionTitle']),
            'body' => trim($validated['questionBody']),
        ]);

        $this->selectedQuestionId = (string) $question->getKey();
        $this->moduleId = (string) $module->getKey();
        $this->questionTitle = '';
        $this->questionBody = '';
        $this->questionModuleId = '';
        $this->showQuestionForm = false;
        $this->filter = 'all';

        $module->formation->loadMissing('user.media');
        $trainer = $module->formation->user;

        if ($trainer && (string) $trainer->getKey() !== (string) auth()->id()) {
            $trainer->notify(new FormationQuestionAsked($question));
        }

        Flux::toast(heading: __('Question publiée'), text: __('Votre question est visible dans la communauté de la formation.'), variant: 'success');
    }

    public function postReply(): void
    {
        $validated = $this->validate(['replyBody' => ['required', 'string', 'max:10000']]);
        $question = $this->currentQuestion();

        abort_unless($question !== null && ! $question->is_resolved, 404);

        $reply = FormationQuestionReply::query()->create([
            'formation_question_id' => $question->getKey(),
            'user_id' => auth()->id(),
            'body' => trim($validated['replyBody']),
        ]);

        $question->loadMissing('user.media');
        $author = $question->user;

        if ($author && (string) $author->getKey() !== (string) auth()->id()) {
            $author->notify(new FormationQuestionAnswered($reply));
        }

        $this->replyBody = '';
        unset($this->selectedQuestion);

        Flux::toast(text: __('La réponse a été publiée dans la discussion.'), heading: __('Réponse publiée'), variant: 'success');
    }

    public function startReport(string $targetType, string $targetId): void
    {
        $question = $this->currentQuestion();
        $user = auth()->user();
        abort_unless($question !== null && $user instanceof User, 404);

        $target = match ($targetType) {
            'question' => $question,
            'reply' => $question->replies()->whereKey($targetId)->firstOrFail(),
            default => abort(422),
        };

        abort_unless((string) $target->user_id !== (string) $user->getKey(), 403);

        if ($target->reports()->where('user_id', $user->getKey())->exists()) {
            Flux::toast(heading: __('Signalement déjà envoyé'), text: __('Vous avez déjà signalé ce contenu.'), variant: 'warning');

            return;
        }

        $this->reportTargetType = $targetType;
        $this->reportTargetId = (string) $target->getKey();
        $this->reportReason = 'spam';
        $this->reportDetails = '';
        $this->showReportForm = true;
        $this->resetValidation();
    }

    public function cancelReport(): void
    {
        $this->reset('showReportForm', 'reportTargetType', 'reportTargetId', 'reportReason', 'reportDetails');
        $this->reportReason = 'spam';
        $this->resetValidation();
    }

    public function submitReport(): void
    {
        $validated = $this->validate(
            [
                'reportReason' => ['required', Rule::in(['spam', 'harassment', 'inappropriate', 'hate_speech', 'personal_data', 'other'])],
                'reportDetails' => ['nullable', 'string', 'max:1000'],
            ],
            [],
            [
                'reportReason' => __('Motif'),
                'reportDetails' => __('Détails'),
            ],
        );

        $question = $this->currentQuestion();
        $user = auth()->user();
        abort_unless($question !== null && $user instanceof User, 404);

        $target = match ($this->reportTargetType) {
            'question' => $question->getKey() === $this->reportTargetId ? $question : null,
            'reply' => $question->replies()->whereKey($this->reportTargetId)->first(),
            default => null,
        };

        abort_unless($target !== null && (string) $target->user_id !== (string) $user->getKey(), 404);

        DB::transaction(function () use ($target, $user, $validated): void {
            User::query()->lockForUpdate()->findOrFail($user->getKey());
            $target->reports()->firstOrCreate(
                ['user_id' => $user->getKey()],
                [
                    'reason' => $validated['reportReason'],
                    'details' => filled($validated['reportDetails'] ?? null) ? trim($validated['reportDetails']) : null,
                ],
            );
        });

        $this->cancelReport();
        unset($this->selectedQuestion);
        Flux::toast(heading: __('Signalement transmis'), text: __('L’équipe de modération examinera ce contenu.'), variant: 'success');
    }

    public function toggleResolved(): void
    {
        $question = $this->currentQuestion();
        abort_unless($question !== null, 404);
        $this->authorizeQuestionManagement($question);

        $question->update(['is_resolved' => ! $question->is_resolved]);
        unset($this->selectedQuestion);
    }

    public function markBestAnswer(string $replyId): void
    {
        $question = $this->currentQuestion();
        abort_unless($question !== null, 404);
        $this->authorizeQuestionManagement($question);

        DB::transaction(function () use ($question, $replyId): void {
            $lockedQuestion = FormationQuestion::query()
                ->where('is_hidden', false)
                ->whereKey($question->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorizeQuestionManagement($lockedQuestion);

            $reply = $lockedQuestion->replies()
                ->whereKey($replyId)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedQuestion->replies()->update(['is_best_answer' => false]);
            $reply->update(['is_best_answer' => true]);
            $lockedQuestion->update(['is_resolved' => true]);
        });

        unset($this->selectedQuestion);
    }

    public function toggleReplyVote(string $replyId): void
    {
        $question = $this->currentQuestion();
        abort_unless($question !== null, 404);

        $reply = $question->replies()->whereKey($replyId)->firstOrFail();
        $user = auth()->user();
        abort_unless($user instanceof User && (string) $reply->user_id !== (string) $user->getKey(), 403);

        $isHelpful = DB::transaction(function () use ($reply, $user): bool {
            $voter = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $hasVoted = $reply->votes()->whereKey($voter->getKey())->exists();

            if ($hasVoted) {
                $reply->votes()->detach($voter->getKey());

                return false;
            }

            $reply->votes()->attach($voter->getKey());

            return true;
        });

        unset($this->selectedQuestion);
        Flux::toast(heading: $isHelpful ? __('Réponse marquée comme utile') : __('Vote retiré'), text: $isHelpful ? __('Votre vote aidera les autres apprenants à repérer cette réponse.') : __('Votre vote a été retiré de cette réponse.'), variant: 'success');
    }

    private function currentQuestion(): ?FormationQuestion
    {
        return $this->selectedQuestionId !== '' ? $this->questionQuery()->whereKey($this->selectedQuestionId)->first() : null;
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $modules = $this->accessibleModules();
        $moduleIds = $modules->modelKeys();
        $baseQuery = FormationQuestion::query()->where('is_hidden', false)->whereIn('formation_module_id', $moduleIds);
        $filteredQuery = clone $baseQuery;
        $search = Str::squish($this->search);

        if ($this->moduleId !== '' && in_array($this->moduleId, $moduleIds, true)) {
            $filteredQuery->where('formation_module_id', $this->moduleId);
        }

        if ($search !== '') {
            $filteredQuery->where(function (Builder $query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%')->orWhere('body', 'like', '%'.$search.'%');
            });
        }

        $filteredQuery->withExists(['reports as has_user_reported' => fn ($query) => $query->where('user_id', auth()->id())]);

        match ($this->filter) {
            'mine' => $filteredQuery->where('user_id', auth()->id()),
            'unanswered' => $filteredQuery->whereDoesntHave('replies'),
            'resolved' => $filteredQuery->where('is_resolved', true),
            default => null,
        };

        $questions = $filteredQuery
            ->with(['user.media', 'module.formation'])
            ->withCount('replies')
            ->latest()
            ->limit(100)
            ->get();
        $selectedQuestion = $this->selectedQuestionId !== '' ? $questions->firstWhere('id', $this->selectedQuestionId) : $questions->first();

        if ($selectedQuestion) {
            $selectedQuestion->load([
                'replies' => fn ($query) => $query
                    ->with('user.media')
                    ->withCount('votes')
                    ->withExists([
                        'votes as is_voted_by_current_user' => fn ($votesQuery) => $votesQuery->whereKey(auth()->id()),
                        'reports as has_user_reported' => fn ($reportsQuery) => $reportsQuery->where('user_id', auth()->id()),
                    ]),
            ]);
            $this->selectedQuestionId = (string) $selectedQuestion->getKey();
        } else {
            $this->selectedQuestionId = '';
        }

        return [
            'modules' => $modules,
            'questions' => $questions,
            'selectedQuestion' => $selectedQuestion,
            'questionCounts' => [
                'all' => (clone $baseQuery)->count(),
                'mine' => (clone $baseQuery)->where('user_id', auth()->id())->count(),
                'unanswered' => (clone $baseQuery)->whereDoesntHave('replies')->count(),
                'resolved' => (clone $baseQuery)->where('is_resolved', true)->count(),
            ],
            'isTrainer' => $this->canManageAnyQuestion(),
            'userId' => (string) auth()->id(),
        ];
    }

    /** @return EloquentCollection<int, FormationModule> */
    private function accessibleModules(): EloquentCollection
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $formationIds = $user
            ->formationRegistrations()
            ->withActiveAccess()
            ->pluck('formation_id');

        if ($this->canManageAnyQuestion()) {
            $trainerFormations = Formation::query()
                ->when(! $user->hasAnyRole(['super_admin', 'admin', 'Manager']), fn (Builder $query): Builder => $query->where('user_id', $user->getKey()))
                ->pluck('id');
            $formationIds = $formationIds->concat($trainerFormations);
        }

        $modules = FormationModule::query()
            ->whereIn('formation_id', $formationIds->unique()->values())
            ->where('is_active', true)
            ->whereHas('formation', fn (Builder $query): Builder => $query->where('is_active', true)->whereNotNull('published_at')->where('published_at', '<=', now()))
            ->with('formation')
            ->orderBy('formation_id')
            ->orderBy('sort_order')
            ->get();

        $isAdministrator = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
        $isTrainer = $this->canManageAnyQuestion();

        return $modules
            ->filter(function (FormationModule $module) use ($user, $isAdministrator, $isTrainer): bool {
                if ($isAdministrator) {
                    return true;
                }

                $isAssignedTrainer = $isTrainer && (string) $module->formation?->user_id === (string) $user->getKey();

                return $isAssignedTrainer || (($module->formation?->canAccessModuleContent($module, $user) ?? false) && $module->prerequisitesSatisfiedFor((string) $user->getKey()));
            })
            ->values();
    }

    private function questionQuery(): Builder
    {
        return FormationQuestion::query()
            ->where('is_hidden', false)
            ->whereIn('formation_module_id', $this->accessibleModules()->modelKeys());
    }

    private function canManageAnyQuestion(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->canAccessTrainerDashboard();
    }

    private function authorizeQuestionManagement(FormationQuestion $question): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $isAuthor = (string) $question->user_id === (string) $user->getKey();
        $formation = $question->module?->formation;
        $isAssignedTrainer = $formation !== null && $user->hasAnyRole(['trainer', 'formateur']) && (string) $formation->user_id === (string) $user->getKey();
        $isAdministrator = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);

        abort_unless($isAuthor || $isAssignedTrainer || $isAdministrator, 403);
    }
};
?>

<flux:main data-no-global-animations
    class="min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto w-full max-w-7xl space-y-7">
        <header class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
            <div>
                <nav class="mb-4 flex items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]"
                    aria-label="{{ __('Fil d’Ariane') }}">
                    <a href="{{ route('formations.suivi') }}" wire:navigate
                        class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Mes formations') }}</a>
                    <flux:icon.chevron-right class="size-4" />
                    <span aria-current="page"
                        class="text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Questions-réponses') }}</span>
                </nav>
                <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Questions-réponses') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">
                    {{ __('Posez vos questions au formateur et à la communauté, puis retrouvez les réponses par module.') }}
                </p>
            </div>
            <flux:button type="button" variant="primary" icon="chat-bubble-left-right"
                wire:click="$toggle('showQuestionForm')">{{ __('Poser une question') }}</flux:button>
        </header>

        @if ($showQuestionForm)
            <form wire:submit="createQuestion"
                class="rounded-2xl border border-emerald-800/30 bg-white p-5 dark:border-emerald-500/30 dark:bg-[#0c1815] sm:p-6">
                <div class="grid gap-4 md:grid-cols-2">
                    <flux:field>
                        <x-responsive-select id="question-module-select" :label="__('Module concerné')" model="questionModuleId"
                            :live="false" :value="$questionModuleId" :placeholder="__('Choisir un module')" :options="$modules
                                ->mapWithKeys(
                                    fn($module) => [
                                        (string) $module->getKey() =>
                                            $module->formation->title . ' · ' . $module->title,
                                    ],
                                )
                                ->all()" searchable />
                        <flux:error name="questionModuleId" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Titre') }}</flux:label>
                        <flux:input wire:model="questionTitle" maxlength="200"
                            :placeholder="__('Résumez votre question')" />
                        <flux:error name="questionTitle" />
                    </flux:field>
                </div>
                <flux:field class="mt-4">
                    <flux:label>{{ __('Votre question') }}</flux:label>
                    <flux:textarea wire:model="questionBody" rows="4" maxlength="10000"
                        :placeholder="__('Décrivez le problème et ce que vous avez déjà essayé…')" />
                    <flux:error name="questionBody" />
                </flux:field>
                <div class="mt-4 flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="cancelQuestion">{{ __('Annuler') }}
                    </flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled"
                        wire:target="createQuestion">{{ __('Publier la question') }}</flux:button>
                </div>
            </form>
        @endif

        @if ($modules->isEmpty())
            <section
                class="rounded-2xl border border-dashed border-[#b7d1c7] bg-white p-10 text-center dark:border-[#1a332c] dark:bg-[#0c1815]">
                <flux:icon.chat-bubble-left-right class="mx-auto size-8 text-emerald-700 dark:text-emerald-400" />
                <h2 class="mt-4 text-lg font-semibold">{{ __('Aucune formation accessible') }}</h2>
                <p class="mt-2 text-sm text-[#587068] dark:text-[#8aa39c]">
                    {{ __('Les échanges apparaîtront ici après votre inscription à une formation.') }}</p>
            </section>
        @else
            <div class="grid items-start gap-5 xl:grid-cols-[minmax(20rem,0.8fr)_minmax(0,1.2fr)]">
                <section class="min-w-0 space-y-4" aria-label="{{ __('Liste des questions') }}">
                    <div
                        class="space-y-3 rounded-2xl border border-[#cfe3dc] bg-white p-4 dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <flux:input wire:model.live.debounce.250ms="search" icon="magnifying-glass"
                            :placeholder="__('Rechercher une question…')" :aria-label="__('Rechercher une question')" />
                        <x-responsive-select id="questions-module-filter" :aria-label="__('Filtrer par module')" model="moduleId"
                            :value="$moduleId" :options="['' => __('Tous les modules')] +
                                $modules
                                    ->mapWithKeys(
                                        fn($module) => [
                                            (string) $module->getKey() =>
                                                $module->formation->title . ' · ' . $module->title,
                                        ],
                                    )
                                    ->all()" searchable />
                        <nav class="flex flex-wrap gap-2" aria-label="{{ __('Filtrer les questions') }}">
                            @foreach (['all' => __('Toutes'), 'mine' => __('Mes questions'), 'unanswered' => __('Sans réponse'), 'resolved' => __('Résolues')] as $key => $label)
                                <button type="button" wire:click="setFilter('{{ $key }}')"
                                    aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                                    class="inline-flex min-h-9 items-center gap-2 rounded-full border px-3 text-sm font-medium {{ $filter === $key ? 'border-emerald-600 bg-emerald-50 text-emerald-800 dark:border-emerald-500 dark:bg-emerald-950/50 dark:text-emerald-300' : 'border-[#cfe3dc] text-[#587068] hover:border-emerald-400 dark:border-[#1a332c] dark:text-[#a6b9b1]' }}">{{ $label }}<span
                                        class="text-xs opacity-70">{{ $questionCounts[$key] }}</span></button>
                            @endforeach
                        </nav>
                    </div>

                    <div class="space-y-3">
                        @forelse ($questions as $question)
                            <button type="button" wire:key="question-card-{{ $question->getKey() }}"
                                wire:click="selectQuestion('{{ $question->getKey() }}')"
                                class="block w-full rounded-2xl border p-4 text-left transition {{ $selectedQuestion?->is($question) ? 'border-emerald-700 bg-emerald-50/80 dark:border-emerald-500 dark:bg-emerald-950/30' : 'border-[#cfe3dc] bg-white hover:border-emerald-500/60 dark:border-[#1a332c] dark:bg-[#0c1815] dark:hover:border-emerald-700' }}">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p
                                            class="flex min-w-0 items-center gap-2 text-xs text-[#71877f] dark:text-[#8aa39c]">
                                            <x-user-avatar :user="$question->user" size="size-6" />
                                            <span class="truncate">{{ $question->module->title }} ·
                                                {{ $question->user->name }}</span>
                                        </p>
                                        <h2 class="mt-2 font-semibold leading-6">{{ $question->title }}</h2>
                                    </div>
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $question->is_resolved ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-300' }}">{{ $question->is_resolved ? __('Résolue') : ($question->replies_count ? __('Réponses') : __('Sans réponse')) }}</span>
                                </div>
                                <p class="mt-2 line-clamp-2 text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">
                                    {{ $question->body }}</p>
                                <div class="mt-3 flex items-center gap-3 text-xs text-[#71877f] dark:text-[#8aa39c]">
                                    <span>{{ trans_choice('1 réponse|:count réponses', (int) $question->replies_count, ['count' => (int) $question->replies_count]) }}</span><span>·</span><time
                                        datetime="{{ $question->created_at?->toIso8601String() }}">{{ $question->created_at?->diffForHumans() }}</time>
                                </div>
                            </button>
                        @empty
                            <div
                                class="rounded-2xl border border-dashed border-[#b7d1c7] px-5 py-12 text-center text-sm text-[#587068] dark:border-[#1a332c] dark:text-[#8aa39c]">
                                {{ __('Aucune question ne correspond à ces filtres.') }}</div>
                        @endforelse
                    </div>
                </section>

                <section class="min-w-0" aria-label="{{ __('Détail de la question sélectionnée') }}">
                    @if ($selectedQuestion)
                        <article
                            class="space-y-5 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-7">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-full border border-emerald-700/30 px-3 py-1 font-mono text-xs text-emerald-800 dark:text-emerald-300">{{ $selectedQuestion->module->title }}</span>
                                <span
                                    class="rounded-full border border-emerald-700/30 px-3 py-1 text-xs font-medium text-emerald-800 dark:text-emerald-300">{{ $selectedQuestion->is_resolved ? __('Résolue') : __('En cours') }}</span>
                            </div>
                            <header>
                                <h2 class="text-2xl font-semibold leading-tight">{{ $selectedQuestion->title }}</h2>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                    <p class="flex items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]">
                                        <x-user-avatar :user="$selectedQuestion->user" size="size-8" />
                                        <span>{{ $selectedQuestion->user->name }} ·
                                            {{ $selectedQuestion->created_at?->diffForHumans() }}</span>
                                    </p>
                                    @if ((string) $selectedQuestion->user_id !== $userId)
                                        @if ($selectedQuestion->has_user_reported)
                                            <span class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]"
                                                role="status">{{ __('Signalement transmis') }}</span>
                                        @else
                                            <button type="button"
                                                wire:click="startReport('question', '{{ $selectedQuestion->getKey() }}')"
                                                class="min-h-9 rounded-lg px-3 text-sm font-semibold text-[#587068] hover:bg-rose-50 hover:text-rose-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:text-[#a6b9b1] dark:hover:bg-rose-950/30 dark:hover:text-rose-200">{{ __('Signaler la question') }}</button>
                                        @endif
                                    @endif
                                </div>
                            </header>
                            @if ($showReportForm)
                                <form wire:submit="submitReport"
                                    class="space-y-4 rounded-xl border border-rose-200 bg-rose-50/60 p-4 dark:border-rose-900/50 dark:bg-rose-950/15"
                                    aria-labelledby="report-form-heading">
                                    <div>
                                        <h3 id="report-form-heading" class="font-semibold">
                                            {{ __('Signaler :target', ['target' => $reportTargetType === 'question' ? __('cette question') : __('cette réponse')]) }}
                                        </h3>
                                        <p class="mt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">
                                            {{ __('Le signalement est visible uniquement par l’équipe de modération.') }}
                                        </p>
                                    </div>
                                    <div>
                                        <label for="reportReason"
                                            class="mb-1.5 block text-sm font-medium">{{ __('Motif') }}</label>
                                        <select id="reportReason" wire:model="reportReason"
                                            class="min-h-11 w-full rounded-xl border border-[#cfe3dc] bg-white px-3 text-sm text-[#0b1a16] focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20 dark:border-[#31443b] dark:bg-[#09120f] dark:text-[#e8f2ef]">
                                            <option value="spam">{{ __('Spam ou publicité') }}</option>
                                            <option value="harassment">{{ __('Harcèlement ou intimidation') }}
                                            </option>
                                            <option value="inappropriate">{{ __('Contenu inapproprié') }}</option>
                                            <option value="hate_speech">{{ __('Discours haineux') }}</option>
                                            <option value="personal_data">{{ __('Données personnelles') }}</option>
                                            <option value="other">{{ __('Autre motif') }}</option>
                                        </select>
                                        <flux:error name="reportReason" />
                                    </div>
                                    <flux:field>
                                        <flux:label>{{ __('Détails (facultatif)') }}</flux:label>
                                        <flux:textarea wire:model="reportDetails" rows="3" maxlength="1000"
                                            :placeholder="__('Ajoutez un contexte utile à l’équipe…')" />
                                        <flux:error name="reportDetails" />
                                    </flux:field>
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <flux:button type="button" variant="ghost" wire:click="cancelReport">
                                            {{ __('Annuler') }}</flux:button>
                                        <flux:button type="submit" variant="danger" wire:loading.attr="disabled"
                                            wire:target="submitReport">{{ __('Envoyer le signalement') }}
                                        </flux:button>
                                    </div>
                                </form>
                            @endif
                            <p class="whitespace-pre-line text-sm leading-7 text-[#30443d] dark:text-[#c5d5ce]">
                                {{ $selectedQuestion->body }}</p>

                            @if ($selectedQuestion->replies->isNotEmpty())
                                <section class="space-y-3 border-t border-[#e3eee9] pt-5 dark:border-[#1a332c]"
                                    aria-labelledby="replies-heading">
                                    <h3 id="replies-heading" class="text-lg font-semibold">
                                        {{ trans_choice('1 réponse|:count réponses', $selectedQuestion->replies->count(), ['count' => $selectedQuestion->replies->count()]) }}
                                    </h3>
                                    @foreach ($selectedQuestion->replies as $reply)
                                        <article wire:key="question-reply-{{ $reply->getKey() }}"
                                            class="rounded-xl border p-4 {{ $reply->is_best_answer ? 'border-emerald-600/60 bg-emerald-50/70 dark:border-emerald-600/50 dark:bg-emerald-950/25' : 'border-[#cfe3dc] bg-[#f8fbf9] dark:border-[#1a332c] dark:bg-[#09120f]' }}">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-2">
                                                    <x-user-avatar :user="$reply->user" size="size-8" />
                                                    <div>
                                                        <h4 class="font-semibold">{{ $reply->user->name }}</h4>
                                                        <p class="text-xs text-[#71877f] dark:text-[#8aa39c]">
                                                            {{ $reply->created_at?->diffForHumans() }}</p>
                                                    </div>
                                                </div>
                                                @if ($reply->is_best_answer)
                                                    <span
                                                        class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">{{ __('Meilleure réponse') }}</span>
                                                @endif
                                                @if (!$reply->is_best_answer && ((string) $selectedQuestion->user_id === $userId || $isTrainer))
                                                    <button type="button"
                                                        wire:click="markBestAnswer('{{ $reply->getKey() }}')"
                                                        class="text-xs font-semibold text-emerald-800 hover:underline dark:text-emerald-300">{{ __('Choisir comme meilleure réponse') }}</button>
                                                @endif
                                            </div>
                                            <p
                                                class="mt-3 whitespace-pre-line text-sm leading-6 text-[#30443d] dark:text-[#c5d5ce]">
                                                {{ $reply->body }}</p>
                                            <div
                                                class="mt-4 flex items-center justify-between gap-3 border-t border-[#dce9e4] pt-3 dark:border-[#1a332c]">
                                                @if ((string) $reply->user_id !== $userId)
                                                    <button type="button"
                                                        wire:click="toggleReplyVote('{{ $reply->getKey() }}')"
                                                        wire:loading.attr="disabled"
                                                        wire:target="toggleReplyVote('{{ $reply->getKey() }}')"
                                                        aria-pressed="{{ $reply->is_voted_by_current_user ? 'true' : 'false' }}"
                                                        class="inline-flex min-h-9 items-center gap-2 rounded-lg border px-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 {{ $reply->is_voted_by_current_user ? 'border-emerald-600 bg-emerald-50 text-emerald-900 dark:border-emerald-500/50 dark:bg-emerald-950/40 dark:text-emerald-200' : 'border-[#cfe3dc] text-[#587068] hover:border-emerald-500 hover:text-emerald-800 dark:border-[#1a332c] dark:text-[#a6b9b1] dark:hover:text-emerald-300' }}">
                                                        <svg class="size-4" aria-hidden="true" fill="none"
                                                            stroke="currentColor" stroke-width="1.7"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M7 10v12M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 3a3.13 3.13 0 0 1 3 2.88Z" />
                                                        </svg>
                                                        {{ $reply->is_voted_by_current_user ? __('Utile') : __('Marquer comme utile') }}
                                                        <span
                                                            class="tabular-nums">{{ number_format((int) $reply->votes_count) }}</span>
                                                    </button>
                                                    @if ($reply->has_user_reported)
                                                        <span class="text-xs text-[#71877f] dark:text-[#8aa39c]"
                                                            role="status">{{ __('Signalée') }}</span>
                                                    @else
                                                        <button type="button"
                                                            wire:click="startReport('reply', '{{ $reply->getKey() }}')"
                                                            class="min-h-9 rounded-lg px-2 text-sm font-semibold text-[#587068] hover:text-rose-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:text-[#a6b9b1] dark:hover:text-rose-200">{{ __('Signaler') }}</button>
                                                    @endif
                                                @else
                                                    <span
                                                        class="inline-flex items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]"
                                                        aria-label="{{ trans_choice(':count vote utile|:count votes utiles', (int) $reply->votes_count, ['count' => (int) $reply->votes_count]) }}"><svg
                                                            class="size-4" aria-hidden="true" fill="none"
                                                            stroke="currentColor" stroke-width="1.7"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M7 10v12M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 3a3.13 3.13 0 0 1 3 2.88Z" />
                                                        </svg>
                                                        {{ trans_choice(':count vote utile|:count votes utiles', (int) $reply->votes_count, ['count' => (int) $reply->votes_count]) }}</span>
                                                @endif
                                            </div>
                                        </article>
                                    @endforeach
                                </section>
                            @else
                                <p
                                    class="rounded-xl bg-[#f4faf8] p-4 text-sm text-[#587068] dark:bg-[#09120f] dark:text-[#8aa39c]">
                                    {{ __('Aucune réponse pour le moment. Partagez une piste pour aider l’apprenant.') }}
                                </p>
                            @endif

                            @if (!$selectedQuestion->is_resolved)
                                <form wire:submit="postReply"
                                    class="border-t border-[#e3eee9] pt-5 dark:border-[#1a332c]">
                                    <flux:field>
                                        <flux:label>{{ __('Votre réponse') }}</flux:label>
                                        <flux:textarea wire:model="replyBody" rows="4" maxlength="10000"
                                            :placeholder="__('Partagez votre solution ou une piste…')" />
                                        <flux:error name="replyBody" />
                                    </flux:field>
                                    <div class="mt-3 flex flex-wrap justify-between gap-2">
                                        @if ((string) $selectedQuestion->user_id === $userId || $isTrainer)
                                            <flux:button type="button" variant="outline" icon="check"
                                                wire:click="toggleResolved">
                                                {{ __('Marquer comme :state', ['state' => __($selectedQuestion->is_resolved ? 'ouverte' : 'résolue')]) }}
                                            </flux:button>
                                        @else
                                            <span></span>
                                        @endif
                                        <flux:button type="submit" variant="primary" icon="paper-airplane"
                                            wire:loading.attr="disabled" wire:target="postReply">
                                            {{ __('Publier la réponse') }}</flux:button>
                                    </div>
                                </form>
                            @elseif ((string) $selectedQuestion->user_id === $userId || $isTrainer)
                                <flux:button type="button" variant="outline" wire:click="toggleResolved">
                                    {{ __('Rouvrir la question') }}</flux:button>
                            @endif
                        </article>
                    @else
                        <div
                            class="grid min-h-64 place-items-center rounded-2xl border border-dashed border-[#b7d1c7] p-8 text-center text-sm text-[#587068] dark:border-[#1a332c] dark:text-[#8aa39c]">
                            {{ __('Choisissez une question dans la liste ou posez-en une nouvelle.') }}</div>
                    @endif
                </section>
            </div>
        @endif
    </div>
</flux:main>
