@extends('layouts.app')
@php
    $prefix = $audience === 'recruiter' ? 'recruiter' : 'candidate';
    $transcript = $conversation->transcript;
    $left = max(0, $maxQuestions - $conversation->questionCount());
@endphp
@section('title', $conversation->title)

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex flex-col lg:flex-row gap-8">
    @include('assistant._sidebar')

    <div class="flex-1 min-w-0">
        <div class="flex items-start justify-between gap-4">
            <div>
                <a href="{{ route($prefix.'.assistant.index') }}" class="text-sm text-indigo-600 hover:underline">← {{ __('assistant.back') }}</a>
                <h1 class="text-xl font-bold mt-1">{{ $conversation->title }}</h1>
            </div>
            <form method="POST" action="{{ route($prefix.'.assistant.destroy', $conversation) }}"
                  onsubmit="return confirm(@js(__('assistant.delete_confirm')))">
                @csrf @method('DELETE')
                <button type="submit" class="text-sm text-red-600 hover:underline">{{ __('assistant.delete') }}</button>
            </form>
        </div>

        <div class="mt-6 space-y-4">
            @foreach($transcript as $entry)
                @if($entry['role'] === 'user')
                    <div class="flex justify-end">
                        <div class="max-w-[85%] px-4 py-3 bg-indigo-600 text-white rounded-2xl rounded-br-sm text-sm whitespace-pre-line">{{ $entry['text'] }}</div>
                    </div>
                @else
                    <div class="max-w-[95%] px-5 py-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl rounded-bl-sm text-sm">
                        <div class="assistant-md">{!! \App\Http\Controllers\AssistantController::render($entry['text']) !!}</div>
                        @if(! empty($entry['tools']))
                            <p class="mt-3 text-xs text-gray-400">
                                {{ __('assistant.consulted', ['tools' => collect($entry['tools'])->map(fn ($t) => __('assistant.tools.'.$t))->implode(', ')]) }}
                            </p>
                        @endif
                    </div>
                @endif
            @endforeach

            @if($conversation->isProcessing())
                <div class="flex items-center gap-3 text-sm text-gray-500 dark:text-gray-400"
                     x-data="{ poll() { fetch(@js(route($prefix.'.assistant.status', $conversation)), { headers: { 'Accept': 'application/json' } })
                         .then(r => r.json()).then(d => { if (d.status !== 'processing') window.location.reload() }) } }"
                     x-init="setInterval(() => poll(), 3000)">
                    <svg class="animate-spin h-4 w-4 text-indigo-600" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                    {{ __('assistant.thinking') }}
                </div>
            @elseif($conversation->status === 'failed')
                <div class="p-4 bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-300 rounded-lg text-sm flex items-center justify-between gap-4">
                    <span>{{ $conversation->error ?: __('assistant.errors.generic') }}</span>
                    @if($available)
                        <form method="POST" action="{{ route($prefix.'.assistant.retry', $conversation) }}">
                            @csrf
                            <button type="submit" class="shrink-0 px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">{{ __('assistant.retry') }}</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        @if($available && ! $conversation->isProcessing())
            <form method="POST" action="{{ route($prefix.'.assistant.message', $conversation) }}" class="mt-6">
                @csrf
                @if($left > 0)
                    <textarea name="message" rows="3" maxlength="2000" required placeholder="{{ __('assistant.placeholder') }}"
                              class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">{{ old('message') }}</textarea>
                @endif
                @error('message')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                <div class="mt-2 flex items-center justify-between gap-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $left > 0 ? __('assistant.questions_left', ['count' => $left]) : __('assistant.limit_reached') }}
                        {{ __('assistant.disclaimer') }}
                    </p>
                    @if($left > 0)
                        <button type="submit" class="shrink-0 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium transition-colors">{{ __('assistant.send') }}</button>
                    @endif
                </div>
            </form>
        @elseif(! $available)
            <div class="mt-6 p-4 bg-amber-50 dark:bg-amber-900/20 text-amber-800 dark:text-amber-300 rounded-lg text-sm">{{ __('assistant.disabled') }}</div>
        @endif
    </div>
</div>
@endsection
