@extends('layouts.app')
@section('title', $jobOffer->title)
@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">
    <div class="flex justify-between items-start mb-6">
        <div>
            <h1 class="text-2xl font-bold">{{ $jobOffer->title }}</h1>
            <p class="text-gray-500 mt-1">{{ $jobOffer->applications()->count() }} candidature{{ $jobOffer->applications()->count() > 1 ? 's' : '' }} • {{ $jobOffer->views }} vue{{ $jobOffer->views > 1 ? 's' : '' }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('recruiter.offres.edit', $jobOffer) }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-gray-700">
                Modifier
            </a>
            @if($jobOffer->status !== 'published')
                <form action="{{ route('recruiter.jobs.publish', $jobOffer) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium transition-colors">
                        Publier
                    </button>
                </form>
            @else
                <form action="{{ route('recruiter.jobs.archive', $jobOffer) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 border border-gray-300 text-sm rounded-lg hover:bg-gray-50 transition-colors">
                        Archiver
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-4">
            <!-- Top matches (Matching) -->
            @if($topCandidates->count())
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h2 class="font-semibold">Top profils correspondants</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 mb-3">{{ __('matching.disclaimer') }}</p>
                <div class="space-y-3">
                    @foreach($topCandidates->take(5) as $item)
                    <div class="flex items-start justify-between gap-3 p-3 bg-gray-50 dark:bg-gray-750 rounded-lg">
                        <div class="flex items-start gap-3 min-w-0">
                            <img src="{{ $item['candidate']->user->avatar_url }}" alt="" class="w-9 h-9 rounded-full object-cover">
                            <div class="min-w-0">
                                <div class="text-sm font-medium">{{ $item['candidate']->user->full_name }}</div>
                                <div class="text-xs text-gray-500">{{ $item['candidate']->headline }}</div>
                                <x-matching-report :score="$item['result']['score']" :details="$item['result']['details']" compact />
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="text-right">
                                <div class="text-lg font-bold text-indigo-600">{{ $item['result']['score'] }}%</div>
                                <div class="text-xs text-gray-400">match</div>
                            </div>
                            <a href="{{ route('recruiter.candidates.show', $item['candidate']) }}"
                               class="px-3 py-1.5 text-xs bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg transition-colors">
                                Voir
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Applications récentes -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <div class="flex justify-between mb-3">
                    <h2 class="font-semibold">Candidatures</h2>
                    <a href="{{ route('recruiter.applications.index', ['job_id' => $jobOffer->id]) }}" class="text-sm text-indigo-600 hover:underline">Tout voir</a>
                </div>
                @forelse($jobOffer->applications->take(5) as $app)
                <a href="{{ route('recruiter.applications.show', $app) }}" class="flex items-center gap-3 p-3 hover:bg-gray-50 dark:hover:bg-gray-750 rounded-lg transition-colors">
                    <img src="{{ $app->candidate->user->avatar_url }}" alt="" class="w-9 h-9 rounded-full object-cover">
                    <div class="flex-1">
                        <div class="text-sm font-medium">{{ $app->candidate->user->full_name }}</div>
                        <div class="text-xs text-gray-500">{{ $app->created_at->diffForHumans() }}</div>
                    </div>
                    @if($app->matching_score !== null)
                        <span class="text-sm font-bold text-indigo-600">{{ $app->matching_score }}%</span>
                    @endif
                </a>
                @empty
                <p class="text-sm text-gray-500 py-4 text-center">Aucune candidature pour le moment.</p>
                @endforelse
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-4">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="font-semibold mb-3">Détails</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">Statut</span><span class="font-medium">{{ ucfirst($jobOffer->status) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Contrat</span><span>{{ strtoupper($jobOffer->contract_type) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Lieu</span><span>{{ $jobOffer->city ?? 'N/A' }}</span></div>
                    @if($jobOffer->expires_at)
                    <div class="flex justify-between"><span class="text-gray-500">Expire</span><span>{{ $jobOffer->expires_at->format('d/m/Y') }}</span></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
