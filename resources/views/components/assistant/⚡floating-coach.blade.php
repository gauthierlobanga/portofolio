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

    public function mount(): void
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            return;
        }

        $autoOpenSessionKey = 'floating_coach_auto_opened_user_'.$user->getKey();

        if (request()->routeIs('dashboard') && session()->get($autoOpenSessionKey) !== true) {
            $this->isOpen = true;
            session()->put($autoOpenSessionKey, true);
        }

        $latestConversation = $this->ownedConversationsQuery($user)->latest('updated_at')->first();

        if ($latestConversation instanceof Conversation) {
            $this->selectConversation((string) $latestConversation->getKey(), false);
        }
    }

    public function openCoach(): void
    {
        $this->isOpen = true;
        $this->showSidebar = false;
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
        $this->responseMode = 'balanced';
    }

    public function toggleSidebar(): void
    {
        $this->showSidebar = !$this->showSidebar;
    }

    public function toggleSidebarPanel(string $panel): void
    {
        if (!in_array($panel, ['discussions', 'files', 'tasks', 'skills', 'projects', 'apps', 'more'], true)) {
            return;
        }

        $this->sidebarPanel = $panel;
        $this->showSidebar = true;
    }

    public function toggleExpanded(): void
    {
        $this->isExpanded = !$this->isExpanded;
    }

    public function setResponseMode(string $mode): void
    {
        if (!in_array($mode, ['balanced', 'learning', 'writing', 'coding'], true)) {
            return;
        }

        $this->responseMode = $mode;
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
            $this->loadConversationMessages($user);
        } else {
            $this->messages = [
                ['role' => 'user', 'content' => $question, 'attachments' => array_map(fn (File $file): string => (string) $file->name(), $storedFiles['attachments'])],
                ['role' => 'assistant', 'content' => $this->quickAnswer, 'attachments' => []],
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
            ->latest('created_at')
            ->latest('id')
            ->limit(40)
            ->get(['role', 'content', 'attachments'])
            ->reverse()
            ->values()
            ->map(fn (ConversationMessage $message): array => [
                'role' => (string) $message->role,
                'content' => $message->role === 'user' ? $this->displayQuestion((string) $message->content) : (string) $message->content,
                'attachments' => collect($message->attachments ?? [])
                    ->map(fn (array $attachment): string => (string) ($attachment['name'] ?? basename((string) ($attachment['path'] ?? ''))))
                    ->filter()
                    ->values()
                    ->all(),
            ])
            ->all();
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
                'meta' => [],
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
                    class="group pointer-events-auto relative flex items-center rounded-sm border border-emerald-600/30 bg-white/95 p-1.5 text-xs font-semibold text-emerald-950 backdrop-blur-md transition-colors duration-200 hover:border-emerald-600/60 hover:bg-emerald-50/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 motion-reduce:transition-none sm:rounded-r-none sm:rounded-l-sm sm:border-r-0 dark:border-emerald-400/25 dark:bg-[#0c1815]/95 dark:text-emerald-100 dark:hover:border-emerald-400/55 dark:hover:bg-[#10221c]">
                    <span
                        class="relative grid size-9 shrink-0 place-items-center rounded-xs bg-emerald-600 text-white transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none dark:bg-emerald-500 dark:text-[#04120c]">
                        <x-assistant.robot-mark class="size-6 overflow-visible" />
                        <span
                            class="absolute -right-1 -top-1 size-2.5 rounded-full bg-emerald-400 ring-2 ring-white dark:ring-[#0c1815]"
                            aria-label="{{ __('Assistant disponible') }}">
                        </span>
                    </span>
                    <span
                        class="max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity,padding] duration-200 ease-out group-hover:max-w-44 group-hover:pl-2.5 group-hover:opacity-100 group-focus-visible:max-w-44 group-focus-visible:pl-2.5 group-focus-visible:opacity-100 motion-reduce:transition-none">
                        <span class="tracking-tight">
                            {{ __('Assistant GauDev') }}
                        </span>
                    </span>
                </button>
            @endif
        </div>

        <flux:modal wire:model="isOpen" name="floating-assistant-gaudev" flyout :closable="false" @close="closeCoach"
            x-data
            x-bind:style="$wire.isExpanded ? '--assistant-panel-width: min(72rem, calc(100vw - 1rem))' : '--assistant-panel-width: min(48rem, calc(100vw - 1rem))'"
            style="width: var(--assistant-panel-width, min(48rem, calc(100vw - 1rem))); max-width: var(--assistant-panel-width, min(48rem, calc(100vw - 1rem))); min-width: 0; --flux-flyout-translate: translateX(1rem);"
            class="h-[calc(100dvh-0.5rem)]! max-w-none! overflow-hidden! rounded-sm! border! border-emerald-950/[0.09]! bg-white! p-0! shadow-none! dark:border-white/[0.09]! dark:bg-[#08120e]!">
            @php
                $lastAssistantMessage = collect($messages)->reverse()->first(fn (array $message): bool => $message['role'] === 'assistant');
            @endphp
            <div x-data="{
                voiceUnsupported: false,
                submitting: false,
                optimisticQuestion: '',
                progressMessage: @js(__('Recherche dans vos formations et ressources GauDev…')),
                progressTimer: null,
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
                    this.optimisticQuestion = question || @js(__('Analyse du fichier joint'));
                    this.submitting = true;
                    const progressMessages = [
                        @js(__('Recherche dans vos formations et ressources GauDev…')),
                        @js(__('Vérification des contenus accessibles à votre compte…')),
                        @js(__('Préparation d’une réponse claire et des prochaines étapes…')),
                    ];
                    let progressIndex = 0;
                    this.progressMessage = progressMessages[0];
                    this.$refs.question.value = '';
                    this.progressTimer = window.setInterval(() => {
                        progressIndex = Math.min(progressIndex + 1, progressMessages.length - 1);
                        this.progressMessage = progressMessages[progressIndex];
                    }, 1800);
                    this.$nextTick(() => { this.$refs.thread.scrollTop = this.$refs.thread.scrollHeight; });
                    this.$wire.call('askQuick', question).finally(() => {
                        window.clearInterval(this.progressTimer);
                        this.progressTimer = null;
                        this.submitting = false;
                        this.optimisticQuestion = '';
                        this.$nextTick(() => { this.$refs.thread.scrollTop = this.$refs.thread.scrollHeight; });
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
            }" class="relative flex h-full min-h-0 overflow-hidden bg-[#f8fbf9] text-[#10231c] dark:bg-[#08120e] dark:text-[#e8f2ef]">
                @if ($showSidebar)
                    <button type="button" wire:click="toggleSidebar" aria-label="{{ __('Fermer le panneau des discussions') }}"
                        class="absolute inset-0 z-20 bg-zinc-950/35 lg:hidden"></button>
                    <aside x-data="assistantRobotMotion" aria-label="{{ __('Discussions de l’assistant') }}"
                        class="absolute inset-y-0 left-0 z-30 flex w-[min(17.5rem,calc(100%-2.5rem))] min-h-0 flex-col border-r border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0a1512] lg:relative lg:z-0 lg:w-64 lg:shrink-0">
                        <div class="flex h-13 shrink-0 items-center justify-between gap-2 border-b border-emerald-950/[0.08] px-3 dark:border-white/[0.08]">
                            <span class="flex min-w-0 items-center gap-2 text-sm font-semibold tracking-tight">
                                <span class="grid size-7 shrink-0 place-items-center rounded-xs bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#04120c]"><x-assistant.robot-mark class="size-5 overflow-visible" /></span>
                                <span class="truncate">{{ __('Assistant GauDev') }}</span>
                            </span>
                            <button type="button" wire:click="toggleSidebar" aria-label="{{ __('Masquer les discussions') }}"
                                class="grid size-7 shrink-0 place-items-center rounded-xs text-[#64776f] hover:bg-[#f4faf8] hover:text-[#10231c] dark:text-[#91a89f] dark:hover:bg-white/[0.05] lg:hidden"><flux:icon.x-mark class="size-4" /></button>
                        </div>

                        <div class="px-2.5 pb-2 pt-2.5">
                            <label class="flex h-9 items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 text-[#64776f] focus-within:border-emerald-600/45 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#91a89f]">
                                <flux:icon.magnifying-glass class="size-3.5 shrink-0" />
                                <input type="search" wire:model.live.debounce.250ms="conversationSearch" placeholder="{{ __('Rechercher…') }}"
                                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-xs text-[#10231c] placeholder:text-[#82968e] focus:ring-0 dark:text-zinc-100" />
                            </label>
                        </div>

                        <div class="space-y-0.5 px-2 pb-2.5">
                            <button type="button" wire:click="resetQuickChat" class="flex min-h-9 w-full items-center gap-2.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-2.5 text-left text-xs font-semibold text-emerald-800 transition-colors hover:bg-emerald-500/15 dark:border-emerald-400/20 dark:text-emerald-300">
                                <flux:icon.plus class="size-3.5 shrink-0" /> {{ __('Nouveau chat') }}
                            </button>
                            @foreach ([['files', 'document-text', __('Fichiers')], ['skills', 'bolt', __('Compétences')], ['tasks', 'calendar-days', __('Tâches & rappels')], ['projects', 'folder', __('Projets')], ['apps', 'puzzle-piece', __('Applications')], ['more', 'ellipsis-horizontal', __('Plus')]] as [$panel, $icon, $label])
                                <button type="button" wire:click="toggleSidebarPanel('{{ $panel }}')"
                                    @class([
                                        'flex min-h-8.5 w-full items-center gap-2.5 rounded-xs px-2.5 text-left text-xs transition-colors',
                                        'bg-emerald-500/10 font-semibold text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300' => $sidebarPanel === $panel,
                                        'text-[#566b62] hover:bg-[#f4faf8] hover:text-[#10231c] dark:text-[#a4b9b1] dark:hover:bg-white/[0.04] dark:hover:text-white' => $sidebarPanel !== $panel,
                                    ])>
                                    <flux:icon :name="$icon" class="size-3.5 shrink-0 opacity-75" /> <span class="truncate">{{ $label }}</span>
                                </button>
                            @endforeach
                        </div>

                        @if ($sidebarPanel !== 'discussions')
                            <div class="min-h-0 flex-1 overflow-y-auto border-t border-emerald-950/[0.08] px-2.5 py-3 dark:border-white/[0.08]">
                                @if ($sidebarPanel === 'files')
                                    <h2 class="mb-2 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#91a89f]">{{ __('Fichiers joints') }}</h2>
                                    <p class="mb-3 text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ __('Ajoutez jusqu’à trois PDF, notes ou images à votre prochaine question.') }}</p>
                                    <button type="button" x-on:click="$refs.assistantUpload.click()" class="flex min-h-9 w-full items-center justify-center gap-2 rounded-xs border border-dashed border-emerald-950/15 text-xs font-semibold text-[#345448] transition-colors hover:border-emerald-500/50 hover:text-emerald-700 dark:border-white/15 dark:text-[#b8cdc4] dark:hover:text-emerald-300"><flux:icon.arrow-up-tray class="size-3.5" />{{ __('Ajouter des fichiers') }}</button>
                                    <ul class="mt-3 space-y-1.5">
                                        @foreach ($attachments as $index => $attachment)
                                            <li class="flex items-center justify-between gap-2 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1.5 text-xs dark:border-white/[0.08] dark:bg-[#08120e]"><span class="min-w-0 truncate">{{ $attachment->getClientOriginalName() }}</span><button type="button" wire:click="removeAttachment({{ $index }})" aria-label="{{ __('Retirer le fichier') }}" class="shrink-0 text-[#64776f] hover:text-rose-600"><flux:icon.x-mark class="size-3.5" /></button></li>
                                        @endforeach
                                    </ul>
                                @elseif ($sidebarPanel === 'skills')
                                    <h2 class="mb-2 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#91a89f]">{{ __('Style de réponse') }}</h2>
                                    <div class="space-y-1">
                                        @foreach (['balanced' => __('Équilibré'), 'learning' => __('Apprendre pas à pas'), 'writing' => __('Rédaction'), 'coding' => __('Aide au code')] as $mode => $label)
                                            <button type="button" wire:click="setResponseMode('{{ $mode }}')" @class(['flex min-h-9 w-full items-center justify-between rounded-xs border px-2.5 text-left text-xs transition-colors', 'border-emerald-600/25 bg-emerald-500/10 font-semibold text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300' => $responseMode === $mode, 'border-transparent text-[#566b62] hover:bg-[#f4faf8] dark:text-[#a4b9b1] dark:hover:bg-white/[0.04]' => $responseMode !== $mode])>{{ $label }} @if ($responseMode === $mode)<flux:icon.check class="size-3.5" />@endif</button>
                                        @endforeach
                                    </div>
                                @elseif ($sidebarPanel === 'tasks')
                                    <h2 class="mb-2 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#91a89f]">{{ __('À reprendre') }}</h2>
                                    <div class="space-y-2">
                                        @forelse (array_merge($this->coachInsights['paused_tasks'], $this->coachInsights['pending_tasks']) as $task)
                                            <a href="{{ $task['url'] }}" wire:navigate class="block rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-2.5 transition-colors hover:border-emerald-500/35 dark:border-white/[0.08] dark:bg-[#08120e]"><span class="block text-xs font-medium">{{ $task['title'] }}</span><span class="mt-1 block text-[11px] font-medium text-emerald-700 dark:text-emerald-300">{{ $task['cta'] ?? __('Consulter') }}</span></a>
                                        @empty
                                            <p class="text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ __('Aucune tâche urgente pour le moment.') }}</p>
                                        @endforelse
                                    </div>
                                @elseif ($sidebarPanel === 'projects')
                                    <h2 class="mb-2 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#91a89f]">{{ __('Projets GauDev') }}</h2>
                                    <div class="space-y-1.5">
                                        @forelse ($this->recentProjects as $project)
                                            <a href="{{ route('projects.show', $project) }}" wire:navigate class="block rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-2.5 text-xs font-medium transition-colors hover:border-emerald-500/35 dark:border-white/[0.08] dark:bg-[#08120e]">{{ $project->title }}</a>
                                        @empty
                                            <p class="text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ __('Les projets seront affichés ici.') }}</p>
                                        @endforelse
                                    </div>
                                @elseif ($sidebarPanel === 'apps')
                                    <h2 class="mb-2 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#91a89f]">{{ __('Explorer GauDev') }}</h2>
                                    <div class="space-y-1">
                                        @foreach ($this->coachInsights['guides'] as $guide)
                                            <a href="{{ $guide['url'] }}" wire:navigate class="flex min-h-8.5 items-center gap-2 rounded-xs px-2 text-xs text-[#345448] hover:bg-[#f4faf8] dark:text-[#b8cdc4] dark:hover:bg-white/[0.04]"><flux:icon :name="$guide['icon']" class="size-3.5 text-emerald-600 dark:text-emerald-400" />{{ $guide['label'] }}</a>
                                        @endforeach
                                    </div>
                                @else
                                    <h2 class="mb-2 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#91a89f]">{{ __('Plus sur GauDev') }}</h2>
                                    <div class="space-y-1">
                                        @foreach ([['community', __('Communauté'), 'users'], ['notifications', __('Notifications'), 'bell'], ['dashboard.events', __('Mes événements'), 'calendar-days'], ['premium.index', __('Pass Premium'), 'sparkles']] as [$routeName, $label, $icon])
                                            <a href="{{ route($routeName) }}" wire:navigate class="flex min-h-8.5 items-center gap-2 rounded-xs px-2 text-xs text-[#345448] hover:bg-[#f4faf8] dark:text-[#b8cdc4] dark:hover:bg-white/[0.04]"><flux:icon :name="$icon" class="size-3.5 text-emerald-600 dark:text-emerald-400" />{{ $label }}</a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="min-h-0 flex-1 border-t border-emerald-950/[0.08] dark:border-white/[0.08]">
                                <div class="flex items-center justify-between px-3 py-2">
                                    <h2 class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#91a89f]">{{ __('Discussions') }}</h2>
                                    <span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-1.5 py-0.5 text-[10px] font-semibold tabular-nums text-[#64776f] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#91a89f]">{{ $this->conversationList->count() }}</span>
                                </div>
                                <div class="h-[calc(100%-2.25rem)] overflow-y-auto px-2 pb-2">
                                    @forelse ($this->conversationList as $conversation)
                                        <div @class(['group flex items-center gap-1 rounded-xs', 'bg-emerald-500/10 text-emerald-800 dark:text-emerald-200' => $conversationId === (string) $conversation->getKey()])>
                                            <button type="button" wire:click="selectConversation('{{ $conversation->getKey() }}')" class="min-w-0 flex-1 truncate rounded-xs px-2.5 py-1.5 text-left text-xs hover:bg-[#f4faf8] dark:hover:bg-white/[0.04]">{{ $conversation->title ?: __('Nouvelle discussion') }}</button>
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
                                                class="mr-1 grid size-6 shrink-0 place-items-center rounded-xs text-[#64776f] opacity-100 hover:bg-rose-500/10 hover:text-rose-600 sm:opacity-0 sm:group-hover:opacity-100"><flux:icon.trash class="size-3.5" /></button>
                                        </div>
                                    @empty
                                        <p class="px-2.5 py-2 text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ __('Vos conversations apparaîtront ici.') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        @endif

                        <div class="border-t border-emerald-950/[0.08] px-3 py-2 text-[10px] text-[#64776f] dark:border-white/[0.08] dark:text-[#91a89f]">{{ __('Les réponses peuvent contenir des erreurs.') }}</div>
                    </aside>
                @endif

                <section aria-label="{{ __('Conversation avec Assistant GauDev') }}" class="flex min-w-0 flex-1 flex-col">
                    <header class="flex h-13 shrink-0 items-center justify-between gap-2 border-b border-emerald-950/[0.08] bg-white px-3 dark:border-white/[0.08] dark:bg-[#0c1815] sm:px-4">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <button type="button" wire:click="toggleSidebar" aria-label="{{ __('Afficher les discussions') }}" class="grid size-8 shrink-0 place-items-center rounded-xs text-[#566b62] hover:bg-[#f4faf8] hover:text-[#10231c] dark:text-[#91a89f] dark:hover:bg-white/[0.05]"><flux:icon.bars-3 class="size-4" /></button>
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
                                <flux:tooltip content="{{ __('Lire la dernière réponse') }}"><button type="button" x-on:click="speak(@js($lastAssistantMessage['content']))" aria-label="{{ __('Lire la dernière réponse') }}" class="grid size-8 place-items-center rounded-xs text-[#566b62] hover:bg-[#f4faf8] hover:text-[#10231c] dark:text-[#91a89f] dark:hover:bg-white/[0.05]"><flux:icon.speaker-wave class="size-4" /></button></flux:tooltip>
                            @endif
                            <flux:tooltip content="{{ $isExpanded ? __('Réduire la fenêtre') : __('Agrandir la fenêtre') }}"><button type="button" wire:click="toggleExpanded" aria-label="{{ $isExpanded ? __('Réduire') : __('Agrandir') }}" class="grid size-8 place-items-center rounded-xs text-[#566b62] hover:bg-[#f4faf8] hover:text-[#10231c] dark:text-[#91a89f] dark:hover:bg-white/[0.05]">@if ($isExpanded)<flux:icon.arrows-pointing-in class="size-4" />@else<flux:icon.arrows-pointing-out class="size-4" />@endif</button></flux:tooltip>
                            <button type="button"
                                x-on:click="$dispatch('modal-close', { name: 'floating-assistant-gaudev' })"
                                aria-label="{{ __('Fermer Assistant GauDev') }}"
                                class="grid size-8 place-items-center rounded-xs text-[#566b62] hover:bg-rose-500/10 hover:text-rose-600 dark:text-[#91a89f] dark:hover:bg-rose-500/10 dark:hover:text-rose-300"><flux:icon.x-mark class="size-4" /></button>
                        </div>
                    </header>

                    <div x-ref="thread" x-init="$nextTick(() => $el.scrollTop = $el.scrollHeight)" x-effect="$wire.messages.length; submitting; $nextTick(() => $el.scrollTop = $el.scrollHeight)" class="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-6" aria-live="polite">
                        <div x-show="submitting && optimisticQuestion !== ''" x-cloak class="mx-auto mb-4 max-w-3xl rounded-sm border border-emerald-600/20 bg-emerald-500/[0.08] px-4 py-3 text-sm text-[#10231c] dark:border-emerald-400/20 dark:text-zinc-100">
                            <p class="whitespace-pre-wrap break-words leading-6" x-text="optimisticQuestion"></p>
                        </div>
                        <div x-show="submitting" x-cloak role="status" aria-live="polite" class="mx-auto mb-4 flex max-w-3xl items-center gap-3 rounded-sm border border-emerald-600/20 bg-white px-4 py-3 text-sm text-[#10231c] dark:border-emerald-400/20 dark:bg-[#0c1815] dark:text-emerald-100">
                            <span class="grid size-8 shrink-0 place-items-center rounded-xs bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#04120c]"><x-assistant.robot-mark class="size-5.5 overflow-visible" /></span>
                            <span class="min-w-0 flex-1"><span class="block text-xs font-semibold">{{ __('GauDev prépare votre réponse') }}</span><span class="text-[11px] text-[#64776f] dark:text-[#91a89f]" x-text="progressMessage"></span></span>
                            <span class="flex shrink-0 items-center gap-1" aria-hidden="true"><span class="size-1.5 animate-pulse rounded-full bg-emerald-500 [animation-delay:0ms]"></span><span class="size-1.5 animate-pulse rounded-full bg-emerald-500 [animation-delay:180ms]"></span><span class="size-1.5 animate-pulse rounded-full bg-emerald-500 [animation-delay:360ms]"></span></span>
                        </div>
                        @if ($assistantUnavailable)
                            <div role="alert" class="mb-4 rounded-sm border border-amber-500/25 bg-amber-50/80 p-3 text-xs text-amber-950 dark:border-amber-400/25 dark:bg-amber-950/35 dark:text-amber-100">
                                <div class="flex items-start gap-2"><flux:icon.exclamation-triangle class="mt-0.5 size-4 shrink-0" /><p class="min-w-0 flex-1 leading-5">{{ __('Le fournisseur d’IA n’a pas répondu. Consultez la réponse de secours et les ressources affichées, ou réessayez.') }}</p><button type="button" wire:click="retryLastQuestion" wire:loading.attr="disabled" class="shrink-0 rounded-xs bg-amber-500 px-2.5 py-1 text-xs font-semibold text-amber-950 hover:bg-amber-400">{{ __('Réessayer') }}</button></div>
                            </div>
                        @endif

                        @if ($messages === [])
                            <div x-show="!submitting" x-cloak class="mx-auto flex min-h-full w-full max-w-2xl flex-col justify-center gap-5 py-6">
                                <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                                    <span class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                        <flux:icon.sparkles class="size-4" />
                                        {{ __('Assistant GauDev') }}
                                    </span>
                                    <h1 class="mt-3 text-balance text-xl font-semibold tracking-tight text-[#10231c] sm:text-2xl dark:text-white">{{ __('Bonjour :name, comment puis-je vous aider ?', ['name' => auth()->user()->first_name ?: auth()->user()->name]) }}</h1>
                                    <p class="mt-2 max-w-xl text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Posez une question sur vos formations, vos projets ou les ressources GauDev.') }}</p>
                                </section>

                                <div>
                                    <h2 class="mb-2 text-xs font-semibold text-[#64776f] dark:text-[#91a89f]">{{ __('Pour commencer') }}</h2>
                                    <div class="grid gap-2 sm:grid-cols-3">
                                        @foreach ([['academic-cap', __('Reprendre ma formation'), __('Comment reprendre ma formation ?')], ['light-bulb', __('Comprendre un concept'), __('Aidez-moi à comprendre un concept Laravel')], ['folder', __('Faire avancer un projet'), __('Comment rejoindre un projet ?')]] as [$icon, $label, $suggestion])
                                            <button wire:key="assistant-prompt-{{ $loop->index }}" type="button" wire:click="$set('quickQuestion', @js($suggestion))" x-on:click="$nextTick(() => document.getElementById('floating-coach-q')?.focus())" class="group flex min-h-12 items-center gap-2.5 rounded-sm border border-emerald-950/[0.08] bg-white px-3 py-2.5 text-left text-xs font-medium text-[#345448] transition-colors hover:border-emerald-600/35 hover:bg-emerald-50/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#d2e2da] dark:hover:border-emerald-400/30 dark:hover:bg-emerald-400/[0.05]">
                                                <flux:icon :name="$icon" class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                <span class="min-w-0 flex-1">{{ $label }}</span>
                                                <flux:icon.arrow-up-right class="size-3.5 shrink-0 text-[#64776f] transition-colors group-hover:text-emerald-700 dark:text-[#91a89f] dark:group-hover:text-emerald-300" />
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="mx-auto max-w-3xl space-y-4 pb-4">
                                @foreach ($messages as $message)
                                    <article @class([
                                        'rounded-sm border px-4 py-3',
                                        'ml-auto max-w-[92%] border-emerald-600/20 bg-emerald-500/[0.08] text-[#10231c] sm:max-w-[82%] dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-zinc-100' => $message['role'] === 'user',
                                        'mr-auto w-full border-emerald-950/[0.08] bg-white text-[#10231c] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-zinc-200' => $message['role'] !== 'user',
                                    ])>
                                        @if ($message['role'] !== 'user')<div class="mb-2 flex items-center gap-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-300"><flux:icon.sparkles class="size-3.5" />{{ __('Assistant GauDev') }}</div>@endif
                                        <p class="whitespace-pre-wrap break-words text-sm leading-6">{{ $message['content'] }}</p>
                                        @if ($message['attachments'] !== [])<div class="mt-2 flex flex-wrap gap-1.5">@foreach ($message['attachments'] as $filename)<span class="inline-flex max-w-full items-center gap-1 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-0.5 text-[11px] text-[#566b62] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-zinc-300"><flux:icon.paper-clip class="size-3 shrink-0" /><span class="truncate">{{ $filename }}</span></span>@endforeach</div>@endif
                                    </article>
                                @endforeach
                                @if ($quickSources !== [])
                                    <div class="mr-auto w-full max-w-3xl border-t border-emerald-950/[0.08] pt-3 dark:border-white/[0.08]">
                                        <h2 class="mb-2 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#64776f] dark:text-[#91a89f]">{{ __('Ressources GauDev') }}</h2>
                                        <div class="grid gap-1.5 sm:grid-cols-2">@foreach ($quickSources as $source)<a href="{{ $source['url'] }}" wire:navigate class="flex items-start gap-2 rounded-xs border border-emerald-950/[0.08] bg-white px-2.5 py-2 text-xs transition-colors hover:border-emerald-500/35 dark:border-white/[0.08] dark:bg-[#0c1815]"><flux:icon.arrow-top-right-on-square class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" /><span class="min-w-0"><strong class="block truncate font-semibold">{{ $source['title'] }}</strong><span class="text-[11px] text-[#64776f] dark:text-[#91a89f]">{{ $source['type'] }}</span></span></a>@endforeach</div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="shrink-0 border-t border-emerald-950/[0.08] bg-white px-3 pb-2.5 pt-2.5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:px-5">
                        <form x-on:submit.prevent="submitQuestion()" class="mx-auto w-full max-w-3xl rounded-sm border border-emerald-950/[0.1] bg-[#f8fbf9] p-2.5 transition-colors focus-within:border-emerald-600/50 dark:border-white/[0.1] dark:bg-[#08120e] dark:focus-within:border-emerald-400/45">
                            <label for="floating-coach-q" class="sr-only">{{ __('Posez votre question à GauDev') }}</label>
                            <textarea id="floating-coach-q" x-ref="question" rows="2" wire:model="quickQuestion" placeholder="{{ __('Posez une question à GauDev…') }}" x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); submitQuestion() }" class="max-h-32 min-h-11 w-full resize-y border-0 bg-transparent p-0 text-sm leading-6 text-[#10231c] placeholder:text-[#82968e] focus:ring-0 dark:text-white dark:placeholder:text-zinc-500"></textarea>
                            <flux:error name="quickQuestion" />
                            <input x-ref="assistantUpload" type="file" wire:model="attachments" multiple accept=".pdf,.txt,.md,.png,.jpg,.jpeg,.webp" class="sr-only" />
                            <div class="mt-2 flex items-center justify-between gap-2 border-t border-emerald-950/[0.06] pt-2 dark:border-white/[0.06]">
                                <div class="flex items-center gap-1">
                                    <flux:tooltip content="{{ __('Joindre des fichiers') }}"><button type="button" x-on:click="$refs.assistantUpload.click()" aria-label="{{ __('Joindre des fichiers') }}" class="grid size-8 place-items-center rounded-xs text-[#566b62] hover:bg-white hover:text-[#10231c] dark:text-[#91a89f] dark:hover:bg-white/[0.06]"><flux:icon.plus class="size-4" /></button></flux:tooltip>
                                    <button type="button" wire:click="toggleSidebarPanel('skills')" aria-label="{{ __('Choisir le style de réponse') }}" class="inline-flex min-h-8 items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-2.5 text-xs font-medium text-[#345448] transition-colors hover:border-emerald-500/35 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]"><flux:icon.shield-check class="size-3.5 text-emerald-600 dark:text-emerald-400" />{{ __(':mode', ['mode' => match ($responseMode) { 'learning' => __('Pas à pas'), 'writing' => __('Rédaction'), 'coding' => __('Code'), default => __('Équilibré') }]) }}</button>
                                    <button type="button" x-on:click="dictate()" aria-label="{{ __('Dicter une question') }}" class="grid size-8 place-items-center rounded-xs text-[#566b62] hover:bg-white hover:text-[#10231c] dark:text-[#91a89f] dark:hover:bg-white/[0.06]"><flux:icon.microphone class="size-4" /></button>
                                </div>
                                <button type="submit" x-bind:disabled="submitting" aria-label="{{ __('Envoyer la question') }}" class="grid size-8 place-items-center rounded-xs bg-emerald-700 text-white transition-colors hover:bg-emerald-800 disabled:opacity-50 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400"><span x-show="!submitting"><flux:icon.arrow-up class="size-4" /></span><span x-cloak x-show="submitting"><flux:icon.arrow-path class="size-4 animate-spin" /></span></button>
                            </div>
                            @if ($attachments !== [])
                                <div class="mt-2 flex flex-wrap gap-1.5 border-t border-emerald-950/[0.06] pt-2 dark:border-white/[0.06]">
                                    @foreach ($attachments as $index => $attachment)
                                        <span class="inline-flex max-w-[15rem] items-center gap-1 rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-0.5 text-[11px] text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-zinc-300"><flux:icon.paper-clip class="size-3 shrink-0" /><span class="truncate">{{ $attachment->getClientOriginalName() }}</span><button type="button" wire:click="removeAttachment({{ $index }})" aria-label="{{ __('Retirer le fichier') }}"><flux:icon.x-mark class="size-3" /></button></span>
                                    @endforeach
                                </div>
                            @endif
                            <div wire:loading wire:target="attachments" class="mt-2 text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Téléversement des fichiers…') }}</div>
                            <div x-show="voiceUnsupported" x-cloak class="mt-2 text-xs text-amber-700 dark:text-amber-300">{{ __('La saisie vocale n’est pas disponible dans ce navigateur.') }}</div>
                        </form>
                        <p class="mt-1.5 text-center text-[10px] text-[#64776f] dark:text-[#91a89f]"><span class="hidden sm:inline">{{ __('Entrée pour envoyer · Maj + Entrée pour une nouvelle ligne.') }} </span>{{ __('L’IA peut faire des erreurs. Vérifiez les informations importantes.') }}</p>
                    </div>
                </section>
            </div>
        </flux:modal>
    @endauth
</div>
