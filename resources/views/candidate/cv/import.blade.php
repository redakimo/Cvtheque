@extends('layouts.app')
@section('title', 'Importer un CV')
@section('content')
<div class="max-w-2xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-2">Importer un CV</h1>
    <p class="text-gray-500 text-sm mb-6">Importez votre CV existant (PDF ou Word) : nous en extrayons vos compétences, expériences, formations et langues, que vous validez avant de les ajouter à votre profil.</p>

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-50 text-green-700 rounded-xl text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-red-50 text-red-700 rounded-xl text-sm">{{ session('error') }}</div>
    @endif

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-8">
        <form action="{{ route('candidate.cv.import.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl p-8 text-center mb-6 hover:border-indigo-400 transition-colors"
                 x-data="{ isDragging: false }" @dragover.prevent="isDragging = true" @dragleave="isDragging = false"
                 :class="isDragging ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20' : ''">
                <div class="text-4xl mb-3">📄</div>
                <p class="text-gray-600 dark:text-gray-400 mb-3">Glissez-déposez votre CV ici, ou</p>
                <label class="cursor-pointer px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition-colors">
                    Choisir un fichier
                    <input type="file" name="cv_file" accept=".pdf,.docx" required class="sr-only">
                </label>
                <p class="text-xs text-gray-400 mt-3">PDF ou Word (DOCX) — 10 Mo maximum</p>
            </div>

            @if($aiAvailable)
            <label class="flex items-start gap-3 p-4 mb-6 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/40 text-sm cursor-pointer">
                <input type="checkbox" name="ai_consent" value="1" class="mt-0.5 rounded text-indigo-600">
                <span>
                    <span class="font-medium">Analyse approfondie par intelligence artificielle (facultatif)</span><br>
                    <span class="text-gray-600 dark:text-gray-400">
                        J'accepte que le texte de mon CV soit transmis à Anthropic, prestataire situé aux États-Unis, pour être analysé par son IA Claude.
                        Mon email, mon téléphone, mes liens et mon nom sont masqués avant l'envoi. Le fichier est supprimé dès la fin de l'analyse,
                        et rien n'est ajouté à mon profil sans ma validation.
                        Sans cette option, une analyse simple est faite sur nos serveurs.
                    </span>
                </span>
            </label>
            @endif

            <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold transition-colors">
                Analyser et importer
            </button>
        </form>
    </div>
</div>
@endsection
