@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<div class="max-w-2xl mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Notifications</h1>
        @if(auth()->user()->unreadNotifications->count())
        <form action="{{ route('notifications.read.all') }}" method="POST">
            @csrf
            <button class="text-sm text-indigo-600 hover:underline">Tout marquer comme lu</button>
        </form>
        @endif
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
        @forelse($notifications as $notif)
        <div class="flex gap-3 p-4 {{ is_null($notif->read_at) ? 'bg-indigo-50 dark:bg-indigo-900/10' : '' }}">
            <div class="w-2 h-2 rounded-full mt-2 flex-shrink-0 {{ is_null($notif->read_at) ? 'bg-indigo-500' : 'bg-gray-300' }}"></div>
            <div class="flex-1">
                <p class="text-sm">{{ $notif->data['job_title'] ?? $notif->data['candidate_name'] ?? 'Notification' }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $notif->created_at->diffForHumans() }}</p>
            </div>
            @if(is_null($notif->read_at))
            <form action="{{ route('notifications.read', $notif->id) }}" method="POST">
                @csrf
                <button type="submit" class="text-xs text-indigo-600 hover:underline flex-shrink-0">Lu</button>
            </form>
            @endif
        </div>
        @empty
        <div class="p-12 text-center text-gray-500">
            <div class="text-4xl mb-3">🔔</div>
            <p>Aucune notification.</p>
        </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection
