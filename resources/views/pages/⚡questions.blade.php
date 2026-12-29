<?php

use App\Actions\Community\ModerateReportedContent;
use App\Actions\Questions\GenerateQuestionAssistantAnswer;
use App\Jobs\GenerateQuestionAssistantAnswerJob;
use App\Models\CommentReport;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationQuestion;
use App\Support\SearchTerm;
use App\Models\FormationQuestionReply;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Notifications\ContentReportSubmitted;
use App\Notifications\FormationQuestionAnswered;
use App\Notifications\FormationQuestionAsked;
use App\Services\WebRiskUrlReputation;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\MentionProvider;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Questions-réponses')] #[Layout('layouts::app.sidebar')] class extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public string $search = '';

    public string $filter = 'all';

    #[Url(as: 'module')]
    public string $moduleId = '';

    #[Url(as: 'question')]
    public string $selectedQuestionId = '';

    public bool $showQuestionForm = false;

    public string $questionTitle = '';

    /** @var array{body?: array<string, mixed> | string} */
    public array $questionData = [];

    public string $questionModuleId = '';

    /** @var array{body?: array<string, mixed> | string} */
    public array $replyData = [];

    public bool $showReportForm = false;

    public string $reportTargetType = '';

    public string $reportTargetId = '';

    public string $reportReason = 'spam';

    public string $reportDetails = '';

    public bool $showModerationPanel = false;

    public bool $showMyReportsModal = false;

    public bool $showAssistantSheet = false;

    public string $moderationNote = '';

    public function mount(): void
    {
        $this->questionForm->fill();
        $this->replyForm->fill();
    }

    public function questionForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                RichEditor::make('body')
                    ->label(__('Votre question'))
                    ->placeholder(__('Décrivez le problème et ce que vous avez déjà essayé…'))
                    ->textColors($this->richEditorTextColors())
                    ->toolbarButtons($this->richEditorToolbarButtons())
                    ->floatingToolbars($this->richEditorFloatingToolbars())
                    ->mentions($this->richEditorMentions())
                    ->extraAttributes(['class' => 'question-rich-editor__field'])
                    ->columnSpanFull(),
            ])
            ->statePath('questionData');
    }

    public function replyForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                RichEditor::make('body')
                    ->label(__('Votre réponse'))
                    ->placeholder(__('Partagez votre solution ou une piste…'))
                    ->textColors($this->richEditorTextColors())
                    ->toolbarButtons($this->richEditorToolbarButtons())
                    ->floatingToolbars($this->richEditorFloatingToolbars())
                    ->mentions($this->richEditorMentions())
                    ->extraAttributes(['class' => 'question-rich-editor__field'])
                    ->columnSpanFull(),
            ])
            ->statePath('replyData');
    }

    public function cancelQuestion(): void
    {
        $this->reset('questionTitle', 'questionModuleId');
        $this->questionForm->fill(['body' => '']);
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
        $this->replyForm->fill(['body' => '']);
        $this->cancelReport();
    }

    public function createQuestion(): void
    {
        $questionEditorState = $this->questionForm->getState();
        $questionBody = $this->validatedRichEditorContent(
            'questionData.body',
            is_string($questionEditorState['body'] ?? null) ? $questionEditorState['body'] : '',
        );

        if ($questionBody === null) {
            return;
        }

        $validated = $this->validate(
            [
                'questionModuleId' => ['required', 'uuid'],
                'questionTitle' => ['required', 'string', 'max:200'],
            ],
            [],
            [
                'questionModuleId' => 'module',
                'questionTitle' => 'titre',
            ],
        );

        $module = $this->accessibleModules()->firstWhere('id', $validated['questionModuleId']);
        abort_unless($module instanceof FormationModule, 403);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'questionTitle' => $validated['questionTitle'],
            'questionData.body' => $questionBody,
        ]);

        $question = FormationQuestion::query()->create([
            'formation_module_id' => $module->getKey(),
            'user_id' => auth()->id(),
            'title' => Str::squish($validated['questionTitle']),
            'body' => $questionBody,
        ]);

        $this->selectedQuestionId = (string) $question->getKey();
        $this->moduleId = (string) $module->getKey();
        $this->questionTitle = '';
        $this->questionForm->fill(['body' => '']);
        $this->questionModuleId = '';
        $this->showQuestionForm = false;
        $this->filter = 'all';

        $module->formation->loadMissing('user.media');
        $trainer = $module->formation->user;

        if ($trainer && (string) $trainer->getKey() !== (string) auth()->id()) {
            $trainer->notify(new FormationQuestionAsked($question));
        }

        GenerateQuestionAssistantAnswerJob::dispatch($question)->afterResponse();

        Flux::toast(heading: __('Question publiée'), text: __('Votre question est visible. L’Assistant GauDev prépare une première piste en attendant le formateur.'), variant: 'success');
    }

    public function openAssistantSheet(): void
    {
        $question = $this->currentQuestion();
        abort_unless($question !== null, 404);

        if (blank($question->ai_answer) && ! $question->hasTrainerReply() && ! $question->is_resolved) {
            app(GenerateQuestionAssistantAnswer::class)->execute($question);
            unset($this->selectedQuestion);
        }

        $this->showAssistantSheet = true;
    }

    public function askAssistantFallback(): void
    {
        $question = $this->currentQuestion();
        abort_unless($question !== null, 404);

        if ($question->hasTrainerReply()) {
            Flux::toast(text: __('Un formateur a déjà apporté une réponse officielle à cette question.'), variant: 'info');

            return;
        }

        $rateLimitKey = 'question-assistant:'.(string) auth()->id();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 12)) {
            Flux::toast(heading: __('Patientez un instant'), text: __('Trop de sollicitations de l’assistant. Réessayez dans une minute.'), variant: 'warning');

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);
        app(GenerateQuestionAssistantAnswer::class)->execute($question, true);
        unset($this->selectedQuestion);
        $this->showAssistantSheet = true;

        Flux::toast(heading: __('Assistant GauDev'), text: __('Une suggestion contextualisée vient d’être générée.'), variant: 'success');
    }

    public function postReply(): void
    {
        $replyEditorState = $this->replyForm->getState();
        $replyBody = $this->validatedRichEditorContent(
            'replyData.body',
            is_string($replyEditorState['body'] ?? null) ? $replyEditorState['body'] : '',
        );

        if ($replyBody === null) {
            return;
        }

        $question = $this->currentQuestion();

        abort_unless($question !== null && ! $question->is_resolved, 404);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(['replyData.body' => $replyBody]);

        $reply = FormationQuestionReply::query()->create([
            'formation_question_id' => $question->getKey(),
            'user_id' => auth()->id(),
            'body' => $replyBody,
        ]);

        $question->loadMissing('user.media');
        $author = $question->user;

        if ($author && (string) $author->getKey() !== (string) auth()->id()) {
            $author->notify(new FormationQuestionAnswered($reply));
        }

        $this->replyForm->fill(['body' => '']);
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

        $rateKey = 'report-content:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->addError('reportReason', __('Trop de signalements récents. Réessayez dans :minutes minute(s).', ['minutes' => max(1, (int) ceil($seconds / 60))]));

            return;
        }

        $target = match ($this->reportTargetType) {
            'question' => $question->getKey() === $this->reportTargetId ? $question : null,
            'reply' => $question->replies()->whereKey($this->reportTargetId)->first(),
            default => null,
        };

        abort_unless($target !== null && (string) $target->user_id !== (string) $user->getKey(), 404);

        RateLimiter::hit($rateKey, 3600);

        $autoHidden = false;
        $report = DB::transaction(function () use ($target, $user, $validated, &$autoHidden): CommentReport {
            User::query()->lockForUpdate()->findOrFail($user->getKey());
            $report = $target->reports()->firstOrCreate(
                ['user_id' => $user->getKey()],
                [
                    'reason' => $validated['reportReason'],
                    'details' => filled($validated['reportDetails'] ?? null) ? trim($validated['reportDetails']) : null,
                    'status' => CommentReport::STATUS_PENDING,
                ],
            );

            $pendingCount = $target->reports()->where('status', CommentReport::STATUS_PENDING)->count();
            if ($pendingCount >= 3 && ! $target->is_hidden) {
                $target->update(['is_hidden' => true]);
                if ($target instanceof FormationQuestionReply && $target->is_best_answer) {
                    $target->update(['is_best_answer' => false]);
                    $target->question()->update(['is_resolved' => false]);
                }
                $autoHidden = true;
            }

            return $report;
        });

        if ($report->wasRecentlyCreated) {
            $question->loadMissing('module.formation.user');
            $trainer = $question->module?->formation?->user;
            $admins = User::query()
                ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', ['super_admin', 'admin', 'Manager']))
                ->get();

            $recipients = $admins
                ->when($trainer instanceof User, fn ($collection) => $collection->push($trainer))
                ->unique('id')
                ->reject(fn (User $recipient): bool => (string) $recipient->getKey() === (string) $user->getKey())
                ->values();

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new ContentReportSubmitted($report));
            }
        }

        $this->cancelReport();
        unset($this->selectedQuestion);
        Flux::toast(
            heading: __('Signalement transmis'),
            text: $autoHidden
                ? __('Plusieurs signalements ont déclenché un masquage préventif en attendant la modération.')
                : __('L’équipe de modération examinera ce contenu.'),
            variant: 'success',
        );
    }

    public function moderateReport(string $reportId, string $decision): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $this->canManageAnyQuestion(), 403);

        $moduleIds = $this->accessibleModules()->modelKeys();
        $report = CommentReport::query()
            ->where(function (Builder $query) use ($moduleIds): void {
                $query->whereHas('question', fn (Builder $q): Builder => $q->whereIn('formation_module_id', $moduleIds))
                    ->orWhereHas('reply.question', fn (Builder $r): Builder => $r->whereIn('formation_module_id', $moduleIds));
            })
            ->findOrFail($reportId);

        $moderatorAction = app(ModerateReportedContent::class);
        $note = trim($this->moderationNote) !== '' ? trim($this->moderationNote) : null;

        match ($decision) {
            'resolve' => $moderatorAction->resolve($report, $user, $note),
            'dismiss' => $moderatorAction->dismiss($report, $user, $note),
            'hide' => $moderatorAction->hideContent($report, $user, $note),
            'restore' => $moderatorAction->restoreContent($report, $user, $note),
            default => abort(422),
        };

        $this->moderationNote = '';
        unset($this->selectedQuestion);
        Flux::toast(heading: __('Modération enregistrée'), text: __('Le statut du signalement a été mis à jour.'), variant: 'success');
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
        $search = SearchTerm::normalize($this->search);

        if ($this->moduleId !== '' && in_array($this->moduleId, $moduleIds, true)) {
            $filteredQuery->where('formation_module_id', $this->moduleId);
        }

        if ($search !== '') {
            SearchTerm::whereLike($filteredQuery, ['title', 'body'], $search);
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
        $selectedQuestion = $this->selectedQuestionId !== ''
            ? $questions->firstWhere('id', $this->selectedQuestionId) ?? $questions->first()
            : $questions->first();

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

        $isTrainer = $this->canManageAnyQuestion();
        $pendingReports = $isTrainer
            ? CommentReport::query()
                ->with(['user.media', 'question.module.formation', 'reply.question.module.formation'])
                ->where(function (Builder $query) use ($moduleIds): void {
                    $query->whereHas('question', fn (Builder $q): Builder => $q->whereIn('formation_module_id', $moduleIds))
                        ->orWhereHas('reply.question', fn (Builder $r): Builder => $r->whereIn('formation_module_id', $moduleIds));
                })
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->latest()
                ->limit(25)
                ->get()
            : collect();

        $myReports = CommentReport::query()
            ->where('user_id', auth()->id())
            ->with(['question:id,title', 'reply.question:id,title'])
            ->latest()
            ->limit(20)
            ->get();

        return [
            'modules' => $modules,
            'questions' => $questions,
            'selectedQuestion' => $selectedQuestion,
            'selectedQuestionContent' => $selectedQuestion ? $this->renderRichEditorContent($selectedQuestion->body) : '',
            'replyContents' => $selectedQuestion?->replies
                ->mapWithKeys(fn (FormationQuestionReply $reply): array => [
                    $reply->getKey() => $this->renderRichEditorContent($reply->body),
                ])
                ->all() ?? [],
            'questionCounts' => [
                'all' => (clone $baseQuery)->count(),
                'mine' => (clone $baseQuery)->where('user_id', auth()->id())->count(),
                'unanswered' => (clone $baseQuery)->whereDoesntHave('replies')->count(),
                'resolved' => (clone $baseQuery)->where('is_resolved', true)->count(),
            ],
            'isTrainer' => $isTrainer,
            'pendingReports' => $pendingReports,
            'pendingReportsCount' => $pendingReports->where('status', CommentReport::STATUS_PENDING)->count(),
            'myReports' => $myReports,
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

    /**
     * @return array<array<string | ToolbarButtonGroup>>
     */
    private function richEditorToolbarButtons(): array
    {
        return [
            ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
            [ToolbarButtonGroup::make('Heading', ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'])->icon('fi-o-heading')],
            [ToolbarButtonGroup::make('Alignment', ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'])],
            [ToolbarButtonGroup::make('Paragraph', ['paragraph', 'lead', 'small', 'code', 'highlight', 'horizontalRule', 'details'])],
            ['textColor', 'blockquote', 'codeBlock', 'bulletList', 'orderedList'],
            [ToolbarButtonGroup::make('Table', ['table', 'tableAddColumnBefore', 'tableAddColumnAfter', 'tableDeleteColumn', 'tableAddRowBefore', 'tableAddRowAfter', 'tableDeleteRow', 'tableMergeCells', 'tableSplitCell', 'tableToggleHeaderRow', 'tableToggleHeaderCell', 'tableDelete'])],
            ['grid', 'gridDelete'],
            ['undo', 'redo', 'clearFormatting'],
        ];
    }

    /**
     * @return array<string, TextColor>
     */
    private function richEditorTextColors(): array
    {
        return [
            ...TextColor::getDefaults(),
            'slate' => TextColor::make('Ardoise', '#475569', darkColor: '#94a3b8'),
            'gray' => TextColor::make('Gris', '#6b7280', darkColor: '#9ca3af'),
            'zinc' => TextColor::make('Zinc', '#71717a', darkColor: '#a1a1aa'),
            'neutral' => TextColor::make('Neutre', '#737373', darkColor: '#a3a3a3'),
            'stone' => TextColor::make('Stone', '#78716c', darkColor: '#a8a29e'),
            'red' => TextColor::make('Rouge', '#ef4444', darkColor: '#f87171'),
            'orange' => TextColor::make('Orange', '#f97316', darkColor: '#fb923c'),
            'amber' => TextColor::make('Ambre', '#f59e0b', darkColor: '#fbbf24'),
            'yellow' => TextColor::make('Jaune', '#eab308', darkColor: '#facc15'),
            'lime' => TextColor::make('Citron vert', '#84cc16', darkColor: '#a3e635'),
            'green' => TextColor::make('Vert', '#22c55e', darkColor: '#4ade80'),
            'emerald' => TextColor::make('Émeraude', '#059669', darkColor: '#34d399'),
            'teal' => TextColor::make('Sarcelle', '#0d9488', darkColor: '#2dd4bf'),
            'cyan' => TextColor::make('Cyan', '#06b6d4', darkColor: '#22d3ee'),
            'sky' => TextColor::make('Bleu ciel', '#0ea5e9', darkColor: '#38bdf8'),
            'blue' => TextColor::make('Bleu', '#2563eb', darkColor: '#60a5fa'),
            'indigo' => TextColor::make('Indigo', '#4f46e5', darkColor: '#818cf8'),
            'violet' => TextColor::make('Violet', '#7c3aed', darkColor: '#a78bfa'),
            'purple' => TextColor::make('Pourpre', '#a855f7', darkColor: '#c084fc'),
            'fuchsia' => TextColor::make('Fuchsia', '#d946ef', darkColor: '#e879f9'),
            'pink' => TextColor::make('Rose', '#ec4899', darkColor: '#f472b6'),
            'rose' => TextColor::make('Rose foncé', '#e11d48', darkColor: '#fb7185'),
        ];
    }

    /**
     * @return array<string, array<string>>
     */
    private function richEditorFloatingToolbars(): array
    {
        return [
            'paragraph' => ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link', 'textColor'],
            'heading' => ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'],
            'table' => ['tableAddColumnBefore', 'tableAddColumnAfter', 'tableDeleteColumn', 'tableAddRowBefore', 'tableAddRowAfter', 'tableDeleteRow', 'tableMergeCells', 'tableSplitCell', 'tableToggleHeaderRow', 'tableToggleHeaderCell', 'tableDelete'],
        ];
    }

    /**
     * @return array<MentionProvider>
     */
    private function richEditorMentions(): array
    {
        return [
            MentionProvider::make('@')
                ->getSearchResultsUsing(fn (string $search): array => User::query()
                    ->where('name', 'like', "%{$search}%")
                    ->orderBy('name')
                    ->limit(10)
                    ->pluck('name', 'id')
                    ->all())
                ->getLabelsUsing(fn (array $ids): array => User::query()
                    ->whereIn('id', $ids)
                    ->pluck('name', 'id')
                    ->all()),
        ];
    }

    private function renderRichEditorContent(string|array|null $content): string
    {
        return RichContentRenderer::make($content)
            ->textColors($this->richEditorTextColors())
            ->toHtml();
    }

    private function validatedRichEditorContent(string $field, string $content): ?string
    {
        $renderer = RichContentRenderer::make($content)->textColors($this->richEditorTextColors());
        $plainText = trim($renderer->toText());

        if ($plainText === '') {
            $this->addError($field, __('Ce champ est obligatoire.'));

            return null;
        }

        if (mb_strlen($plainText) > 10000) {
            $this->addError($field, __('Le contenu ne peut pas dépasser 10 000 caractères.'));

            return null;
        }

        $html = $renderer->toHtml();

        if (strlen($html) > 60000) {
            $this->addError($field, __('Le contenu formaté est trop volumineux.'));

            return null;
        }

        return $html;
    }
};
?>

@assets
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
@endassets

<flux:main data-no-global-animations data-questions-page
    class="gaudev-shared-design h-full min-h-0 overflow-y-auto overscroll-y-contain bg-[#f4faf8] px-4 py-7 text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1] sm:px-6 lg:px-8">
    <div class="mx-auto w-full max-w-7xl space-y-6">
        <header class="flex flex-col justify-between gap-5 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:flex-row sm:items-end sm:p-6">
            <div>
                <nav class="mb-3 flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]"
                    aria-label="{{ __('Fil d’Ariane') }}">
                    <a href="{{ route('formations.suivi') }}" wire:navigate
                        class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Mes formations') }}</a>
                    <flux:icon.chevron-right class="size-3.5 opacity-60" />
                    <span aria-current="page"
                        class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Questions-réponses') }}</span>
                </nav>
                <h1 class="text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">{{ __('Questions-réponses') }}</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">
                    {{ __('Posez vos questions au formateur et à la communauté, puis retrouvez les solutions par module.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($myReports->isNotEmpty())
                    <flux:button type="button" variant="outline" icon="flag" wire:click="$set('showMyReportsModal', true)" class="rounded-xs">
                        {{ __('Mes signalements') }} ({{ $myReports->count() }})
                    </flux:button>
                @endif
                @if ($isTrainer)
                    <flux:button type="button" variant="{{ $pendingReportsCount > 0 ? 'danger' : 'outline' }}" icon="shield-exclamation" wire:click="$toggle('showModerationPanel')" class="rounded-xs">
                        {{ __('Modération') }} @if ($pendingReportsCount > 0) ({{ $pendingReportsCount }}) @endif
                    </flux:button>
                @endif
                <flux:button type="button" variant="primary" icon="chat-bubble-left-right"
                    wire:click="$toggle('showQuestionForm')" class="rounded-xs">{{ __('Poser une question') }}</flux:button>
            </div>
        </header>

        @if ($modules->isNotEmpty())
            <div class="flex flex-col gap-3 border border-emerald-700/15 bg-emerald-50/70 px-4 py-3 text-sm text-[#345448] dark:border-emerald-400/15 dark:bg-emerald-950/20 dark:text-[#c5d9d0] sm:flex-row sm:items-center sm:justify-between" role="note">
                <p class="flex items-start gap-2.5 leading-6"><flux:icon.light-bulb class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />{{ __('Choisissez le module concerné pour que votre formateur et les autres apprenants puissent retrouver la réponse dans le bon contexte.') }}</p>
                <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold text-emerald-800 dark:text-emerald-300"><flux:icon.check-circle class="size-4" aria-hidden="true" />{{ __('Les réponses utiles sont mises en avant') }}</span>
            </div>
        @endif

        @if ($isTrainer && $showModerationPanel)
            <section class="rounded-2xl border border-rose-300/70 bg-white p-5 dark:border-rose-900/50 dark:bg-[#0c1815] sm:p-6" aria-label="{{ __('File de modération Q&R') }}">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200/70 pb-4 dark:border-zinc-800">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-rose-700 dark:text-rose-300">{{ __('Centre de modération') }}</p>
                        <h2 class="mt-1 text-lg font-semibold">{{ __('Signalements sur vos formations') }}</h2>
                    </div>
                    <flux:input wire:model="moderationNote" class="w-full sm:w-72" :placeholder="__('Note de décision (optionnelle)…')" />
                </div>

                <div class="mt-4 space-y-3">
                    @forelse ($pendingReports as $modReport)
                        <div wire:key="mod-report-{{ $modReport->getKey() }}" class="flex flex-col justify-between gap-4 rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-900/50 lg:flex-row lg:items-center">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <flux:badge size="sm" color="{{ $modReport->status === 'pending' ? 'amber' : ($modReport->status === 'resolved' ? 'emerald' : 'zinc') }}">
                                        {{ match ($modReport->status) { 'pending' => __('En attente'), 'resolved' => __('Résolu'), 'dismissed' => __('Classé sans suite'), default => $modReport->status } }}
                                    </flux:badge>
                                    <flux:badge size="sm" color="rose">{{ $modReport->reason }}</flux:badge>
                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $modReport->reported_content_type }} · {{ __('Par :name', ['name' => $modReport->user?->name ?? __('Membre')]) }}</span>
                                </div>
                                <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ Str::limit($modReport->reported_content, 160) }}</p>
                                @if (filled($modReport->details))
                                    <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $modReport->details }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-2 shrink-0">
                                @if ($modReport->status === 'pending')
                                    <flux:button size="sm" variant="primary" wire:click="moderateReport('{{ $modReport->getKey() }}', 'resolve')">{{ __('Valider') }}</flux:button>
                                    <flux:button size="sm" variant="outline" wire:click="moderateReport('{{ $modReport->getKey() }}', 'dismiss')">{{ __('Classer') }}</flux:button>
                                @endif
                                @if (! $modReport->hasHiddenContent())
                                    <flux:button size="sm" variant="danger" wire:click="moderateReport('{{ $modReport->getKey() }}', 'hide')">{{ __('Masquer') }}</flux:button>
                                @else
                                    <flux:button size="sm" variant="outline" wire:click="moderateReport('{{ $modReport->getKey() }}', 'restore')">{{ __('Rétablir') }}</flux:button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Aucun signalement dans vos modules pour le moment.') }}</p>
                    @endforelse
                </div>
            </section>
        @endif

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
                                            $module->formation->localized('title').' · '.$module->localized('title'),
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
                <div class="mt-4">
                    {{ $this->questionForm }}
                </div>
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
                class="rounded-sm border border-dashed border-emerald-950/[0.15] bg-white p-10 text-center dark:border-white/[0.15] dark:bg-[#0c1815]">
                <flux:icon.chat-bubble-left-right class="mx-auto size-8 text-emerald-700 dark:text-emerald-400" />
                <h2 class="mt-4 text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Aucune formation accessible') }}</h2>
                <p class="mt-1.5 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                    {{ __('Les échanges apparaîtront ici après votre inscription à une formation.') }}</p>
            </section>
        @else
            <div class="grid items-start gap-5 xl:grid-cols-[minmax(20rem,0.8fr)_minmax(0,1.2fr)]">
                <section class="min-w-0 space-y-3" aria-label="{{ __('Liste des questions') }}">
                    <div
                        class="space-y-3 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <flux:input wire:model.live.debounce.250ms="search" icon="magnifying-glass"
                            :placeholder="__('Rechercher une question…')" :aria-label="__('Rechercher une question')" />
                        <x-responsive-select id="questions-module-filter" :aria-label="__('Filtrer par module')" model="moduleId"
                            :value="$moduleId" :options="['' => __('Tous les modules')] +
                                $modules
                                    ->mapWithKeys(
                                        fn($module) => [
                                            (string) $module->getKey() =>
                                                $module->formation->localized('title').' · '.$module->localized('title'),
                                        ],
                                    )
                                    ->all()" searchable />
                        <nav class="flex flex-wrap gap-1.5" aria-label="{{ __('Filtrer les questions') }}">
                            @foreach (['all' => __('Toutes'), 'mine' => __('Mes questions'), 'unanswered' => __('Sans réponse'), 'resolved' => __('Résolues')] as $key => $label)
                                <button type="button" wire:click="setFilter('{{ $key }}')"
                                    aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                                    class="inline-flex h-8 items-center gap-1.5 rounded-xs border px-2.5 text-xs font-semibold transition-colors {{ $filter === $key ? 'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#05120d]' : 'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#4f6d63] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">{{ $label }}<span
                                        class="font-mono text-[10px] opacity-80">{{ $questionCounts[$key] }}</span></button>
                            @endforeach
                        </nav>
                    </div>

                    <div class="space-y-2.5">
                        @forelse ($questions as $question)
                            <button type="button" wire:key="question-card-{{ $question->getKey() }}"
                                wire:click="selectQuestion('{{ $question->getKey() }}')"
                                class="block w-full rounded-sm border p-4 text-left transition-colors {{ $selectedQuestion?->is($question) ? 'border-emerald-600 bg-emerald-500/[0.06] dark:border-emerald-400' : 'border-emerald-950/[0.08] bg-white hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#0c1815]' }}">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p
                                            class="flex min-w-0 items-center gap-2 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                                            <x-user-avatar :user="$question->user" size="size-6" />
                                            <span class="truncate">{{ $question->module->title }} ·
                                                {{ $question->user->name }}</span>
                                        </p>
                                        <h2 class="mt-2 text-sm font-bold leading-5 text-[#0b1f1a] dark:text-white">{{ $question->title }}</h2>
                                    </div>
                                    <div class="flex shrink-0 flex-col items-end gap-1">
                                        <span
                                            class="rounded-xs border px-2 py-0.5 text-[11px] font-semibold {{ $question->is_resolved ? 'border-emerald-600/25 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'border-amber-500/25 bg-amber-500/10 text-amber-800 dark:text-amber-300' }}">{{ $question->is_resolved ? __('Résolue') : ($question->replies_count ? __('Réponses') : __('Sans réponse')) }}</span>
                                        @if (filled($question->ai_answer) && ! $question->is_resolved)
                                            <span class="inline-flex items-center gap-1 rounded-xs border border-teal-500/25 bg-teal-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-teal-800 dark:text-teal-300">
                                                <flux:icon.sparkles class="size-3" /> {{ __('Piste IA') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <p class="mt-1.5 line-clamp-2 text-xs leading-5 text-[#4f6d63] dark:text-[#9cb2a9]">
                                    {{ \Illuminate\Support\Str::limit(html_entity_decode(strip_tags($question->body), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 220) }}</p>
                                <div class="mt-2.5 flex items-center gap-2.5 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                    <span>{{ trans_choice('1 réponse|:count réponses', (int) $question->replies_count, ['count' => (int) $question->replies_count]) }}</span><span>·</span><time
                                        datetime="{{ $question->created_at?->toIso8601String() }}">{{ $question->created_at?->diffForHumans() }}</time>
                                </div>
                            </button>
                        @empty
                            <div
                                class="rounded-sm border border-dashed border-emerald-950/[0.15] bg-white px-5 py-10 text-center text-xs text-[#4f6d63] dark:border-white/[0.15] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
                                {{ __('Aucune question ne correspond à ces filtres.') }}</div>
                        @endforelse
                    </div>
                </section>

                <section class="min-w-0" aria-label="{{ __('Détail de la question sélectionnée') }}">
                    @if ($selectedQuestion)
                        <article
                            class="space-y-5 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-emerald-800 dark:text-emerald-300">{{ $selectedQuestion->module->title }}</span>
                                <span
                                    class="rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-2.5 py-0.5 text-[11px] font-semibold text-[#345448] dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4]">{{ $selectedQuestion->is_resolved ? __('Résolue') : __('En cours') }}</span>
                            </div>
                            <header>
                                <h2 class="text-2xl font-semibold leading-tight">{{ $selectedQuestion->title }}</h2>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                    <p class="flex items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]">
                                        <x-user-avatar :user="$selectedQuestion->user" size="size-8" />
                                        <span class="font-medium text-[#0b1a16] dark:text-[#e8f2ef]">{{ $selectedQuestion->user->name }}</span>
                                        @if ((string) $selectedQuestion->module?->formation?->user_id === (string) $selectedQuestion->user_id || $selectedQuestion->user->canAccessTrainerDashboard())
                                            <flux:badge size="sm" color="emerald">{{ __('Formateur') }}</flux:badge>
                                        @endif
                                        <span>· {{ $selectedQuestion->created_at?->diffForHumans() }}</span>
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
                            <div class="question-rich-content fi-prose max-w-none text-sm leading-7 text-[#30443d] dark:text-[#c5d5ce]">
                                {!! $selectedQuestionContent !!}
                            </div>

                            @php $questionHasTrainerReply = $selectedQuestion->hasTrainerReply(); @endphp

                            @if (filled($selectedQuestion->ai_answer))
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-sm border border-emerald-600/25 bg-[#f8fbf9] px-4 py-3.5 dark:border-emerald-400/20 dark:bg-[#08120e]">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-xs bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#05120d]">
                                            <flux:icon.sparkles class="size-4" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-[#0b1f1a] dark:text-white">{{ __('Assistant GauDev · Aide instantanée') }}</p>
                                            <p class="truncate text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                                                {{ $questionHasTrainerReply
                                                    ? __('Piste IA générée avant la réponse officielle du formateur.')
                                                    : __('Réponse intelligente prête en l’absence temporaire d’un formateur.') }}
                                            </p>
                                        </div>
                                    </div>
                                    <flux:button type="button" size="sm" variant="primary" icon="sparkles"
                                        wire:click="openAssistantSheet" wire:loading.attr="disabled" wire:target="openAssistantSheet" class="rounded-xs">
                                        {{ __('Ouvrir la réponse IA') }}
                                    </flux:button>
                                </div>
                            @elseif (! $questionHasTrainerReply && ! $selectedQuestion->is_resolved)
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-sm border border-dashed border-emerald-600/35 bg-[#f8fbf9] px-4 py-3.5 text-xs dark:border-emerald-400/25 dark:bg-[#08120e]">
                                    <div class="flex items-center gap-2 text-[#345448] dark:text-[#b8cdc4]">
                                        <flux:icon.sparkles class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                        <span>{{ __('Aucun formateur n’a encore répondu. Obtenez une première analyse de l’Assistant GauDev.') }}</span>
                                    </div>
                                    <flux:button type="button" size="sm" variant="outline" icon="sparkles"
                                        wire:click="openAssistantSheet" wire:loading.attr="disabled" wire:target="openAssistantSheet" class="rounded-xs">
                                        {{ __('Demander à l’Assistant GauDev') }}
                                    </flux:button>
                                </div>
                            @endif

                            @if ($selectedQuestion->replies->isNotEmpty())
                                <section class="space-y-3 border-t border-emerald-950/[0.08] pt-5 dark:border-white/[0.08]"
                                    aria-labelledby="replies-heading">
                                    <h3 id="replies-heading" class="text-sm font-bold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                                        {{ trans_choice('1 réponse|:count réponses', $selectedQuestion->replies->count(), ['count' => $selectedQuestion->replies->count()]) }}
                                    </h3>
                                    @foreach ($selectedQuestion->replies as $reply)
                                        <article wire:key="question-reply-{{ $reply->getKey() }}"
                                            class="rounded-sm border p-4 {{ $reply->is_best_answer ? 'border-emerald-600/40 bg-emerald-500/[0.06] dark:border-emerald-400/35' : 'border-emerald-950/[0.08] bg-[#f8fbf9] dark:border-white/[0.08] dark:bg-[#08120e]' }}">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-2.5">
                                                    <x-user-avatar :user="$reply->user" size="size-8" />
                                                    <div>
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <h4 class="text-xs font-bold text-[#0b1f1a] dark:text-white">{{ $reply->user->name }}</h4>
                                                            @if ((string) $selectedQuestion->module?->formation?->user_id === (string) $reply->user_id || $reply->user->canAccessTrainerDashboard())
                                                                <span class="rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Formateur') }}</span>
                                                            @endif
                                                        </div>
                                                        <p class="text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                                            {{ $reply->created_at?->diffForHumans() }}</p>
                                                    </div>
                                                </div>
                                                @if ($reply->is_best_answer)
                                                    <span
                                                        class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/30 bg-emerald-500/15 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:text-emerald-300">
                                                        <flux:icon.check-circle class="size-3.5" /> {{ __('Meilleure réponse') }}
                                                    </span>
                                                @endif
                                                @if (!$reply->is_best_answer && ((string) $selectedQuestion->user_id === $userId || $isTrainer))
                                                    <button type="button"
                                                        wire:click="markBestAnswer('{{ $reply->getKey() }}')"
                                                        class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Choisir comme meilleure réponse') }}</button>
                                                @endif
                                            </div>
                                            <div
                                                class="question-rich-content fi-prose mt-3 max-w-none text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">
                                                {!! $replyContents[$reply->getKey()] ?? '' !!}
                                            </div>
                                            <div
                                                class="mt-3.5 flex items-center justify-between gap-3 border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.06]">
                                                @if ((string) $reply->user_id !== $userId)
                                                    <button type="button"
                                                        wire:click="toggleReplyVote('{{ $reply->getKey() }}')"
                                                        wire:loading.attr="disabled"
                                                        wire:target="toggleReplyVote('{{ $reply->getKey() }}')"
                                                        aria-pressed="{{ $reply->is_voted_by_current_user ? 'true' : 'false' }}"
                                                        class="inline-flex h-8 items-center gap-1.5 rounded-xs border px-2.5 text-xs font-semibold transition-colors {{ $reply->is_voted_by_current_user ? 'border-emerald-600 bg-emerald-500/15 text-emerald-800 dark:border-emerald-400/50 dark:text-emerald-300' : 'border-emerald-950/[0.1] bg-white text-[#4f6d63] hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#9cb2a9] dark:hover:text-emerald-300' }}">
                                                        <flux:icon.hand-thumb-up class="size-3.5" />
                                                        {{ $reply->is_voted_by_current_user ? __('Utile') : __('Marquer comme utile') }}
                                                        <span class="font-mono tabular-nums">{{ number_format((int) $reply->votes_count) }}</span>
                                                    </button>
                                                    @if ($reply->has_user_reported)
                                                        <span class="text-xs text-[#5c7d71] dark:text-[#8ea99e]"
                                                            role="status">{{ __('Signalée') }}</span>
                                                    @else
                                                        <button type="button"
                                                            wire:click="startReport('reply', '{{ $reply->getKey() }}')"
                                                            class="h-8 rounded-xs px-2 text-xs font-semibold text-[#5c7d71] hover:text-rose-700 dark:text-[#8ea99e] dark:hover:text-rose-300">{{ __('Signaler') }}</button>
                                                    @endif
                                                @else
                                                    <span
                                                        class="inline-flex items-center gap-1.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]"
                                                        aria-label="{{ trans_choice(':count vote utile|:count votes utiles', (int) $reply->votes_count, ['count' => (int) $reply->votes_count]) }}">
                                                        <flux:icon.hand-thumb-up class="size-3.5" />
                                                        {{ trans_choice(':count vote utile|:count votes utiles', (int) $reply->votes_count, ['count' => (int) $reply->votes_count]) }}</span>
                                                @endif
                                            </div>
                                        </article>
                                    @endforeach
                                </section>
                            @else
                                <p
                                    class="rounded-xs border border-dashed border-emerald-950/[0.14] bg-[#f8fbf9] p-4 text-xs text-[#4f6d63] dark:border-white/[0.14] dark:bg-[#08120e] dark:text-[#9cb2a9]">
                                    {{ __('Aucune réponse pour le moment. Partagez une piste pour aider l’apprenant.') }}
                                </p>
                            @endif

                            @if (!$selectedQuestion->is_resolved)
                                <form wire:submit="postReply"
                                    class="border-t border-emerald-950/[0.08] pt-5 dark:border-white/[0.08]">
                                    <div>
                                        {{ $this->replyForm }}
                                    </div>
                                    <div class="mt-3 flex flex-wrap justify-between gap-2">
                                        @if ((string) $selectedQuestion->user_id === $userId || $isTrainer)
                                            <flux:button type="button" variant="outline" icon="check"
                                                wire:click="toggleResolved" class="rounded-xs">
                                                {{ __('Marquer comme :state', ['state' => __($selectedQuestion->is_resolved ? 'ouverte' : 'résolue')]) }}
                                            </flux:button>
                                        @else
                                            <span></span>
                                        @endif
                                        <flux:button type="submit" variant="primary" icon="paper-airplane"
                                            wire:loading.attr="disabled" wire:target="postReply" class="rounded-xs">
                                            {{ __('Publier la réponse') }}</flux:button>
                                    </div>
                                </form>
                            @elseif ((string) $selectedQuestion->user_id === $userId || $isTrainer)
                                <flux:button type="button" variant="outline" wire:click="toggleResolved" class="rounded-xs">
                                    {{ __('Rouvrir la question') }}</flux:button>
                            @endif
                        </article>
                    @else
                        <div
                            class="grid min-h-64 place-items-center rounded-sm border border-dashed border-emerald-950/[0.15] bg-white p-8 text-center text-xs text-[#4f6d63] dark:border-white/[0.15] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
                            {{ __('Choisissez une question dans la liste ou posez-en une nouvelle.') }}</div>
                    @endif
                </section>
            </div>
        @endif
    </div>

    <flux:modal flyout variant="floating" wire:model="showAssistantSheet" class="w-full max-w-xl">
        @if ($selectedQuestion)
            @php $sheetHasTrainerReply = $selectedQuestion->hasTrainerReply(); @endphp
            <div class="flex h-full flex-col gap-5">
                <div class="space-y-2 border-b border-zinc-200/80 pb-4 dark:border-zinc-800">
                    <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-teal-700 dark:text-teal-300">
                        <flux:icon.sparkles class="size-4" />
                        <span>{{ __('Assistant GauDev · Q&R Intelligent') }}</span>
                    </div>
                    <flux:heading size="lg">{{ $selectedQuestion->title }}</flux:heading>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ $selectedQuestion->module?->formation?->title }} · {{ $selectedQuestion->module?->title }}
                    </p>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto pr-1">
                        <div x-data="{ copied: false, async copyAi() { const text = this.$refs.aiBody ? this.$refs.aiBody.innerText : ''; if (!text) return; await navigator.clipboard.writeText(text); this.copied = true; setTimeout(() => this.copied = false, 1800); } }"
                            class="rounded-2xl border border-teal-500/25 bg-gradient-to-br from-teal-50/80 via-emerald-50/45 to-white p-4 sm:p-5 dark:border-teal-400/20 dark:from-teal-950/35 dark:via-[#0b1713] dark:to-[#0c1815]">
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-emerald-950/[0.07] pb-2.5 dark:border-white/[0.07]">
                                <flux:badge size="sm" :color="$sheetHasTrainerReply ? 'zinc' : 'emerald'">
                                    {{ $sheetHasTrainerReply ? __('Complété par un formateur') : __('Réponse provisoire IA') }}
                                </flux:badge>
                                <div class="flex items-center gap-2">
                                    @if ($selectedQuestion->ai_answered_at)
                                        <span class="text-[11px] text-zinc-500 dark:text-zinc-400">
                                            {{ $selectedQuestion->ai_answered_at->diffForHumans() }}
                                        </span>
                                    @endif
                                    @if (filled($selectedQuestion->ai_answer))
                                        <button type="button" x-on:click="copyAi()" class="inline-flex h-7 items-center gap-1 rounded-lg border border-emerald-950/[0.1] bg-white/80 px-2 text-[11px] font-medium text-[#345448] transition-colors hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                                            <flux:icon.clipboard-document class="size-3.5" aria-hidden="true" />
                                            <span x-text="copied ? '{{ __('Copié') }}' : '{{ __('Copier') }}'">{{ __('Copier') }}</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                            @if (filled($selectedQuestion->ai_answer))
                                <div x-ref="aiBody">
                                    <x-assistant.response-body :content="$selectedQuestion->ai_answer" compact />
                                </div>
                            @else
                                <div class="space-y-2.5">
                                    <div class="flex items-center gap-2 text-sm font-medium text-emerald-800 dark:text-emerald-300">
                                        <flux:icon.sparkles class="size-4 animate-pulse" aria-hidden="true" />
                                        <span>{{ __('Analyse en cours de génération…') }}</span>
                                    </div>
                                    <div class="assistant-shimmer h-3 w-4/5 rounded-full"></div>
                                    <div class="assistant-shimmer h-3 w-full rounded-full"></div>
                                    <div class="assistant-shimmer h-3 w-2/3 rounded-full"></div>
                                </div>
                            @endif
                        </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-200/80 pt-4 dark:border-zinc-800">
                    @if (! $sheetHasTrainerReply && ! $selectedQuestion->is_resolved)
                        <flux:button type="button" variant="outline" icon="arrow-path"
                            wire:click="askAssistantFallback" wire:loading.attr="disabled" wire:target="askAssistantFallback">
                            {{ __('Régénérer l’analyse') }}
                        </flux:button>
                    @else
                        <span></span>
                    @endif
                    <flux:modal.close>
                        <flux:button type="button" variant="primary">{{ __('Fermer') }}</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        @endif
    </flux:modal>

    <flux:modal wire:model="showMyReportsModal" variant="floating" class="w-full max-w-2xl">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Suivi de mes signalements') }}</flux:heading>
            <div class="space-y-3">
                @foreach ($myReports as $myReport)
                    <div wire:key="my-report-{{ $myReport->getKey() }}" class="rounded-xl border border-zinc-200 p-3.5 text-sm dark:border-zinc-800">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-medium">{{ $myReport->question?->title ?? $myReport->reply?->question?->title ?? __('Contenu Q&R') }}</span>
                            <flux:badge size="sm" color="{{ $myReport->status === 'pending' ? 'amber' : ($myReport->status === 'resolved' ? 'emerald' : 'zinc') }}">
                                {{ match ($myReport->status) { 'pending' => __('En examen'), 'resolved' => __('Traité'), 'dismissed' => __('Classé sans suite'), default => $myReport->status } }}
                            </flux:badge>
                        </div>
                        @if (filled($myReport->resolution_note))
                            <p class="mt-2 text-xs text-zinc-600 dark:text-zinc-400">{{ __('Note de modération :') }} {{ $myReport->resolution_note }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </flux:modal>

    @script
    <script>
        (() => {
            const highlightQuestionCodeBlocks = (root = document) => {
                const contentBlocks = [];

                if (root instanceof Element && root.matches('.question-rich-content')) {
                    contentBlocks.push(root);
                }

                contentBlocks.push(...(root.querySelectorAll?.('.question-rich-content') ?? []));

                contentBlocks.forEach((contentBlock) => {
                    contentBlock.querySelectorAll('pre code:not(.hljs)').forEach((codeBlock) => {
                        window.hljs?.highlightElement(codeBlock);
                    });
                });
            };

            highlightQuestionCodeBlocks();
            Livewire.hook('morphed', ({ el }) => highlightQuestionCodeBlocks(el));
        })();
    </script>
    @endscript
</flux:main>
