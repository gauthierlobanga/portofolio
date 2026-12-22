<?php

namespace App\Livewire\Community;

use App\Events\CampusGroupPrivateMessageChanged;
use App\Events\CampusGroupPrivateMessageSent;
use App\Models\CampusConversationState;
use App\Models\CampusGroup;
use App\Models\CampusGroupConversation as Conversation;
use App\Models\CampusGroupMessage;
use App\Models\CampusGroupMessageEventResponse;
use App\Models\CampusGroupMessagePollVote;
use App\Models\CampusMessageState;
use App\Models\User;
use App\Services\WebRiskUrlReputation;
use App\Support\RuntimeIntegrationSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('layouts::app.sidebar')]
#[Title('Conversation privée')]
class CampusGroupConversation extends Component
{
    use WithFileUploads;

    #[Locked]
    public CampusGroup $group;

    #[Locked]
    public User $recipient;

    #[Locked]
    public Conversation $conversation;

    public string $messageBody = '';

    public string $ephemeralDuration = 'off';

    public string $messageSearch = '';

    public string $messageSearchFilter = 'all';

    public string $messageSearchDate = '';

    public bool $notificationsEnabled = true;

    public bool $presenceVisible = true;

    public string $conversationFolder = 'inbox';

    /** @var array<int, string> */
    public array $selectedMessageIds = [];

    public bool $selectionMode = false;

    public bool $showPollComposer = false;

    public string $pollQuestion = '';

    /** @var list<string> */
    public array $pollOptions = ['', ''];

    public bool $pollAllowsMultiple = false;

    public string $pollClosesAt = '';

    public string $pollMode = 'single';

    public bool $pollRequired = false;

    public bool $pollAnonymous = false;

    public string $pollQuorum = '';

    public bool $pollResultsVisibleAfterClose = false;

    public bool $showEventComposer = false;

    public string $eventTitle = '';

    public string $eventDescription = '';

    public string $eventStartsAt = '';

    public string $eventEndsAt = '';

    public string $eventFormat = 'online';

    public string $eventLocation = '';

    public string $eventMeetingUrl = '';

    public string $eventCapacity = '';

    public bool $eventWaitlist = false;

    public string $eventReminderAt = '';

    public ?TemporaryUploadedFile $attachment = null;

    public bool $attachmentViewOnce = false;

    #[Locked]
    public ?string $replyToMessageId = null;

    #[Locked]
    public ?string $editingMessageId = null;

    public function removeAttachment(): void
    {
        $this->reset('attachment', 'attachmentViewOnce');
    }

    public function mount(CampusGroup $group, User $member): void
    {
        $this->group = $group;
        $this->recipient = $member;
        $this->conversation = $this->findOrCreateConversation();
        $this->assertConversationAccess();
        $this->ephemeralDuration = $this->ephemeralDurationFromSeconds($this->conversation->ephemeral_ttl_seconds);
        $state = CampusConversationState::query()
            ->where('campus_group_conversation_id', $this->conversation->getKey())
            ->where('user_id', $this->currentUser()->getKey())
            ->first();
        $this->notificationsEnabled = $state?->notifications_enabled ?? true;
        $this->presenceVisible = $state?->presence_visible ?? true;
        $this->conversationFolder = $state?->folder ?? 'inbox';
        $this->messageBody = $state?->draft_body ?? '';
        $this->markIncomingMessagesRead();
    }

    /** @return array<string, string> */
    public function getListeners(): array
    {
        if (! app(RuntimeIntegrationSettings::class)->publicBroadcastConfiguration()['enabled']) {
            return [];
        }

        return [
            'echo-private:campus-group-conversations.'.$this->conversation->getKey().',CampusGroupPrivateMessageSent' => 'messageArrived',
            'echo-private:campus-group-conversations.'.$this->conversation->getKey().',CampusGroupPrivateMessageChanged' => 'messageArrived',
        ];
    }

    public function updatedEphemeralDuration(string $duration): void
    {
        $this->updateEphemeralDuration($duration);
    }

    public function updatedMessageSearch(): void
    {
        $this->dispatch('campus-private-message-search-updated');
    }

    public function updatedMessageBody(): void
    {
        $this->assertConversationAccess();

        CampusConversationState::query()->updateOrCreate(
            [
                'campus_group_conversation_id' => $this->conversation->getKey(),
                'user_id' => $this->currentUser()->getKey(),
            ],
            ['draft_body' => mb_substr($this->messageBody, 0, 5000) ?: null],
        );
    }

    public function toggleConversationNotifications(): void
    {
        $this->assertConversationAccess();
        $this->notificationsEnabled = ! $this->notificationsEnabled;
        $this->saveConversationState();
    }

    public function togglePresenceVisible(): void
    {
        $this->assertConversationAccess();
        $this->presenceVisible = ! $this->presenceVisible;
        $this->saveConversationState();
    }

    public function setConversationFolder(string $folder): void
    {
        $this->assertConversationAccess();

        if (! in_array($folder, ['inbox', 'work', 'personal', 'archive'], true)) {
            throw ValidationException::withMessages([
                'conversationFolder' => __('Choisissez un dossier proposé.'),
            ]);
        }

        $this->conversationFolder = $folder;
        $this->saveConversationState();
    }

    public function toggleConversationPin(): void
    {
        $this->assertConversationAccess();
        $user = $this->currentUser();
        $state = CampusConversationState::query()->firstOrNew([
            'campus_group_conversation_id' => $this->conversation->getKey(),
            'user_id' => $user->getKey(),
        ]);
        $state->pinned_at = $state->pinned_at === null ? now() : null;
        $state->save();
    }

    public function enterSelectionMode(string $messageId): void
    {
        $this->assertConversationAccess();
        abort_unless($this->conversation->messages()->whereKey($messageId)->exists(), 404);

        $this->selectionMode = true;
        $this->toggleSelectedMessage($messageId);
    }

