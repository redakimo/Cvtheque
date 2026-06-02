@extends('layouts.app')

@section('title', 'Inscription')

@section('content')
<div class="min-h-screen flex items-center justify-center py-12 px-4">
    <div class="w-full max-w-lg">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold">Créer votre compte</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Rejoignez CVthèque en quelques secondes</p>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 p-8">

            @if($errors->any())
                <div class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 rounded-lg text-sm text-red-700 dark:text-red-400">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('register') }}" method="POST" class="space-y-5">
                @csrf

                <!-- Type de compte -->
                <div x-data="{ role: '{{ old('role', 'candidate') }}'}" class="space-y-2">
                    <label class="block text-sm font-medium">Je suis un(e) :</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="role" value="candidate" x-model="role" class="sr-only">
                            <div :class="role === 'candidate' ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/30' : 'border-gray-300 dark:border-gray-600'"
                                 class="border-2 rounded-xl p-4 text-center transition-all">
                                <div class="text-2xl mb-1">👤</div>
                                <div class="font-medium text-sm">Candidat</div>
                                <div class="text-xs text-gray-500 mt-0.5">Je cherche un emploi</div>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="role" value="recruiter" x-model="role" class="sr-only">
                            <div :class="role === 'recruiter' ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/30' : 'border-gray-300 dark:border-gray-600'"
                                 class="border-2 rounded-xl p-4 text-center transition-all">
                                <div class="text-2xl mb-1">🏢</div>
                                <div class="font-medium text-sm">Recruteur</div>
                                <div class="text-xs text-gray-500 mt-0.5">Je recrute des talents</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Nom complet</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none"
                           placeholder="Prénom Nom">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Adresse email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none"
                           placeholder="vous@exemple.com">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Mot de passe</label>
                    <input type="password" name="password" required
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none"
                           placeholder="8+ caractères, majuscules, chiffres, symboles">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5">Confirmer le mot de passe</label>
                    <input type="password" name="password_confirmation" required
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none"
                           placeholder="••••••••">
                </div>

                <!-- Consentement RGPD -->
                <div class="flex items-start gap-3">
                    <input type="checkbox" id="gdpr_consent" name="gdpr_consent" value="1" required
                           class="mt-0.5 w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="gdpr_consent" class="text-sm text-gray-600 dark:text-gray-400">
                        J'accepte la <a href="#" class="text-indigo-600 hover:underline">politique de confidentialité</a> et
                        le traitement de mes données conformément au
                        <strong>RGPD</strong> et à la <strong>Loi 09-08 Maroc</strong>. <span class="text-red-500">*</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-lg font-semibold transition-colors">
                    Créer mon compte
                </button>
            </form>

            <p class="text-center mt-6 text-sm text-gray-600 dark:text-gray-400">
                Vous avez déjà un compte ?
                <a href="{{ route('login') }}" class="text-indigo-600 hover:text-indigo-700 font-medium">Se connecter</a>
            </p>
        </div>
    </div>
</div>
@endsection
