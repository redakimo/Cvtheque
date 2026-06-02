@extends('layouts.app')
@section('title', 'Mon profil')
@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Mon profil</h1>
        <a href="{{ route('candidate.profile.edit') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition-colors">
            Modifier
        </a>
    </div>

    <!-- Complétion -->
    @if($candidate->profile_completion < 100)
    <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl p-4 mb-6">
        <div class="flex justify-between mb-2">
            <span class="text-sm font-medium text-amber-800 dark:text-amber-400">Complétion du profil</span>
            <span class="text-sm font-bold text-amber-800 dark:text-amber-400">{{ $candidate->profile_completion }}%</span>
        </div>
        <div class="h-2 bg-amber-200 dark:bg-amber-800 rounded-full overflow-hidden">
            <div class="h-full bg-amber-500 rounded-full" style="width: {{ $candidate->profile_completion }}%"></div>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-5">
            <!-- En-tête profil -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-start gap-4">
                    <img src="{{ $candidate->photo_url }}" alt="" class="w-20 h-20 rounded-xl object-cover ring-4 ring-indigo-100">
                    <div class="flex-1">
                        <h2 class="text-xl font-bold">{{ auth()->user()->full_name }}</h2>
                        <p class="text-gray-500">{{ $candidate->headline ?? 'Ajoutez votre titre professionnel' }}</p>
                        @if($candidate->city)
                        <p class="text-sm text-gray-400 mt-1">📍 {{ $candidate->city }}</p>
                        @endif
                    </div>
                </div>
                @if($candidate->summary)
                <div class="mt-4 text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-750 rounded-lg p-4">
                    {{ $candidate->summary }}
                </div>
                @endif
            </div>

            <!-- Expériences -->
            @if($candidate->experiences->count())
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="font-semibold mb-3">Expériences professionnelles</h3>
                @foreach($candidate->experiences as $exp)
                <div class="mb-4 pl-3 border-l-2 border-indigo-200 dark:border-indigo-800">
                    <div class="font-medium">{{ $exp->position }}</div>
                    <div class="text-indigo-600 text-sm">{{ $exp->company_name }}</div>
                    <div class="text-xs text-gray-400">{{ $exp->start_date->format('m/Y') }} — {{ $exp->current ? 'Présent' : $exp->end_date?->format('m/Y') }}</div>
                    @if($exp->description)<p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ $exp->description }}</p>@endif
                </div>
                @endforeach
            </div>
            @endif

            <!-- Formations -->
            @if($candidate->educations->count())
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="font-semibold mb-3">Formations</h3>
                @foreach($candidate->educations as $edu)
                <div class="mb-3">
                    <div class="font-medium text-sm">{{ $edu->school }}</div>
                    @if($edu->degree)<div class="text-indigo-600 text-sm">{{ $edu->degree }} – {{ $edu->field_of_study }}</div>@endif
                    <div class="text-xs text-gray-400">{{ $edu->start_year }} – {{ $edu->current ? 'Présent' : $edu->end_year }}</div>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-4">
            <!-- Compétences -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="font-semibold mb-3">Compétences</h3>
                @if($candidate->skills->count())
                <div class="flex flex-wrap gap-2">
                    @foreach($candidate->skills as $skill)
                    <span class="px-2.5 py-1 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 rounded-full text-xs">
                        {{ $skill->name }}
                    </span>
                    @endforeach
                </div>
                @else
                <p class="text-sm text-gray-400">Aucune compétence ajoutée.</p>
                @endif
            </div>

            <!-- Langues -->
            @if($candidate->languages->count())
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="font-semibold mb-3">Langues</h3>
                @foreach($candidate->languages as $lang)
                <div class="flex justify-between text-sm mb-1">
                    <span>{{ $lang->name }}</span>
                    <span class="text-gray-500">{{ strtoupper($lang->level) }}</span>
                </div>
                @endforeach
            </div>
            @endif

            <!-- CV -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="font-semibold mb-3">Mes CV</h3>
                @if($candidate->cvs->count())
                    @foreach($candidate->cvs as $cv)
                    <div class="flex justify-between items-center mb-2 text-sm">
                        <span class="truncate">{{ $cv->title }}</span>
                        <a href="{{ route('candidate.cv.download', $cv) }}" class="text-indigo-600 hover:underline ml-2 flex-shrink-0">Télécharger</a>
                    </div>
                    @endforeach
                @endif
                <a href="{{ route('candidate.cv.index') }}" class="block text-center text-sm text-indigo-600 hover:underline mt-2">
                    Gérer mes CV →
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
