@extends('layouts.app')
@section('title', 'Revu des données importées')
@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-2">Données extraites de votre CV</h1>
    <p class="text-gray-500 text-sm mb-6">Vérifiez et confirmez les informations extraites avant de les importer dans votre profil.</p>

    <form action="{{ route('candidate.cv.import.confirm') }}" method="POST" class="space-y-4">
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
                @foreach($parsed['skills'] as $i => $skill)
                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 rounded-full text-sm cursor-pointer">
                    <input type="checkbox" name="skills[]" value="{{ $i }}" checked class="rounded text-indigo-600">
                    {{ $skill }}
                </label>
                @endforeach
            </div>
        </div>
        @endif

        @if(!empty($parsed['languages']))
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold mb-3">Langues</h2>
            <div class="flex flex-wrap gap-2">
                @foreach($parsed['languages'] as $i => $lang)
                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm cursor-pointer">
                    <input type="checkbox" name="languages[]" value="{{ $i }}" checked class="rounded text-green-600">
                    {{ $lang['name'] }}
                </label>
                @endforeach
            </div>
        </div>
        @endif

        @if(!empty($parsed['educations']))
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold mb-3">Formations détectées</h2>
            <div class="space-y-2 text-sm">
                @foreach($parsed['educations'] as $i => $edu)
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="educations[]" value="{{ $i }}" checked class="rounded text-indigo-600">
                    <span>{{ $edu['school'] }} <span class="text-gray-500">({{ $edu['start_year'] }} – {{ $edu['end_year'] ?? 'en cours' }})</span></span>
                </label>
                @endforeach
            </div>
        </div>
        @endif

        @if(empty($parsed['skills']) && empty($parsed['languages']) && empty($parsed['educations']))
        <p class="text-sm text-gray-500">Aucune compétence, langue ou formation n'a pu être extraite de ce fichier.</p>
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
