@extends('layouts.app')
@section('title', 'Créer une offre')
@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('recruiter.offres.index') }}" class="text-gray-500 hover:text-indigo-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <h1 class="text-2xl font-bold">Créer une offre d'emploi</h1>
    </div>

    @if($errors->any())
    <div class="mb-4 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 rounded-xl text-sm text-red-700 dark:text-red-400">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('recruiter.offres.store') }}" method="POST" class="space-y-6">
        @csrf

        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
            <h2 class="font-semibold text-lg">Informations générales</h2>

            <div>
                <label class="block text-sm font-medium mb-1.5">Titre du poste <span class="text-red-500">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" required
                       class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none"
                       placeholder="ex: Développeur Laravel Senior">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Type de contrat <span class="text-red-500">*</span></label>
                    <select name="contract_type" required class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                        @foreach(['cdi' => 'CDI', 'cdd' => 'CDD', 'freelance' => 'Freelance', 'stage' => 'Stage', 'alternance' => 'Alternance'] as $v => $l)
                            <option value="{{ $v }}" {{ old('contract_type') === $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Catégorie</label>
                    <select name="job_category_id" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                        <option value="">Choisir...</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('job_category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1.5">Description <span class="text-red-500">*</span></label>
                <textarea name="description" rows="8" required
                          class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none resize-none"
                          placeholder="Décrivez le poste, les missions, les responsabilités...">{{ old('description') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1.5">Profil recherché</label>
                <textarea name="requirements" rows="5"
                          class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none resize-none"
                          placeholder="Expérience requise, formations, compétences...">{{ old('requirements') }}</textarea>
            </div>
        </div>

        <!-- Localisation -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
            <h2 class="font-semibold text-lg">Localisation</h2>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Ville</label>
                    <input type="text" name="city" value="{{ old('city') }}"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none"
                           placeholder="Casablanca">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Mode de travail</label>
                    <select name="remote_type" class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                        <option value="on_site">Présentiel</option>
                        <option value="hybrid">Hybride</option>
                        <option value="full_remote">Télétravail complet</option>
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-2 cursor-pointer text-sm">
                <input type="checkbox" name="remote" value="1" {{ old('remote') ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                Télétravail possible
            </label>
        </div>

        <!-- Salaire -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
            <h2 class="font-semibold text-lg">Rémunération</h2>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Salaire min (MAD/mois)</label>
                    <input type="number" name="salary_min" value="{{ old('salary_min') }}" min="0"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none"
                           placeholder="10000">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Salaire max (MAD/mois)</label>
                    <input type="number" name="salary_max" value="{{ old('salary_max') }}" min="0"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none"
                           placeholder="20000">
                </div>
            </div>
            <label class="flex items-center gap-2 cursor-pointer text-sm">
                <input type="checkbox" name="salary_visible" value="1" class="rounded border-gray-300 text-indigo-600">
                Afficher le salaire sur l'offre
            </label>
        </div>

        <div class="flex gap-3">
            <button type="submit" name="action" value="draft"
                    class="px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-xl font-medium hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Enregistrer comme brouillon
            </button>
            <button type="submit" class="flex-1 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold transition-colors">
                Créer l'offre
            </button>
        </div>
    </form>
</div>
@endsection
