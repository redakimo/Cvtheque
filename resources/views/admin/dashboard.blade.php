@extends('layouts.app')
@section('title', 'Administration')
@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-8">Tableau de bord Administration</h1>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        @php $cards = [
            ['label' => 'Utilisateurs', 'value' => $stats['total_users'], 'sub' => '+' . $stats['new_users_today'] . ' aujourd\'hui', 'icon' => '👥'],
            ['label' => 'Candidats', 'value' => $stats['total_candidates'], 'icon' => '👤'],
            ['label' => 'Entreprises', 'value' => $stats['total_companies'], 'icon' => '🏢'],
            ['label' => 'Offres actives', 'value' => $stats['active_jobs'], 'sub' => $stats['total_jobs'] . ' total', 'icon' => '💼'],
            ['label' => 'Candidatures', 'value' => $stats['total_applications'], 'sub' => '+' . $stats['new_applications_today'] . ' aujourd\'hui', 'icon' => '📄'],
        ]; @endphp
        @foreach($cards as $card)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <div class="text-2xl mb-2">{{ $card['icon'] }}</div>
            <div class="text-2xl font-bold">{{ number_format($card['value']) }}</div>
            <div class="text-sm text-gray-500">{{ $card['label'] }}</div>
            @if(isset($card['sub']))<div class="text-xs text-indigo-600 mt-0.5">{{ $card['sub'] }}</div>@endif
        </div>
        @endforeach
    </div>

    <!-- Quick actions -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <a href="{{ route('admin.utilisateurs.index') }}" class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 text-center hover:border-indigo-400 transition-colors">
            <div class="text-2xl mb-1">👥</div><div class="text-sm font-medium">Utilisateurs</div>
        </a>
        <a href="{{ route('admin.entreprises.index') }}" class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 text-center hover:border-indigo-400 transition-colors">
            <div class="text-2xl mb-1">🏢</div><div class="text-sm font-medium">Entreprises</div>
        </a>
        <a href="{{ route('admin.jobs.index') }}" class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 text-center hover:border-indigo-400 transition-colors">
            <div class="text-2xl mb-1">💼</div><div class="text-sm font-medium">Offres</div>
        </a>
        <a href="{{ route('admin.audit') }}" class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 text-center hover:border-indigo-400 transition-colors">
            <div class="text-2xl mb-1">📋</div><div class="text-sm font-medium">Audit</div>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Utilisateurs récents -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="p-5 border-b border-gray-200 dark:border-gray-700 flex justify-between">
                <h2 class="font-semibold">Inscriptions récentes</h2>
                <a href="{{ route('admin.utilisateurs.index') }}" class="text-sm text-indigo-600 hover:underline">Tout voir</a>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach($recentUsers as $user)
                <div class="flex items-center gap-3 p-3">
                    <img src="{{ $user->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover">
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-medium truncate">{{ $user->full_name }}</div>
                        <div class="text-xs text-gray-500">{{ $user->email }}</div>
                    </div>
                    <span class="text-xs px-2 py-0.5 rounded-full {{ $user->role === 'candidate' ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700' }}">
                        {{ ucfirst($user->role) }}
                    </span>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Entreprises en attente -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="p-5 border-b border-gray-200 dark:border-gray-700 flex justify-between">
                <h2 class="font-semibold">Entreprises à valider</h2>
                <a href="{{ route('admin.entreprises.index', ['status' => 'pending']) }}" class="text-sm text-indigo-600 hover:underline">Tout voir</a>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($pendingCompanies as $company)
                <div class="flex items-center justify-between p-3">
                    <div>
                        <div class="text-sm font-medium">{{ $company->name }}</div>
                        <div class="text-xs text-gray-500">{{ $company->created_at->diffForHumans() }}</div>
                    </div>
                    <a href="{{ route('admin.entreprises.show', $company) }}" class="text-xs text-indigo-600 hover:underline">Examiner</a>
                </div>
                @empty
                <div class="p-6 text-center text-sm text-gray-500">Aucune entreprise en attente.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
