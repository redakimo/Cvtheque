@extends('layouts.app')
@section('title', 'Authentification à deux facteurs')
@section('content')
<div class="min-h-screen flex items-center justify-center py-12 px-4">
    <div class="w-full max-w-md">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 p-8 text-center">
            <div class="w-16 h-16 bg-indigo-100 dark:bg-indigo-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold mb-2">Code de vérification</h1>
            <p class="text-gray-500 dark:text-gray-400 mb-6 text-sm">Entrez le code à 6 chiffres de votre application d'authentification.</p>
            @if(session('error'))
                <div class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 rounded-lg text-sm">{{ session('error') }}</div>
            @endif
            <form action="{{ route('2fa.verify') }}" method="POST">
                @csrf
                <input type="text" name="code" maxlength="8" autofocus required
                       class="w-full text-center text-2xl tracking-widest font-mono px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none mb-4"
                       placeholder="000000">
                <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold transition-colors">
                    Vérifier
                </button>
            </form>
            <p class="text-xs text-gray-400 mt-4">Vous pouvez aussi utiliser un code de récupération.</p>
        </div>
    </div>
</div>
@endsection
