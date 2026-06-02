@extends('layouts.app')
@section('title', 'Mes CV')
@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Mes CV</h1>
    </div>

    <!-- Générateur -->
    <div class="bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 rounded-xl p-6 mb-6">
        <h2 class="font-semibold text-indigo-800 dark:text-indigo-300 mb-3">Générer un nouveau CV</h2>
        <form action="{{ route('candidate.cv.generate') }}" method="POST" class="flex flex-wrap gap-3">
            @csrf
            <select name="template" class="px-4 py-2 border border-indigo-300 dark:border-indigo-700 rounded-lg text-sm bg-white dark:bg-gray-800 focus:ring-2 focus:ring-indigo-500 outline-none">
                <option value="modern">Moderne</option>
                <option value="classic">Classique</option>
                <option value="professional">Professionnel</option>
            </select>
            <select name="language" class="px-4 py-2 border border-indigo-300 dark:border-indigo-700 rounded-lg text-sm bg-white dark:bg-gray-800 focus:ring-2 focus:ring-indigo-500 outline-none">
                <option value="fr">Français</option>
                <option value="en">Anglais</option>
                <option value="ar">Arabe</option>
            </select>
            <button type="submit" class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition-colors">
                Générer le CV
            </button>
        </form>
    </div>

    <!-- Import CV -->
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mb-6">
        <h2 class="font-semibold mb-3">Importer un CV existant</h2>
        <form action="{{ route('candidate.cv.import.store') }}" method="POST" enctype="multipart/form-data" class="flex gap-3">
            @csrf
            <input type="file" name="cv_file" accept=".pdf,.doc,.docx"
                   class="flex-1 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
            <button type="submit" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Importer et analyser
            </button>
        </form>
    </div>

    <!-- Liste des CV générés -->
    @if($cvs->count())
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
        @foreach($cvs as $cv)
        <div class="flex items-center justify-between p-4">
            <div>
                <div class="font-medium text-sm">{{ $cv->title }}</div>
                <div class="text-xs text-gray-500 mt-0.5">
                    Template: {{ ucfirst($cv->template) }} • {{ ucfirst($cv->language) }} • {{ $cv->downloads }} téléchargement{{ $cv->downloads > 1 ? 's' : '' }}
                </div>
                <div class="text-xs text-gray-400">Généré {{ $cv->generated_at?->diffForHumans() ?? $cv->created_at->diffForHumans() }}</div>
            </div>
            @if($cv->file_path)
                <a href="{{ route('candidate.cv.download', $cv) }}"
                   class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm rounded-lg transition-colors">
                    Télécharger PDF
                </a>
            @endif
        </div>
        @endforeach
    </div>
    @else
    <div class="text-center py-12 text-gray-500">
        <div class="text-4xl mb-3">📄</div>
        <p>Aucun CV généré. Utilisez le générateur ci-dessus.</p>
    </div>
    @endif
</div>
@endsection
