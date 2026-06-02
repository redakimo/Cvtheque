@extends('layouts.app')
@section('title', 'Conversation')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8" x-data="chat({{ $conversation->id }})" x-init="init()">
    @php $other = $conversation->participants->where('id', '!=', auth()->id())->first(); @endphp

    <!-- Header -->
    <div class="flex items-center gap-3 mb-4">
        <a href="{{ route('messages.index') }}" class="text-gray-500 hover:text-indigo-600 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <img src="{{ $other?->avatar_url }}" alt="" class="w-10 h-10 rounded-full object-cover">
        <div>
            <div class="font-semibold">{{ $other?->full_name ?? 'Utilisateur' }}</div>
            <div class="text-xs text-green-500">En ligne</div>
        </div>
    </div>

    <!-- Messages -->
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 flex flex-col" style="height: 500px">
        <div id="messages-container" class="flex-1 overflow-y-auto p-4 space-y-3">
            @foreach($messages->reverse() as $message)
            @php $isOwn = $message->sender_id === auth()->id(); @endphp
            <div class="flex {{ $isOwn ? 'justify-end' : 'justify-start' }}">
                <div class="max-w-xs lg:max-w-md">
                    @if(!$isOwn)
                        <div class="text-xs text-gray-500 mb-1">{{ $message->sender->first_name }}</div>
                    @endif
                    <div class="{{ $isOwn ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-100' }} rounded-2xl px-4 py-2.5 text-sm">
                        {{ $message->body }}
                    </div>
                    <div class="text-xs text-gray-400 mt-1 {{ $isOwn ? 'text-right' : '' }}">{{ $message->created_at->format('H:i') }}</div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Composer -->
        <div class="border-t border-gray-200 dark:border-gray-700 p-4">
            <form @submit.prevent="sendMessage" class="flex gap-2">
                @csrf
                <input type="text" x-model="newMessage" placeholder="Écrire un message..."
                       class="flex-1 px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none">
                <button type="submit" :disabled="!newMessage.trim()"
                        class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-40 text-white rounded-xl font-medium text-sm transition-colors">
                    Envoyer
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function chat(conversationId) {
    return {
        newMessage: '',
        messages: [],
        init() {
            this.$el.querySelector('#messages-container').scrollTop = 999999;
            if (window.Echo) {
                window.Echo.join(`conversation.${conversationId}`)
                    .listen('.message.sent', (data) => {
                        this.appendMessage(data);
                    });
            }
        },
        async sendMessage() {
            if (!this.newMessage.trim()) return;
            const body = this.newMessage;
            this.newMessage = '';
            try {
                const res = await fetch(`/messages/${conversationId}/envoyer`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ body }),
                });
                const data = await res.json();
                this.appendMessage(data.message);
            } catch(e) { console.error(e); }
        },
        appendMessage(msg) {
            const container = document.getElementById('messages-container');
            const isOwn = msg.sender?.id === {{ auth()->id() }};
            const div = document.createElement('div');
            div.className = `flex ${isOwn ? 'justify-end' : 'justify-start'}`;
            div.innerHTML = `
                <div class="max-w-xs lg:max-w-md">
                    <div class="${isOwn ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-100'} rounded-2xl px-4 py-2.5 text-sm">
                        ${msg.body}
                    </div>
                </div>`;
            container.appendChild(div);
            container.scrollTop = container.scrollHeight;
        }
    }
}
</script>
@endpush
@endsection
