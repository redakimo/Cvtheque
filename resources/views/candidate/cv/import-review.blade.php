@extends('layouts.app')
@section('title', 'Revu des données importées')
@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-2">Données extraites de votre CV</h1>
    <p class="text-gray-500 text-sm mb-6">Vérifiez et confirmez les informations extraites avant de les importer dans votre profil.</p>

    <form action="{{ route('candidate.cv.import.store') }}" method="POST" class="space-y-4">
        @csrf

        @if(!empty($parsed['name']))
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold mb-3">Informations personnelles</h2>
            <div class="grid grid-cols-2 gap-3 text-sm">
                @if(!empty($parsed['name']))<div><span class="text-gray-500">Nom :</span> {{ $parsed['name'] }}</div>@endif
                @if(!empty($parsed['email']))<div><span class="text-gray-500">Email :</span> {{ $parsed['email'] }}</div>@endif
                @if(!empty($parsed['phone']))<div><span class="text-gray-500">Téléphone :</span> {{ $parsed['phone'] }}</div>@endif
            </div>
        </div>
        @endif

        @if(!empty($parsed['skills']))
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold mb-3">Compétences détectées ({{ count($parsed['skills']) }})</h2>
            <div class="flex flex-wrap gap-2">
                @foreach($parsed['skills'] as $skill)
                <span class="px-2.5 py-1 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 rounded-full text-sm">{{ $skill }}</span>
                <input type="hidden" name="skills[]" value="{{ json_encode(['name' => $skill]) }}">
                @endforeach
            </div>
        </div>
        @endif

        @if(!empty($parsed['languages']))
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold mb-3">Langues</h2>
            <div class="flex flex-wrap gap-2">
                @foreach($parsed['languages'] as $lang)
                <span class="px-2.5 py-1 bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm">{{ $lang['name'] }}</span>
                @endforeach
            </div>
        </div>
        @endif

        <div class="flex gap-3">
            <a href="{{ route('candidate.cv.import') }}" class="px-6 py-3 border border-gray-300 dark:border-gray-600 rounded-xl font-medium hover:bg-gray-50 transition-colors">
                Recommencer
            </a>
            <button type="submit" class="flex-1 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold transition-colors">
                Importer dans mon profil
            </button>
        </div>
    </form>
</div>
@endsection
