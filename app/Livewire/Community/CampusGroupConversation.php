<?php

namespace App\Livewire\Community;

use App\Events\CampusGroupPrivateMessageSent;
use App\Models\CampusGroup;
use App\Models\CampusGroupConversation as Conversation;
use App\Models\CampusGroupMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
        ];
    }

    public function sendMessage(): void
    {
        $user = $this->currentUser();
        $this->assertConversationAccess();

        $validated = $this->validate([
            'messageBody' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);
        $body = trim((string) ($validated['messageBody'] ?? ''));

        if ($body === '' && ! $this->attachment instanceof TemporaryUploadedFile) {
            throw ValidationException::withMessages(['messageBody' => __('Écrivez un message ou joignez une image avant de l’envoyer.')]);
        }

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
            $message = DB::transaction(function () use ($body, $mediaPath, $mediaMimeType, $mediaSize, $user): CampusGroupMessage {
                $lockedConversation = Conversation::query()
                    ->whereKey($this->conversation->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->conversation = $lockedConversation;
                $this->assertConversationAccess();

                $savedMessage = $lockedConversation->messages()->create([
                    'sender_id' => $user->getKey(),
                    'body' => $body,
                    'media_path' => $mediaPath,
                    'media_mime_type' => $mediaMimeType,
                    'media_size' => $mediaSize,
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

        $this->reset('messageBody', 'attachment');
        $this->dispatch('campus-private-message-sent', messageId: (string) $message->getKey());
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
        $this->assertConversationAccess();
        $user = $this->currentUser();
        $messages = $this->conversation->messages()
            ->with('sender.media')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        return view('livewire.community.campus-group-conversation', [
            'messages' => $messages,
            'currentUser' => $user,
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
