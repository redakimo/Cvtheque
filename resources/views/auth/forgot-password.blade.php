@extends('layouts.app')
@section('title', 'Mot de passe oublié')
@section('content')
<div class="min-h-screen flex items-center justify-center py-12 px-4">
    <div class="w-full max-w-md">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 p-8">
            <h1 class="text-2xl font-bold mb-2">Mot de passe oublié ?</h1>
            <p class="text-gray-500 dark:text-gray-400 mb-6 text-sm">Entrez votre email pour recevoir un lien de réinitialisation.</p>
            @if(session('success'))
                <div class="mb-4 p-3 bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 rounded-lg text-sm">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 rounded-lg text-sm">{{ $errors->first() }}</div>
            @endif
            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="votre@email.com"
                       class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none">
                <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-semibold transition-colors">
                    Envoyer le lien
                </button>
            </form>
            <p class="text-center mt-4 text-sm"><a href="{{ route('login') }}" class="text-indigo-600 hover:underline">Retour à la connexion</a></p>
        </div>
    </div>
</div>
@endsection