    public function toggleSelectedMessage(string $messageId): void
    {
        $this->assertConversationAccess();
        abort_unless($this->conversation->messages()->whereKey($messageId)->exists(), 404);

        $messageId = (string) $messageId;
        $position = array_search($messageId, $this->selectedMessageIds, true);

        if ($position === false) {
            $this->selectedMessageIds[] = $messageId;
        } else {
            array_splice($this->selectedMessageIds, (int) $position, 1);
        }

        $this->selectionMode = $this->selectedMessageIds !== [];
    }

    public function selectAllVisibleMessages(): void
    {
        $this->assertConversationAccess();
        $this->selectedMessageIds = $this->conversation->messages()
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->limit(100)
            ->pluck('id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->all();
        $this->selectionMode = $this->selectedMessageIds !== [];
    }

    public function clearSelection(): void
    {
        $this->selectedMessageIds = [];
        $this->selectionMode = false;
    }

    public function markSelectedRead(): void
    {
        $this->markSelectedMessagesRead(true);
    }

    public function markSelectedUnread(): void
    {
        $this->markSelectedMessagesRead(false);
    }

    public function pinSelectedMessages(): void
    {
        $this->assertConversationAccess();
        $user = $this->currentUser();
        $messages = $this->selectedMessageModels();

        foreach ($messages as $message) {
            CampusMessageState::query()->updateOrCreate(
                ['campus_group_message_id' => $message->getKey(), 'user_id' => $user->getKey()],
                ['pinned_at' => now()],
            );
        }

        CampusGroupPrivateMessageChanged::dispatch((string) $this->conversation->getKey());
        $this->dispatch('campus-private-selection-haptic', pattern: 'success');
    }

    public function archiveSelectedMessages(): void
    {
        $this->assertConversationAccess();
        $user = $this->currentUser();

        foreach ($this->selectedMessageModels() as $message) {
            CampusMessageState::query()->updateOrCreate(
                ['campus_group_message_id' => $message->getKey(), 'user_id' => $user->getKey()],
                ['archived_at' => now()],
            );
        }

        CampusGroupPrivateMessageChanged::dispatch((string) $this->conversation->getKey());
        $this->clearSelection();
        $this->dispatch('campus-private-selection-haptic', pattern: 'success');
    }

    public function deleteSelectedMessages(): void
    {
        $this->assertConversationAccess();
        $user = $this->currentUser();
        $mediaPaths = [];

        DB::transaction(function () use ($user, &$mediaPaths): void {
            $conversation = Conversation::query()
                ->whereKey($this->conversation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $this->conversation = $conversation;
            $this->assertConversationAccess();

            foreach ($this->selectedMessageModels() as $message) {
                abort_unless((string) $message->sender_id === (string) $user->getKey(), 403);

                $mediaPaths[] = $message->media_path;
                $message->forceFill([
                    'body' => '',
                    'media_path' => null,
                    'media_mime_type' => null,
                    'media_kind' => null,
                    'media_transcript' => null,
                    'media_size' => null,
                    'is_view_once' => false,
                    'deleted_for_everyone_at' => now(),
                ])->save();
                DB::table('campus_group_message_reactions')
                    ->where('campus_group_message_id', $message->getKey())
                    ->delete();
                $message->pollVotes()->delete();
                $message->eventResponses()->delete();
            }
        }, attempts: 3);

        foreach (array_filter($mediaPaths) as $mediaPath) {
            Storage::disk('local')->delete($mediaPath);
        }

        CampusGroupPrivateMessageChanged::dispatch((string) $this->conversation->getKey());
        $this->clearSelection();
        $this->dispatch('campus-private-selection-haptic', pattern: 'danger');
    }

    public function replyToSelectedMessage(): void
    {
        $this->assertConversationAccess();

        if (count($this->selectedMessageIds) !== 1) {
            throw ValidationException::withMessages([
                'selection' => __('Sélectionnez un seul message pour répondre.'),
            ]);
        }

        $this->replyToMessage($this->selectedMessageIds[0]);
        $this->clearSelection();
    }

    public function exportSelectedMessages(): void
    {
        $messages = $this->selectedMessageModels();
        $lines = $messages->map(function (CampusGroupMessage $message): string {
            $time = $message->created_at?->translatedFormat('d/m/Y H:i') ?? '';
            $sender = $message->sender?->name ?? __('Membre');
            $body = filled($message->body)
                ? $message->body
                : ($message->media_transcript ?: $message->media_kind ?: __('Pièce jointe'));

            return '['.$time.'] '.$sender.' : '.$body;
        });

        $this->dispatch(
            'campus-private-export-messages',
            text: $lines->implode(PHP_EOL),
            filename: 'conversation-'.$this->conversation->getKey().'-'.now()->format('Ymd-His').'.txt',
        );
        $this->clearSelection();
    }

    public function exportEventCalendar(string $messageId): void
    {
        $this->assertConversationAccess();
        $message = $this->conversation->messages()
            ->whereKey($messageId)
            ->where('type', CampusGroupMessage::TYPE_EVENT)
            ->firstOrFail();

        $startsAt = $message->event_starts_at?->utc();
        $endsAt = $message->event_ends_at?->utc();
        $calendar = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//GauDev//Campus//FR',
            'BEGIN:VEVENT',
            'UID:'.$message->getKey().'@gaudev',
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.($startsAt?->format('Ymd\THis\Z') ?? now()->utc()->format('Ymd\THis\Z')),
            'DTEND:'.($endsAt?->format('Ymd\THis\Z') ?? ($startsAt?->copy()->addHour()->format('Ymd\THis\Z') ?? now()->utc()->addHour()->format('Ymd\THis\Z'))),
            'SUMMARY:'.str_replace(["\r", "\n"], ' ', $message->body),
            'DESCRIPTION:'.str_replace(["\r", "\n"], ' ', (string) $message->event_description),
            'LOCATION:'.str_replace(["\r", "\n"], ' ', (string) ($message->event_meeting_url ?: $message->event_location)),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        $this->dispatch(
            'campus-private-export-messages',
            text: implode("\r\n", $calendar)."\r\n",
            filename: 'evenement-'.$message->getKey().'.ics',
        );
    }

    public function exportPollResults(string $messageId): void
    {
        $this->assertConversationAccess();
        $message = $this->conversation->messages()
            ->whereKey($messageId)
            ->where('type', CampusGroupMessage::TYPE_POLL)
            ->firstOrFail();
        $votes = $message->pollVotes()
            ->with('user')
            ->get();
        $rows = [['Option', 'Votes']];

        foreach ($message->poll_options ?? [] as $optionIndex => $optionLabel) {
            $rows[] = [$optionLabel, (string) $votes->where('option_index', $optionIndex)->count()];
        }

        $csv = implode(PHP_EOL, array_map(
            static fn (array $row): string => implode(',', array_map(
                static fn (mixed $value): string => '"'.str_replace('"', '""', (string) $value).'"',
                $row,
            )),
            $rows,
        ));

        $this->dispatch(
            'campus-private-export-messages',
            text: $csv,
            filename: 'sondage-'.$message->getKey().'-'.now()->format('Ymd-His').'.csv',
        );
    }

    public function openPollComposer(): void
    {
        $this->assertConversationAccess();
        $this->resetValidation();
        $this->reset('pollQuestion', 'pollOptions', 'pollAllowsMultiple', 'pollClosesAt', 'pollMode', 'pollRequired', 'pollAnonymous', 'pollQuorum', 'pollResultsVisibleAfterClose');
        $this->pollMode = 'single';
        $this->showPollComposer = true;
    }

    public function addPollOption(): void
    {
        $this->assertConversationAccess();

        if (count($this->pollOptions) < 4) {
            $this->pollOptions[] = '';
        }
    }

    public function removePollOption(int $index): void
    {
        $this->assertConversationAccess();

        if (count($this->pollOptions) <= 2 || ! array_key_exists($index, $this->pollOptions)) {
            return;
        }

        unset($this->pollOptions[$index]);
        $this->pollOptions = array_values($this->pollOptions);
        $this->resetValidation('pollOptions');
    }

    public function createPollMessage(): void
    {
        $this->assertConversationAccess();
        abort_unless($this->editingMessageId === null, 403);
        $this->pollQuestion = Str::squish($this->pollQuestion);
        $this->pollOptions = array_map(
            static fn (mixed $option): string => is_string($option) ? Str::squish($option) : '',
            $this->pollOptions,
        );

        $validated = $this->validate([
            'pollQuestion' => ['required', 'string', 'min:5', 'max:180'],
            'pollOptions' => ['required', 'array', 'min:2', 'max:4'],
            'pollOptions.*' => ['required', 'string', 'min:1', 'max:80'],
            'pollAllowsMultiple' => ['boolean'],
            'pollClosesAt' => ['nullable', 'date', 'after:now'],
            'pollMode' => ['required', 'in:single,multiple,ranked'],
            'pollRequired' => ['boolean'],
            'pollAnonymous' => ['boolean'],
            'pollQuorum' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'pollResultsVisibleAfterClose' => ['boolean'],
        ]);
        $normalizedOptions = array_values($validated['pollOptions']);
        $uniqueOptions = array_unique(
            array_map(static fn (string $option): string => mb_strtolower($option), $normalizedOptions),
        );

        if (count($uniqueOptions) !== count($normalizedOptions)) {
            throw ValidationException::withMessages([
                'pollOptions' => __('Chaque option du sondage doit être différente.'),
            ]);
        }

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'pollQuestion' => $validated['pollQuestion'],
            'pollOptions' => implode(' ', $normalizedOptions),
        ], omitQueryAndFragment: true);

        $message = $this->persistInteractiveMessage(
            CampusGroupMessage::TYPE_POLL,
            $validated['pollQuestion'],
            [
                'poll_options' => $normalizedOptions,
                'poll_allows_multiple' => $validated['pollMode'] === 'multiple' || (bool) $validated['pollAllowsMultiple'],
                'poll_mode' => $validated['pollMode'],
                'poll_required' => (bool) $validated['pollRequired'],
                'poll_anonymous' => (bool) $validated['pollAnonymous'],
                'poll_quorum' => filled($validated['pollQuorum'] ?? null) ? (int) $validated['pollQuorum'] : null,
                'poll_results_visible_after_close' => (bool) $validated['pollResultsVisibleAfterClose'],
                'poll_closes_at' => filled($validated['pollClosesAt'] ?? null)
                    ? $validated['pollClosesAt']
                    : null,
            ],
            'pollQuestion',
        );

        $this->reset('pollQuestion', 'pollOptions', 'pollAllowsMultiple', 'pollClosesAt', 'pollMode', 'pollRequired', 'pollAnonymous', 'pollQuorum', 'pollResultsVisibleAfterClose');
        $this->pollMode = 'single';
        $this->showPollComposer = false;
        $this->dispatch('campus-private-message-sent', messageId: (string) $message->getKey());
    }

