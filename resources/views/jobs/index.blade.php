@extends('layouts.app')

@section('title', 'Offres d\'emploi')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">

    <!-- Hero Search -->
    <div class="bg-gradient-to-br from-indigo-600 to-purple-700 rounded-2xl p-8 mb-8 text-white">
        <h1 class="text-3xl font-bold mb-2">Trouvez votre emploi idéal au Maroc</h1>
        <p class="text-indigo-200 mb-6">{{ number_format($jobs->total()) }} offres disponibles</p>

        <form action="{{ route('jobs.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="query" value="{{ $filters['query'] ?? '' }}"
                       class="w-full pl-10 pr-4 py-3 rounded-xl text-gray-900 text-sm focus:ring-2 focus:ring-white focus:outline-none"
                       placeholder="Titre, compétence, entreprise...">
            </div>
            <div class="relative sm:w-56">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                </svg>
                <input type="text" name="city" value="{{ $filters['city'] ?? '' }}"
                       class="w-full pl-10 pr-4 py-3 rounded-xl text-gray-900 text-sm focus:ring-2 focus:ring-white focus:outline-none"
                       placeholder="Ville">
            </div>
            <button type="submit" class="bg-white text-indigo-600 font-semibold px-6 py-3 rounded-xl hover:bg-indigo-50 transition-colors whitespace-nowrap">
                Rechercher
            </button>
        </form>
    </div>

    <div class="flex flex-col lg:flex-row gap-6">

        <!-- Sidebar Filtres -->
        <aside class="lg:w-64 flex-shrink-0" x-data="{ open: false }">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h2 class="font-semibold mb-4">Filtres</h2>

                <form action="{{ route('jobs.index') }}" method="GET" class="space-y-4" id="filter-form">
                    @if(request('query'))
                        <input type="hidden" name="query" value="{{ request('query') }}">
                    @endif

                    <!-- Contrat -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Type de contrat</label>
                        <div class="space-y-1">
                            @foreach(['cdi' => 'CDI', 'cdd' => 'CDD', 'freelance' => 'Freelance', 'stage' => 'Stage', 'alternance' => 'Alternance'] as $val => $label)
                                <label class="flex items-center gap-2 cursor-pointer text-sm">
                                    <input type="radio" name="contract_type" value="{{ $val }}" {{ ($filters['contract_type'] ?? '') === $val ? 'checked' : '' }}
                                           class="text-indigo-600" onchange="document.getElementById('filter-form').submit()">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Télétravail -->
                    <div>
                        <label class="flex items-center gap-2 cursor-pointer text-sm font-medium">
                            <input type="checkbox" name="remote" value="1" {{ isset($filters['remote']) ? 'checked' : '' }}
                                   class="rounded text-indigo-600" onchange="document.getElementById('filter-form').submit()">
                            Télétravail uniquement
                        </label>
                    </div>

                    <!-- Catégorie -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Secteur</label>
                        <select name="category" class="w-full text-sm border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500"
                                onchange="document.getElementById('filter-form').submit()">
                            <option value="">Tous les secteurs</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ ($filters['category'] ?? '') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }} ({{ $cat->job_offers_count }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if(array_filter($filters))
                        <a href="{{ route('jobs.index') }}" class="block text-center text-sm text-red-600 hover:underline">
                            Effacer les filtres
                        </a>
                    @endif
                </form>
            </div>
        </aside>

        <!-- Liste des offres -->
        <div class="flex-1 min-w-0">
            <div class="flex justify-between items-center mb-4">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    <strong>{{ $jobs->total() }}</strong> offre{{ $jobs->total() > 1 ? 's' : '' }} trouvée{{ $jobs->total() > 1 ? 's' : '' }}
                </p>
            </div>

            <div class="space-y-4">
                @forelse($jobs as $job)
                    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 hover:shadow-md transition-shadow group">
                        <div class="flex justify-between items-start gap-4">
                            <div class="flex items-start gap-4 flex-1 min-w-0">
                                <!-- Logo entreprise -->
                                <div class="w-12 h-12 flex-shrink-0 rounded-xl overflow-hidden bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center">
                                    @if($job->company->logo)
                                        <img src="{{ $job->company->logo_url }}" alt="{{ $job->company->name }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-indigo-700 font-bold text-lg">{{ strtoupper(substr($job->company->name, 0, 1)) }}</span>
                                    @endif
                                </div>

                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        @if($job->is_urgent)
                                            <span class="text-xs bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 px-2 py-0.5 rounded-full font-medium">Urgent</span>
                                        @endif
                                        @if($job->is_featured)
                                            <span class="text-xs bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 px-2 py-0.5 rounded-full font-medium">⭐ Mis en avant</span>
                                        @endif
                                    </div>

                                    <h2 class="font-semibold text-lg group-hover:text-indigo-600 transition-colors truncate">
                                        <a href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a>
                                    </h2>

                                    <div class="flex flex-wrap items-center gap-3 text-sm text-gray-500 dark:text-gray-400 mt-1">
                                        <a href="{{ route('companies.show', $job->company) }}" class="font-medium text-gray-700 dark:text-gray-300 hover:text-indigo-600">
                                            {{ $job->company->name }}
                                        </a>
                                        @if($job->city)
                                            <span class="flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                                                {{ $job->city }}
                                            </span>
                                        @endif
                                        @if($job->remote)
                                            <span class="text-green-600 dark:text-green-400 font-medium">🌐 Télétravail</span>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap gap-2 mt-3">
                                        <span class="text-xs px-2.5 py-1 bg-gray-100 dark:bg-gray-700 rounded-full font-medium text-gray-700 dark:text-gray-300">
                                            {{ strtoupper($job->contract_type) }}
                                        </span>
                                        @if($job->experience_level && $job->experience_level !== 'any')
                                            <span class="text-xs px-2.5 py-1 bg-blue-50 dark:bg-blue-900/30 rounded-full text-blue-700 dark:text-blue-400">
                                                {{ ucfirst($job->experience_level) }}
                                            </span>
                                        @endif
                                        @if($job->salary_visible && $job->salary_min)
                                            <span class="text-xs px-2.5 py-1 bg-green-50 dark:bg-green-900/30 rounded-full text-green-700 dark:text-green-400 font-medium">
                                                {{ number_format($job->salary_min / 1000, 0) }}k – {{ number_format($job->salary_max / 1000, 0) }}k {{ $job->salary_currency }}/mois
                                            </span>
                                        @endif
                                        @foreach($job->skills->take(3) as $skill)
                                            <span class="text-xs px-2.5 py-1 bg-indigo-50 dark:bg-indigo-900/30 rounded-full text-indigo-700 dark:text-indigo-400">
                                                {{ $skill->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="flex-shrink-0 text-right">
                                <div class="text-xs text-gray-400 mb-3">{{ $job->published_at?->diffForHumans() }}</div>
                                <a href="{{ route('jobs.show', $job) }}"
                                   class="inline-block px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm rounded-lg font-medium transition-colors">
                                    Voir l'offre
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-16 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                        <div class="text-5xl mb-4">🔍</div>
                        <h3 class="text-xl font-semibold mb-2">Aucune offre trouvée</h3>
                        <p class="text-gray-500 dark:text-gray-400">Modifiez vos critères de recherche.</p>
                        <a href="{{ route('jobs.index') }}" class="mt-4 inline-block text-indigo-600 hover:underline text-sm">
                            Voir toutes les offres
                        </a>
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            <div class="mt-8">
                {{ $jobs->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
