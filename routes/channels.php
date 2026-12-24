<?php

use App\Models\CampusGroupConversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, string $id): bool {
    return $user->is_active && hash_equals((string) $user->getKey(), $id);
});

Broadcast::channel('campus-group-conversations.{conversationId}', function (User $user, string $conversationId): bool {
    $conversation = CampusGroupConversation::query()
        ->with(['group', 'participantOne', 'participantTwo'])
        ->find($conversationId);

    return $conversation?->isAccessibleBy($user) ?? false;
});
