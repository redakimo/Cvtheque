@extends('layouts.app')
@section('title', 'Tableau de bord Recruteur')
@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">

    <div class="mb-8 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold">Bonjour, {{ auth()->user()->first_name ?? auth()->user()->name }} 👋</h1>
            <p class="text-gray-500">{{ $recruiter->company?->name ?? 'Aucune entreprise associée' }}</p>
        </div>
        <a href="{{ route('recruiter.offres.create') }}"
           class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium transition-colors">
            + Publier une offre
        </a>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
        @php $statCards = [
            ['label' => 'Offres actives', 'value' => $stats['active_jobs'], 'color' => 'indigo'],
            ['label' => 'Candidatures', 'value' => $stats['total_applications'], 'color' => 'blue'],
            ['label' => 'Nouvelles', 'value' => $stats['new_applications'], 'color' => 'green'],
            ['label' => 'Entretiens', 'value' => $stats['interviews_scheduled'], 'color' => 'purple'],
            ['label' => 'Favoris', 'value' => $stats['saved_candidates'], 'color' => 'pink'],
        ]; @endphp
        @foreach($statCards as $card)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 text-center">
            <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $card['value'] }}</div>
            <div class="text-xs text-gray-500 mt-1">{{ $card['label'] }}</div>
        </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Nouvelles candidatures -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="p-5 border-b border-gray-200 dark:border-gray-700 flex justify-between">
                <h2 class="font-semibold">Nouvelles candidatures</h2>
                <a href="{{ route('recruiter.applications.index') }}" class="text-sm text-indigo-600 hover:underline">Tout voir</a>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($recentApplications as $app)
                <a href="{{ route('recruiter.applications.show', $app) }}" class="flex items-center gap-3 p-4 hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors">
                    <img src="{{ $app->candidate->user->avatar_url }}" alt="" class="w-9 h-9 rounded-full object-cover flex-shrink-0">
                    <div class="flex-1 min-w-0">
                        <div class="font-medium text-sm truncate">{{ $app->candidate->user->full_name }}</div>
                        <div class="text-xs text-gray-500 truncate">{{ $app->jobOffer->title }}</div>
                    </div>
                    <div class="text-right flex-shrink-0">
                        @if($app->matching_score !== null)
                            <div class="text-sm font-bold text-indigo-600">{{ $app->matching_score }}%</div>
                        @endif
                        <div class="text-xs text-gray-400">{{ $app->created_at->diffForHumans() }}</div>
                    </div>
                </a>
                @empty
                <div class="p-6 text-center text-sm text-gray-500">Aucune candidature récente.</div>
                @endforelse
            </div>
        </div>

        <!-- Mes offres -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="p-5 border-b border-gray-200 dark:border-gray-700 flex justify-between">
                <h2 class="font-semibold">Mes offres</h2>
                <a href="{{ route('recruiter.offres.index') }}" class="text-sm text-indigo-600 hover:underline">Tout voir</a>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($recentJobs as $job)
                <a href="{{ route('recruiter.offres.show', $job) }}" class="flex items-center justify-between p-4 hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors">
                    <div>
                        <div class="font-medium text-sm">{{ $job->title }}</div>
                        <div class="text-xs text-gray-500 mt-0.5">{{ $job->applications->count() }} candidature{{ $job->applications->count() > 1 ? 's' : '' }}</div>
                    </div>
                    @php $statusColor = ['published' => 'text-green-600', 'draft' => 'text-gray-500', 'expired' => 'text-red-500', 'archived' => 'text-gray-400']; @endphp
                    <span class="text-xs font-medium {{ $statusColor[$job->status] ?? 'text-gray-500' }}">
                        {{ ucfirst($job->status) }}
                    </span>
                </a>
                @empty
                <div class="p-6 text-center text-sm text-gray-500">
                    Aucune offre.
                    <a href="{{ route('recruiter.offres.create') }}" class="text-indigo-600 hover:underline ml-1">Créer une offre</a>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    @if($avgProcessingTime)
    <div class="mt-4 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 rounded-xl p-4">
        <p class="text-sm text-indigo-700 dark:text-indigo-400">
            ⏱ Temps moyen de traitement des candidatures : <strong>{{ $avgProcessingTime }} jour{{ $avgProcessingTime > 1 ? 's' : '' }}</strong>
        </p>
    </div>
    @endif
</div>
@endsection
