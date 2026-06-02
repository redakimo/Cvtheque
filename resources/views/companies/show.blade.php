@extends('layouts.app')
@section('title', $company->name)
@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">
    <!-- Hero entreprise -->
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 mb-6">
        <div class="flex items-center gap-5">
            <div class="w-20 h-20 rounded-xl overflow-hidden bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center flex-shrink-0">
                @if($company->logo)
                    <img src="{{ $company->logo_url }}" alt="" class="w-full h-full object-cover">
                @else
                    <span class="text-indigo-700 font-bold text-2xl">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                @endif
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-bold">{{ $company->name }}</h1>
                    @if($company->is_verified)
                        <span class="text-blue-500" title="Entreprise vérifiée">✓</span>
                    @endif
                </div>
                <div class="text-gray-500 text-sm mt-1 flex flex-wrap gap-3">
                    @if($company->industry)<span>{{ $company->industry }}</span>@endif
                    @if($company->size)<span>{{ $company->size }} employés</span>@endif
                    @if($company->city)<span>📍 {{ $company->city }}</span>@endif
                    @if($company->website)<a href="{{ $company->website }}" target="_blank" class="text-indigo-600 hover:underline">🌐 Site web</a>@endif
                </div>
            </div>
        </div>

        @if($company->description)
        <p class="text-gray-600 dark:text-gray-400 mt-4 text-sm">{{ $company->description }}</p>
        @endif
    </div>

    <!-- Offres actives -->
    <h2 class="text-xl font-semibold mb-4">Offres d'emploi ({{ $activeJobs->total() }})</h2>
    <div class="space-y-4">
        @forelse($activeJobs as $job)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start">
                <div>
                    <h3 class="font-semibold hover:text-indigo-600">
                        <a href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a>
                    </h3>
                    <div class="text-sm text-gray-500 mt-1">
                        {{ strtoupper($job->contract_type) }} • {{ $job->city }}
                        @if($job->remote) • 🌐 Télétravail @endif
                    </div>
                </div>
                <a href="{{ route('jobs.show', $job) }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm rounded-lg transition-colors">
                    Voir
                </a>
            </div>
        </div>
        @empty
        <p class="text-gray-500 text-sm">Aucune offre active actuellement.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $activeJobs->links() }}</div>
</div>
@endsection
