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

    public bool $showSidebar = true;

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

        $dismissed = $user->getPreference('floating_coach_dismissed', null);

        if ($dismissed === null) {
            $this->isOpen = true;
        }

        $latestConversation = $this->ownedConversationsQuery($user)->latest('updated_at')->first();

        if ($latestConversation instanceof Conversation) {
            $this->selectConversation((string) $latestConversation->getKey(), false);
        }
    }

    public function toggleCoach(): void
    {
        $this->isOpen = !$this->isOpen;

        if (!$this->isOpen) {
            $this->markCoachDismissed();
        } else {
            $this->showSidebar = true;
        }
    }

    public function closeCoach(): void
    {
        $this->isOpen = false;
        $this->markCoachDismissed();
    }

    public function updatedIsOpen(bool $value): void
    {
        if (!$value) {
            $this->markCoachDismissed();
        }
    }

    private function markCoachDismissed(): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $user->setPreferences(['floating_coach_dismissed' => true]);
        }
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

    public function askQuick(FindPublicPortfolioContent $findContent, AnswerPortfolioQuestion $answerQuestion): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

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
            $sources = $question === '' ? collect() : $findContent->execute($question)->take(3);
        } catch (\Throwable $exception) {
            report($exception);
            $sources = collect();
        }

        $this->quickSources = $sources->all();

        $storedFiles = ['attachments' => [], 'paths' => []];

        try {
            $storedFiles = $this->storeAssistantAttachments($user);
            $result = $answerQuestion->executeConversation(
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
            $this->quickAnswer = __('Impossible de joindre le service de réponse. Réessayez dans quelques instants.');

            return;
        }

        $this->quickAnswer = $result['answer'];
        $this->assistantUnavailable = !$result['available'];

        if (!$result['available']) {
            $this->deleteStoredAttachments($storedFiles['paths']);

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

    /**
     * @return Builder<Conversation>
     */
    private function ownedConversationsQuery(User $user): Builder
    {
        return Conversation::query()
            ->where('user_id', $user->getKey())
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

        $search = trim($this->conversationSearch);

        return $this->ownedConversationsQuery($user)
            ->when($search !== '', fn (Builder $query): Builder => $query->where('title', 'like', '%'.$search.'%'))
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
            ->where('user_id', $user->getKey())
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
                <button type="button" wire:click="toggleCoach" aria-haspopup="dialog"
                    aria-label="{{ __('Ouvrir Assistant GauDev') }}"
                    class="group pointer-events-auto relative flex items-center rounded-2xl border border-emerald-500/40 bg-white/95 p-1.5 text-xs font-semibold text-emerald-950 shadow-lg ring-1 ring-emerald-500/15 backdrop-blur-md transition-all duration-300 ease-out hover:border-emerald-500 hover:bg-linear-to-l hover:from-emerald-50 hover:to-white hover:pl-2.5 hover:pr-2.5 hover:shadow-emerald-500/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 motion-reduce:transition-none sm:rounded-r-none sm:rounded-l-2xl sm:border-r-0 dark:border-emerald-500/35 dark:bg-[#0c1815]/95 dark:text-emerald-100 dark:hover:border-emerald-400/70 dark:hover:from-[#122921] dark:hover:to-[#0c1815]">
                    <span
                        class="relative grid size-9 shrink-0 place-items-center rounded-xl bg-linear-to-br from-emerald-500 via-teal-500 to-cyan-500 text-white shadow-sm ring-1 ring-white/25 transition-transform duration-300 ease-out group-hover:scale-105 group-hover:rotate-6 motion-reduce:transition-none">
                        <svg class="size-5 transition-transform duration-300 group-hover:scale-110" viewBox="0 0 24 24"
                            fill="none" aria-hidden="true">
                            <path d="M12 2.75L14.2 8.8L20.25 11L14.2 13.2L12 19.25L9.8 13.2L3.75 11L9.8 8.8L12 2.75Z"
                                fill="currentColor" opacity="0.95" />
                            <path
                                d="M18.75 15.5L19.55 17.7L21.75 18.5L19.55 19.3L18.75 21.5L17.95 19.3L15.75 18.5L17.95 17.7L18.75 15.5Z"
                                fill="currentColor" opacity="0.85" />
                        </svg>
                        <span
                            class="absolute -right-1 -top-1 grid size-4 place-items-center rounded-full bg-emerald-600 text-white ring-2 ring-white dark:bg-emerald-400 dark:text-[#06100d] dark:ring-[#0c1815]"
                            aria-label="{{ __('Assistant disponible') }}">
                            <flux:icon.check class="size-2.5" />
                        </span>
                    </span>
                    <span
                        class="max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity,padding] duration-300 ease-out group-hover:max-w-44 group-hover:pl-2.5 group-hover:opacity-100 group-focus-visible:max-w-44 group-focus-visible:pl-2.5 group-focus-visible:opacity-100 motion-reduce:transition-none">
                        <span
                            class="inline-block translate-x-2 tracking-tight transition-transform duration-300 ease-out group-hover:translate-x-0 group-focus-visible:translate-x-0 motion-reduce:transition-none">
                            {{ __('Assistant GauDev') }}
                        </span>
                    </span>
                </button>
            @endif
        </div>

        <flux:modal wire:model="isOpen" name="floating-assistant-gaudev" flyout :closable="false" @close="closeCoach"
            style="width: min({{ $isExpanded ? '76rem' : '58rem' }}, calc(100vw - 1rem)); max-width: min({{ $isExpanded ? '76rem' : '58rem' }}, calc(100vw - 1rem)); min-width: 0;"
            class="h-[calc(100dvh-0.5rem)]! max-w-none! overflow-hidden! rounded-xl! border! border-[#dce7e2]! bg-white! p-0! shadow-2xl! dark:border-[#1a332c]! dark:bg-[#0c1815]!">
            @php
                $lastAssistantMessage = collect($messages)->reverse()->first(fn (array $message): bool => $message['role'] === 'assistant');
            @endphp
            <div x-data="{
                voiceUnsupported: false,
                dictate() {
                    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                    if (!SpeechRecognition) { this.voiceUnsupported = true; return; }
                    this.voiceUnsupported = false;
                    const recognition = new SpeechRecognition();
                    recognition.lang = document.documentElement.lang || 'fr-FR';
                    recognition.onresult = (event) => $wire.set('quickQuestion', event.results[0][0].transcript);
                    recognition.start();
                },
                speak(text) {
                    if (!('speechSynthesis' in window)) { this.voiceUnsupported = true; return; }
                    this.voiceUnsupported = false;
                    window.speechSynthesis.cancel();
                    const utterance = new SpeechSynthesisUtterance(text);
                    utterance.lang = document.documentElement.lang || 'fr-FR';
                    window.speechSynthesis.speak(utterance);
                }
            }" class="relative flex h-full min-h-0 overflow-hidden bg-white text-zinc-900 dark:bg-[#0c1815] dark:text-zinc-100">
                @if ($showSidebar)
                    <button type="button" wire:click="toggleSidebar" aria-label="{{ __('Fermer le panneau des discussions') }}"
                        class="absolute inset-0 z-20 bg-zinc-950/30 lg:hidden"></button>
                    <aside aria-label="{{ __('Discussions de l’assistant') }}"
                        class="absolute inset-y-0 left-0 z-30 flex w-[min(19rem,calc(100%-2.5rem))] min-h-0 flex-col border-r border-zinc-200 bg-white dark:border-[#1a332c] dark:bg-[#0a1512] lg:relative lg:z-0 lg:w-72 lg:shrink-0">
                        <div class="flex items-center justify-between gap-2 px-3 pb-2 pt-3">
                            <span class="flex min-w-0 items-center gap-2 text-sm font-semibold">
                                <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-emerald-600 text-white"><flux:icon.sparkles class="size-4" /></span>
                                <span class="truncate">{{ __('Assistant GauDev') }}</span>
                            </span>
                            <button type="button" wire:click="toggleSidebar" aria-label="{{ __('Masquer les discussions') }}"
                                class="grid size-8 shrink-0 place-items-center rounded-lg text-zinc-500 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800 lg:hidden"><flux:icon.x-mark class="size-4" /></button>
                        </div>

                        <div class="px-3 pb-2">
                            <label class="flex h-10 items-center gap-2 rounded-xl bg-zinc-100 px-3 text-zinc-500 dark:bg-[#14231e] dark:text-zinc-400">
                                <flux:icon.magnifying-glass class="size-4 shrink-0" />
                                <input type="search" wire:model.live.debounce.250ms="conversationSearch" placeholder="{{ __('Rechercher vos conversations') }}"
                                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-zinc-900 placeholder:text-zinc-500 focus:ring-0 dark:text-zinc-100" />
                            </label>
                        </div>

                        <div class="space-y-0.5 px-2 pb-3">
                            <button type="button" wire:click="resetQuickChat" class="flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-left text-sm font-medium hover:bg-zinc-100 dark:hover:bg-[#14231e]">
                                <flux:icon.plus class="size-4 text-zinc-500" /> {{ __('Nouveau chat') }}
                            </button>
                            @foreach ([['files', 'document-text', __('Fichiers')], ['skills', 'bolt', __('Compétences')], ['tasks', 'calendar-days', __('Automatiser vos tâches du quotidien')], ['projects', 'folder', __('Projets')], ['apps', 'puzzle-piece', __('Applications')], ['more', 'ellipsis-horizontal', __('Plus')]] as [$panel, $icon, $label])
                                <button type="button" wire:click="toggleSidebarPanel('{{ $panel }}')"
                                    @class(['flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-left text-sm hover:bg-zinc-100 dark:hover:bg-[#14231e]', 'bg-emerald-50 font-semibold text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200' => $sidebarPanel === $panel])>
                                    <flux:icon :name="$icon" class="size-4 shrink-0 text-zinc-500" /> <span>{{ $label }}</span>
                                </button>
                            @endforeach
                        </div>

                        @if ($sidebarPanel !== 'discussions')
                            <div class="min-h-0 flex-1 overflow-y-auto border-t border-zinc-200 px-3 py-3 dark:border-[#1a332c]">
                                @if ($sidebarPanel === 'files')
                                    <h2 class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ __('Fichiers joints') }}</h2>
                                    <p class="mb-3 text-xs leading-5 text-zinc-500 dark:text-zinc-400">{{ __('Ajoutez jusqu’à trois PDF, notes ou images à votre prochaine question.') }}</p>
                                    <button type="button" x-on:click="$refs.assistantUpload.click()" class="flex min-h-10 w-full items-center justify-center gap-2 rounded-xl border border-dashed border-zinc-300 text-sm font-medium hover:border-emerald-500 hover:text-emerald-700 dark:border-zinc-700 dark:hover:text-emerald-300"><flux:icon.arrow-up-tray class="size-4" />{{ __('Ajouter des fichiers') }}</button>
                                    <ul class="mt-3 space-y-2">
                                        @foreach ($attachments as $index => $attachment)
                                            <li class="flex items-center justify-between gap-2 rounded-lg bg-zinc-50 px-2.5 py-2 text-xs dark:bg-[#14231e]"><span class="min-w-0 truncate">{{ $attachment->getClientOriginalName() }}</span><button type="button" wire:click="removeAttachment({{ $index }})" aria-label="{{ __('Retirer le fichier') }}" class="shrink-0 text-zinc-500 hover:text-red-600"><flux:icon.x-mark class="size-3.5" /></button></li>
                                        @endforeach
                                    </ul>
                                @elseif ($sidebarPanel === 'skills')
                                    <h2 class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ __('Choisir un style de réponse') }}</h2>
                                    <div class="space-y-1">
                                        @foreach (['balanced' => __('Équilibré'), 'learning' => __('Apprendre pas à pas'), 'writing' => __('Rédaction'), 'coding' => __('Aide au code')] as $mode => $label)
                                            <button type="button" wire:click="setResponseMode('{{ $mode }}')" @class(['flex min-h-10 w-full items-center justify-between rounded-lg px-2.5 text-left text-sm hover:bg-zinc-100 dark:hover:bg-[#14231e]', 'bg-emerald-50 font-semibold text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200' => $responseMode === $mode])>{{ $label }} @if ($responseMode === $mode)<flux:icon.check class="size-4" />@endif</button>
                                        @endforeach
                                    </div>
                                @elseif ($sidebarPanel === 'tasks')
                                    <h2 class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ __('À reprendre') }}</h2>
                                    <div class="space-y-2">
                                        @forelse (array_merge($this->coachInsights['paused_tasks'], $this->coachInsights['pending_tasks']) as $task)
                                            <a href="{{ $task['url'] }}" wire:navigate class="block rounded-lg border border-zinc-200 p-2.5 hover:border-emerald-500 dark:border-[#1a332c]"><span class="block text-xs font-medium">{{ $task['title'] }}</span><span class="mt-1 block text-[11px] text-emerald-700 dark:text-emerald-300">{{ $task['cta'] ?? __('Consulter') }}</span></a>
                                        @empty
                                            <p class="text-xs leading-5 text-zinc-500">{{ __('Aucune tâche urgente pour le moment.') }}</p>
                                        @endforelse
                                    </div>
                                @elseif ($sidebarPanel === 'projects')
                                    <h2 class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ __('Projets GauDev') }}</h2>
                                    <div class="space-y-2">
                                        @forelse ($this->recentProjects as $project)
                                            <a href="{{ route('projects.show', $project) }}" wire:navigate class="block rounded-lg border border-zinc-200 p-2.5 text-xs font-medium hover:border-emerald-500 dark:border-[#1a332c]">{{ $project->title }}</a>
                                        @empty
                                            <p class="text-xs leading-5 text-zinc-500">{{ __('Les projets seront affichés ici.') }}</p>
                                        @endforelse
                                    </div>
                                @elseif ($sidebarPanel === 'apps')
                                    <h2 class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ __('Explorer GauDev') }}</h2>
                                    <div class="space-y-1">
                                        @foreach ($this->coachInsights['guides'] as $guide)
                                            <a href="{{ $guide['url'] }}" wire:navigate class="flex min-h-9 items-center gap-2 rounded-lg px-2 text-sm hover:bg-zinc-100 dark:hover:bg-[#14231e]"><flux:icon :name="$guide['icon']" class="size-4 text-emerald-600 dark:text-emerald-300" />{{ $guide['label'] }}</a>
                                        @endforeach
                                    </div>
                                @else
                                    <h2 class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ __('Plus sur GauDev') }}</h2>
                                    <div class="space-y-1">
                                        @foreach ([['community', __('Communauté'), 'users'], ['notifications', __('Notifications'), 'bell'], ['dashboard.events', __('Mes événements'), 'calendar-days'], ['premium.index', __('Pass Premium'), 'sparkles']] as [$routeName, $label, $icon])
                                            <a href="{{ route($routeName) }}" wire:navigate class="flex min-h-9 items-center gap-2 rounded-lg px-2 text-sm hover:bg-zinc-100 dark:hover:bg-[#14231e]"><flux:icon :name="$icon" class="size-4 text-emerald-600 dark:text-emerald-300" />{{ $label }}</a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="min-h-0 flex-1 border-t border-zinc-200 dark:border-[#1a332c]">
                                <div class="flex items-center justify-between px-3 py-2.5">
                                    <h2 class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Discussions') }}</h2>
                                    <span class="text-[11px] text-zinc-400">{{ $this->conversationList->count() }}</span>
                                </div>
                                <div class="h-[calc(100%-2.5rem)] overflow-y-auto px-2 pb-2">
                                    @forelse ($this->conversationList as $conversation)
                                        <div @class(['group flex items-center gap-1 rounded-lg', 'bg-emerald-50 dark:bg-emerald-950/35' => $conversationId === (string) $conversation->getKey()])>
                                            <button type="button" wire:click="selectConversation('{{ $conversation->getKey() }}')" class="min-w-0 flex-1 truncate rounded-lg px-2.5 py-2 text-left text-xs hover:bg-zinc-100 dark:hover:bg-[#14231e]">{{ $conversation->title ?: __('Nouvelle discussion') }}</button>
                                            <button type="button" wire:click="deleteConversation('{{ $conversation->getKey() }}')" wire:confirm="{{ __('Supprimer cette discussion et ses fichiers joints ?') }}" aria-label="{{ __('Supprimer la discussion') }}" class="mr-1 grid size-7 shrink-0 place-items-center rounded-md text-zinc-400 opacity-100 hover:bg-red-50 hover:text-red-600 sm:opacity-0 sm:group-hover:opacity-100"><flux:icon.trash class="size-3.5" /></button>
                                        </div>
                                    @empty
                                        <p class="px-2.5 py-2 text-xs leading-5 text-zinc-500">{{ __('Vos conversations apparaîtront ici.') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        @endif

                        <div class="border-t border-zinc-200 px-3 py-2 text-[10px] text-zinc-500 dark:border-[#1a332c] dark:text-zinc-400">{{ __('Les réponses peuvent contenir des erreurs.') }}</div>
                    </aside>
                @endif

                <section aria-label="{{ __('Conversation avec Assistant GauDev') }}" class="flex min-w-0 flex-1 flex-col">
                    <header class="flex shrink-0 items-center justify-between gap-2 border-b border-zinc-200 px-3 py-2.5 dark:border-[#1a332c] sm:px-4">
                        <div class="flex min-w-0 items-center gap-2">
                            <button type="button" wire:click="toggleSidebar" aria-label="{{ __('Afficher les discussions') }}" class="grid size-9 shrink-0 place-items-center rounded-xl hover:bg-zinc-100 dark:hover:bg-[#14231e]"><flux:icon.bars-3 class="size-4" /></button>
                            <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-emerald-600 text-white"><flux:icon.sparkles class="size-4" /></span>
                            <span class="truncate text-sm font-semibold">{{ $conversationId ? ($this->conversationList->firstWhere('id', $conversationId)?->title ?? __('Assistant GauDev')) : __('Agent GauDev') }}</span>
                        </div>
                        <div class="flex shrink-0 items-center gap-0.5">
                            @if ($lastAssistantMessage)
                                <flux:tooltip content="{{ __('Lire la dernière réponse') }}"><button type="button" x-on:click="speak(@js($lastAssistantMessage['content']))" aria-label="{{ __('Lire la dernière réponse') }}" class="grid size-9 place-items-center rounded-lg text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-[#14231e]"><flux:icon.speaker-wave class="size-4" /></button></flux:tooltip>
                            @endif
                            <flux:tooltip content="{{ $isExpanded ? __('Réduire la fenêtre') : __('Agrandir la fenêtre') }}"><button type="button" wire:click="toggleExpanded" aria-label="{{ $isExpanded ? __('Réduire') : __('Agrandir') }}" class="grid size-9 place-items-center rounded-lg text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-[#14231e]">@if ($isExpanded)<flux:icon.arrows-pointing-in class="size-4" />@else<flux:icon.arrows-pointing-out class="size-4" />@endif</button></flux:tooltip>
                            <button type="button" wire:click="closeCoach" aria-label="{{ __('Fermer Assistant GauDev') }}" class="grid size-9 place-items-center rounded-lg text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-[#14231e]"><flux:icon.x-mark class="size-4" /></button>
                        </div>
                    </header>

                    <div x-ref="thread" x-init="$nextTick(() => $el.scrollTop = $el.scrollHeight)" x-effect="$wire.messages.length; $nextTick(() => $el.scrollTop = $el.scrollHeight)" class="min-h-0 flex-1 overflow-y-auto px-4 py-5 sm:px-7" aria-live="polite">
                        @if ($assistantUnavailable)
                            <div role="alert" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-sm text-amber-950 dark:border-amber-900/70 dark:bg-amber-950/35 dark:text-amber-100">
                                <div class="flex items-start gap-2"><flux:icon.exclamation-triangle class="mt-0.5 size-4 shrink-0" /><p class="min-w-0 flex-1">{{ $quickAnswer ?: __('Impossible de se connecter. Veuillez réessayer.') }}</p><button type="button" wire:click="askQuick" wire:loading.attr="disabled" class="shrink-0 rounded-lg bg-amber-400 px-3 py-1.5 text-xs font-semibold text-amber-950 hover:bg-amber-300">{{ __('Réessayer') }}</button></div>
                            </div>
                        @endif

                        @if ($messages === [])
                            <div class="mx-auto flex min-h-full max-w-2xl flex-col items-center justify-center py-6 text-center">
                                <div class="mb-6 grid size-20 place-items-center rounded-[1.7rem] bg-linear-to-br from-fuchsia-500 via-violet-600 to-indigo-500 text-white shadow-[0_0_38px_rgba(139,92,246,0.42)]"><span class="flex items-center gap-2"><span class="size-2.5 rounded-full bg-white"></span><span class="size-2.5 rounded-full bg-white"></span></span></div>
                                <h1 class="text-balance text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Je suis là pour vous aider, :name !', ['name' => auth()->user()->first_name ?: auth()->user()->name]) }}</h1>
                                <p class="mt-3 max-w-lg text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Posez une question sur vos formations, vos projets ou la plateforme GauDev. Vous pouvez aussi joindre un document ou une image.') }}</p>
                                <div class="mt-6 grid w-full gap-2 sm:grid-cols-2">
                                    @foreach ([__('Comment reprendre ma formation ?'), __('Aidez-moi à comprendre un concept Laravel'), __('Comment rejoindre un projet ?'), __('Quelles ressources me conseillez-vous ?')] as $suggestion)
                                        <button type="button" wire:click="$set('quickQuestion', @js($suggestion))" class="rounded-xl border border-zinc-200 px-3.5 py-3 text-left text-sm text-zinc-700 hover:border-emerald-500 hover:bg-emerald-50/60 dark:border-[#1a332c] dark:text-zinc-300 dark:hover:bg-emerald-950/25">{{ $suggestion }}</button>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="mx-auto max-w-3xl space-y-5 pb-4">
                                @foreach ($messages as $message)
                                    <article @class(['ml-auto max-w-[92%] rounded-2xl px-4 py-3 sm:max-w-[82%]', 'bg-zinc-100 text-zinc-900 dark:bg-[#172721] dark:text-zinc-100' => $message['role'] === 'user', 'mr-auto w-full max-w-none text-zinc-800 dark:text-zinc-200' => $message['role'] !== 'user'])>
                                        @if ($message['role'] !== 'user')<div class="mb-2 flex items-center gap-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300"><flux:icon.sparkles class="size-4" />{{ __('Assistant GauDev') }}</div>@endif
                                        <p class="whitespace-pre-wrap break-words text-sm leading-6">{{ $message['content'] }}</p>
                                        @if ($message['attachments'] !== [])<div class="mt-2 flex flex-wrap gap-1.5">@foreach ($message['attachments'] as $filename)<span class="inline-flex max-w-full items-center gap-1 rounded-md bg-white/70 px-2 py-1 text-[11px] text-zinc-600 dark:bg-black/20 dark:text-zinc-300"><flux:icon.paper-clip class="size-3 shrink-0" /><span class="truncate">{{ $filename }}</span></span>@endforeach</div>@endif
                                    </article>
                                @endforeach
                                @if ($quickSources !== [])
                                    <div class="mr-auto w-full max-w-3xl border-t border-zinc-200 pt-3 dark:border-[#1a332c]">
                                        <h2 class="mb-2 text-xs font-semibold text-zinc-500">{{ __('Ressources GauDev') }}</h2>
                                        <div class="space-y-1.5">@foreach ($quickSources as $source)<a href="{{ $source['url'] }}" wire:navigate class="flex items-start gap-2 rounded-lg px-2 py-1.5 text-xs hover:bg-zinc-50 dark:hover:bg-[#14231e]"><flux:icon.arrow-top-right-on-square class="mt-0.5 size-3.5 shrink-0 text-emerald-600" /><span class="min-w-0"><strong class="font-medium">{{ $source['title'] }}</strong><span class="ml-1 text-zinc-500">{{ $source['type'] }}</span></span></a>@endforeach</div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="shrink-0 px-3 pb-2.5 pt-2 sm:px-5">
                        <form wire:submit="askQuick" class="mx-auto max-w-3xl rounded-2xl border border-zinc-200 bg-white p-3 shadow-sm focus-within:border-emerald-500 dark:border-[#263b34] dark:bg-[#101d19] dark:focus-within:border-emerald-500">
                            <label for="floating-coach-q" class="sr-only">{{ __('Posez votre question à GauDev') }}</label>
                            <textarea id="floating-coach-q" rows="2" wire:model="quickQuestion" placeholder="{{ __('Posez une question à GauDev...') }}" x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.call('askQuick') }" class="max-h-32 min-h-12 w-full resize-y border-0 bg-transparent p-0 text-sm leading-6 text-zinc-900 placeholder:text-zinc-400 focus:ring-0 dark:text-white dark:placeholder:text-zinc-500"></textarea>
                            <flux:error name="quickQuestion" />
                            <input x-ref="assistantUpload" type="file" wire:model="attachments" multiple accept=".pdf,.txt,.md,.png,.jpg,.jpeg,.webp" class="sr-only" />
                            <div class="mt-2 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1">
                                    <flux:tooltip content="{{ __('Joindre des fichiers') }}"><button type="button" x-on:click="$refs.assistantUpload.click()" aria-label="{{ __('Joindre des fichiers') }}" class="grid size-9 place-items-center rounded-lg text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-[#1a2a24]"><flux:icon.plus class="size-5" /></button></flux:tooltip>
                                    <button type="button" wire:click="toggleSidebarPanel('skills')" aria-label="{{ __('Choisir le style de réponse') }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-medium text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-[#1a2a24]"><flux:icon.shield-check class="size-4" />{{ __(':mode', ['mode' => match ($responseMode) { 'learning' => __('Pas à pas'), 'writing' => __('Rédaction'), 'coding' => __('Code'), default => __('Équilibré') }]) }}</button>
                                    <button type="button" x-on:click="dictate()" aria-label="{{ __('Dicter une question') }}" class="grid size-9 place-items-center rounded-lg text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-[#1a2a24]"><flux:icon.microphone class="size-4" /></button>
                                </div>
                                <button type="submit" wire:loading.attr="disabled" wire:target="askQuick,attachments" aria-label="{{ __('Envoyer la question') }}" class="grid size-9 place-items-center rounded-full bg-zinc-900 text-white hover:bg-emerald-600 disabled:opacity-50 dark:bg-emerald-500 dark:text-zinc-950"><span wire:loading.remove wire:target="askQuick"><flux:icon.arrow-up class="size-4" /></span><span wire:loading wire:target="askQuick"><flux:icon.arrow-path class="size-4 animate-spin" /></span></button>
                            </div>
                            @if ($attachments !== [])
                                <div class="mt-2 flex flex-wrap gap-1.5 border-t border-zinc-100 pt-2 dark:border-[#1a332c]">
                                    @foreach ($attachments as $index => $attachment)
                                        <span class="inline-flex max-w-[15rem] items-center gap-1 rounded-lg bg-zinc-100 px-2 py-1 text-[11px] text-zinc-700 dark:bg-[#192922] dark:text-zinc-300"><flux:icon.paper-clip class="size-3 shrink-0" /><span class="truncate">{{ $attachment->getClientOriginalName() }}</span><button type="button" wire:click="removeAttachment({{ $index }})" aria-label="{{ __('Retirer le fichier') }}"><flux:icon.x-mark class="size-3" /></button></span>
                                    @endforeach
                                </div>
                            @endif
                            <div wire:loading wire:target="attachments" class="mt-2 text-xs text-zinc-500">{{ __('Téléversement des fichiers…') }}</div>
                            <div x-show="voiceUnsupported" x-cloak class="mt-2 text-xs text-amber-700 dark:text-amber-300">{{ __('La saisie vocale n’est pas disponible dans ce navigateur.') }}</div>
                        </form>
                        <p class="mt-2 text-center text-[10px] text-zinc-400">{{ __('L’IA peut faire des erreurs. Vérifiez les informations importantes.') }}</p>
                    </div>
                </section>
            </div>
        </flux:modal>
    @endauth
</div>
