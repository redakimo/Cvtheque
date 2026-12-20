{{-- Liste des conversations de l'utilisateur pour ce public --}}
<aside class="lg:w-64 shrink-0">
    <a href="{{ route($prefix.'.assistant.index') }}"
       class="block w-full text-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition-colors">
        {{ __('assistant.new') }}
    </a>
    <h2 class="mt-6 mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('assistant.history') }}</h2>
    <ul class="space-y-1">
        @forelse($conversations as $item)
            <li>
                <a href="{{ route($prefix.'.assistant.show', $item) }}"
                   class="block px-3 py-2 rounded-lg text-sm truncate {{ isset($conversation) && $conversation->is($item) ? 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300' : 'hover:bg-gray-100 dark:hover:bg-gray-800' }}">
                    {{ $item->title }}
                    <span class="block text-xs text-gray-400">{{ $item->last_message_at?->diffForHumans() }}</span>
                </a>
            </li>
        @empty
            <li class="text-sm text-gray-500 dark:text-gray-400">{{ __('assistant.empty_history') }}</li>
        @endforelse
    </ul>
</aside>
