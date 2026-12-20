@extends('layouts.app')
@section('title', __('external_jobs.title'))

@push('head')
    {{-- Offres de tiers : ni indexation ni données structurées (conditions des sources) --}}
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold">{{ __('external_jobs.title') }}</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('external_jobs.intro') }}</p>

    <form method="GET" action="{{ route('candidate.external-jobs.index') }}" class="mt-5 flex flex-col sm:flex-row gap-2">
        <input type="text" name="q" value="{{ $keywords }}" maxlength="100" placeholder="{{ __('external_jobs.keywords') }}"
               class="flex-1 px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
        <input type="text" name="lieu" value="{{ $location }}" maxlength="100" placeholder="{{ __('external_jobs.location') }}"
               class="sm:w-56 px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
        <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium transition-colors">
            {{ __('external_jobs.search') }}
        </button>
    </form>

    @foreach($sourceErrors as $source)
        <div class="mt-4 p-3 bg-amber-50 dark:bg-amber-900/20 text-amber-800 dark:text-amber-300 rounded-lg text-sm">
            {{ __('external_jobs.source_error', ['source' => __('external_jobs.sources.'.$source)]) }}
        </div>
    @endforeach

    @if(empty($sources))
        <div class="mt-6 p-6 text-center text-sm text-gray-500 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            {{ __('external_jobs.no_sources') }}
        </div>
    @else
        <p class="mt-6 mb-3 text-sm text-gray-500">
            {{ $searched ? __('external_jobs.results', ['count' => $jobs->total()]) : __('external_jobs.latest') }}
        </p>

        <div class="space-y-4">
            @forelse($jobs as $job)
                @php
                    $cmp = $comparisons[$job->id];
                    $total = count($job->skill_keys ?? []);
                    $hits = count($cmp['matched']) + count($cmp['implied']);
                @endphp
                <article class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 class="font-semibold">{{ $job->title }}</h2>
                            <p class="text-sm text-gray-500">
                                {{ $job->company ?? '—' }}
                                @if($job->location) • {{ $job->location }} @endif
                                @if($job->remote) • <span class="text-emerald-600">{{ __('external_jobs.remote') }}</span> @endif
                            </p>
                            <p class="text-xs text-gray-400 mt-1">
                                {{ __('external_jobs.via', ['source' => $job->sourceLabel()]) }}
                                @if($job->published_at) • {{ __('external_jobs.published', ['date' => $job->published_at->format('d/m/Y')]) }} @endif
                                @if($job->contract_type) • {{ str_replace('_', ' ', $job->contract_type) }} @endif
                                @if($job->salary) • {{ $job->salary }} @endif
                            </p>
                        </div>
                        <a href="{{ $job->url }}" target="_blank" rel="noopener noreferrer nofollow"
                           class="shrink-0 px-3 py-1.5 text-xs bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg transition-colors">
                            {{ __('external_jobs.view', ['source' => $job->sourceLabel()]) }} ↗
                        </a>
                    </div>

                    @if($job->excerpt)
                        <p class="mt-3 text-sm text-gray-600 dark:text-gray-300 line-clamp-3">{{ $job->excerpt }}</p>
                    @endif

                    <div class="mt-3 text-xs">
                        @if($total === 0)
                            <p class="text-gray-400">{{ __('external_jobs.skills_none') }}</p>
                        @else
                            <p class="text-gray-500" title="{{ __('external_jobs.skills_hint') }}">
                                {{ __('external_jobs.skills_in_ad') }} — {{ __('external_jobs.skills_summary', ['matched' => $hits, 'total' => $total]) }}
                            </p>
                            <div class="flex flex-wrap gap-1 mt-1">
                                @foreach($cmp['matched'] as $name)
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">{{ $name }}</span>
                                @endforeach
                                @foreach($cmp['implied'] as $item)
                                    <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300" title="{{ __('matching.skills.implied_hint') }}">{{ __('matching.skills.implied_via', $item) }}</span>
                                @endforeach
                                @foreach($cmp['missing'] as $name)
                                    <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300" title="{{ __('external_jobs.missing') }}">{{ $name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="p-6 text-center text-sm text-gray-500 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                    {{ __('external_jobs.empty') }}
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $jobs->links() }}</div>
    @endif
</div>
@endsection