    public function openEventComposer(): void
    {
        $this->assertConversationAccess();
        $this->resetValidation();
        $this->reset('eventTitle', 'eventDescription', 'eventStartsAt', 'eventEndsAt', 'eventLocation', 'eventMeetingUrl', 'eventCapacity', 'eventWaitlist', 'eventReminderAt');
        $this->eventFormat = 'online';
        $this->showEventComposer = true;
    }

    public function createEventMessage(): void
    {
        $this->assertConversationAccess();
        abort_unless($this->editingMessageId === null, 403);
        $this->eventTitle = Str::squish($this->eventTitle);
        $this->eventDescription = trim($this->eventDescription);
        $this->eventLocation = Str::squish($this->eventLocation);
        $this->eventMeetingUrl = trim($this->eventMeetingUrl);

        $validated = $this->validate([
            'eventTitle' => ['required', 'string', 'min:3', 'max:180'],
            'eventDescription' => ['nullable', 'string', 'max:5000'],
            'eventStartsAt' => ['required', 'date', 'after_or_equal:now'],
            'eventEndsAt' => ['nullable', 'date', 'after:eventStartsAt'],
            'eventFormat' => ['required', 'in:online,in_person,hybrid'],
            'eventLocation' => ['nullable', 'string', 'max:255'],
            'eventMeetingUrl' => ['nullable', 'url', 'max:255'],
            'eventCapacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'eventWaitlist' => ['boolean'],
            'eventReminderAt' => ['nullable', 'date', 'before:eventStartsAt'],
        ]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'eventTitle' => $validated['eventTitle'],
            'eventDescription' => $validated['eventDescription'] ?? null,
            'eventLocation' => $validated['eventLocation'] ?? null,
            'eventMeetingUrl' => $validated['eventMeetingUrl'] ?? null,
        ], omitQueryAndFragment: true);

