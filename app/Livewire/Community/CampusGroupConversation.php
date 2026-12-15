<?php

namespace App\Livewire\Community;

use App\Events\CampusGroupPrivateMessageChanged;
use App\Events\CampusGroupPrivateMessageSent;
use App\Models\CampusGroup;
use App\Models\CampusGroupConversation as Conversation;
use App\Models\CampusGroupMessage;
use App\Models\User;
use App\Services\WebRiskUrlReputation;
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
        $this->markIncomingMessagesRead();
    }

    /** @return array<string, string> */
    public function getListeners(): array
    {
        return [
            'echo-private:campus-group-conversations.'.$this->conversation->getKey().',CampusGroupPrivateMessageSent' => 'messageArrived',
            'echo-private:campus-group-conversations.'.$this->conversation->getKey().',CampusGroupPrivateMessageChanged' => 'messageArrived',
        ];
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
            'attachment' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);
        $body = trim((string) ($validated['messageBody'] ?? ''));

        if ($body === '' && ! $this->attachment instanceof TemporaryUploadedFile) {
            throw ValidationException::withMessages(['messageBody' => __('Écrivez un message ou joignez une image avant de l’envoyer.')]);
        }

        if ($this->attachmentViewOnce && ! $this->attachment instanceof TemporaryUploadedFile) {
            throw ValidationException::withMessages(['attachment' => __('Ajoutez une image pour activer la vue unique.')]);
        }

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(['messageBody' => $body]);

        $isViewOnce = $this->attachmentViewOnce;
        $replyToMessageId = $this->replyToMessageId;

        $mediaPath = null;
        $mediaMimeType = null;
        $mediaSize = null;

        if ($this->attachment instanceof TemporaryUploadedFile) {
            $mediaPath = $this->attachment->store('campus/group-messages/'.$this->conversation->getKey(), 'local');
            $mediaMimeType = $this->attachment->getMimeType();
            $mediaSize = $this->attachment->getSize();

            if (! is_string($mediaPath) || $mediaPath === '') {
                throw ValidationException::withMessages(['attachment' => __('L’image n’a pas pu être enregistrée. Réessayez.')]);
            }
        }

        try {
            $message = DB::transaction(function () use ($body, $mediaPath, $mediaMimeType, $mediaSize, $isViewOnce, $replyToMessageId, $user): CampusGroupMessage {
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

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(['messageBody' => $body]);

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
        $this->assertConversationAccess();
        $user = $this->currentUser();
        $messages = $this->conversation->messages()
            ->with(['sender.media', 'replyTo.sender'])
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
        }

        $replyingToMessage = $this->replyToMessageId === null
            ? null
            : $this->conversation->messages()->with('sender')->whereKey($this->replyToMessageId)->first();

        return view('livewire.community.campus-group-conversation', [
            'messages' => $messages,
            'currentUser' => $user,
            'reactionSummaries' => $reactionSummaries,
            'replyingToMessage' => $replyingToMessage,
            'selectedEphemeralDuration' => match ($this->conversation->ephemeral_ttl_seconds) {
                3600 => '1h',
                86400 => '24h',
                604800 => '7d',
                2592000 => '30d',
                default => 'off',
            },
        ]);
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
