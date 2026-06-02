<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $conversations = $user->conversations()
            ->with(['participants', 'lastMessage'])
            ->orderByDesc('last_message_at')
            ->get();

        return view('messages.index', compact('conversations'));
    }

    public function show(Conversation $conversation): View
    {
        $this->authorizeConversationAccess($conversation);

        $messages = $conversation->messages()
            ->with('sender')
            ->latest()
            ->paginate(50);

        // Mark as read
        $conversation->participants()
            ->where('user_id', auth()->id())
            ->update(['last_read_at' => now()]);

        return view('messages.show', compact('conversation', 'messages'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'recipient_id' => 'required|exists:users,id',
            'message' => 'required|string|max:5000',
            'subject' => 'nullable|string|max:200',
        ]);

        $recipientId = $request->recipient_id;
        $userId = auth()->id();

        // Check existing conversation
        $conversation = Conversation::whereHas('participants', fn ($q) => $q->where('user_id', $userId))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $recipientId))
            ->where('type', 'direct')
            ->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'type' => 'direct',
                'subject' => $request->subject,
                'last_message_at' => now(),
            ]);
            $conversation->participants()->attach([$userId, $recipientId]);
        }

        $message = $this->sendMessage($conversation, $request->message);

        return redirect()->route('messages.show', $conversation);
    }

    public function send(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeConversationAccess($conversation);

        $request->validate(['body' => 'required|string|max:5000']);

        $message = $this->sendMessage($conversation, $request->body);

        return response()->json([
            'message' => $message->load('sender'),
            'status' => 'sent',
        ]);
    }

    public function sendAttachment(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeConversationAccess($conversation);

        $request->validate([
            'attachment' => 'required|file|max:10240|mimes:pdf,doc,docx,jpg,jpeg,png,webp',
        ]);

        $file = $request->file('attachment');
        $path = $file->store("conversations/{$conversation->id}", 'minio');

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => auth()->id(),
            'body' => $file->getClientOriginalName(),
            'type' => 'file',
            'attachment_path' => $path,
            'attachment_name' => $file->getClientOriginalName(),
            'attachment_mime' => $file->getMimeType(),
        ]);

        $conversation->update(['last_message_at' => now()]);
        broadcast(new MessageSent($message))->toOthers();

        return response()->json(['message' => $message->load('sender'), 'status' => 'sent']);
    }

    private function sendMessage(Conversation $conversation, string $body): Message
    {
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => auth()->id(),
            'body' => $body,
            'type' => 'text',
        ]);

        $conversation->update(['last_message_at' => now()]);
        broadcast(new MessageSent($message))->toOthers();

        return $message;
    }

    private function authorizeConversationAccess(Conversation $conversation): void
    {
        abort_unless(
            $conversation->participants()->where('user_id', auth()->id())->exists(),
            403
        );
    }
}
