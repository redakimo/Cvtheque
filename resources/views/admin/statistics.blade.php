@extends('layouts.app')
@section('title', 'Statistiques')
@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Statistiques globales</h1>
        <div class="flex gap-2">
            <a href="{{ route('admin.export', 'users') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-gray-700">Export utilisateurs</a>
            <a href="{{ route('admin.export', 'applications') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-gray-700">Export candidatures</a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Utilisateurs par rôle -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold mb-4">Utilisateurs par rôle</h2>
            @foreach($stats['users_by_role'] as $role => $count)
            <div class="flex items-center gap-3 mb-3">
                <span class="text-sm w-28 text-gray-600 dark:text-gray-400 capitalize">{{ $role }}</span>
                <div class="flex-1 h-4 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full bg-indigo-500 rounded-full" style="width: {{ $stats['users_by_role']->max() > 0 ? ($count / $stats['users_by_role']->max() * 100) : 0 }}%"></div>
                </div>
                <span class="text-sm font-medium w-8 text-right">{{ $count }}</span>
            </div>
            @endforeach
        </div>

        <!-- Candidatures par statut -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold mb-4">Candidatures par statut</h2>
            @foreach($stats['applications_by_status'] as $status => $count)
            <div class="flex items-center gap-3 mb-3">
                <span class="text-sm w-36 text-gray-600 dark:text-gray-400 truncate">{{ \App\Models\Application::STATUSES[$status] ?? ucfirst($status) }}</span>
                <div class="flex-1 h-4 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full bg-green-500 rounded-full" style="width: {{ $stats['applications_by_status']->max() > 0 ? ($count / $stats['applications_by_status']->max() * 100) : 0 }}%"></div>
                </div>
                <span class="text-sm font-medium w-8 text-right">{{ $count }}</span>
            </div>
            @endforeach
        </div>

        <!-- Offres par contrat -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold mb-4">Offres par type de contrat</h2>
            @foreach($stats['jobs_by_contract'] as $contract => $count)
            <div class="flex items-center gap-3 mb-3">
                <span class="text-sm w-24 text-gray-600 dark:text-gray-400 uppercase">{{ $contract }}</span>
                <div class="flex-1 h-4 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full bg-blue-500 rounded-full" style="width: {{ $stats['jobs_by_contract']->max() > 0 ? ($count / $stats['jobs_by_contract']->max() * 100) : 0 }}%"></div>
                </div>
                <span class="text-sm font-medium w-8 text-right">{{ $count }}</span>
            </div>
            @endforeach
        </div>

        <!-- Top villes -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold mb-4">Top villes (candidats)</h2>
            @foreach($stats['top_cities'] as $city => $count)
            <div class="flex items-center gap-3 mb-3">
                <span class="text-sm w-28 text-gray-600 dark:text-gray-400 truncate">{{ $city }}</span>
                <div class="flex-1 h-4 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                    <div class="h-full bg-purple-500 rounded-full" style="width: {{ $stats['top_cities']->max() > 0 ? ($count / $stats['top_cities']->max() * 100) : 0 }}%"></div>
                </div>
                <span class="text-sm font-medium w-8 text-right">{{ $count }}</span>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
