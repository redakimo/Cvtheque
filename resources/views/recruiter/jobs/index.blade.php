@extends('layouts.app')
@section('title', 'Mes offres d\'emploi')
@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Mes offres d'emploi</h1>
        <a href="{{ route('recruiter.offres.create') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium transition-colors">
            + Nouvelle offre
        </a>
    </div>

    <!-- Filtres statut -->
    <div class="flex gap-2 mb-6 flex-wrap">
        @foreach(['all' => 'Toutes', 'published' => 'Publiées', 'draft' => 'Brouillons', 'expired' => 'Expirées', 'archived' => 'Archivées'] as $val => $label)
        <a href="{{ route('recruiter.offres.index', $val !== 'all' ? ['status' => $val] : []) }}"
           class="px-4 py-1.5 rounded-full text-sm font-medium transition-colors {{ (request('status', 'all') === $val) ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:border-indigo-400' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>

    <div class="space-y-4">
        @forelse($jobs as $job)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex justify-between items-start gap-4">
                <div class="flex-1">
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                        <h2 class="font-semibold">{{ $job->title }}</h2>
                        @php $statusBadge = ['published' => 'bg-green-100 text-green-800', 'draft' => 'bg-gray-100 text-gray-700', 'pending' => 'bg-yellow-100 text-yellow-800', 'expired' => 'bg-red-100 text-red-700', 'archived' => 'bg-gray-100 text-gray-500']; @endphp
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $statusBadge[$job->status] ?? 'bg-gray-100 text-gray-700' }}">
                            {{ ucfirst($job->status) }}
                        </span>
                    </div>
                    <div class="text-sm text-gray-500">
                        {{ strtoupper($job->contract_type) }} • {{ $job->city ?? 'Télétravail' }}
                        @if($job->remote) • 🌐 Télétravail @endif
                        • {{ $job->applications_count }} candidature{{ $job->applications_count > 1 ? 's' : '' }}
                    </div>
                </div>
                <div class="flex gap-2 flex-shrink-0">
                    @if($job->status === 'draft')
                        <form action="{{ route('recruiter.jobs.publish', $job) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white text-xs rounded-lg font-medium transition-colors">
                                Publier
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('recruiter.offres.edit', $job) }}" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 text-sm rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Modifier
                    </a>
                    <a href="{{ route('recruiter.offres.show', $job) }}" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm rounded-lg transition-colors">
                        Voir
                    </a>
                </div>
            </div>
            <div class="mt-2 text-xs text-gray-400">
                Créée {{ $job->created_at->diffForHumans() }}
                @if($job->expires_at) • Expire {{ $job->expires_at->format('d/m/Y') }} @endif
            </div>
        </div>
        @empty
        <div class="text-center py-16 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="text-4xl mb-3">💼</div>
            <h3 class="font-semibold mb-2">Aucune offre</h3>
            <a href="{{ route('recruiter.offres.create') }}" class="text-indigo-600 hover:underline text-sm">Créer votre première offre</a>
        </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $jobs->links() }}</div>
</div>
@endsection