        $message = $this->persistInteractiveMessage(
            CampusGroupMessage::TYPE_EVENT,
            $validated['eventTitle'],
            [
                'event_description' => filled($validated['eventDescription'] ?? null)
                    ? $validated['eventDescription']
                    : null,
                'event_starts_at' => $validated['eventStartsAt'],
                'event_ends_at' => filled($validated['eventEndsAt'] ?? null)
                    ? $validated['eventEndsAt']
                    : null,
                'event_format' => $validated['eventFormat'],
                'event_location' => filled($validated['eventLocation'] ?? null)
                    ? $validated['eventLocation']
                    : null,
                'event_meeting_url' => filled($validated['eventMeetingUrl'] ?? null)
                    ? $validated['eventMeetingUrl']
                    : null,
                'event_capacity' => filled($validated['eventCapacity'] ?? null)
                    ? (int) $validated['eventCapacity']
                    : null,
                'event_waitlist' => (bool) $validated['eventWaitlist'],
                'event_reminder_at' => filled($validated['eventReminderAt'] ?? null)
                    ? $validated['eventReminderAt']
                    : null,
            ],
            'eventTitle',
        );

        $this->reset('eventTitle', 'eventDescription', 'eventStartsAt', 'eventEndsAt', 'eventLocation', 'eventMeetingUrl', 'eventCapacity', 'eventWaitlist', 'eventReminderAt');
        $this->eventFormat = 'online';
        $this->showEventComposer = false;
        $this->dispatch('campus-private-message-sent', messageId: (string) $message->getKey());
    }

    public function togglePollVote(string $messageId, int $optionIndex): void
    {
        $this->assertConversationAccess();
        $user = $this->currentUser();

        DB::transaction(function () use ($messageId, $optionIndex, $user): void {
            $conversation = Conversation::query()
                ->whereKey($this->conversation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $this->conversation = $conversation;
            $this->assertConversationAccess();
            $message = $conversation->messages()
                ->whereKey($messageId)
                ->where('type', CampusGroupMessage::TYPE_POLL)
                ->whereNull('deleted_for_everyone_at')
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(is_array($message->poll_options) && array_key_exists($optionIndex, $message->poll_options), 422);
            abort_if($message->isPollClosed(), 410);

            $userVotes = $message->pollVotes()->where('user_id', $user->getKey());
            $alreadySelected = (clone $userVotes)->where('option_index', $optionIndex)->exists();

            if ($message->poll_allows_multiple) {
                if ($alreadySelected) {
                    $userVotes->where('option_index', $optionIndex)->delete();
                } else {
                    $message->pollVotes()->create([
                        'user_id' => $user->getKey(),
                        'option_index' => $optionIndex,
                    ]);
                }
            } else {
                $userVotes->delete();

                if (! $alreadySelected) {
                    $message->pollVotes()->create([
                        'user_id' => $user->getKey(),
                        'option_index' => $optionIndex,
                    ]);
                }
            }
        }, attempts: 3);

        CampusGroupPrivateMessageChanged::dispatch((string) $this->conversation->getKey(), $messageId);
    }

    public function closePoll(string $messageId): void
    {
        $this->assertConversationAccess();
        $user = $this->currentUser();

        DB::transaction(function () use ($messageId, $user): void {
            $conversation = Conversation::query()
                ->whereKey($this->conversation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $this->conversation = $conversation;
            $this->assertConversationAccess();
            $message = $conversation->messages()
                ->whereKey($messageId)
                ->where('type', CampusGroupMessage::TYPE_POLL)
                ->whereNull('deleted_for_everyone_at')
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((string) $message->sender_id === (string) $user->getKey(), 403);
            abort_if($message->isPollClosed(), 410);

            $message->forceFill(['poll_closed_at' => now()])->save();
        }, attempts: 3);

        CampusGroupPrivateMessageChanged::dispatch((string) $this->conversation->getKey(), $messageId);
    }

    public function respondToEvent(string $messageId, string $response): void
    {
        $this->assertConversationAccess();

        if (! in_array($response, ['yes', 'maybe', 'no', 'waitlist'], true)) {
            throw ValidationException::withMessages([
                'eventResponse' => __('Choisissez une réponse proposée pour cet événement.'),
            ]);
        }
        $this->resetValidation('eventResponse');

        $user = $this->currentUser();
        DB::transaction(function () use ($messageId, $response, $user): void {
            $conversation = Conversation::query()
                ->whereKey($this->conversation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $this->conversation = $conversation;
            $this->assertConversationAccess();
            $message = $conversation->messages()
                ->whereKey($messageId)
                ->where('type', CampusGroupMessage::TYPE_EVENT)
                ->whereNull('deleted_for_everyone_at')
                ->lockForUpdate()
                ->firstOrFail();

            if ($response === 'yes' && $message->event_capacity !== null) {
                $accepted = $message->eventResponses()->where('response', 'yes')->count();
                $existingResponse = $message->eventResponses()->where('user_id', $user->getKey())->first();

                if ($existingResponse?->response !== 'yes' && $accepted >= $message->event_capacity) {
                    if ($message->event_waitlist) {
                        $response = 'waitlist';
                    } else {
                        throw ValidationException::withMessages([
                            'eventResponse' => __('La capacité maximale de cet événement est atteinte.'),
                        ]);
                    }
                }
            }

            $existingResponse = $message->eventResponses()->where('user_id', $user->getKey())->first();

            if ($existingResponse?->response === $response) {
                $existingResponse->delete();
            } else {
                CampusGroupMessageEventResponse::query()->updateOrCreate(
                    [
                        'campus_group_message_id' => $message->getKey(),
                        'user_id' => $user->getKey(),
                    ],
                    ['response' => $response],
                );
            }
        }, attempts: 3);

        CampusGroupPrivateMessageChanged::dispatch((string) $this->conversation->getKey(), $messageId);
    }

    public function sendMessage(): void
    {
        if ($this->editingMessageId !== null) {
            $this->saveMessageEdit();

            return;
        }

        $user = $this->currentUser();
        $this->assertConversationAccess();
        $rateLimitKey = 'campus-group-message:'.$this->conversation->getKey().':'.$user->getKey();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 30)) {
            throw ValidationException::withMessages([
                'messageBody' => __('Vous envoyez des messages trop rapidement. Réessayez dans une minute.'),
            ]);
        }

        $validated = $this->validate([
            'messageBody' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,mp4,webm,mp3,wav,m4a,ogg,pdf,doc,docx,txt', 'max:51200'],
        ]);
        $body = trim((string) ($validated['messageBody'] ?? ''));

        if ($body === '' && ! $this->attachment instanceof TemporaryUploadedFile) {
            throw ValidationException::withMessages(['messageBody' => __('Écrivez un message ou joignez un fichier avant de l’envoyer.')]);
        }

        if ($this->attachmentViewOnce && ! $this->attachment instanceof TemporaryUploadedFile) {
            throw ValidationException::withMessages(['attachment' => __('Ajoutez une image pour activer la vue unique.')]);
        }

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(
            ['messageBody' => $body],
            omitQueryAndFragment: true,
        );

        $isViewOnce = $this->attachmentViewOnce;
        $replyToMessageId = $this->replyToMessageId;

        $mediaPath = null;
        $mediaMimeType = null;
        $mediaKind = null;
        $mediaSize = null;

        if ($this->attachment instanceof TemporaryUploadedFile) {
            $mediaPath = $this->attachment->store('campus/group-messages/'.$this->conversation->getKey(), 'local');
            $mediaMimeType = $this->attachment->getMimeType();
            $mediaSize = $this->attachment->getSize();
            $mediaKind = str_starts_with((string) $mediaMimeType, 'image/')
                ? 'image'
                : (str_starts_with((string) $mediaMimeType, 'video/')
                    ? 'video'
                    : (str_starts_with((string) $mediaMimeType, 'audio/')
                        ? 'audio'
                        : 'file'));

            if (! is_string($mediaPath) || $mediaPath === '') {
                throw ValidationException::withMessages(['attachment' => __('Le fichier n’a pas pu être enregistré. Réessayez.')]);
            }
        }

        try {
            $message = DB::transaction(function () use ($body, $mediaPath, $mediaMimeType, $mediaKind, $mediaSize, $isViewOnce, $replyToMessageId, $user): CampusGroupMessage {
                $lockedConversation = Conversation::query()
                    ->whereKey($this->conversation->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->conversation = $lockedConversation;
                $this->assertConversationAccess();

                $replyToMessage = null;

                if ($replyToMessageId !== null) {
                    $replyToMessage = $lockedConversation->messages()
                        ->whereKey($replyToMessageId)
                        ->whereNull('deleted_for_everyone_at')
                        ->where(function ($query): void {
                            $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                        })
                        ->lockForUpdate()
                        ->firstOrFail();
                }

                $savedMessage = $lockedConversation->messages()->create([
                    'sender_id' => $user->getKey(),
                    'body' => $body,
                    'media_path' => $mediaPath,
                    'media_mime_type' => $mediaMimeType,
                    'media_kind' => $mediaKind,
                    'media_size' => $mediaSize,
                    'is_view_once' => $isViewOnce,
                    'reply_to_message_id' => $replyToMessage?->getKey(),
                    'expires_at' => $lockedConversation->ephemeral_ttl_seconds !== null
                        ? now()->addSeconds($lockedConversation->ephemeral_ttl_seconds)
                        : null,
                ]);

                $lockedConversation->forceFill(['last_message_at' => $savedMessage->created_at])->save();

                CampusGroupPrivateMessageSent::dispatch(
                    (string) $lockedConversation->getKey(),
                    (string) $savedMessage->getKey(),
                );

                return $savedMessage;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if (is_string($mediaPath)) {
                Storage::disk('local')->delete($mediaPath);
            }

            throw $exception;
        }

        $this->reset('messageBody', 'attachment', 'attachmentViewOnce');
        CampusConversationState::query()->updateOrCreate(
            [
                'campus_group_conversation_id' => $this->conversation->getKey(),
                'user_id' => $this->currentUser()->getKey(),
            ],
            ['draft_body' => null],
        );
        $this->replyToMessageId = null;
        RateLimiter::hit($rateLimitKey, 60);
        $this->dispatch('campus-private-message-sent', messageId: (string) $message->getKey());
    }

    public function replyToMessage(string $messageId): void
    {
        $this->assertConversationAccess();
        $message = $this->conversation->messages()->whereKey($messageId)->firstOrFail();
        abort_unless($message->deleted_for_everyone_at === null, 404);
        abort_unless($message->expires_at === null || $message->expires_at->isFuture(), 404);

        $this->editingMessageId = null;
        $this->reset('messageBody', 'attachment', 'attachmentViewOnce');
        $this->replyToMessageId = (string) $message->getKey();
    }

    public function cancelReply(): void
    {
        $this->replyToMessageId = null;
    }

    public function editMessage(string $messageId): void
    {
        $this->assertConversationAccess();
        $message = $this->conversation->messages()->whereKey($messageId)->firstOrFail();

        abort_unless($message->type === CampusGroupMessage::TYPE_TEXT, 404);
        abort_unless((string) $message->sender_id === (string) $this->currentUser()->getKey(), 403);
        abort_unless(filled($message->body) && $message->deleted_for_everyone_at === null, 404);
        abort_unless($message->expires_at === null || $message->expires_at->isFuture(), 404);
        abort_unless($message->created_at?->greaterThanOrEqualTo(now()->subMinutes(15)), 403);

        $this->replyToMessageId = null;
        $this->reset('attachment', 'attachmentViewOnce');
        $this->editingMessageId = (string) $message->getKey();
        $this->messageBody = $message->body;
    }

    public function cancelEdit(): void
    {
        $this->editingMessageId = null;
        $this->messageBody = '';
    }

    public function toggleReaction(string $messageId, string $emoji): void
    {
        $this->assertConversationAccess();
        $allowedEmojis = ['👍', '❤️', '😂', '🎉', '👀', '🙏', '🚀', '💡'];

        if (! in_array($emoji, $allowedEmojis, true)) {
            throw ValidationException::withMessages(['reaction' => __('Cette réaction n’est pas disponible.')]);
        }

        $user = $this->currentUser();
        DB::transaction(function () use ($messageId, $emoji, $user): void {
            $conversation = Conversation::query()
                ->whereKey($this->conversation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $this->conversation = $conversation;
            $this->assertConversationAccess();
            $message = $conversation->messages()
                ->whereKey($messageId)
                ->whereNull('deleted_for_everyone_at')
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($message->expires_at === null || $message->expires_at->isFuture(), 404);

            $reaction = DB::table('campus_group_message_reactions')
                ->where('campus_group_message_id', $message->getKey())
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if ($reaction !== null && $reaction->emoji === $emoji) {
                DB::table('campus_group_message_reactions')->where('id', $reaction->id)->delete();
            } elseif ($reaction !== null) {
                DB::table('campus_group_message_reactions')->where('id', $reaction->id)->update([
                    'emoji' => $emoji,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('campus_group_message_reactions')->insert([
                    'id' => (string) Str::uuid(),
                    'campus_group_message_id' => $message->getKey(),
                    'user_id' => $user->getKey(),
                    'emoji' => $emoji,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }, attempts: 3);

        CampusGroupPrivateMessageChanged::dispatch(
            (string) $this->conversation->getKey(),
            $messageId,
        );
    }

    private function saveMessageEdit(): void
    {
        $this->assertConversationAccess();
        $validated = $this->validate([
            'messageBody' => ['required', 'string', 'max:5000'],
        ]);
        $body = trim($validated['messageBody']);

        if ($body === '') {
            throw ValidationException::withMessages(['messageBody' => __('Le message ne peut pas être vide.')]);
        }

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(
            ['messageBody' => $body],
            omitQueryAndFragment: true,
        );

        $user = $this->currentUser();
        $messageId = $this->editingMessageId;

        $message = DB::transaction(function () use ($messageId, $body, $user): CampusGroupMessage {
            $conversation = Conversation::query()
                ->whereKey($this->conversation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $this->conversation = $conversation;
            $this->assertConversationAccess();
            $message = $conversation->messages()->whereKey($messageId)->lockForUpdate()->firstOrFail();

            abort_unless($message->type === CampusGroupMessage::TYPE_TEXT, 404);
            abort_unless((string) $message->sender_id === (string) $user->getKey(), 403);
            abort_unless($message->created_at?->greaterThanOrEqualTo(now()->subMinutes(15)), 403);
            abort_unless($message->deleted_for_everyone_at === null, 404);
            abort_unless($message->expires_at === null || $message->expires_at->isFuture(), 404);

            $message->forceFill([
                'body' => $body,
                'edited_at' => now(),
            ])->save();

            return $message;
        }, attempts: 3);

        $this->editingMessageId = null;
        $this->messageBody = '';
        CampusGroupPrivateMessageChanged::dispatch(
            (string) $this->conversation->getKey(),
            (string) $message->getKey(),
        );
        $this->dispatch('campus-private-message-arrived');
    }

    public function updateEphemeralDuration(string $duration): void
    {
        $this->assertConversationAccess();
        $durations = [
            'off' => null,
            '1h' => 3600,
            '24h' => 86400,
            '7d' => 604800,
            '30d' => 2592000,
        ];

        if (! array_key_exists($duration, $durations)) {
            throw ValidationException::withMessages(['ephemeralDuration' => __('Choisissez une durée proposée.')]);
        }

        $conversation = DB::transaction(function () use ($duration, $durations): Conversation {
            $conversation = Conversation::query()
                ->whereKey($this->conversation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $this->conversation = $conversation;
            $this->assertConversationAccess();
            $conversation->forceFill(['ephemeral_ttl_seconds' => $durations[$duration]])->save();

            return $conversation;
        }, attempts: 3);

        CampusGroupPrivateMessageChanged::dispatch((string) $conversation->getKey());
    }

    public function deleteMessageForEveryone(string $messageId): void
    {
        $this->assertConversationAccess();
        $mediaPath = null;

        $message = DB::transaction(function () use ($messageId, &$mediaPath): CampusGroupMessage {
            $conversation = Conversation::query()
                ->whereKey($this->conversation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $this->conversation = $conversation;
            $this->assertConversationAccess();

            $message = $conversation->messages()
                ->whereKey($messageId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((string) $message->sender_id === (string) $this->currentUser()->getKey(), 403);
            abort_if($message->deleted_for_everyone_at !== null, 410);

            $mediaPath = $message->media_path;
            $message->forceFill([
                'body' => '',
                'media_path' => null,
                'media_mime_type' => null,
                'media_size' => null,
                'is_view_once' => false,
                'deleted_for_everyone_at' => now(),
            ])->save();
            DB::table('campus_group_message_reactions')
                ->where('campus_group_message_id', $message->getKey())
                ->delete();
            $message->pollVotes()->delete();
            $message->eventResponses()->delete();

            return $message;
        }, attempts: 3);

        if (filled($mediaPath)) {
            Storage::disk('local')->delete($mediaPath);
        }

        CampusGroupPrivateMessageChanged::dispatch(
            (string) $this->conversation->getKey(),
            (string) $message->getKey(),
        );
    }

    public function messageArrived(array $event): void
    {
        if ((string) ($event['conversation_id'] ?? '') !== (string) $this->conversation->getKey()) {
            return;
        }

        $this->refreshMessages();
    }

    public function refreshMessages(): void
    {
        $this->assertConversationAccess();
        $this->markIncomingMessagesRead();
        $this->dispatch('campus-private-message-arrived');
    }

    public function render(): View
    {
        $this->conversation->refresh();
        $this->ephemeralDuration = $this->ephemeralDurationFromSeconds($this->conversation->ephemeral_ttl_seconds);
        $this->assertConversationAccess();
        $user = $this->currentUser();
        $searchTerm = trim(mb_substr($this->messageSearch, 0, 120));
        $messages = $this->conversation->messages()
            ->with(['sender.media', 'replyTo.sender'])
            ->when($searchTerm !== '', function (Builder $query) use ($searchTerm): void {
                $query->where(function (Builder $searchQuery) use ($searchTerm): void {
                    $searchQuery
                        ->where('body', 'like', '%'.$searchTerm.'%')
                        ->orWhere('media_transcript', 'like', '%'.$searchTerm.'%');
                });
            })
            ->when($this->messageSearchFilter === 'media', fn (Builder $query): Builder => $query->whereNotNull('media_path'))
            ->when($this->messageSearchFilter === 'link', fn (Builder $query): Builder => $query->where(function (Builder $linkQuery): void {
                $linkQuery->where('body', 'like', '%http://%')->orWhere('body', 'like', '%https://%');
            }))
            ->when($this->messageSearchFilter === 'participant', fn (Builder $query): Builder => $query->whereHas(
                'sender',
                fn (Builder $senderQuery): Builder => $senderQuery->where('name', 'like', '%'.$searchTerm.'%'),
            ))
            ->when($this->messageSearchFilter === 'poll', fn (Builder $query): Builder => $query->where('type', CampusGroupMessage::TYPE_POLL))
            ->when($this->messageSearchFilter === 'event', fn (Builder $query): Builder => $query->where('type', CampusGroupMessage::TYPE_EVENT))
            ->when($this->messageSearchDate !== '', fn (Builder $query): Builder => $query->whereDate('created_at', $this->messageSearchDate))
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();
        $reactionSummaries = [];
        $pollSummaries = [];
        $eventSummaries = [];

        if ($messages->isNotEmpty()) {
            $reactionSummaries = DB::table('campus_group_message_reactions')
                ->whereIn('campus_group_message_id', $messages->modelKeys())
                ->get(['campus_group_message_id', 'user_id', 'emoji'])
                ->groupBy('campus_group_message_id')
                ->map(function (SupportCollection $messageReactions) use ($user): SupportCollection {
                    return $messageReactions->groupBy('emoji')
                        ->map(function (SupportCollection $emojiReactions, string $emoji) use ($user): array {
                            return [
                                'emoji' => $emoji,
                                'count' => $emojiReactions->count(),
                                'selected' => $emojiReactions->contains(
                                    fn (object $reaction): bool => (string) $reaction->user_id === (string) $user->getKey(),
                                ),
                            ];
                        })
                        ->values();
                })
                ->all();

            $pollMessages = $messages->where('type', CampusGroupMessage::TYPE_POLL);

            if ($pollMessages->isNotEmpty()) {
                $pollVotes = CampusGroupMessagePollVote::query()
                    ->whereIn('campus_group_message_id', $pollMessages->modelKeys())
                    ->get(['campus_group_message_id', 'user_id', 'option_index'])
                    ->groupBy('campus_group_message_id');

                foreach ($pollMessages as $pollMessage) {
                    $votes = $pollVotes->get($pollMessage->getKey(), collect());
                    $optionCounts = array_fill(0, count($pollMessage->poll_options ?? []), 0);

                    foreach ($votes as $vote) {
                        if (array_key_exists($vote->option_index, $optionCounts)) {
                            $optionCounts[$vote->option_index]++;
                        }
                    }

                    $pollSummaries[(string) $pollMessage->getKey()] = [
                        'counts' => $optionCounts,
                        'total' => $votes->count(),
                        'my_votes' => $votes
                            ->where('user_id', $user->getKey())
                            ->pluck('option_index')
                            ->all(),
                        'is_closed' => $pollMessage->isPollClosed(),
                    ];
                }
            }

            $eventMessages = $messages->where('type', CampusGroupMessage::TYPE_EVENT);

            if ($eventMessages->isNotEmpty()) {
                $eventResponses = CampusGroupMessageEventResponse::query()
                    ->whereIn('campus_group_message_id', $eventMessages->modelKeys())
                    ->get(['campus_group_message_id', 'user_id', 'response'])
                    ->groupBy('campus_group_message_id');

                foreach ($eventMessages as $eventMessage) {
                    $responses = $eventResponses->get($eventMessage->getKey(), collect());

                    $eventSummaries[(string) $eventMessage->getKey()] = [
                        'counts' => [
                            'yes' => $responses->where('response', 'yes')->count(),
                            'maybe' => $responses->where('response', 'maybe')->count(),
                            'no' => $responses->where('response', 'no')->count(),
                            'waitlist' => $responses->where('response', 'waitlist')->count(),
                        ],
                        'my_response' => $responses
                            ->first(fn (object $eventResponse): bool => (string) $eventResponse->user_id === (string) $user->getKey())
                            ?->response,
                    ];
                }
            }
        }

        if ($this->messageSearchFilter === 'reaction' && $messages->isNotEmpty()) {
            $messages = $messages
                ->filter(fn (CampusGroupMessage $message): bool => isset($reactionSummaries[(string) $message->getKey()])
                    && count($reactionSummaries[(string) $message->getKey()]) > 0)
                ->values();
        }

        $replyingToMessage = $this->replyToMessageId === null
            ? null
            : $this->conversation->messages()->with('sender')->whereKey($this->replyToMessageId)->first();
        $latestIncoming = $messages
            ->where('sender_id', '!=', $user->getKey())
            ->sortByDesc('created_at')
            ->first();
        $suggestedReplies = [];

        if ($latestIncoming instanceof CampusGroupMessage) {
            $suggestedReplies = str_contains(mb_strtolower((string) $latestIncoming->body), '?')
                ? [__('Oui'), __('Je peux confirmer'), __('Je vérifie et je vous réponds')]
                : [__('Merci'), __('Bien reçu'), __('Je suis d’accord')];
        }

        return view('livewire.community.campus-group-conversation', [
            'messages' => $messages,
            'currentUser' => $user,
            'reactionSummaries' => $reactionSummaries,
            'pollSummaries' => $pollSummaries,
            'eventSummaries' => $eventSummaries,
            'eventFormats' => [
                'online' => __('En ligne'),
                'in_person' => __('En présentiel'),
                'hybrid' => __('Hybride'),
            ],
            'replyingToMessage' => $replyingToMessage,
            'suggestedReplies' => $suggestedReplies,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function persistInteractiveMessage(string $type, string $body, array $attributes, string $rateLimitField): CampusGroupMessage
    {
        $user = $this->currentUser();
        $this->assertConversationAccess();
        $rateLimitKey = 'campus-group-message:'.$this->conversation->getKey().':'.$user->getKey();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 30)) {
            throw ValidationException::withMessages([
                $rateLimitField => __('Vous envoyez des messages trop rapidement. Réessayez dans une minute.'),
            ]);
        }

        $message = DB::transaction(function () use ($attributes, $body, $type, $user): CampusGroupMessage {
            $conversation = Conversation::query()
                ->whereKey($this->conversation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $this->conversation = $conversation;
            $this->assertConversationAccess();
            $savedMessage = $conversation->messages()->create([
                ...$attributes,
                'sender_id' => $user->getKey(),
                'body' => $body,
                'type' => $type,
                'expires_at' => $conversation->ephemeral_ttl_seconds !== null
                    ? now()->addSeconds($conversation->ephemeral_ttl_seconds)
                    : null,
            ]);

            $conversation->forceFill(['last_message_at' => $savedMessage->created_at])->save();
            CampusGroupPrivateMessageSent::dispatch(
                (string) $conversation->getKey(),
                (string) $savedMessage->getKey(),
            );

            return $savedMessage;
        }, attempts: 3);

        RateLimiter::hit($rateLimitKey, 60);

        return $message;
    }

    private function ephemeralDurationFromSeconds(?int $seconds): string
    {
        return match ($seconds) {
            3600 => '1h',
            86400 => '24h',
            604800 => '7d',
            2592000 => '30d',
            default => 'off',
        };
    }

    private function saveConversationState(): void
    {
        CampusConversationState::query()->updateOrCreate(
            [
                'campus_group_conversation_id' => $this->conversation->getKey(),
                'user_id' => $this->currentUser()->getKey(),
            ],
            [
                'folder' => $this->conversationFolder,
                'notifications_enabled' => $this->notificationsEnabled,
                'presence_visible' => $this->presenceVisible,
            ],
        );
    }

    /** @return SupportCollection<int, CampusGroupMessage> */
    private function selectedMessageModels(): SupportCollection
    {
        if ($this->selectedMessageIds === []) {
            return collect();
        }

        return $this->conversation->messages()
            ->with('sender')
            ->whereKey($this->selectedMessageIds)
            ->get();
    }

    private function markSelectedMessagesRead(bool $read): void
    {
        $this->assertConversationAccess();

        if ($this->selectedMessageIds === []) {
            return;
        }

        $this->conversation->messages()
            ->whereKey($this->selectedMessageIds)
            ->update(['read_at' => $read ? now() : null, 'updated_at' => now()]);

        CampusGroupPrivateMessageChanged::dispatch((string) $this->conversation->getKey());
        $this->clearSelection();
        $this->dispatch('campus-private-selection-haptic', pattern: 'success');
    }

    private function findOrCreateConversation(): Conversation
    {
        $user = $this->currentUser();
        abort_unless((string) $this->recipient->getKey() !== (string) $user->getKey(), 404);
        abort_unless($this->recipient->is_active && $this->recipient->hasVerifiedEmail(), 403);
        abort_unless($this->group->hasActiveMember($user) && $this->group->hasActiveMember($this->recipient), 403);

        $participants = [(string) $user->getKey(), (string) $this->recipient->getKey()];
        sort($participants, SORT_STRING);

        return DB::transaction(function () use ($participants): Conversation {
            CampusGroup::query()->whereKey($this->group->getKey())->lockForUpdate()->firstOrFail();

            abort_unless(
                $this->group->hasActiveMember($this->currentUser())
                    && $this->group->hasActiveMember($this->recipient),
                403,
            );

            return Conversation::query()->firstOrCreate([
                'campus_group_id' => $this->group->getKey(),
                'participant_one_id' => $participants[0],
                'participant_two_id' => $participants[1],
            ]);
        }, attempts: 3);
    }

    private function assertConversationAccess(): void
    {
        $user = $this->currentUser();
        abort_unless((string) $this->conversation->campus_group_id === (string) $this->group->getKey(), 404);
        abort_unless($this->conversation->isAccessibleBy($user), 403);
        abort_unless($this->conversation->otherParticipant($user)?->is($this->recipient), 403);
    }

    private function markIncomingMessagesRead(): void
    {
        $this->conversation->messages()
            ->where('sender_id', '!=', $this->currentUser()->getKey())
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);
    }

    private function currentUser(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        return $user;
    }
}
