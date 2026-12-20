@extends('layouts.app')

@section('title', 'Recherche')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8" x-data="{ type: '{{ $type }}' }">

    <h1 class="text-2xl font-bold mb-6">Recherche avancée</h1>

    <!-- Tabs -->
    <div class="flex gap-2 mb-6">
        <button @click="type = 'jobs'" :class="type === 'jobs' ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600'"
                class="px-5 py-2 rounded-lg font-medium text-sm transition-colors">
            🏢 Offres d'emploi
        </button>
        @if(auth()->user()?->isRecruiter())
        <button @click="type = 'candidates'" :class="type === 'candidates' ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600'"
                class="px-5 py-2 rounded-lg font-medium text-sm transition-colors">
            👥 Candidats
        </button>
        @endif
    </div>

    <form action="{{ route('search') }}" method="GET" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mb-6">
        <input type="hidden" name="type" x-bind:value="type">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <input type="text" name="query" value="{{ $filters['query'] ?? '' }}"
                   class="px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none text-sm"
                   placeholder="Mots-clés, titre, compétence...">
            <input type="text" name="city" value="{{ $filters['city'] ?? '' }}"
                   class="px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none text-sm"
                   placeholder="Ville">
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium transition-colors py-2.5">
                Rechercher
            </button>
        </div>
    </form>

    @if($unavailable)
        <div class="mb-4 p-3 bg-amber-50 dark:bg-amber-900/20 text-amber-800 dark:text-amber-300 rounded-lg text-sm">
            La recherche est momentanément indisponible. Réessayez dans quelques instants.
        </div>
    @endif
    <p class="text-sm text-gray-500 mb-4"><strong>{{ number_format($total) }}</strong> résultat{{ $total > 1 ? 's' : '' }}</p>

    <div class="space-y-4">
        @forelse($results as $result)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            @if($type === 'jobs')
                <a href="{{ route('jobs.show', $result['id']) }}" class="font-semibold text-lg hover:text-indigo-600 transition-colors">
                    {!! $result['_highlight']['title'][0] ?? $result['title'] !!}
                </a>
                <div class="text-sm text-gray-500 mt-1">{{ $result['company_name'] }} • {{ $result['city'] }}</div>
                @if(!empty($result['_highlight']['description']))
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">...{!! $result['_highlight']['description'][0] !!}...</p>
                @endif
            @else
                <div class="font-semibold">{{ $result['full_name'] }}</div>
                <div class="text-sm text-gray-500">{{ $result['headline'] ?? '' }} • {{ $result['city'] ?? '' }}</div>
            @endif
        </div>
        @empty
        <div class="text-center py-16 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="text-4xl mb-3">🔍</div>
            <p class="text-gray-500">Aucun résultat. Essayez d'autres mots-clés.</p>
        </div>
        @endforelse
    </div>
</div>
@endsection
