<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index(): JsonResponse
    {
        $conversations = auth()->user()->conversations()
            ->with(['participants', 'lastMessage'])
            ->orderByDesc('last_message_at')
            ->paginate(20);
        return response()->json($conversations);
    }

    public function sendMessage(Request $request, Conversation $conversation): JsonResponse
    {
        abort_unless($conversation->participants()->where('user_id', auth()->id())->exists(), 403);
        $request->validate(['body' => 'required|string|max:5000']);

        $message = $conversation->messages()->create([
            'sender_id' => auth()->id(),
            'body' => $request->body,
            'type' => 'text',
        ]);
        $conversation->update(['last_message_at' => now()]);

        return response()->json($message->load('sender'), 201);
    }
}
