<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversation.{conversationId}', function ($user, int $conversationId) {
    $conversation = Conversation::find($conversationId);
    if ($conversation && $conversation->participants()->where('user_id', $user->id)->exists()) {
        return ['id' => $user->id, 'name' => $user->full_name, 'avatar' => $user->avatar_url];
    }
    return false;
});

Broadcast::channel('user.{userId}', function ($user, int $userId) {
    return $user->id === $userId;
});
