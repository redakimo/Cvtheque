@extends('layouts.app')
@section('title', 'Candidature - ' . $application->jobOffer->title)
@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <a href="{{ route('candidate.applications.index') }}" class="text-sm text-indigo-600 hover:underline mb-4 inline-block">← Retour aux candidatures</a>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 mb-4">
        <h1 class="text-xl font-bold mb-1">{{ $application->jobOffer->title }}</h1>
        <p class="text-gray-600 dark:text-gray-400">{{ $application->jobOffer->company->name }}</p>

        <div class="flex items-center gap-3 mt-4">
            <span class="px-3 py-1 rounded-full text-sm font-medium bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400">
                {{ \App\Models\Application::STATUSES[$application->status] ?? $application->status }}
            </span>
            @if($application->matching_score !== null)
                <span class="text-sm text-gray-500">{{ __('matching.score') }} : <strong>{{ $application->matching_score }}/100</strong></span>
            @endif
        </div>
    </div>

    <x-matching-report class="mb-4"
        :score="$application->matching_score"
        :details="$application->matching_details"
        :hide-salary="! $application->jobOffer->salary_visible" />

    <!-- Historique des statuts -->
    @if($application->statusHistory->count())
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="font-semibold mb-4">Historique</h2>
        <div class="space-y-3">
            @foreach($application->statusHistory->sortByDesc('created_at') as $history)
            <div class="flex items-start gap-3 text-sm">
                <div class="w-2 h-2 rounded-full bg-indigo-400 mt-1.5 flex-shrink-0"></div>
                <div>
                    <span class="font-medium">{{ \App\Models\Application::STATUSES[$history->to_status] ?? $history->to_status }}</span>
                    @if($history->comment) <span class="text-gray-500"> — {{ $history->comment }}</span> @endif
                    <div class="text-xs text-gray-400 mt-0.5">{{ $history->created_at->format('d/m/Y à H:i') }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
@endsection
