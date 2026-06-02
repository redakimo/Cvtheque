@extends('layouts.app')
@section('title', 'Mes données personnelles')
@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-2">Mes données personnelles</h1>
    <p class="text-gray-500 text-sm mb-8">Conformément au RGPD et à la Loi 09-08 Maroc</p>

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 rounded-xl text-sm">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <!-- Export -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
            <div class="text-3xl mb-3">📦</div>
            <h2 class="font-semibold mb-2">Exporter mes données</h2>
            <p class="text-sm text-gray-500 mb-4">Obtenez une copie de toutes vos données personnelles dans un format lisible.</p>
            <form action="{{ route('candidate.gdpr.export') }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition-colors">
                    Demander l'export
                </button>
            </form>
        </div>

        <!-- Suppression -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-red-200 dark:border-red-800 p-6">
            <div class="text-3xl mb-3">🗑️</div>
            <h2 class="font-semibold mb-2 text-red-700 dark:text-red-400">Supprimer mon compte</h2>
            <p class="text-sm text-gray-500 mb-4">Suppression permanente de toutes vos données. Action irréversible.</p>
            <form action="{{ route('candidate.gdpr.delete') }}" method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer définitivement votre compte ?')">
                @csrf
                <button type="submit" class="w-full py-2.5 border border-red-500 text-red-600 rounded-lg text-sm font-medium hover:bg-red-50 transition-colors">
                    Demander la suppression
                </button>
            </form>
        </div>
    </div>

    <!-- Historique des demandes -->
    @if($requests->count())
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <h2 class="font-semibold mb-3">Mes demandes</h2>
        @foreach($requests as $req)
        <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700 last:border-0 text-sm">
            <span>{{ ucfirst($req->type) }}</span>
            <span class="{{ $req->status === 'completed' ? 'text-green-600' : ($req->status === 'pending' ? 'text-yellow-600' : 'text-red-600') }}">{{ ucfirst($req->status) }}</span>
            <span class="text-gray-400 text-xs">{{ $req->created_at->format('d/m/Y') }}</span>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
