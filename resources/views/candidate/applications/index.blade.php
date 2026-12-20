@extends('layouts.app')
@section('title', 'Mes candidatures')
@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Mes candidatures</h1>

    @php
    $statusColors = [
        'received' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
        'pre_selected' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
        'interview_scheduled' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
        'evaluated' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-400',
        'retained' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
        'withdrawn' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400',
    ];
    @endphp

    <div class="space-y-4">
        @forelse($applications as $app)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl overflow-hidden bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center flex-shrink-0">
                        @if($app->jobOffer->company->logo)
                            <img src="{{ $app->jobOffer->company->logo_url }}" alt="" class="w-full h-full object-cover">
                        @else
                            <span class="text-indigo-700 font-bold">{{ strtoupper(substr($app->jobOffer->company->name, 0, 1)) }}</span>
                        @endif
                    </div>
                    <div>
                        <h2 class="font-semibold">{{ $app->jobOffer->title }}</h2>
                        <p class="text-sm text-gray-500">{{ $app->jobOffer->company->name }} • {{ $app->jobOffer->city }}</p>
                        <p class="text-xs text-gray-400 mt-1">Postulée {{ $app->created_at->diffForHumans() }}</p>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-2 flex-shrink-0">
                    <span class="text-xs px-3 py-1 rounded-full font-medium {{ $statusColors[$app->status] ?? 'bg-gray-100 text-gray-700' }}">
                        {{ \App\Models\Application::STATUSES[$app->status] ?? $app->status }}
                    </span>
                    @if($app->matching_score !== null)
                        <span class="text-xs text-indigo-600 font-medium">Score: {{ $app->matching_score }}%</span>
                    @endif
                </div>
            </div>

            <div class="mt-3 flex gap-2">
                <a href="{{ route('candidate.applications.show', $app) }}"
                   class="text-sm text-indigo-600 hover:underline">Voir le détail</a>
                @if(in_array($app->status, ['received', 'pre_selected']))
                    <form action="{{ route('candidate.applications.withdraw', $app) }}" method="POST" onsubmit="return confirm('Retirer cette candidature ?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-sm text-red-500 hover:underline">Retirer</button>
                    </form>
                @endif
            </div>
        </div>
        @empty
        <div class="text-center py-16 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="text-4xl mb-3">📄</div>
            <h3 class="font-semibold mb-1">Aucune candidature</h3>
            <a href="{{ route('jobs.index') }}" class="text-sm text-indigo-600 hover:underline">Découvrir les offres</a>
        </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $applications->links() }}</div>
</div>
@endsection
