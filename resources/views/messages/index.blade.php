@extends('layouts.app')
@section('title', 'Messages')
@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Messagerie</h1>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        @forelse($conversations as $conversation)
        @php
            $other = $conversation->participants->where('id', '!=', auth()->id())->first();
            $unread = $conversation->getUnreadCountForUser(auth()->id());
        @endphp
        <a href="{{ route('messages.show', $conversation) }}"
           class="flex items-center gap-4 p-4 hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors border-b border-gray-100 dark:border-gray-700 last:border-0 {{ $unread > 0 ? 'bg-indigo-50 dark:bg-indigo-900/10' : '' }}">
            <img src="{{ $other?->avatar_url }}" alt="" class="w-12 h-12 rounded-full object-cover flex-shrink-0">
            <div class="flex-1 min-w-0">
                <div class="flex justify-between items-baseline">
                    <span class="font-semibold text-sm {{ $unread > 0 ? 'text-gray-900 dark:text-white' : 'text-gray-700 dark:text-gray-300' }}">
                        {{ $other?->full_name ?? 'Utilisateur' }}
                    </span>
                    <span class="text-xs text-gray-400 flex-shrink-0 ml-2">{{ $conversation->last_message_at?->diffForHumans() }}</span>
                </div>
                @if($conversation->lastMessage)
                    <p class="text-sm text-gray-500 truncate mt-0.5">{{ $conversation->lastMessage->body }}</p>
                @endif
            </div>
            @if($unread > 0)
                <span class="bg-indigo-600 text-white text-xs w-5 h-5 rounded-full flex items-center justify-center flex-shrink-0">{{ $unread }}</span>
            @endif
        </a>
        @empty
        <div class="p-12 text-center text-gray-500">
            <div class="text-4xl mb-3">💬</div>
            <p>Aucune conversation pour le moment.</p>
        </div>
        @endforelse
    </div>
</div>
@endsection
