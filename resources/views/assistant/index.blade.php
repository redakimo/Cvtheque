@extends('layouts.app')
@php($prefix = $audience === 'recruiter' ? 'recruiter' : 'candidate')
@section('title', __('assistant.title.'.$audience))

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex flex-col lg:flex-row gap-8">
    @include('assistant._sidebar')

    <div class="flex-1 min-w-0">
        <h1 class="text-2xl font-bold">{{ __('assistant.title.'.$audience) }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('assistant.intro.'.$audience) }}</p>

        @if(! $available)
            <div class="mt-6 p-4 bg-amber-50 dark:bg-amber-900/20 text-amber-800 dark:text-amber-300 rounded-lg text-sm">
                {{ __('assistant.disabled') }}
            </div>
        @else
            <form method="POST" action="{{ route($prefix.'.assistant.store') }}" class="mt-6 space-y-4"
                  x-data="{ message: @js(old('message', '')) }">
                @csrf

                <div class="grid sm:grid-cols-2 gap-2">
                    @foreach(__('assistant.starters.'.$audience) as $starter)
                        <button type="button" @click="message = @js($starter); $refs.message.focus()"
                                class="text-left p-3 text-sm border border-gray-200 dark:border-gray-700 rounded-lg hover:border-indigo-400 hover:bg-indigo-50/50 dark:hover:bg-indigo-900/20 transition-colors">
                            {{ $starter }}
                        </button>
                    @endforeach
                </div>

                <div>
                    <textarea name="message" x-ref="message" x-model="message" rows="4" maxlength="2000" required
                              placeholder="{{ __('assistant.placeholder') }}"
                              class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none"></textarea>
                    @error('message')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="p-4 bg-gray-50 dark:bg-gray-800 rounded-lg text-sm space-y-3">
                    <p class="text-gray-600 dark:text-gray-300">{{ __('assistant.privacy.'.$audience, ['days' => config('services.anthropic.assistant.retention_days', 30)]) }}</p>
                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" name="consent" value="1" class="mt-0.5 rounded text-indigo-600" @checked(old('consent'))>
                        <span>{{ __('assistant.consent') }}</span>
                    </label>
                    @error('consent')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center justify-between gap-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('assistant.disclaimer') }}</p>
                    <button type="submit" class="shrink-0 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium transition-colors">
                        {{ __('assistant.start') }}
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection
