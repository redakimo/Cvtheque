@extends('layouts.app')
@section('title', __('api_tokens.title'))

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold">{{ __('api_tokens.title') }}</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('api_tokens.intro') }}</p>

    @if($newToken)
        <div class="mt-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg text-sm space-y-2">
            <p class="font-medium text-green-800 dark:text-green-300">{{ __('api_tokens.copy_now') }}</p>
            <code class="block p-2 bg-white dark:bg-gray-900 rounded break-all select-all">{{ $newToken }}</code>
            <p class="text-gray-600 dark:text-gray-300">{{ __('api_tokens.usage') }}</p>
            <pre class="p-2 bg-white dark:bg-gray-900 rounded overflow-x-auto text-xs">SAW_API_URL={{ url('/api/v1/skill') }}
SAW_API_TOKEN=…</pre>
        </div>
    @endif

    <form method="POST" action="{{ route('account.api-tokens.store') }}" class="mt-6 flex flex-col sm:flex-row gap-2">
        @csrf
        <input type="text" name="name" value="{{ old('name') }}" maxlength="60" required placeholder="{{ __('api_tokens.name_placeholder') }}" aria-label="{{ __('api_tokens.name') }}"
               class="flex-1 px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
        <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium transition-colors">{{ __('api_tokens.create') }}</button>
    </form>
    @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

    <ul class="mt-6 divide-y divide-gray-200 dark:divide-gray-700 border border-gray-200 dark:border-gray-700 rounded-lg">
        @forelse($tokens as $token)
            <li class="p-4 flex items-center justify-between gap-4">
                <div class="text-sm">
                    <p class="font-medium">{{ $token->name }}</p>
                    <p class="text-gray-500 dark:text-gray-400">
                        {{ $token->last_used_at ? __('api_tokens.last_used', ['date' => $token->last_used_at->diffForHumans()]) : __('api_tokens.never_used') }}
                        @if($token->expires_at) · {{ __('api_tokens.expires', ['date' => $token->expires_at->format('d/m/Y')]) }}@endif
                    </p>
                </div>
                <form method="POST" action="{{ route('account.api-tokens.destroy', $token->id) }}" onsubmit="return confirm(@js(__('api_tokens.revoke_confirm')))">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-sm text-red-600 hover:underline">{{ __('api_tokens.revoke') }}</button>
                </form>
            </li>
        @empty
            <li class="p-4 text-sm text-gray-500 dark:text-gray-400">{{ __('api_tokens.none') }}</li>
        @endforelse
    </ul>
</div>
@endsection
