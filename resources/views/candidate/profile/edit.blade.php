@extends('layouts.app')
@section('title', 'Modifier mon profil')
@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <div class="flex items-center justify-between gap-4 mb-4">
        <h1 class="text-2xl font-bold">Modifier mon profil</h1>
        <a href="{{ route('candidate.profile.show') }}" class="text-sm text-indigo-600 hover:underline">Voir mon profil</a>
    </div>

    {{-- Navigation entre les sections --}}
    <nav class="sticky top-16 z-10 -mx-4 px-4 py-2 mb-6 bg-gray-50/95 dark:bg-gray-900/95 backdrop-blur flex gap-2 overflow-x-auto text-sm">
        @foreach(['informations', 'experiences', 'internships', 'educations', 'trainings', 'skills', 'languages', 'projects'] as $anchor)
            <a href="#{{ $anchor }}" class="shrink-0 px-3 py-1 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-indigo-400 hover:text-indigo-600">
                {{ __('profile.sections.'.$anchor) }}
            </a>
        @endforeach
    </nav>

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 rounded-xl text-sm">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 rounded-xl text-sm text-red-700 dark:text-red-400">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <form id="informations" action="{{ route('candidate.profile.update') }}" method="POST" class="space-y-6 scroll-mt-24">
        @csrf @method('PUT')

        <!-- Infos personnelles -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
            <h2 class="font-semibold text-lg">Informations personnelles</h2>

            <div>
                <label class="block text-sm font-medium mb-1.5">Titre / Intitulé de poste</label>
                <input type="text" name="headline" value="{{ old('headline', $candidate->headline) }}"
                       class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none"
                       placeholder="ex: Développeur Full Stack Laravel">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1.5">Résumé / Bio</label>
                <textarea name="summary" rows="4"
                          class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none resize-none"
                          placeholder="Présentez-vous en quelques lignes...">{{ old('summary', $candidate->summary) }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Ville</label>
                    <input type="text" name="city" value="{{ old('city', $candidate->city) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none"
                           placeholder="Casablanca">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Téléphone</label>
                    <input type="tel" name="phone" value="{{ old('phone', $candidate->phone) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none"
                           placeholder="+212 6xx xxx xxx">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">LinkedIn</label>
                    <input type="url" name="linkedin_url" value="{{ old('linkedin_url', $candidate->linkedin_url) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none"
                           placeholder="https://linkedin.com/in/...">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">GitHub</label>
                    <input type="url" name="github_url" value="{{ old('github_url', $candidate->github_url) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none"
                           placeholder="https://github.com/...">
                </div>
            </div>
        </div>

        <!-- Disponibilité & Salaire -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
            <h2 class="font-semibold text-lg">Recherche d'emploi</h2>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Disponibilité</label>
                    <select name="availability" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                        @foreach(['immediate' => 'Disponible immédiatement', '1_month' => 'Dans 1 mois', '2_months' => 'Dans 2 mois', '3_months' => 'Dans 3 mois', 'not_available' => 'Non disponible'] as $v => $l)
                        <option value="{{ $v }}" {{ old('availability', $candidate->availability) === $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Type de contrat souhaité</label>
                    <select name="contract_type" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                        @foreach(['any' => 'Peu importe', 'cdi' => 'CDI', 'cdd' => 'CDD', 'freelance' => 'Freelance', 'stage' => 'Stage'] as $v => $l)
                        <option value="{{ $v }}" {{ old('contract_type', $candidate->contract_type) === $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Salaire min souhaité (MAD/mois)</label>
                    <input type="number" name="salary_min" value="{{ old('salary_min', $candidate->salary_min) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Salaire max souhaité (MAD/mois)</label>
                    <input type="number" name="salary_max" value="{{ old('salary_max', $candidate->salary_max) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
            </div>

            <div class="flex gap-4">
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="remote_work" value="1" {{ old('remote_work', $candidate->remote_work) ? 'checked' : '' }} class="rounded text-indigo-600">
                    Ouvert au télétravail
                </label>
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="open_to_relocation" value="1" {{ old('open_to_relocation', $candidate->open_to_relocation) ? 'checked' : '' }} class="rounded text-indigo-600">
                    Ouvert à la mobilité
                </label>
            </div>
        </div>

        <!-- Confidentialité -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
            <h2 class="font-semibold text-lg">Confidentialité</h2>
            <div>
                <label class="block text-sm font-medium mb-1.5">Niveau de visibilité du profil</label>
                <select name="privacy_level" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                    <option value="public" {{ old('privacy_level', $candidate->privacy_level) === 'public' ? 'selected' : '' }}>Public — visible par tous</option>
                    <option value="restricted" {{ old('privacy_level', $candidate->privacy_level) === 'restricted' ? 'selected' : '' }}>Restreint — visible par les recruteurs</option>
                    <option value="hidden" {{ old('privacy_level', $candidate->privacy_level) === 'hidden' ? 'selected' : '' }}>Masqué — non visible en recherche</option>
                    <option value="anonymous" {{ old('privacy_level', $candidate->privacy_level) === 'anonymous' ? 'selected' : '' }}>Anonyme — nom masqué</option>
                </select>
            </div>
            <div>
                <input type="hidden" name="ai_assistant_consent" value="0">
                <label class="flex items-start gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="ai_assistant_consent" value="1" {{ old('ai_assistant_consent', $candidate->ai_assistant_consent) ? 'checked' : '' }} class="mt-0.5 rounded text-indigo-600">
                    <span>
                        <span class="font-medium">{{ __('assistant.candidate_consent') }}</span>
                        <span class="block text-gray-500 dark:text-gray-400 mt-0.5">{{ __('assistant.candidate_consent_help') }}</span>
                    </span>
                </label>
            </div>
        </div>

        <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold transition-colors">
            Enregistrer les modifications
        </button>
    </form>

    <div class="mt-8 space-y-6">
        @include('candidate.profile.parcours-edit')
    </div>
</div>
@endsection
