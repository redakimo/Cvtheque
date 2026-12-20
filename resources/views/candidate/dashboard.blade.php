@extends('layouts.app')

@section('title', 'Mon Tableau de Bord')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">

    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row justify-between items-start gap-4">
        <div class="flex items-center gap-4">
            <img src="{{ $candidate->photo_url }}" alt="" class="w-16 h-16 rounded-full object-cover ring-4 ring-indigo-100">
            <div>
                <h1 class="text-2xl font-bold">Bonjour, {{ auth()->user()->first_name ?? auth()->user()->name }} 👋</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ $candidate->headline ?? 'Complétez votre profil pour être visible' }}</p>
            </div>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('candidate.profile.edit') }}"
               class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Modifier le profil
            </a>
            {{-- La génération (POST) se lance depuis « Mes CV », où l'on choisit modèle et langue --}}
            <a href="{{ route('candidate.cv.index') }}"
               class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition-colors">
                Générer mon CV
            </a>
        </div>
    </div>

    <!-- Complétion du profil -->
    @if($stats['profile_completion'] < 100)
    <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl p-4 mb-6">
        <div class="flex justify-between items-center mb-2">
            <span class="text-sm font-medium text-amber-800 dark:text-amber-400">Complétion du profil</span>
            <span class="text-sm font-bold text-amber-800 dark:text-amber-400">{{ $stats['profile_completion'] }}%</span>
        </div>
        <div class="h-2 bg-amber-200 dark:bg-amber-800 rounded-full overflow-hidden">
            <div class="h-full bg-amber-500 rounded-full transition-all" style="width: {{ $stats['profile_completion'] }}%"></div>
        </div>
        <p class="text-xs text-amber-700 dark:text-amber-400 mt-2">Complétez votre profil pour augmenter votre visibilité.</p>
    </div>
    @endif

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
        @php
        $statCards = [
            ['label' => 'Vues CV', 'value' => $stats['cv_views'], 'icon' => 'eye', 'color' => 'blue'],
            ['label' => 'Vues profil', 'value' => $stats['profile_views'], 'icon' => 'user', 'color' => 'green'],
            ['label' => 'Candidatures', 'value' => $stats['total_applications'], 'icon' => 'document', 'color' => 'indigo'],
            ['label' => 'En cours', 'value' => $stats['pending_applications'], 'icon' => 'clock', 'color' => 'yellow'],
            ['label' => 'Entretiens', 'value' => $stats['interviews'], 'icon' => 'calendar', 'color' => 'purple'],
            ['label' => 'Profil', 'value' => $stats['profile_completion'] . '%', 'icon' => 'chart', 'color' => 'pink'],
        ];
        @endphp

        @foreach($statCards as $card)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 text-center">
            <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $card['value'] }}</div>
            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $card['label'] }}</div>
        </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Candidatures récentes -->
        <div class="lg:col-span-2">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="p-5 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                    <h2 class="font-semibold">Candidatures récentes</h2>
                    <a href="{{ route('candidate.applications.index') }}" class="text-sm text-indigo-600 hover:underline">Tout voir</a>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($recentApplications as $app)
                    <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors">
                        <div class="flex items-center gap-3">
                            @if($app->jobOffer->company->logo)
                                <img src="{{ $app->jobOffer->company->logo_url }}" alt="" class="w-10 h-10 rounded-lg object-cover">
                            @else
                                <div class="w-10 h-10 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 font-bold text-sm">
                                    {{ strtoupper(substr($app->jobOffer->company->name, 0, 2)) }}
                                </div>
                            @endif
                            <div>
                                <div class="font-medium text-sm">{{ $app->jobOffer->title }}</div>
                                <div class="text-xs text-gray-500">{{ $app->jobOffer->company->name }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @php
                            $colors = [
                                'received' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                'pre_selected' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                                'interview_scheduled' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
                                'retained' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                'withdrawn' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400',
                            ];
                            @endphp
                            <span class="text-xs px-2.5 py-1 rounded-full font-medium {{ $colors[$app->status] ?? 'bg-gray-100 text-gray-800' }}">
                                {{ \App\Models\Application::STATUSES[$app->status] ?? $app->status }}
                            </span>
                            <span class="text-xs text-gray-400">{{ $app->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                    @empty
                    <div class="p-8 text-center text-gray-500 text-sm">
                        Vous n'avez pas encore postulé à des offres.
                        <a href="{{ route('jobs.index') }}" class="text-indigo-600 hover:underline block mt-1">Découvrir les offres</a>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Offres recommandées -->
        <div>
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="p-5 border-b border-gray-200 dark:border-gray-700">
                    <h2 class="font-semibold">Offres recommandées</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Basées sur votre profil</p>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($recommendedJobs->take(5) as $item)
                    <a href="{{ route('jobs.show', $item['job']->slug) }}" class="p-4 block hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <div class="font-medium text-sm line-clamp-1">{{ $item['job']->title }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $item['job']->company->name }}</div>
                                <div class="text-xs text-gray-400 mt-0.5">{{ $item['job']->city }}</div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="text-lg font-bold text-indigo-600">{{ $item['result']['score'] }}</div>
                                <div class="text-xs text-gray-400">match</div>
                            </div>
                        </div>
                    </a>
                    @empty
                    <div class="p-6 text-center text-sm text-gray-500">
                        Complétez votre profil pour voir les recommandations.
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
