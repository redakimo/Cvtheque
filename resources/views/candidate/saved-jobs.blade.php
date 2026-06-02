@extends('layouts.app')
@section('title', 'Offres sauvegardées')
@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Offres sauvegardées</h1>
    <div class="space-y-4">
        @forelse($savedJobs as $job)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 flex justify-between items-center">
            <div>
                <h2 class="font-semibold">{{ $job->title }}</h2>
                <p class="text-sm text-gray-500">{{ $job->company->name }} • {{ $job->city }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ strtoupper($job->contract_type) }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('jobs.show', $job) }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm rounded-lg transition-colors">Voir</a>
                <form action="{{ route('candidate.jobs.save', $job) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-2 border border-red-300 text-red-500 hover:bg-red-50 text-sm rounded-lg transition-colors">Retirer</button>
                </form>
            </div>
        </div>
        @empty
        <div class="text-center py-12 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="text-4xl mb-3">🔖</div>
            <p class="text-gray-500">Aucune offre sauvegardée.</p>
            <a href="{{ route('jobs.index') }}" class="text-indigo-600 hover:underline text-sm mt-2 inline-block">Découvrir les offres</a>
        </div>
        @endforelse
    </div>
    <div class="mt-6">{{ $savedJobs->links() }}</div>
</div>
@endsection
