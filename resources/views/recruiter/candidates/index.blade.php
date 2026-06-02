@extends('layouts.app')
@section('title', 'Recherche de candidats')
@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Recherche de candidats</h1>

    <form action="{{ route('recruiter.candidates.index') }}" method="GET" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <input type="text" name="query" value="{{ $filters['query'] ?? '' }}"
                   class="px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm focus:ring-2 focus:ring-indigo-500 outline-none"
                   placeholder="Compétence, titre, nom...">
            <input type="text" name="city" value="{{ $filters['city'] ?? '' }}"
                   class="px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm focus:ring-2 focus:ring-indigo-500 outline-none"
                   placeholder="Ville">
            <select name="availability" class="px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm focus:ring-2 focus:ring-indigo-500 outline-none">
                <option value="">Disponibilité</option>
                @foreach(['immediate' => 'Immédiate', '1_month' => '1 mois', '2_months' => '2 mois', '3_months' => '3 mois'] as $v => $l)
                    <option value="{{ $v }}" {{ ($filters['availability'] ?? '') === $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium transition-colors py-2.5">
                Rechercher
            </button>
        </div>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($candidates as $candidate)
        <a href="{{ route('recruiter.candidates.show', $candidate) }}" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 hover:shadow-md hover:border-indigo-300 transition-all">
            <div class="flex items-center gap-3 mb-3">
                <img src="{{ $candidate->user->avatar_url }}" alt="" class="w-12 h-12 rounded-full object-cover">
                <div class="flex-1 min-w-0">
                    @if($candidate->privacy_level === 'anonymous')
                        <div class="font-semibold">Candidat anonyme</div>
                    @else
                        <div class="font-semibold truncate">{{ $candidate->user->full_name }}</div>
                    @endif
                    <div class="text-xs text-gray-500 truncate">{{ $candidate->headline }}</div>
                </div>
            </div>

            <div class="flex flex-wrap gap-1.5 mb-3">
                @foreach($candidate->skills->take(4) as $skill)
                    <span class="text-xs px-2 py-0.5 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 rounded-full">{{ $skill->name }}</span>
                @endforeach
            </div>

            <div class="text-xs text-gray-500 flex items-center justify-between">
                <span>📍 {{ $candidate->city }}</span>
                <span class="text-green-600 dark:text-green-400 font-medium">
                    @php $avail = ['immediate' => 'Disponible', '1_month' => '1 mois', '2_months' => '2 mois', '3_months' => '3 mois', 'not_available' => 'Non dispo']; @endphp
                    {{ $avail[$candidate->availability] ?? 'N/A' }}
                </span>
            </div>
        </a>
        @empty
        <div class="col-span-3 text-center py-12 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="text-4xl mb-3">👥</div>
            <p class="text-gray-500">Aucun candidat trouvé.</p>
        </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $candidates->links() }}</div>
</div>
@endsection
