@extends('layouts.app')
@section('title', 'Configuration 2FA')
@section('content')
<div class="min-h-screen flex items-center justify-center py-12 px-4">
    <div class="w-full max-w-md">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 p-8">
            <h1 class="text-2xl font-bold mb-2">Authentification à deux facteurs</h1>
            <p class="text-gray-500 text-sm mb-6">Scannez le QR code avec Google Authenticator ou une application compatible.</p>

            <div class="text-center mb-6">
                {!! $qrCodeUrl !!}
            </div>

            <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3 mb-6">
                <p class="text-xs text-gray-500 mb-1">Clé secrète (saisie manuelle) :</p>
                <code class="text-sm font-mono font-bold tracking-widest">{{ $secret }}</code>
            </div>

            @if(session('error'))
                <div class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 text-red-700 rounded-lg text-sm">{{ session('error') }}</div>
            @endif

            <form action="{{ route('2fa.enable') }}" method="POST">
                @csrf
                <label class="block text-sm font-medium mb-1.5">Code de vérification</label>
                <input type="text" name="code" maxlength="6" autofocus required
                       class="w-full text-center text-2xl tracking-widest font-mono px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none mb-4"
                       placeholder="000000">
                <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold transition-colors">
                    Activer la 2FA
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
