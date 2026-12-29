<?php

use App\Actions\Assistant\AnswerPortfolioQuestion;
use App\Actions\Assistant\FindPublicPortfolioContent;
use App\Ai\Agents\PortfolioAssistantAgent;
use App\Models\Announcement;
use App\Models\Project;
use App\Models\RewardCatalogItem;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Support\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Ai\Files\Document;
use Laravel\Ai\Files\File;
use Laravel\Ai\Files\Image;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public bool $isOpen = false;

    public bool $showSidebar = false;

    public bool $isExpanded = false;

    public bool $assistantUnavailable = false;

    public string $quickQuestion = '';

    public string $quickAnswer = '';

    public string $conversationSearch = '';

    public string $sidebarPanel = 'discussions';

    public string $responseMode = 'balanced';

    /** @var ?string */
    #[Locked]
    public ?string $conversationId = null;

    /** @var list<array{role: string, content: string, attachments: list<string>}> */
    #[Locked]
    public array $messages = [];

    /** @var list<TemporaryUploadedFile> */
    public array $attachments = [];

    /** @var list<array{type: string, title: string, excerpt: string, url: string}> */
    #[Locked]
    public array $quickSources = [];

    #[Locked]
    public string $currentPageContext = '';

    public function mount(): void
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            return;
        }

        $this->currentPageContext = $this->resolveCurrentPageContext();

        $savedMode = session()->get('floating_coach_response_mode');
        if (is_string($savedMode) && in_array($savedMode, ['balanced', 'learning', 'writing', 'coding'], true)) {
            $this->responseMode = $savedMode;
        }

        $this->isExpanded = (bool) session()->get('floating_coach_is_expanded', false);

        $autoOpenSessionKey = 'floating_coach_auto_opened_user_'.$user->getKey();

        if (request()->routeIs('dashboard') && session()->get($autoOpenSessionKey) !== true) {
            $this->isOpen = true;
            session()->put($autoOpenSessionKey, true);
        }

        $latestConversation = $this->ownedConversationsQuery($user)->latest('updated_at')->first();

        if ($latestConversation instanceof Conversation) {
            $this->selectConversation((string) $latestConversation->getKey(), ! (bool) session()->get('floating_coach_show_sidebar', true));
        } else {
            $this->showSidebar = (bool) session()->get('floating_coach_show_sidebar', false);
        }
    }

    private function resolveCurrentPageContext(): string
    {
        $routeName = (string) (request()->route()?->getName() ?? '');

        return match (true) {
            $routeName === 'formations.learn' => 'Espace d’apprentissage (leçon/module en cours)',
            $routeName === 'formations.show' => 'Fiche détaillée d’une formation',
            $routeName === 'formations.index' => 'Catalogue des formations',
            $routeName === 'assessments.take' => 'Page d’évaluation / examen en cours (mode intégrité académique strict)',
            $routeName === 'projects.show' => 'Fiche détaillée d’un projet',
            $routeName === 'questions' => 'Espace Questions-Réponses (Q&R)',
            $routeName === 'community' => 'Communauté / Campus GauDev',
            $routeName === 'notifications' => 'Boîte de notifications',
            $routeName === 'dashboard.events' => 'Événements de l’apprenant',
            $routeName === 'dashboard.rewards' => 'Récompenses & points',
            $routeName === 'dashboard' => 'Tableau de bord principal',
            str_starts_with($routeName, 'trainer.') => 'Espace Formateur / Administration',
            $routeName !== '' => "Page {$routeName}",
            default => '',
        };
    }

    public function openCoach(): void
    {
        $this->isOpen = true;
    }

    public function closeCoach(): void
    {
        $this->isOpen = false;
    }

    public function resetQuickChat(): void
    {
        $this->reset('quickQuestion', 'quickAnswer', 'quickSources', 'conversationId', 'messages', 'assistantUnavailable', 'attachments');
        $this->resetValidation();
        $this->sidebarPanel = 'discussions';
        $this->showSidebar = false;
        session()->put('floating_coach_show_sidebar', false);
        $this->responseMode = 'balanced';
        session()->put('floating_coach_response_mode', 'balanced');
    }

    public function toggleSidebar(): void
    {
        $this->showSidebar = !$this->showSidebar;
        session()->put('floating_coach_show_sidebar', $this->showSidebar);
    }

    public function setSidebarOpen(bool $open): void
    {
        $this->showSidebar = $open;
        session()->put('floating_coach_show_sidebar', $open);
    }

    public function toggleSidebarPanel(string $panel): void
    {
        if (!in_array($panel, ['discussions', 'files', 'tasks', 'skills', 'projects', 'apps', 'more'], true)) {
            return;
        }

        $this->sidebarPanel = $panel;
        $this->showSidebar = true;
        session()->put('floating_coach_show_sidebar', true);
    }

    public function toggleExpanded(): void
    {
        $this->isExpanded = !$this->isExpanded;
        session()->put('floating_coach_is_expanded', $this->isExpanded);
    }

    public function setExpanded(bool $expanded): void
    {
        $this->isExpanded = $expanded;
        session()->put('floating_coach_is_expanded', $expanded);
    }

    public function setResponseMode(string $mode): void
    {
        if (!in_array($mode, ['balanced', 'learning', 'writing', 'coding'], true)) {
            return;
        }

        $this->responseMode = $mode;
        session()->put('floating_coach_response_mode', $mode);
        $this->sidebarPanel = 'discussions';
    }

    public function selectConversation(string $conversationId, bool $closeSidebar = true): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $conversation = $this->ownedConversationsQuery($user)
            ->whereKey($conversationId)
            ->firstOrFail();

        $this->conversationId = (string) $conversation->getKey();
        $this->assistantUnavailable = false;
        $this->quickAnswer = '';
        $this->quickSources = [];
        $this->loadConversationMessages($user);
        $this->sidebarPanel = 'discussions';
        $this->showSidebar = !$closeSidebar;
    }

    public function deleteConversation(string $conversationId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $conversation = $this->ownedConversationsQuery($user)
            ->whereKey($conversationId)
            ->firstOrFail();

        foreach ($conversation->messages()->where('user_id', $user->getKey())->get(['attachments']) as $message) {
            foreach (($message->attachments ?? []) as $attachment) {
                if (!is_array($attachment)) {
                    continue;
                }

                $path = $attachment['path'] ?? null;
                $disk = $attachment['disk'] ?? null;

                if (is_string($path) && $disk === 'local' && Str::startsWith($path, "assistant-uploads/{$user->getKey()}/")) {
                    Storage::disk('local')->delete($path);
                }
            }
        }

        $conversation->delete();

        if ($this->conversationId === $conversationId) {
            $this->resetQuickChat();
        }

        unset($this->conversationList);
    }

    public function removeAttachment(int $index): void
    {
        if (!array_key_exists($index, $this->attachments)) {
            return;
        }

        unset($this->attachments[$index]);
        $this->attachments = array_values($this->attachments);
        $this->resetValidation('attachments');
    }

    public function askQuick(?string $submittedQuestion = null): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        if ($submittedQuestion !== null) {
            $this->quickQuestion = $submittedQuestion;
        }

        $validated = $this->validate([
            'quickQuestion' => ['nullable', 'string', 'min:3', 'max:1000'],
            'responseMode' => ['required', 'string', 'in:balanced,learning,writing,coding'],
            'attachments' => ['array', 'max:3'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,txt,md,png,jpg,jpeg,webp'],
        ]);

        $question = trim((string) ($validated['quickQuestion'] ?? ''));

        if ($question === '' && $this->attachments === []) {
            $this->addError('quickQuestion', __('Écrivez une question ou joignez un fichier.'));

            return;
        }

        if ($question !== '' && mb_strlen($question) < 3) {
            $this->addError('quickQuestion', __('La question doit contenir au moins 3 caractères.'));

            return;
        }

        $rateKey = 'floating-coach:' . $user->getKey();
        if (RateLimiter::tooManyAttempts($rateKey, 8)) {
            $this->addError('quickQuestion', __('Patientez quelques secondes avant votre prochaine question.'));

            return;
        }

        RateLimiter::hit($rateKey, 60);
        try {
            $sources = $question === '' ? collect() : app(FindPublicPortfolioContent::class)->execute($question, $user)->take(3);
        } catch (\Throwable $exception) {
            report($exception);
            $sources = collect();
        }

        $this->quickSources = $sources->all();

        $storedFiles = ['attachments' => [], 'paths' => []];

        try {
            $storedFiles = $this->storeAssistantAttachments($user);
            $result = app(AnswerPortfolioQuestion::class)->executeConversation(
                $question,
                $this->quickSources,
                $user,
                $this->conversationId,
                $storedFiles['attachments'],
                $this->responseMode,
                $this->currentPageContext,
            );
        } catch (\Throwable $exception) {
            $this->deleteStoredAttachments($storedFiles['paths']);
            report($exception);
            $this->assistantUnavailable = true;
            $this->quickAnswer = __('Je ne peux pas joindre le service de réponse pour le moment. Vérifiez les ressources GauDev ci-dessous, puis réessayez.');
            $this->persistAssistantFallback(
                $user,
                $question !== '' ? $question : __('Analyse le fichier joint.'),
                $this->quickAnswer,
                array_map(fn (TemporaryUploadedFile $file): string => $file->getClientOriginalName(), $this->attachments),
            );
            $this->quickQuestion = '';
            $this->attachments = [];
            $this->resetValidation();

            return;
        }

        $this->quickAnswer = $result['answer'];
        $this->assistantUnavailable = !$result['available'];

        if (!$result['available']) {
            $this->deleteStoredAttachments($storedFiles['paths']);
            $this->conversationId = $result['conversation_id'] ?? $this->conversationId;
            $this->persistAssistantFallback(
                $user,
                $question !== '' ? $question : __('Analyse le fichier joint.'),
                $this->quickAnswer,
                array_map(fn (File $file): string => (string) $file->name(), $storedFiles['attachments']),
            );
            $this->quickQuestion = '';
            $this->attachments = [];
            $this->resetValidation();

            return;
        }

        $this->conversationId = $result['conversation_id'];
        $this->attachments = [];
        $this->quickQuestion = '';
        $this->resetValidation();

        if ($this->conversationId !== null) {
            $this->persistMessageSources($user, $this->conversationId, $this->quickSources);
            $this->loadConversationMessages($user);
        } else {
            $this->messages = [
                ['role' => 'user', 'content' => $question, 'attachments' => array_map(fn (File $file): string => (string) $file->name(), $storedFiles['attachments']), 'sources' => []],
                ['role' => 'assistant', 'content' => $this->quickAnswer, 'attachments' => [], 'sources' => $this->quickSources],
            ];
        }

        unset($this->conversationList);
    }

    public function retryLastQuestion(): void
    {
        $lastQuestion = collect($this->messages)
            ->reverse()
            ->first(fn (array $message): bool => $message['role'] === 'user');

        if (! is_array($lastQuestion) || trim($lastQuestion['content']) === '') {
            return;
        }

        $this->messages = array_slice($this->messages, 0, -2);
        $this->askQuick($lastQuestion['content']);
    }

    /**
     * @return Builder<Conversation>
     */
    private function ownedConversationsQuery(User $user): Builder
    {
        return Conversation::query()
            ->where(function (Builder $owner) use ($user): void {
                $owner->where('user_id', $user->getKey())
                    ->orWhere(function (Builder $participant) use ($user): void {
                        $participant->where('participant_type', $user->getMorphClass())
                            ->where('participant_id', (string) $user->getKey());
                    });
            })
            ->whereHas('messages', fn (Builder $query): Builder => $query->where('agent', PortfolioAssistantAgent::class));
    }

    /**
     * @return \Illuminate\Support\Collection<int, Conversation>
     */
    #[Computed]
    public function conversationList(): \Illuminate\Support\Collection
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            return collect();
        }

        $search = SearchTerm::normalize($this->conversationSearch, 80);

        return $this->ownedConversationsQuery($user)
            ->when($search !== '', fn (Builder $query): Builder => SearchTerm::whereLike($query, 'title', $search, maxLength: 80))
            ->latest('updated_at')
            ->limit(30)
            ->get(['id', 'title', 'updated_at']);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Project>
     */
    #[Computed]
    public function recentProjects(): \Illuminate\Support\Collection
    {
        return Project::active()->ordered()->limit(5)->get();
    }

    private function loadConversationMessages(User $user): void
    {
        if ($this->conversationId === null) {
            $this->messages = [];

            return;
        }

        $this->messages = ConversationMessage::query()
            ->where('conversation_id', $this->conversationId)
            ->where(function (Builder $owner) use ($user): void {
                $owner->where('user_id', $user->getKey())
                    ->orWhere(function (Builder $participant) use ($user): void {
                        $participant->where('participant_type', $user->getMorphClass())
                            ->where('participant_id', (string) $user->getKey());
                    });
            })
            ->where('agent', PortfolioAssistantAgent::class)
            ->orderByDesc('created_at')
            ->orderByRaw("CASE WHEN role = 'assistant' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('id')
            ->limit(40)
            ->get(['role', 'content', 'attachments', 'meta', 'created_at'])
            ->reverse()
            ->values()
            ->map(function (ConversationMessage $message): array {
                $rawSources = is_array($message->meta) ? ($message->meta['sources'] ?? []) : [];
                $sources = collect(is_array($rawSources) ? $rawSources : [])
                    ->filter(fn (mixed $s): bool => is_array($s) && is_string($s['title'] ?? null) && \App\Support\AssistantMarkdown::isSafeUrl($s['url'] ?? null))
                    ->map(fn (array $s): array => [
                        'type' => (string) ($s['type'] ?? 'Ressource'),
                        'title' => (string) $s['title'],
                        'excerpt' => (string) ($s['excerpt'] ?? ''),
                        'url' => (string) $s['url'],
                    ])
                    ->values()
                    ->all();

                return [
                    'role' => (string) $message->role,
                    'content' => $message->role === 'user' ? $this->displayQuestion((string) $message->content) : (string) $message->content,
                    'attachments' => collect($message->attachments ?? [])
                        ->map(fn (array $attachment): string => (string) ($attachment['name'] ?? basename((string) ($attachment['path'] ?? ''))))
                        ->filter()
                        ->values()
                        ->all(),
                    'sources' => $sources,
                    'time_ago' => $message->created_at
                        ? str_replace(
                            ['il y a ', ' seconde', ' secondes', ' minute', ' minutes', ' heure', ' heures', ' jour', ' jours', ' semaine', ' semaines', ' mois', ' an', ' ans'],
                            ['', 's', 's', 'm', 'm', 'h', 'h', 'j', 'j', 'sem', 'sem', 'mo', 'a', 'a'],
                            $message->created_at->shortAbsoluteDiffForHumans()
                        )
                        : '',
                ];
            })
            ->all();
    }

    /**
     * Persist verified GauDev source links in the latest assistant message metadata.
     *
     * @param  list<array{type: string, title: string, excerpt: string, url: string}>  $sources
     */
    private function persistMessageSources(User $user, string $conversationId, array $sources): void
    {
        if ($sources === []) {
            return;
        }

        $sanitized = collect($sources)
            ->filter(fn (mixed $s): bool => is_array($s) && is_string($s['title'] ?? null) && \App\Support\AssistantMarkdown::isSafeUrl($s['url'] ?? null))
            ->map(fn (array $s): array => [
                'type' => (string) ($s['type'] ?? 'Ressource'),
                'title' => Str::limit((string) $s['title'], 140),
                'excerpt' => Str::limit((string) ($s['excerpt'] ?? ''), 200),
                'url' => (string) $s['url'],
            ])
            ->values()
            ->all();

        if ($sanitized === []) {
            return;
        }

        $latestAssistant = ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->where('user_id', $user->getKey())
            ->where('agent', PortfolioAssistantAgent::class)
            ->where('role', 'assistant')
            ->latest('created_at')
            ->first();

        if (! $latestAssistant instanceof ConversationMessage) {
            return;
        }

        $meta = is_array($latestAssistant->meta) ? $latestAssistant->meta : [];
        $meta['sources'] = $sanitized;
        $latestAssistant->forceFill(['meta' => $meta])->saveQuietly();
    }

    /** @param list<string> $attachmentNames */
    private function persistAssistantFallback(User $user, string $question, string $answer, array $attachmentNames): void
    {
        try {
            $conversation = $this->conversationId === null
                ? null
                : $this->ownedConversationsQuery($user)->whereKey($this->conversationId)->first();

            if (!$conversation instanceof Conversation) {
                $conversation = Conversation::query()->create([
                    'id' => (string) Str::uuid(),
                    'user_id' => $user->getKey(),
                    'participant_type' => $user->getMorphClass(),
                    'participant_id' => (string) $user->getKey(),
                    'title' => Str::limit($question, 80),
                ]);
            }

            $this->conversationId = (string) $conversation->getKey();
            $lastUserMessage = $conversation->messages()
                ->where('agent', PortfolioAssistantAgent::class)
                ->where('role', 'user')
                ->latest('created_at')
                ->first();
            $hasStoredQuestion = $lastUserMessage instanceof ConversationMessage
                && $this->displayQuestion((string) $lastUserMessage->content) === $question;

            if (!$hasStoredQuestion) {
                ConversationMessage::query()->create([
                    'id' => (string) Str::uuid(),
                    'conversation_id' => $conversation->getKey(),
                    'user_id' => $user->getKey(),
                    'participant_type' => $user->getMorphClass(),
                    'participant_id' => (string) $user->getKey(),
                    'agent' => PortfolioAssistantAgent::class,
                    'role' => 'user',
                    'content' => "Question de l’utilisateur :\n{$question}",
                    'attachments' => array_map(fn (string $name): array => ['name' => $name], $attachmentNames),
                    'tool_calls' => [],
                    'tool_results' => [],
                    'usage' => [],
                    'meta' => [],
                    'approval_state' => null,
                ]);
            }

            ConversationMessage::query()->create([
                'id' => (string) Str::uuid(),
                'conversation_id' => $conversation->getKey(),
                'user_id' => $user->getKey(),
                'participant_type' => $user->getMorphClass(),
                'participant_id' => (string) $user->getKey(),
                'agent' => PortfolioAssistantAgent::class,
                'role' => 'assistant',
                'content' => $answer,
                'attachments' => [],
                'tool_calls' => [],
                'tool_results' => [],
                'usage' => [],
                'meta' => $this->quickSources !== [] ? ['sources' => $this->quickSources] : [],
                'approval_state' => null,
            ]);

            $conversation->forceFill(['updated_at' => now()])->saveQuietly();
            $this->loadConversationMessages($user);
            unset($this->conversationList);
        } catch (\Throwable $exception) {
            report($exception);
            $this->messages[] = ['role' => 'user', 'content' => $question, 'attachments' => $attachmentNames];
            $this->messages[] = ['role' => 'assistant', 'content' => $answer, 'attachments' => []];
        }
    }

    private function displayQuestion(string $storedPrompt): string
    {
        $marker = "Question de l’utilisateur :\n";

        if (!Str::startsWith($storedPrompt, $marker)) {
            return $storedPrompt;
        }

        return trim(Str::before(Str::after($storedPrompt, $marker), "\n\nContexte de réponse demandé :"));
    }

    /**
     * @return array{attachments: list<File>, paths: list<string>}
     */
    private function storeAssistantAttachments(User $user): array
    {
        $attachments = [];
        $paths = [];

        foreach ($this->attachments as $file) {
            if (!$file instanceof TemporaryUploadedFile) {
                continue;
            }

            $extension = $file->guessExtension() ?: 'dat';
            $path = $file->storeAs('assistant-uploads/'.$user->getKey(), Str::uuid().'.'.$extension, 'local');

            if (!is_string($path)) {
                throw new \RuntimeException('Unable to store the uploaded assistant attachment.');
            }

            $name = Str::limit(basename(str_replace('\\', '/', $file->getClientOriginalName())), 120);
            $mimeType = (string) $file->getMimeType();
            $attachment = str_starts_with($mimeType, 'image/')
                ? Image::fromStorage($path, 'local')->as($name)
                : Document::fromStorage($path, 'local')->as($name);

            $attachments[] = $attachment;
            $paths[] = $path;
        }

        return ['attachments' => $attachments, 'paths' => $paths];
    }

    /**
     * @param  list<string>  $paths
     */
    private function deleteStoredAttachments(array $paths): void
    {
        foreach ($paths as $path) {
            if (Str::startsWith($path, 'assistant-uploads/')) {
                Storage::disk('local')->delete($path);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function coachInsights(): array
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            return [
                'paused_tasks' => [],
                'pending_tasks' => [],
                'guides' => [],
                'points_balance' => 0,
            ];
        }

        $pausedTasks = [];
        $pendingTasks = [];

        $lastProgress = UserModuleProgress::query()->where('user_id', $user->getKey())->where('status', '!=', 'completed')->with('module.formation')->latest('last_accessed_at')->first();

        if ($lastProgress?->module?->formation) {
            $pausedTasks[] = [
                'title' => __('Reprendre : :title', ['title' => $lastProgress->module->localized('title')]),
                'subtitle' => $lastProgress->module->formation->localized('title'),
                'url' => route('formations.learn', [
                    'formation' => $lastProgress->module->formation->slug,
                    'module' => $lastProgress->module->slug,
                ]),
                'cta' => __('Continuer'),
            ];
        }

        $startedAttempt = UserAssessmentAttempt::query()->where('user_id', $user->getKey())->where('status', 'started')->with('assessment')->latest('started_at')->first();

        if ($startedAttempt?->assessment) {
            $pausedTasks[] = [
                'title' => __('Terminer : :title', ['title' => $startedAttempt->assessment->localized('title')]),
                'subtitle' => __('Évaluation démarrée non soumise'),
                'url' => route('assessments.take', $startedAttempt->assessment),
                'cta' => __('Finaliser'),
            ];
        }

        $unreadNotifications = $user->unreadNotifications()->count();
        if ($unreadNotifications > 0 && $user->canAccessLearningWorkspace()) {
            $pendingTasks[] = [
                'title' => trans_choice(':count notification non lue|:count notifications non lues', $unreadNotifications, ['count' => $unreadNotifications]),
                'url' => route('notifications'),
                'icon' => 'bell-alert',
            ];
        }

        $pointsBalance = (int) ($user->getAttributes()['reward_points_balance'] ?? 0);
        $cheapestReward = RewardCatalogItem::query()->available()->orderBy('points_cost')->first();
        if ($cheapestReward && $pointsBalance >= $cheapestReward->points_cost) {
            $pendingTasks[] = [
                'title' => __('Débloquer une récompense (:pts pts disponibles)', ['pts' => $pointsBalance]),
                'url' => route('dashboard.rewards'),
                'icon' => 'gift',
            ];
        }

        $upcomingEventsCount = Announcement::query()
            ->active()
            ->whereNotNull('event_type')
            ->where(function ($query): void {
                $query->where('event_starts_at', '>=', now())->orWhere('event_ends_at', '>=', now());
            })
            ->count();

        if ($upcomingEventsCount > 0) {
            $pendingTasks[] = [
                'title' => trans_choice(':count événement à venir à consulter|:count événements à venir à consulter', $upcomingEventsCount, ['count' => $upcomingEventsCount]),
                'url' => route('dashboard.events'),
                'icon' => 'calendar-days',
            ];
        }

        if ($user->formationRegistrations()->count() === 0 && !$user->hasActivePremiumSubscription()) {
            $pendingTasks[] = [
                'title' => __('Découvrir nos formations & le Pass Premium'),
                'url' => route('formations.index'),
                'icon' => 'academic-cap',
            ];
        }

        $guides = [['label' => __('Formations'), 'url' => route('formations.index'), 'icon' => 'academic-cap'], ['label' => __('Communauté'), 'url' => route('community'), 'icon' => 'users'], ['label' => __('Rewards'), 'url' => route('dashboard.rewards'), 'icon' => 'trophy'], ['label' => __('Premium'), 'url' => route('premium.index'), 'icon' => 'sparkles'], ['label' => __('Assistant Carrière'), 'url' => route('assistant'), 'icon' => 'cpu-chip'], ['label' => __('Galerie'), 'url' => route('gallery'), 'icon' => 'photo']];

        return [
            'paused_tasks' => $pausedTasks,
            'pending_tasks' => $pendingTasks,
            'guides' => $guides,
            'points_balance' => $pointsBalance,
        ];
    }
}; ?>

<div data-no-global-animations>
    @auth
        <div data-assistant-floating-trigger class="pointer-events-none fixed bottom-4 left-4 z-40 sm:bottom-auto sm:left-auto sm:right-0 sm:top-1/2 sm:-translate-y-1/2 print:hidden">
            @if (!$isOpen)
                <button type="button" x-data="assistantRobotMotion"
                    x-on:click="$dispatch('modal-show', { name: 'floating-assistant-gaudev' }); $wire.openCoach()"
                    aria-haspopup="dialog"
                    aria-label="{{ __('Ouvrir Assistant GauDev') }}"
                    class="group pointer-events-auto relative flex items-center rounded-full border border-emerald-600/20 bg-white/92 p-1.5 text-xs font-semibold text-emerald-950 shadow-[0_8px_28px_-8px_rgba(5,150,105,0.28)] backdrop-blur-xl transition-all duration-250 ease-[cubic-bezier(0.22,1,0.36,1)] hover:-translate-x-0.5 hover:border-emerald-500/45 hover:bg-white hover:shadow-[0_12px_32px_-8px_rgba(5,150,105,0.42)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 motion-reduce:transition-none sm:rounded-r-none sm:rounded-l-full sm:border-r-0 sm:py-1.5 sm:pl-1.5 sm:pr-2 dark:border-emerald-400/20 dark:bg-[#0b1713]/92 dark:text-emerald-50 dark:shadow-[0_10px_30px_-8px_rgba(0,0,0,0.65)] dark:hover:border-emerald-400/45 dark:hover:bg-[#10221c]">
                    <span
                        class="relative grid size-9.5 shrink-0 place-items-center rounded-full bg-gradient-to-br from-emerald-500 via-teal-500 to-cyan-500 text-white shadow-inner transition-transform duration-250 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-105 motion-reduce:transition-none dark:from-emerald-400 dark:via-teal-400 dark:to-cyan-400 dark:text-[#04120c]">
                        <x-assistant.robot-mark class="size-5.5 overflow-visible" />
                        <span class="absolute -right-0.5 -top-0.5 flex size-3" aria-label="{{ __('Assistant disponible') }}">
                            <span class="absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-65 motion-safe:animate-ping"></span>
                            <span class="relative inline-flex size-3 rounded-full bg-emerald-400 ring-2 ring-white dark:ring-[#0b1713]"></span>
                        </span>
                    </span>
                    <span
                        class="max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity,padding] duration-250 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:max-w-44 group-hover:pl-2.5 group-hover:pr-1.5 group-hover:opacity-100 group-focus-visible:max-w-44 group-focus-visible:pl-2.5 group-focus-visible:pr-1.5 group-focus-visible:opacity-100 motion-reduce:transition-none">
                        <span class="flex flex-col text-left leading-tight">
                            <span class="text-[12.5px] font-semibold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Assistant GauDev') }}</span>
                            <span class="text-[10px] font-medium text-emerald-700 dark:text-emerald-300">{{ __('En ligne · IA') }}</span>
                        </span>
                    </span>
                </button>
            @endif
        </div>

        <flux:modal wire:model="isOpen" name="floating-assistant-gaudev" flyout :closable="false" @close="closeCoach"
            x-data="{
                expanded: @js($isExpanded),
                toggleExpandedInstant() {
                    this.expanded = !this.expanded;
                    $wire.call('setExpanded', this.expanded);
                }
            }"
            x-init="$watch('$wire.isExpanded', val => expanded = Boolean(val))"
            x-bind:style="expanded ? '--assistant-panel-width: min(72rem, calc(100vw - 1rem))' : '--assistant-panel-width: min(48rem, calc(100vw - 1rem))'"
            style="width: var(--assistant-panel-width, min(48rem, calc(100vw - 1rem))); max-width: var(--assistant-panel-width, min(48rem, calc(100vw - 1rem))); min-width: 0;"
            class="assistant-flyout-dialog h-[calc(100dvh-0.5rem)]! max-w-none! overflow-hidden! rounded-l-2xl! border! border-emerald-950/[0.09]! bg-white! p-0! shadow-2xl! dark:border-white/[0.09]! dark:bg-[#08120e]!">
            @php
                $lastAssistantMessage = collect($messages)->reverse()->first(fn (array $message): bool => $message['role'] === 'assistant');
            @endphp
            <div x-data="{
                voiceUnsupported: false,
                submitting: false,
                optimisticQuestion: '',
                slashOpen: false,
                slashQuery: '',
                modeMenuOpen: false,
                sidebarOpen: @js($showSidebar),
                sidebarSearchOpen: false,
                toggleSidebarInstant() {
                    this.sidebarOpen = !this.sidebarOpen;
                    $wire.call('setSidebarOpen', this.sidebarOpen);
                },
                openSidebarInstant() {
                    if (!this.sidebarOpen) {
                        this.sidebarOpen = true;
                        $wire.call('setSidebarOpen', true);
                    }
                },
                closeSidebarInstant() {
                    if (this.sidebarOpen) {
                        this.sidebarOpen = false;
                        $wire.call('setSidebarOpen', false);
                    }
                },
                showAllConversations: false,
                showScrollBottom: false,
                feedback: {},
                selectionToolbar: { visible: false, text: '', top: 0, left: 0 },
                checkScroll() {
                    const el = this.$refs.thread;
                    if (!el) return;
                    this.showScrollBottom = (el.scrollHeight - el.scrollTop - el.clientHeight) > 140;
                    if (this.selectionToolbar.visible) {
                        this.selectionToolbar.visible = false;
                    }
                },
                scrollToBottom() {
                    const el = this.$refs.thread;
                    if (!el) return;
                    el.scrollTo({ top: el.scrollHeight, behavior: 'smooth' });
                    this.showScrollBottom = false;
                },
                handleTextSelection() {
                    const sel = window.getSelection();
                    const text = sel ? sel.toString().trim() : '';
                    if (!text || text.length < 4 || !this.$refs.thread?.contains(sel.anchorNode)) {
                        this.selectionToolbar.visible = false;
                        return;
                    }
                    const range = sel.getRangeAt(0);
                    const rect = range.getBoundingClientRect();
                    const pane = this.$refs.chatPane;
                    const thread = this.$refs.thread;
                    if (!pane || !thread) return;
                    const paneRect = pane.getBoundingClientRect();
                    const threadRect = thread.getBoundingClientRect();
                    const toolbarHeight = 38;
                    const minTop = Math.max(8, threadRect.top - paneRect.top + 8);
                    const maxTop = Math.max(minTop, threadRect.bottom - paneRect.top - toolbarHeight - 8);
                    const preferredBelow = rect.bottom - paneRect.top + 8;
                    const preferredAbove = rect.top - paneRect.top - toolbarHeight - 8;
                    const top = preferredBelow <= maxTop ? Math.max(minTop, preferredBelow) : Math.min(maxTop, Math.max(minTop, preferredAbove));
                    const maxLeft = Math.max(12, paneRect.width - 220);
                    this.selectionToolbar = {
                        visible: true,
                        text: text.slice(0, 320),
                        top: Math.round(top),
                        left: Math.round(Math.min(Math.max(12, rect.left - paneRect.left), maxLeft)),
                    };
                },
                quoteSelection() {
                    const snippet = this.selectionToolbar.text;
                    this.selectionToolbar.visible = false;
                    window.getSelection()?.removeAllRanges();
                    const quoted = `> « ${snippet} »\n\n`;
                    this.$refs.question.value = quoted;
                    $wire.set('quickQuestion', quoted);
                    this.$nextTick(() => this.$refs.question?.focus());
                },
                askFollowUpSelection() {
                    const snippet = this.selectionToolbar.text;
                    this.selectionToolbar.visible = false;
                    window.getSelection()?.removeAllRanges();
                    const prompt = `Explique plus en détail : « ${snippet} »`;
                    this.$refs.question.value = prompt;
                    $wire.set('quickQuestion', prompt);
                    this.$nextTick(() => this.$refs.question?.focus());
                },
                toggleFeedback(idx, type) {
                    this.feedback[idx] = this.feedback[idx] === type ? null : type;
                },
                slashCommands: [
                    { cmd: '/apprendre', label: @js(__('Mode pas à pas')), desc: @js(__('Explications pédagogiques progressives')), action: 'mode', value: 'learning' },
                    { cmd: '/code', label: @js(__('Aide au code')), desc: @js(__('Réponses techniques précises avec exemples')), action: 'mode', value: 'coding' },
                    { cmd: '/rediger', label: @js(__('Rédaction')), desc: @js(__('Texte structuré et prêt à réutiliser')), action: 'mode', value: 'writing' },
                    { cmd: '/equilibre', label: @js(__('Mode équilibré')), desc: @js(__('Réponses claires, concises et utiles')), action: 'mode', value: 'balanced' },
                    { cmd: '/fichiers', label: @js(__('Joindre un fichier')), desc: @js(__('PDF, note Markdown ou image')), action: 'upload', value: '' },
                    { cmd: '/nouveau', label: @js(__('Nouveau chat')), desc: @js(__('Démarrer une nouvelle discussion')), action: 'reset', value: '' },
                ],
                get filteredCommands() {
                    const q = this.slashQuery.toLowerCase();
                    if (!q) return this.slashCommands;
                    return this.slashCommands.filter(c => c.cmd.includes(q) || c.label.toLowerCase().includes(q));
                },
                handleComposerInput(el) {
                    const val = el.value;
                    el.style.height = 'auto';
                    el.style.height = Math.min(el.scrollHeight, 144) + 'px';
                    if (val.startsWith('/') && !val.includes(' ')) {
                        this.slashOpen = true;
                        this.slashQuery = val;
                    } else {
                        this.slashOpen = false;
                        this.slashQuery = '';
                    }
                },
                runSlashCommand(item) {
                    this.slashOpen = false;
                    this.slashQuery = '';
                    this.$refs.question.value = '';
                    $wire.set('quickQuestion', '');
                    if (item.action === 'mode') {
                        $wire.call('setResponseMode', item.value);
                    } else if (item.action === 'upload') {
                        this.$refs.assistantUpload.click();
                    } else if (item.action === 'reset') {
                        $wire.call('resetQuickChat');
                    }
                    this.$nextTick(() => this.$refs.question?.focus());
                },
                dictate() {
                    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                    if (!SpeechRecognition) { this.voiceUnsupported = true; return; }
                    this.voiceUnsupported = false;
                    const recognition = new SpeechRecognition();
                    recognition.lang = document.documentElement.lang || 'fr-FR';
                    recognition.onresult = (event) => $wire.set('quickQuestion', event.results[0][0].transcript);
                    recognition.start();
                },
                submitQuestion() {
                    const question = this.$refs.question.value.trim();
                    if (this.submitting || (!question && this.$refs.assistantUpload.files.length === 0)) return;
                    if (question.startsWith('/') && !question.includes(' ')) {
                        const match = this.slashCommands.find(c => c.cmd === question.toLowerCase());
                        if (match) { this.runSlashCommand(match); return; }
                    }
                    this.slashOpen = false;
                    this.optimisticQuestion = question || @js(__('Analyse du fichier joint'));
                    this.submitting = true;
                    this.$refs.question.value = '';
                    this.$refs.question.style.height = '';
                    this.$nextTick(() => { this.$refs.thread.scrollTop = this.$refs.thread.scrollHeight; });
                    this.$wire.call('askQuick', question).finally(() => {
                        this.submitting = false;
                        this.optimisticQuestion = '';
                        this.$nextTick(() => { this.$refs.thread.scrollTop = this.$refs.thread.scrollHeight; this.checkScroll(); });
                    });
                },
                speak(text) {
                    if (!('speechSynthesis' in window)) { this.voiceUnsupported = true; return; }
                    this.voiceUnsupported = false;
                    window.speechSynthesis.cancel();
                    const utterance = new SpeechSynthesisUtterance(text);
                    utterance.lang = document.documentElement.lang || 'fr-FR';
                    window.speechSynthesis.speak(utterance);
                }
            }"
            x-init="$watch('$wire.showSidebar', val => sidebarOpen = Boolean(val))"
            x-on:keydown.window="
                if (!$wire.isOpen) return;
                if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'b') {
                    event.preventDefault();
                    toggleSidebarInstant();
                } else if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                    event.preventDefault();
                    openSidebarInstant();
                    sidebarSearchOpen = true;
                    $nextTick(() => $refs.sidebarSearch?.focus());
                }
            "
            class="relative flex h-full min-h-0 overflow-hidden bg-[#f8fbf9] text-[#10231c] dark:bg-[#08120e] dark:text-[#e8f2ef]">
                {{-- Backdrop mobile avec transition rapide --}}
                <button type="button"
                    x-show="sidebarOpen" x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-120"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    x-on:click="closeSidebarInstant()"
                    aria-label="{{ __('Fermer le panneau des discussions') }}"
                    class="absolute inset-0 z-20 bg-zinc-950/35 backdrop-blur-[1px] lg:hidden"></button>

                {{-- Panneau gauche style Antigravity (instantané côté client + synchro session) --}}
                <aside x-data="assistantRobotMotion"
                    x-show="sidebarOpen" x-cloak
                    x-transition:enter="transition-all ease-[cubic-bezier(0.22,1,0.36,1)] duration-160"
                    x-transition:enter-start="-translate-x-4 opacity-0"
                    x-transition:enter-end="translate-x-0 opacity-100"
                    x-transition:leave="transition-all ease-[cubic-bezier(0.4,0,1,1)] duration-110"
                    x-transition:leave-start="translate-x-0 opacity-100"
                    x-transition:leave-end="-translate-x-4 opacity-0"
                    aria-label="{{ __('Discussions de l’assistant') }}"
                    class="absolute inset-y-0 left-0 z-30 flex w-[min(17.5rem,calc(100%-2.5rem))] min-h-0 flex-col border-r border-emerald-950/[0.08] bg-white shadow-xl will-change-transform lg:relative lg:z-0 lg:w-[16.5rem] lg:shrink-0 lg:shadow-none dark:border-white/[0.08] dark:bg-[#091310]">
                    {{-- Barre d'outils supérieure (style Antigravity) --}}
                    <div class="flex h-13 shrink-0 items-center justify-between gap-2 px-3">
                        <span class="flex min-w-0 items-center gap-2 text-sm font-semibold tracking-tight text-[#0b1f1a] dark:text-[#eaf5f1]">
                            <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-xs dark:from-emerald-500 dark:to-teal-500 dark:text-[#04120c]">
                                <x-assistant.robot-mark class="size-4.5 overflow-visible" />
                            </span>
                            <span class="truncate">{{ __('GauDev') }}</span>
                        </span>
                        <div class="flex shrink-0 items-center gap-0.5">
                            <flux:tooltip content="{{ __('Rechercher') }}" position="bottom">
                                <button type="button" x-on:click="sidebarSearchOpen = !sidebarSearchOpen; if (sidebarSearchOpen) $nextTick(() => $refs.sidebarSearch?.focus())"
                                    aria-label="{{ __('Rechercher une discussion') }}"
                                    x-bind:class="sidebarSearchOpen ? 'bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300' : 'text-[#5c7d71] hover:bg-emerald-950/[0.05] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:bg-white/[0.07] dark:hover:text-white'"
                                    class="grid size-7.5 place-items-center rounded-lg transition-colors">
                                    <flux:icon.magnifying-glass class="size-4" />
                                </button>
                            </flux:tooltip>
                            <flux:tooltip content="{{ __('Masquer le panneau') }}" kbd="Ctrl+B" position="bottom">
                                <button type="button" x-on:click="closeSidebarInstant()"
                                    aria-label="{{ __('Masquer le panneau latéral') }}"
                                    class="grid size-7.5 place-items-center rounded-lg text-[#5c7d71] transition-colors hover:bg-emerald-950/[0.05] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:bg-white/[0.07] dark:hover:text-white">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="4" width="18" height="16" rx="2.5"></rect>
                                        <path d="M9 4v16"></path>
                                    </svg>
                                </button>
                            </flux:tooltip>
                        </div>
                    </div>

                    {{-- Champ de recherche pliable --}}
                    <div x-show="sidebarSearchOpen || $wire.conversationSearch !== ''" x-cloak x-transition.opacity.duration.120ms class="px-2.5 pb-2">
                        <label class="flex h-8.5 items-center gap-2 rounded-xl border border-emerald-950/[0.09] bg-[#f6faf8] px-2.5 text-[#5c7d71] focus-within:border-emerald-600/45 dark:border-white/[0.09] dark:bg-[#0c1815] dark:text-[#8ea99e]">
                            <flux:icon.magnifying-glass class="size-3.5 shrink-0 opacity-75" />
                            <input x-ref="sidebarSearch" type="search" wire:model.live.debounce.250ms="conversationSearch" placeholder="{{ __('Filtrer les discussions…') }}"
                                class="min-w-0 flex-1 border-0 bg-transparent p-0 text-xs text-[#0b1f1a] placeholder:text-[#82968e] focus:ring-0 dark:text-[#eaf5f1] dark:placeholder:text-[#6f867d]" />
                        </label>
                    </div>

                    {{-- CTA principal Nouvelle conversation --}}
                    <div class="px-2.5 pb-2 pt-0.5">
                        <button type="button" wire:click="resetQuickChat"
                            class="flex h-9 w-full items-center gap-2 rounded-xl border border-emerald-950/[0.1] bg-[#f6faf8] px-3 text-left text-xs font-semibold text-[#0b1f1a] transition-colors hover:border-emerald-600/35 hover:bg-emerald-500/[0.08] dark:border-white/[0.12] dark:bg-white/[0.04] dark:text-[#eaf5f1] dark:hover:border-emerald-400/30 dark:hover:bg-white/[0.08]">
                            <flux:icon.plus class="size-3.5 shrink-0 opacity-80" />
                            <span>{{ __('Nouvelle conversation') }}</span>
                        </button>
                    </div>

                    {{-- Liens rapides épurés --}}
                    <div class="space-y-0.5 px-2 pb-2.5">
                        @foreach ([['files', 'document-text', __('Fichiers')], ['skills', 'bolt', __('Compétences')], ['tasks', 'calendar-days', __('Tâches & rappels')], ['projects', 'folder', __('Projets')], ['apps', 'puzzle-piece', __('Explorer')]] as [$panel, $icon, $label])
                            <button type="button" wire:click="toggleSidebarPanel('{{ $panel }}')"
                                @class([
                                    'flex min-h-8 w-full items-center gap-2.5 rounded-lg px-2.5 text-left text-[12.5px] transition-colors',
                                    'bg-emerald-500/10 font-medium text-emerald-800 dark:bg-white/[0.08] dark:text-white' => $sidebarPanel === $panel,
                                    'text-[#4f6d63] hover:bg-emerald-950/[0.04] hover:text-[#0b1f1a] dark:text-[#9cb2a9] dark:hover:bg-white/[0.05] dark:hover:text-[#eaf5f1]' => $sidebarPanel !== $panel,
                                ])>
                                <flux:icon :name="$icon" class="size-3.5 shrink-0 opacity-75" />
                                <span class="truncate">{{ $label }}</span>
                            </button>
                        @endforeach
                    </div>

                    @if ($sidebarPanel !== 'discussions')
                        <div class="min-h-0 flex-1 overflow-y-auto border-t border-emerald-950/[0.07] px-2.5 py-3 dark:border-white/[0.07]">
                            <button type="button" wire:click="toggleSidebarPanel('discussions')" class="mb-2.5 inline-flex items-center gap-1 rounded-lg px-1.5 py-0.5 text-[11px] font-medium text-[#5c7d71] transition-colors hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white">
                                <flux:icon.chevron-left class="size-3" />
                                <span>{{ __('Retour aux discussions') }}</span>
                            </button>
                            @if ($sidebarPanel === 'files')
                                <h2 class="mb-2 px-1 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#8ea99e]">{{ __('Fichiers joints') }}</h2>
                                <p class="mb-3 px-1 text-xs leading-5 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Ajoutez jusqu’à trois PDF, notes ou images à votre prochaine question.') }}</p>
                                <button type="button" x-on:click="$refs.assistantUpload.click()" class="flex min-h-9 w-full items-center justify-center gap-2 rounded-xl border border-dashed border-emerald-950/15 text-xs font-semibold text-[#345448] transition-colors hover:border-emerald-500/50 hover:text-emerald-700 dark:border-white/15 dark:text-[#b8cdc4] dark:hover:border-emerald-400/40 dark:hover:text-emerald-300"><flux:icon.arrow-up-tray class="size-3.5" />{{ __('Ajouter des fichiers') }}</button>
                                <ul class="mt-3 space-y-1.5">
                                    @foreach ($attachments as $index => $attachment)
                                        <li class="flex items-center justify-between gap-2 rounded-lg border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1.5 text-xs dark:border-white/[0.08] dark:bg-[#0c1815]"><span class="min-w-0 truncate">{{ $attachment->getClientOriginalName() }}</span><button type="button" wire:click="removeAttachment({{ $index }})" aria-label="{{ __('Retirer le fichier') }}" class="shrink-0 text-[#64776f] hover:text-rose-500"><flux:icon.x-mark class="size-3.5" /></button></li>
                                    @endforeach
                                </ul>
                            @elseif ($sidebarPanel === 'skills')
                                <h2 class="mb-2 px-1 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#8ea99e]">{{ __('Style de réponse') }}</h2>
                                <div class="space-y-1">
                                    @foreach (['balanced' => __('Équilibré'), 'learning' => __('Apprendre pas à pas'), 'writing' => __('Rédaction'), 'coding' => __('Aide au code')] as $mode => $label)
                                        <button type="button" wire:click="setResponseMode('{{ $mode }}')" @class(['flex min-h-8.5 w-full items-center justify-between rounded-lg px-2.5 text-left text-xs transition-colors', 'bg-emerald-500/10 font-semibold text-emerald-800 dark:bg-white/[0.08] dark:text-white' => $responseMode === $mode, 'text-[#566b62] hover:bg-emerald-950/[0.04] dark:text-[#a4b9b1] dark:hover:bg-white/[0.05]' => $responseMode !== $mode])>{{ $label }} @if ($responseMode === $mode)<flux:icon.check class="size-3.5 text-emerald-500" />@endif</button>
                                    @endforeach
                                </div>
                            @elseif ($sidebarPanel === 'tasks')
                                <h2 class="mb-2 px-1 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#8ea99e]">{{ __('À reprendre') }}</h2>
                                <div class="space-y-1.5">
                                    @forelse (array_merge($this->coachInsights['paused_tasks'], $this->coachInsights['pending_tasks']) as $task)
                                        <a href="{{ $task['url'] }}" wire:navigate class="block rounded-xl border border-emerald-950/[0.08] bg-[#f8fbf9] p-2.5 transition-colors hover:border-emerald-500/35 dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-400/35"><span class="block text-xs font-medium text-[#0b1f1a] dark:text-[#eaf5f1]">{{ $task['title'] }}</span><span class="mt-1 block text-[11px] font-medium text-emerald-700 dark:text-emerald-300">{{ $task['cta'] ?? __('Consulter') }}</span></a>
                                    @empty
                                        <p class="px-1 text-xs leading-5 text-[#64776f] dark:text-[#8ea99e]">{{ __('Aucune tâche urgente pour le moment.') }}</p>
                                    @endforelse
                                </div>
                            @elseif ($sidebarPanel === 'projects')
                                <h2 class="mb-2 px-1 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#8ea99e]">{{ __('Projets GauDev') }}</h2>
                                <div class="space-y-1">
                                    @forelse ($this->recentProjects as $project)
                                        <a href="{{ route('projects.show', $project) }}" wire:navigate class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-[#345448] transition-colors hover:bg-emerald-950/[0.04] dark:text-[#cfe3db] dark:hover:bg-white/[0.05]"><flux:icon.folder class="size-3.5 shrink-0 opacity-70" /><span class="truncate">{{ $project->title }}</span></a>
                                    @empty
                                        <p class="px-1 text-xs leading-5 text-[#64776f] dark:text-[#8ea99e]">{{ __('Les projets seront affichés ici.') }}</p>
                                    @endforelse
                                </div>
                            @else
                                <h2 class="mb-2 px-1 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#8ea99e]">{{ __('Explorer GauDev') }}</h2>
                                <div class="space-y-0.5">
                                    @foreach ($this->coachInsights['guides'] as $guide)
                                        <a href="{{ $guide['url'] }}" wire:navigate class="flex min-h-8 items-center gap-2 rounded-lg px-2.5 text-xs text-[#345448] transition-colors hover:bg-emerald-950/[0.04] dark:text-[#b8cdc4] dark:hover:bg-white/[0.05]"><flux:icon :name="$guide['icon']" class="size-3.5 text-emerald-600 dark:text-emerald-400" />{{ $guide['label'] }}</a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="min-h-0 flex-1 border-t border-emerald-950/[0.07] dark:border-white/[0.07]">
                            <div class="flex items-center justify-between px-3.5 pb-1.5 pt-3">
                                <h2 class="text-[11px] font-medium text-[#64776f] dark:text-[#8ea99e]">{{ __('Discussions') }}</h2>
                                <span class="font-mono text-[10px] tabular-nums text-[#82968e] dark:text-[#6f867d]">{{ $this->conversationList->count() }}</span>
                            </div>
                            <div class="h-[calc(100%-2.25rem)] overflow-y-auto px-2 pb-2">
                                @php
                                    $conversations = $this->conversationList;
                                    $groupedConversations = [
                                        __('Aujourd’hui') => $conversations->filter(fn ($c) => $c->updated_at?->isToday())->values(),
                                        __('Cette semaine') => $conversations->filter(fn ($c) => $c->updated_at && ! $c->updated_at->isToday() && $c->updated_at->greaterThanOrEqualTo(now()->subDays(7)))->values(),
                                        __('Plus ancien') => $conversations->filter(fn ($c) => ! $c->updated_at || $c->updated_at->lessThan(now()->subDays(7)))->values(),
                                    ];
                                    $globalConvIndex = 0;
                                @endphp
                                @if ($conversations->isEmpty())
                                    <p class="px-2.5 py-2 text-xs leading-5 text-[#64776f] dark:text-[#8ea99e]">{{ __('Vos conversations apparaîtront ici.') }}</p>
                                @else
                                    @foreach ($groupedConversations as $groupLabel => $groupItems)
                                        @if ($groupItems->isNotEmpty())
                                            <div class="mb-2">
                                                <p x-show="showAllConversations || {{ $globalConvIndex < 8 ? 'true' : 'false' }}" class="px-2.5 pb-1 pt-1.5 font-mono text-[9.5px] font-semibold uppercase tracking-[0.12em] text-[#82968e] dark:text-[#6f867d]">{{ $groupLabel }}</p>
                                                @foreach ($groupItems as $conversation)
                                                    @php
                                                        $shortAge = $conversation->updated_at
                                                            ? str_replace(
                                                                ['il y a ', ' seconde', ' secondes', ' minute', ' minutes', ' heure', ' heures', ' jour', ' jours', ' semaine', ' semaines', ' mois', ' an', ' ans'],
                                                                ['', 's', 's', 'm', 'm', 'h', 'h', 'j', 'j', 'sem', 'sem', 'mo', 'a', 'a'],
                                                                $conversation->updated_at->shortAbsoluteDiffForHumans()
                                                            )
                                                            : '';
                                                        $isActiveConv = $conversationId === (string) $conversation->getKey();
                                                        $convIdx = $globalConvIndex++;
                                                    @endphp
                                                    <div
                                                        x-show="showAllConversations || {{ $convIdx < 8 ? 'true' : 'false' }}"
                                                        @class([
                                                            'group flex items-center gap-1 rounded-xl px-1 transition-colors',
                                                            'bg-emerald-950/[0.06] text-[#0b1f1a] dark:bg-white/[0.09] dark:text-white' => $isActiveConv,
                                                            'text-[#4f6d63] hover:bg-emerald-950/[0.04] hover:text-[#0b1f1a] dark:text-[#9cb2a9] dark:hover:bg-white/[0.05] dark:hover:text-[#eaf5f1]' => ! $isActiveConv,
                                                        ])>
                                                        <button type="button" wire:click="selectConversation('{{ $conversation->getKey() }}')"
                                                            class="flex min-w-0 flex-1 items-center justify-between gap-2 py-2 pl-2 pr-1 text-left text-[12.5px]">
                                                            <span @class(['min-w-0 truncate', 'font-semibold' => $isActiveConv, 'font-normal' => ! $isActiveConv])>{{ $conversation->title ?: __('Nouvelle discussion') }}</span>
                                                            @if ($shortAge !== '')
                                                                <span class="shrink-0 font-mono text-[10px] tabular-nums opacity-55 group-hover:hidden">{{ $shortAge }}</span>
                                                            @endif
                                                        </button>
                                                        <button type="button"
                                                            x-on:click="$dispatch('gaudev-confirm', {
                                                                componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                                                method: 'deleteConversation',
                                                                params: ['{{ $conversation->getKey() }}'],
                                                                kicker: @js(__('Assistant GauDev')),
                                                                title: @js(__('Supprimer cette discussion ?')),
                                                                message: @js(__('La conversation et ses fichiers joints seront définitivement supprimés.')),
                                                                confirmLabel: @js(__('Supprimer')),
                                                                variant: 'danger',
                                                                icon: 'trash',
                                                            })"
                                                            aria-label="{{ __('Supprimer la discussion') }}"
                                                            class="hidden size-6 shrink-0 place-items-center rounded-lg text-[#64776f] hover:bg-rose-500/15 hover:text-rose-600 group-hover:grid dark:text-[#8ea99e] dark:hover:text-rose-400">
                                                            <flux:icon.trash class="size-3.5" />
                                                        </button>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    @endforeach

                                    @if ($conversations->count() > 8)
                                        <button type="button" x-on:click="showAllConversations = !showAllConversations"
                                            class="mt-1 w-full rounded-lg px-3 py-1.5 text-left text-[11.5px] font-medium text-[#64776f] transition-colors hover:bg-emerald-950/[0.04] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:bg-white/[0.05] dark:hover:text-white">
                                            <span x-show="!showAllConversations">{{ __('Afficher :count de plus', ['count' => $conversations->count() - 8]) }}</span>
                                            <span x-cloak x-show="showAllConversations">{{ __('Réduire la liste') }}</span>
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="border-t border-emerald-950/[0.07] px-3.5 py-2.5 text-[10px] text-[#64776f] dark:border-white/[0.07] dark:text-[#6f867d]">{{ __('Les réponses peuvent contenir des erreurs.') }}</div>
                </aside>

                <section x-ref="chatPane" aria-label="{{ __('Conversation avec Assistant GauDev') }}" class="relative flex min-w-0 flex-1 flex-col">
                    {{-- Toast moderne intelligent (Service IA ralenti) --}}
                    @if ($assistantUnavailable)
                        <div
                            x-data="{
                                show: false,
                                paused: false,
                                progress: 100,
                                timer: null,
                                start() {
                                    this.progress = 100;
                                    this.show = true;
                                    const step = 100 / (6500 / 50);
                                    this.timer = window.setInterval(() => {
                                        if (this.paused) return;
                                        this.progress = Math.max(0, this.progress - step);
                                        if (this.progress <= 0) {
                                            this.dismiss();
                                        }
                                    }, 50);
                                },
                                dismiss() {
                                    this.show = false;
                                    if (this.timer) {
                                        window.clearInterval(this.timer);
                                        this.timer = null;
                                    }
                                }
                            }"
                            x-init="$nextTick(() => start())"
                            x-on:mouseenter="paused = true"
                            x-on:mouseleave="paused = false"
                            x-show="show" x-cloak
                            x-transition:enter="transition ease-[cubic-bezier(0.22,1,0.36,1)] duration-300"
                            x-transition:enter-start="-translate-y-4 scale-95 opacity-0"
                            x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                            x-transition:leave="transition ease-[cubic-bezier(0.4,0,1,1)] duration-220"
                            x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                            x-transition:leave-end="-translate-y-3 scale-95 opacity-0"
                            role="status" aria-live="polite"
                            wire:key="assistant-unavailable-toast-{{ count($messages) }}"
                            class="absolute left-1/2 top-15 z-40 w-[min(28rem,calc(100%-1.5rem))] -translate-x-1/2 overflow-hidden rounded-2xl border border-amber-500/30 bg-white/95 shadow-xl backdrop-blur-md dark:border-amber-400/25 dark:bg-[#1a150b]/95">
                            <div class="flex items-start gap-3 p-3.5 text-xs text-amber-950 dark:text-amber-100">
                                <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-amber-500/15 text-amber-600 dark:bg-amber-400/15 dark:text-amber-300" aria-hidden="true">
                                    <flux:icon.exclamation-triangle class="size-4" />
                                </span>
                                <div class="min-w-0 flex-1 pt-0.5">
                                    <p class="font-semibold text-[#1f1607] dark:text-amber-50">{{ __('Service IA temporairement ralenti') }}</p>
                                    <p class="mt-0.5 leading-4.5 text-amber-900/80 dark:text-amber-100/75">{{ __('Un mode secours a été affiché. Vous pouvez relancer la question.') }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-1 pt-0.5">
                                    <button type="button" wire:click="retryLastQuestion" x-on:click="dismiss()" wire:loading.attr="disabled"
                                        class="rounded-lg bg-amber-500 px-2.5 py-1.5 text-[11px] font-semibold text-amber-950 transition hover:bg-amber-400">
                                        {{ __('Réessayer') }}
                                    </button>
                                    <button type="button" x-on:click="dismiss()" aria-label="{{ __('Fermer la notification') }}"
                                        class="grid size-7 place-items-center rounded-lg text-amber-800/70 transition hover:bg-amber-500/15 hover:text-amber-950 dark:text-amber-200/70 dark:hover:bg-amber-400/15 dark:hover:text-white">
                                        <flux:icon.x-mark class="size-3.5" />
                                    </button>
                                </div>
                            </div>
                            <div class="h-0.5 w-full bg-amber-500/15">
                                <div class="h-full bg-amber-500/80 transition-[width] duration-75 ease-linear dark:bg-amber-400/80" x-bind:style="`width: ${progress}%`"></div>
                            </div>
                        </div>
                    @endif
                    {{-- Popover flottant uniquement au double-clic sur le texte (Citer / Question annexe) --}}
                    <div x-ref="selectionPopover"
                        x-show="selectionToolbar.visible" x-cloak
                        x-transition.opacity.duration.120ms
                        x-on:mousedown.window="if (selectionToolbar.visible && !$refs.selectionPopover?.contains($event.target)) { selectionToolbar.visible = false; }"
                        x-on:keydown.escape.window="selectionToolbar.visible = false"
                        x-bind:style="{ top: selectionToolbar.top + 'px', left: selectionToolbar.left + 'px' }"
                        class="absolute z-40 flex items-center gap-1 rounded-xl border border-emerald-950/[0.14] bg-[#0b1713] p-1 text-white shadow-xl dark:border-white/[0.18] dark:bg-[#10221c]">
                        <button type="button" x-on:click="quoteSelection()" class="inline-flex h-7 items-center gap-1.5 rounded-lg px-2.5 text-xs font-medium text-emerald-100 transition-colors hover:bg-white/[0.1]">
                            <span>{{ __('Citer') }}</span>
                        </button>
                        <span class="h-4 w-px bg-white/15" aria-hidden="true"></span>
                        <button type="button" x-on:click="askFollowUpSelection()" class="inline-flex h-7 items-center gap-1.5 rounded-lg px-2.5 text-xs font-medium text-white transition-colors hover:bg-emerald-500/25">
                            <span>{{ __('Question annexe') }}</span>
                        </button>
                    </div>
                    <header class="flex h-13 shrink-0 items-center justify-between gap-2 border-b border-emerald-950/[0.08] bg-white px-3 dark:border-white/[0.08] dark:bg-[#0c1815] sm:px-4">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <flux:tooltip content="{{ __('Afficher le panneau') }}" kbd="Ctrl+B" position="bottom">
                                <button type="button"
                                    x-show="!sidebarOpen" x-cloak
                                    x-on:click="openSidebarInstant()"
                                    aria-label="{{ __('Afficher les discussions') }}"
                                    class="grid size-8 shrink-0 place-items-center rounded-lg text-[#566b62] transition-colors hover:bg-emerald-950/[0.05] hover:text-[#10231c] dark:text-[#91a89f] dark:hover:bg-white/[0.06] dark:hover:text-white">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="4" width="18" height="16" rx="2.5"></rect>
                                        <path d="M9 4v16"></path>
                                    </svg>
                                </button>
                            </flux:tooltip>
                            <span class="grid size-8 shrink-0 place-items-center rounded-xs bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#04120c]"><x-assistant.robot-mark class="size-5.5 overflow-visible" /></span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold tracking-tight">
                                    <span class="block truncate">{{ $conversationId ? ($this->conversationList->firstWhere('id', $conversationId)?->title ?? __('Assistant GauDev')) : __('Assistant GauDev') }}</span>
                                </span>
                                <span class="hidden text-[11px] text-[#64776f] dark:text-[#91a89f] sm:block">{{ __('Votre copilote de formation et de projets') }}</span>
                            </span>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            @if ($lastAssistantMessage)
                                <flux:tooltip content="{{ __('Lire la dernière réponse') }}"><button type="button" x-on:click="speak(@js($lastAssistantMessage['content']))" aria-label="{{ __('Lire la dernière réponse') }}" class="grid size-8 place-items-center rounded-lg text-[#566b62] transition-colors hover:bg-emerald-950/[0.05] hover:text-[#10231c] dark:text-[#91a89f] dark:hover:bg-white/[0.08] dark:hover:text-white"><flux:icon.speaker-wave class="size-4" /></button></flux:tooltip>
                            @endif
                            <flux:tooltip content="{{ __('Agrandir / Réduire') }}" position="bottom">
                                <button type="button" x-on:click="toggleExpandedInstant()"
                                    x-bind:aria-label="expanded ? '{{ __('Réduire la fenêtre') }}' : '{{ __('Agrandir la fenêtre') }}'"
                                    class="hidden size-8 place-items-center rounded-lg text-[#566b62] transition-colors hover:bg-emerald-950/[0.05] hover:text-[#10231c] sm:grid dark:text-[#91a89f] dark:hover:bg-white/[0.08] dark:hover:text-white">
                                    <span x-show="expanded" x-cloak><flux:icon.arrows-pointing-in class="size-4" /></span>
                                    <span x-show="!expanded"><flux:icon.arrows-pointing-out class="size-4" /></span>
                                </button>
                            </flux:tooltip>
                            <button type="button"
                                x-on:click="$dispatch('modal-close', { name: 'floating-assistant-gaudev' })"
                                aria-label="{{ __('Fermer Assistant GauDev') }}"
                                class="grid size-8 place-items-center rounded-lg text-[#566b62] transition-colors hover:bg-rose-500/10 hover:text-rose-600 dark:text-[#91a89f] dark:hover:bg-rose-500/15 dark:hover:text-rose-300"><flux:icon.x-mark class="size-4" /></button>
                        </div>
                    </header>

                    <div x-ref="thread"
                        x-on:scroll.passive="checkScroll()"
                        x-on:dblclick="handleTextSelection()"
                        x-init="$nextTick(() => requestAnimationFrame(() => { $el.scrollTop = $el.scrollHeight; checkScroll(); }))"
                        x-effect="$wire.isOpen; $wire.conversationId; $wire.messages.length; submitting; $nextTick(() => requestAnimationFrame(() => { $el.scrollTop = $el.scrollHeight; checkScroll(); }))"
                        class="min-h-0 flex-1 overflow-y-auto px-4 py-5 sm:px-6" aria-live="polite">
                        @if ($messages === [])
                            <div x-show="!submitting" x-cloak class="mx-auto flex min-h-full w-full max-w-2xl flex-col justify-start gap-5 px-0.5 py-4 sm:justify-center sm:gap-8 sm:px-1 sm:py-8">
                                <header class="space-y-2 text-left sm:space-y-2.5">
                                    <span class="inline-flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                                        <span class="grid size-6 place-items-center rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 text-white shadow-xs dark:from-emerald-400 dark:to-cyan-400 dark:text-[#04120c]" aria-hidden="true">
                                            <flux:icon.sparkles class="size-3.5" />
                                        </span>
                                        <span>{{ __('Assistant GauDev') }}</span>
                                    </span>
                                    <h1 class="text-balance text-[1.45rem] font-semibold leading-[1.22] tracking-tight sm:text-[2.1rem] sm:leading-[1.18]">
                                        <span class="bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 bg-clip-text text-transparent dark:from-emerald-300 dark:via-teal-300 dark:to-cyan-300">
                                            {{ __('Bonjour :name', ['name' => auth()->user()->first_name ?: auth()->user()->name]) }}
                                        </span>
                                        <span class="mt-0.5 block text-[#2b423a] dark:text-[#dceae4]">
                                            {{ __('Par quoi souhaitez-vous commencer ?') }}
                                        </span>
                                    </h1>
                                    <p class="max-w-lg text-[13px] leading-5.5 text-[#5c7d71] sm:text-sm sm:leading-6 dark:text-[#8ea99e]">
                                        {{ __('Posez une question sur vos formations, vos projets ou les ressources GauDev.') }}
                                    </p>
                                </header>

                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 sm:gap-2.5">
                                    @foreach ([
                                        ['academic-cap', __('Reprendre ma formation'), __('Retrouver votre dernier module en cours'), __('Comment reprendre ma formation ?'), 'bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300'],
                                        ['light-bulb', __('Comprendre un concept'), __('Explication progressive et claire'), __('Aidez-moi à comprendre un concept Laravel'), 'bg-amber-500/12 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300'],
                                        ['folder', __('Faire avancer un projet'), __('Conseils d’architecture et prochaines étapes'), __('Comment rejoindre un projet ?'), 'bg-sky-500/10 text-sky-700 dark:bg-sky-400/15 dark:text-sky-300'],
                                        ['shield-check', __('Réviser efficacement'), __('Méthode et indices pour progresser'), __('Aide-moi à réviser mes bases sans me donner la réponse'), 'bg-violet-500/10 text-violet-700 dark:bg-violet-400/15 dark:text-violet-300'],
                                    ] as [$icon, $label, $desc, $suggestion, $iconTone])
                                        <button wire:key="assistant-prompt-{{ $loop->index }}" type="button"
                                            x-on:click="const q = @js($suggestion); if ($refs.question) { $refs.question.value = q; } $wire.set('quickQuestion', q); $nextTick(() => submitQuestion());"
                                            class="group flex items-start gap-3 rounded-2xl border border-emerald-950/[0.08] bg-white/90 p-3 text-left transition-[border-color,background-color,box-shadow] duration-150 hover:border-emerald-600/35 hover:bg-white hover:shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/40 sm:p-3.5 dark:border-white/[0.08] dark:bg-white/[0.03] dark:hover:border-emerald-400/30 dark:hover:bg-white/[0.06]">
                                            <span class="grid size-8.5 shrink-0 place-items-center rounded-xl {{ $iconTone }}" aria-hidden="true">
                                                <flux:icon :name="$icon" class="size-4" />
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-[13px] font-semibold text-[#0b1f1a] group-hover:text-emerald-800 dark:text-[#eaf5f1] dark:group-hover:text-emerald-200">{{ $label }}</span>
                                                <span class="mt-0.5 block text-[11.5px] leading-4.5 text-[#5c7d71] dark:text-[#8ea99e]">{{ $desc }}</span>
                                            </span>
                                            <flux:icon.arrow-up-right class="mt-1 size-3.5 shrink-0 text-[#82968e] opacity-0 transition-all duration-150 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-emerald-600 group-hover:opacity-100 dark:group-hover:text-emerald-300" aria-hidden="true" />
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="mx-auto max-w-3xl space-y-6 pb-4">
                                @foreach ($messages as $message)
                                    @if ($message['role'] === 'user')
                                        <div class="flex flex-col items-end">
                                            <div class="max-w-[90%] rounded-2xl rounded-tr-sm border border-emerald-600/20 bg-emerald-500/[0.1] px-4 py-2.5 text-[#0b1f1a] sm:max-w-[80%] dark:border-emerald-400/20 dark:bg-emerald-400/[0.12] dark:text-zinc-100">
                                                <p class="whitespace-pre-wrap break-words text-sm leading-6">{{ $message['content'] }}</p>
                                            </div>
                                            @if ($message['attachments'] !== [])
                                                <div class="mt-1.5 flex flex-wrap justify-end gap-1.5">
                                                    @foreach ($message['attachments'] as $filename)
                                                        <span class="inline-flex max-w-full items-center gap-1 rounded-full border border-emerald-950/[0.08] bg-white px-2.5 py-0.5 text-[11px] text-[#566b62] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-zinc-300">
                                                            <flux:icon.paper-clip class="size-3 shrink-0" />
                                                            <span class="truncate">{{ $filename }}</span>
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        @php
                                            $isFallbackMessage = \App\Support\AssistantMarkdown::isUnavailableNotice($message['content']);
                                            $messageSources = ($message['sources'] ?? []) !== []
                                                ? $message['sources']
                                                : ($loop->last ? $quickSources : []);
                                        @endphp
                                        <article x-data="{
                                            copied: false,
                                            async copyMsg() {
                                                const text = this.$refs.msgBody ? this.$refs.msgBody.innerText : '';
                                                if (!text) return;
                                                await navigator.clipboard.writeText(text);
                                                this.copied = true;
                                                setTimeout(() => this.copied = false, 1800);
                                            }
                                        }"
                                            class="group flex items-start gap-3">
                                            <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-xs dark:from-emerald-500 dark:to-teal-500 dark:text-[#04120c]" aria-hidden="true">
                                                <flux:icon.sparkles class="size-4" />
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <div class="mb-1.5 flex flex-wrap items-center gap-2">
                                                    <span class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">{{ __('Assistant GauDev') }}</span>
                                                    @if ($isFallbackMessage)
                                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/12 px-2 py-0.5 text-[10px] font-semibold text-amber-800 dark:bg-amber-400/15 dark:text-amber-300">{{ __('Mode secours') }}</span>
                                                    @endif
                                                </div>

                                                @if (! $isFallbackMessage)
                                                    <x-assistant.response-details :source-count="$loop->last ? count($quickSources) : 0" />
                                                @endif

                                                @if ($isFallbackMessage)
                                                    <div x-ref="msgBody" class="rounded-2xl border border-amber-500/20 bg-amber-50/55 p-4 dark:border-amber-400/20 dark:bg-amber-950/20">
                                                        <x-assistant.response-body :content="$message['content']" :sources="$messageSources" :link-citations="$messageSources !== []" :direct-links="true" compact />
                                                        @if ($messageSources !== [])
                                                            <div class="mt-3 flex flex-wrap gap-1.5 border-t border-amber-500/15 pt-3 dark:border-amber-400/15">
                                                                @foreach ($messageSources as $src)
                                                                    <a href="{{ $src['url'] }}" wire:navigate class="inline-flex max-w-full items-center gap-1.5 rounded-full border border-amber-600/25 bg-white/80 px-2.5 py-1 text-[11px] font-medium text-amber-950 transition hover:border-amber-600/50 hover:bg-white dark:border-amber-400/25 dark:bg-white/[0.06] dark:text-amber-100 dark:hover:bg-white/[0.12]">
                                                                        <flux:icon.arrow-top-right-on-square class="size-3 shrink-0 opacity-75" aria-hidden="true" />
                                                                        <span class="truncate">{{ $src['title'] }}</span>
                                                                    </a>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                        @if ($loop->last)
                                                            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-amber-500/15 pt-3 dark:border-amber-400/15">
                                                                <button type="button" wire:click="retryLastQuestion" wire:loading.attr="disabled"
                                                                    class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-amber-500/90 px-3 text-xs font-semibold text-amber-950 transition hover:bg-amber-400 disabled:opacity-60">
                                                                    <flux:icon.arrow-path class="size-3.5" aria-hidden="true" />
                                                                    {{ __('Réessayer') }}
                                                                </button>
                                                                <a href="{{ route('search') }}" wire:navigate
                                                                    class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-amber-600/20 bg-white/70 px-3 text-xs font-medium text-amber-950 transition hover:bg-white dark:border-amber-400/20 dark:bg-white/[0.06] dark:text-amber-100 dark:hover:bg-white/[0.1]">
                                                                    <flux:icon.magnifying-glass class="size-3.5" aria-hidden="true" />
                                                                    {{ __('Ouvrir la recherche') }}
                                                                </a>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @else
                                                    <div x-ref="msgBody">
                                                        <x-assistant.response-body :content="$message['content']" :sources="$messageSources" :link-citations="$messageSources !== []" :direct-links="true" compact />
                                                    </div>
                                                    @if ($messageSources !== [] && ! $loop->last)
                                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                                            @foreach ($messageSources as $src)
                                                                <a href="{{ $src['url'] }}" wire:navigate class="inline-flex max-w-full items-center gap-1.5 rounded-full border border-emerald-950/[0.09] bg-white px-2.5 py-1 text-[11px] font-medium text-[#24473b] transition hover:border-emerald-600/35 hover:bg-emerald-50/70 dark:border-white/[0.1] dark:bg-white/[0.04] dark:text-[#cfe3db] dark:hover:border-emerald-400/35 dark:hover:bg-emerald-400/[0.08]">
                                                                    <flux:icon.arrow-top-right-on-square class="size-3 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                                                    <span class="truncate">{{ $src['title'] }}</span>
                                                                </a>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                @endif

                                                @if ($message['attachments'] !== [])
                                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                                        @foreach ($message['attachments'] as $filename)
                                                            <span class="inline-flex max-w-full items-center gap-1 rounded-full border border-emerald-950/[0.08] bg-white px-2.5 py-0.5 text-[11px] text-[#566b62] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-zinc-300">
                                                                <flux:icon.paper-clip class="size-3 shrink-0" />
                                                                <span class="truncate">{{ $filename }}</span>
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                <div class="mt-2.5 flex flex-wrap items-center gap-0.5 text-[#64776f] dark:text-[#8ea99e]">
                                                    <flux:tooltip content="{{ __('Copier') }}" position="top">
                                                        <button type="button" x-on:click="copyMsg()" aria-label="{{ __('Copier') }}" class="grid size-7 place-items-center rounded-lg transition-colors hover:bg-emerald-950/[0.05] hover:text-[#0b1f1a] dark:hover:bg-white/[0.08] dark:hover:text-white">
                                                            <span x-show="!copied"><flux:icon.clipboard-document class="size-3.5" aria-hidden="true" /></span>
                                                            <span x-cloak x-show="copied"><flux:icon.check class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" /></span>
                                                        </button>
                                                    </flux:tooltip>
                                                    <flux:tooltip content="{{ __('Approfondir') }}" position="top">
                                                        <button type="button"
                                                            x-on:click="const snippet = ($refs.msgBody ? $refs.msgBody.innerText : '').trim().slice(0, 220); const val = `Approfondis ce point : « ${snippet} »`; $refs.question.value = val; $wire.set('quickQuestion', val); $nextTick(() => $refs.question?.focus());"
                                                            aria-label="{{ __('Approfondir cette réponse') }}"
                                                            class="grid size-7 place-items-center rounded-lg transition-colors hover:bg-emerald-950/[0.05] hover:text-[#0b1f1a] dark:hover:bg-white/[0.08] dark:hover:text-white">
                                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <path d="M6 3v12"></path>
                                                                <path d="M18 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"></path>
                                                                <path d="M6 21a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"></path>
                                                                <path d="M15 6a9 9 0 0 0-9 9"></path>
                                                            </svg>
                                                        </button>
                                                    </flux:tooltip>
                                                    <flux:tooltip content="{{ __('Utile') }}" position="top">
                                                        <button type="button" x-on:click="toggleFeedback({{ $loop->index }}, 'up')" aria-label="{{ __('Réponse utile') }}"
                                                            x-bind:class="feedback[{{ $loop->index }}] === 'up' ? 'text-emerald-600 bg-emerald-500/10 dark:text-emerald-300 dark:bg-emerald-400/15' : 'hover:bg-emerald-950/[0.05] hover:text-[#0b1f1a] dark:hover:bg-white/[0.08] dark:hover:text-white'"
                                                            class="grid size-7 place-items-center rounded-lg transition-colors">
                                                            <flux:icon.hand-thumb-up class="size-3.5" aria-hidden="true" />
                                                        </button>
                                                    </flux:tooltip>
                                                    <flux:tooltip content="{{ __('À améliorer') }}" position="top">
                                                        <button type="button" x-on:click="toggleFeedback({{ $loop->index }}, 'down')" aria-label="{{ __('Réponse à améliorer') }}"
                                                            x-bind:class="feedback[{{ $loop->index }}] === 'down' ? 'text-rose-600 bg-rose-500/10 dark:text-rose-300 dark:bg-rose-400/15' : 'hover:bg-emerald-950/[0.05] hover:text-[#0b1f1a] dark:hover:bg-white/[0.08] dark:hover:text-white'"
                                                            class="grid size-7 place-items-center rounded-lg transition-colors">
                                                            <flux:icon.hand-thumb-down class="size-3.5" aria-hidden="true" />
                                                        </button>
                                                    </flux:tooltip>
                                                    <flux:tooltip content="{{ __('Écouter') }}" position="top">
                                                        <button type="button" x-on:click="speak($refs.msgBody ? $refs.msgBody.innerText : @js($message['content']))" aria-label="{{ __('Écouter') }}" class="grid size-7 place-items-center rounded-lg transition-colors hover:bg-emerald-950/[0.05] hover:text-[#0b1f1a] dark:hover:bg-white/[0.08] dark:hover:text-white">
                                                            <flux:icon.speaker-wave class="size-3.5" aria-hidden="true" />
                                                        </button>
                                                    </flux:tooltip>
                                                    @if (! empty($message['time_ago']))
                                                        <span class="ml-1.5 font-mono text-[10.5px] tabular-nums opacity-65">{{ $message['time_ago'] }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </article>
                                    @endif
                                @endforeach
                                @if ($quickSources !== [])
                                    <div class="border-t border-emerald-950/[0.08] pt-4 pl-0 sm:pl-11 dark:border-white/[0.08]">
                                        <h2 class="mb-2.5 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#91a89f]">{{ __('Ressources GauDev') }}</h2>
                                        <div class="grid gap-2 sm:grid-cols-2">
                                            @foreach ($quickSources as $sourceIdx => $source)
                                                <a id="assistant-source-{{ $sourceIdx + 1 }}" href="{{ $source['url'] }}" wire:navigate class="group flex scroll-mt-6 items-start gap-2.5 rounded-xl border border-emerald-950/[0.08] bg-white px-3 py-2.5 text-xs transition-colors hover:border-emerald-600/35 hover:bg-emerald-50/60 dark:border-white/[0.08] dark:bg-[#0b1713] dark:hover:border-emerald-400/35 dark:hover:bg-emerald-400/[0.07]">
                                                    <flux:icon.arrow-top-right-on-square class="mt-0.5 size-3.5 shrink-0 text-emerald-600 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 dark:text-emerald-400" />
                                                    <span class="min-w-0">
                                                        <strong class="block truncate font-semibold text-[#0b1f1a] group-hover:text-emerald-800 dark:text-[#eaf5f1] dark:group-hover:text-emerald-300">{{ $source['title'] }}</strong>
                                                        <span class="text-[11px] text-[#64776f] dark:text-[#8ea99e]">{{ $source['type'] }}</span>
                                                    </span>
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Nouveau message envoyé et traitement toujours affichés en bas du fil --}}
                        <div x-show="submitting && optimisticQuestion !== ''" x-cloak class="mx-auto mt-6 mb-4 flex max-w-3xl justify-end">
                            <div class="max-w-[85%] rounded-2xl rounded-tr-sm border border-emerald-600/20 bg-emerald-500/[0.1] px-4 py-2.5 text-sm text-[#0b1f1a] dark:border-emerald-400/20 dark:bg-emerald-400/[0.12] dark:text-zinc-100">
                                <p class="whitespace-pre-wrap break-words leading-6" x-text="optimisticQuestion"></p>
                            </div>
                        </div>
                        <x-assistant.processing-status active="submitting" class="mx-auto mb-4 max-w-3xl pl-0 sm:pl-11" />
                    </div>

                    <div class="relative shrink-0 border-t border-emerald-950/[0.08] bg-white/95 px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-2.5 backdrop-blur-sm dark:border-white/[0.08] dark:bg-[#0c1815]/95 sm:px-5 sm:pt-3">
                        {{-- Bouton flottant descendre en bas --}}
                        <button type="button" x-show="showScrollBottom" x-cloak x-transition.opacity.duration.150ms
                            x-on:click="scrollToBottom()"
                            aria-label="{{ __('Aller au dernier message') }}"
                            class="absolute -top-11 left-1/2 z-20 grid size-8 -translate-x-1/2 place-items-center rounded-full border border-emerald-950/[0.12] bg-white text-[#345448] shadow-md transition-transform hover:scale-105 hover:text-emerald-700 dark:border-white/[0.14] dark:bg-[#10221c] dark:text-[#cfe3db] dark:hover:text-emerald-300">
                            <flux:icon.arrow-down class="size-4" aria-hidden="true" />
                        </button>
                        <div class="relative mx-auto w-full max-w-3xl">
                            {{-- Menu des commandes slash / --}}
                            <div x-show="slashOpen && filteredCommands.length > 0" x-cloak x-transition.opacity.duration.120ms
                                role="listbox" aria-label="{{ __('Actions rapides') }}"
                                class="absolute bottom-full left-0 right-0 z-30 mb-2 overflow-hidden rounded-xl border border-emerald-950/[0.12] bg-white p-1.5 shadow-lg dark:border-white/[0.12] dark:bg-[#0b1713]">
                                <p class="px-2.5 pb-1 pt-1 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#64776f] dark:text-[#8ea99e]">{{ __('Actions rapides') }}</p>
                                <template x-for="item in filteredCommands" :key="item.cmd">
                                    <button type="button" role="option" x-on:click="runSlashCommand(item)"
                                        class="flex w-full items-center justify-between gap-3 rounded-lg px-2.5 py-2 text-left transition-colors hover:bg-emerald-500/[0.08] dark:hover:bg-emerald-400/[0.1]">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-xs font-semibold text-[#0b1f1a] dark:text-white" x-text="item.label"></span>
                                            <span class="block truncate text-[11px] text-[#5c7d71] dark:text-[#8ea99e]" x-text="item.desc"></span>
                                        </span>
                                        <kbd class="shrink-0 rounded-md border border-emerald-950/[0.1] bg-[#f8fbf9] px-1.5 py-0.5 font-mono text-[10px] font-semibold text-emerald-700 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-emerald-300" x-text="item.cmd"></kbd>
                                    </button>
                                </template>
                            </div>

                            <form x-on:submit.prevent="submitQuestion()" class="w-full rounded-[22px] border border-emerald-950/[0.12] bg-[#f4f7f6] px-3 pb-2 pt-3 shadow-[0_2px_12px_-6px_rgba(11,31,26,0.08)] transition-[border-color,background-color,box-shadow] focus-within:border-emerald-600/40 focus-within:bg-white focus-within:ring-2 focus-within:ring-emerald-500/[0.1] sm:rounded-[26px] sm:px-4 sm:pb-2.5 sm:pt-3.5 dark:border-white/[0.1] dark:bg-[#17191c] dark:shadow-[0_4px_18px_-8px_rgba(0,0,0,0.55)] dark:focus-within:border-white/[0.18] dark:focus-within:bg-[#1b1e22]">
                                <label for="floating-coach-q" class="sr-only">{{ __('Posez votre question à GauDev') }}</label>
                                <textarea id="floating-coach-q" x-ref="question" rows="1" wire:model="quickQuestion"
                                    placeholder="{{ __('Posez n’importe quelle question, / pour les actions') }}"
                                    x-on:input="handleComposerInput($event.target)"
                                    x-on:keydown.escape="slashOpen = false"
                                    x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); submitQuestion() }"
                                    class="max-h-36 min-h-[2.25rem] w-full resize-none !border-0 !bg-transparent p-0 text-[14.5px] leading-6 text-[#10231c] !shadow-none !outline-none !ring-0 placeholder:text-[#6f867d] focus:!border-0 focus:!outline-none focus:!ring-0 dark:text-[#eceff1] dark:placeholder:text-[#8a8f98]"></textarea>
                            <flux:error name="quickQuestion" />
                            <input x-ref="assistantUpload" type="file" wire:model="attachments" multiple accept=".pdf,.txt,.md,.png,.jpg,.jpeg,.webp" class="sr-only" />
                            <div class="mt-2 flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-0.5">
                                    <flux:tooltip content="{{ __('Joindre des fichiers') }}" position="top">
                                        <button type="button" x-on:click="$refs.assistantUpload.click()" aria-label="{{ __('Joindre des fichiers') }}" class="grid size-8 place-items-center rounded-full text-[#566b62] transition-colors hover:bg-emerald-950/[0.06] hover:text-[#10231c] dark:text-[#9ca3af] dark:hover:bg-white/[0.08] dark:hover:text-white">
                                            <flux:icon.plus class="size-4.5" />
                                        </button>
                                    </flux:tooltip>
                                    <div class="relative" x-on:click.outside="modeMenuOpen = false">
                                        <button type="button" x-on:click="modeMenuOpen = !modeMenuOpen" aria-haspopup="menu" x-bind:aria-expanded="modeMenuOpen" aria-label="{{ __('Choisir le style de réponse') }}" class="inline-flex h-8 items-center gap-1.5 rounded-full px-2.5 text-[12.5px] font-medium text-[#345448] transition-colors hover:bg-emerald-950/[0.05] hover:text-[#0b1f1a] dark:text-[#d1d5db] dark:hover:bg-white/[0.08] dark:hover:text-white">
                                            <flux:icon.sparkles class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                            <span>{{ match ($responseMode) { 'learning' => __('Pas à pas'), 'writing' => __('Rédaction'), 'coding' => __('Code'), default => __('Équilibré') } }}</span>
                                            <flux:icon.chevron-down class="size-3 opacity-65 transition-transform" x-bind:class="modeMenuOpen ? 'rotate-180' : ''" />
                                        </button>
                                        <div x-show="modeMenuOpen" x-cloak x-transition.opacity.duration.120ms role="menu"
                                            class="absolute bottom-full left-0 z-30 mb-2 w-52 overflow-hidden rounded-xl border border-emerald-950/[0.12] bg-white p-1 shadow-lg dark:border-white/[0.12] dark:bg-[#1b1e22]">
                                            @foreach ([
                                                ['balanced', __('Équilibré'), __('Clair, concis et utile')],
                                                ['learning', __('Pas à pas'), __('Pédagogique et progressif')],
                                                ['writing', __('Rédaction'), __('Structuré et professionnel')],
                                                ['coding', __('Code'), __('Précis avec exemples')],
                                            ] as [$modeKey, $modeLabel, $modeDesc])
                                                <button type="button" role="menuitem" wire:click="setResponseMode('{{ $modeKey }}')" x-on:click="modeMenuOpen = false"
                                                    @class([
                                                        'flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left transition-colors',
                                                        'bg-emerald-500/10 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200' => $responseMode === $modeKey,
                                                        'text-[#345448] hover:bg-emerald-950/[0.04] hover:text-[#0b1f1a] dark:text-[#d1d5db] dark:hover:bg-white/[0.06] dark:hover:text-white' => $responseMode !== $modeKey,
                                                    ])>
                                                    <span class="min-w-0">
                                                        <span class="block text-xs font-semibold">{{ $modeLabel }}</span>
                                                        <span class="block truncate text-[10px] opacity-75">{{ $modeDesc }}</span>
                                                    </span>
                                                    @if ($responseMode === $modeKey)
                                                        <flux:icon.check class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                    @endif
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1">
                                    <span class="hidden items-center gap-1 rounded-full px-2 py-1 text-[11px] font-medium text-[#64776f] sm:inline-flex dark:text-[#8a8f98]" title="{{ __('Sources GauDev vérifiées') }}">
                                        <flux:icon.shield-check class="size-3.5 opacity-80" aria-hidden="true" />
                                        <span>{{ __('Vérifié') }}</span>
                                    </span>
                                    <flux:tooltip content="{{ __('Dicter') }}" position="top">
                                        <button type="button" x-on:click="dictate()" aria-label="{{ __('Dicter une question') }}" class="grid size-8 place-items-center rounded-full text-[#566b62] transition-colors hover:bg-emerald-950/[0.06] hover:text-[#10231c] dark:text-[#9ca3af] dark:hover:bg-white/[0.08] dark:hover:text-white">
                                            <flux:icon.microphone class="size-4" />
                                        </button>
                                    </flux:tooltip>
                                    <flux:tooltip content="{{ __('Envoyer') }}" kbd="↵" position="top">
                                        <button type="submit" x-bind:disabled="submitting" aria-label="{{ __('Envoyer la question') }}"
                                            class="grid size-9 place-items-center rounded-full bg-emerald-700 text-white shadow-xs transition-all hover:bg-emerald-800 disabled:opacity-80 dark:bg-white dark:text-[#0b0e0d] dark:hover:bg-zinc-200">
                                            <span x-show="!submitting"><flux:icon.arrow-up class="size-4" /></span>
                                            <span x-cloak x-show="submitting" class="assistant-dot-grid" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
                                        </button>
                                    </flux:tooltip>
                                </div>
                            </div>
                            @if ($attachments !== [])
                                <div class="mt-2 flex flex-wrap gap-1.5 border-t border-emerald-950/[0.06] pt-2 dark:border-white/[0.06]">
                                    @foreach ($attachments as $index => $attachment)
                                        <span class="inline-flex max-w-[15rem] items-center gap-1 rounded-full border border-emerald-950/[0.08] bg-white px-2.5 py-0.5 text-[11px] text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-zinc-300"><flux:icon.paper-clip class="size-3 shrink-0" /><span class="truncate">{{ $attachment->getClientOriginalName() }}</span><button type="button" wire:click="removeAttachment({{ $index }})" aria-label="{{ __('Retirer le fichier') }}"><flux:icon.x-mark class="size-3" /></button></span>
                                    @endforeach
                                </div>
                            @endif
                            <div wire:loading wire:target="attachments" class="mt-2 text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Téléversement des fichiers…') }}</div>
                            <div x-show="voiceUnsupported" x-cloak class="mt-2 text-xs text-amber-700 dark:text-amber-300">{{ __('La saisie vocale n’est pas disponible dans ce navigateur.') }}</div>
                        </form>
                        </div>
                        <p class="mt-2 text-center text-[10px] text-[#64776f] dark:text-[#91a89e]"><span class="hidden sm:inline">{{ __('Entrée pour envoyer · Maj + Entrée pour une nouvelle ligne.') }} </span>{{ __('L’IA peut faire des erreurs. Vérifiez les informations importantes.') }}</p>
                    </div>
                </section>
            </div>
        </flux:modal>
    @endauth
</div>
