@extends('layouts.app')
@section('title', 'Données extraites de votre CV')
@section('content')
@php
    $card = 'bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5';
    $input = 'rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm';
    $submitted = session()->hasOldInput();
    // Case cochée par défaut, ou selon la saisie précédente après une erreur
    $isChecked = fn (string $key, $value) => $submitted ? in_array((string) $value, array_map('strval', (array) old($key, [])), true) : true;
    $levelLabels = ['a1' => 'A1 — Débutant', 'a2' => 'A2 — Notions', 'b1' => 'B1 — Intermédiaire', 'b2' => 'B2 — Bon niveau', 'c1' => 'C1 — Courant', 'c2' => 'C2 — Bilingue', 'native' => 'Langue maternelle'];
@endphp
<div class="max-w-3xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-2">Données extraites de votre CV</h1>
    <p class="text-gray-500 text-sm mb-6">{{ $import->original_filename }}</p>

    @if(! $import->isFinished())
        {{-- Analyse en cours : la page se recharge toute seule --}}
        <div class="{{ $card }} text-center py-12" x-data x-init="setTimeout(() => window.location.reload(), 3000)">
            <div class="mx-auto mb-4 h-10 w-10 rounded-full border-4 border-indigo-200 border-t-indigo-600 animate-spin"></div>
            <p class="font-medium">Analyse de votre CV en cours…</p>
            <p class="text-sm text-gray-500 mt-1">
                {{ $import->ai_consent ? 'L\'analyse par IA peut prendre jusqu\'à une minute.' : 'Quelques secondes suffisent en général.' }}
            </p>
        </div>

    @elseif($import->status === 'failed')
        <div class="{{ $card }}">
            <p class="text-red-700 dark:text-red-400 font-medium mb-2">L'analyse n'a pas abouti.</p>
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">{{ $import->notice ?? __('cv.parse_failed') }}</p>
            <a href="{{ route('candidate.cv.import') }}" class="inline-block px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-medium">Importer un autre fichier</a>
        </div>

    @else
        <div class="flex flex-wrap items-center gap-2 mb-4 text-sm">
            <span class="px-2.5 py-1 rounded-full {{ $import->parser === 'ai' ? 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-300' : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300' }}">
                {{ $import->parser === 'ai' ? 'Analyse par IA' : 'Analyse simple' }}
            </span>
            <span class="text-gray-500">Décochez ce qui est inexact : rien n'est ajouté à votre profil avant votre confirmation.</span>
        </div>

        @if($import->notice)
            <div class="mb-4 p-3 bg-amber-50 text-amber-800 dark:bg-amber-900/20 dark:text-amber-300 rounded-xl text-sm">{{ $import->notice }}</div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-3 bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400 rounded-xl text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('candidate.cv.import.confirm', $import) }}" method="POST" class="space-y-4">
            @csrf

            @php
                $contact = array_filter($parsed['contact'] ?? []);
            @endphp
            @if($contact)
            <div class="{{ $card }}">
                <h2 class="font-semibold mb-1">Coordonnées détectées</h2>
                <p class="text-xs text-gray-500 mb-3">Pour information : elles ne remplacent pas celles de votre compte.</p>
                <div class="grid sm:grid-cols-2 gap-2 text-sm">
                    @foreach(['name' => 'Nom', 'email' => 'Email', 'phone' => 'Téléphone', 'linkedin' => 'LinkedIn'] as $key => $label)
                        @if(!empty($contact[$key]))<div><span class="text-gray-500">{{ $label }} :</span> {{ $contact[$key] }}</div>@endif
                    @endforeach
                </div>
            </div>
            @endif

            @if(!empty($parsed['headline']) || !empty($parsed['summary']))
            <div class="{{ $card }} space-y-3 text-sm">
                <h2 class="font-semibold">Présentation</h2>
                @if(!empty($parsed['headline']))
                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" name="apply_headline" value="1" @checked($submitted ? old('apply_headline') : false) class="mt-0.5 rounded text-indigo-600">
                    <span><span class="text-gray-500">Utiliser comme titre du profil :</span> {{ $parsed['headline'] }}</span>
                </label>
                @endif
                @if(!empty($parsed['summary']))
                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" name="apply_summary" value="1" @checked($submitted ? old('apply_summary') : false) class="mt-0.5 rounded text-indigo-600">
                    <span><span class="text-gray-500">Utiliser comme résumé :</span> {{ $parsed['summary'] }}</span>
                </label>
                @endif
            </div>
            @endif

            @if(!empty($parsed['skills']))
            <div class="{{ $card }}">
                <h2 class="font-semibold mb-3">Compétences ({{ count($parsed['skills']) }})</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($parsed['skills'] as $i => $skill)
                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 rounded-full text-sm cursor-pointer"
                           @if(!empty($skill['evidence'])) title="Dans votre CV : « {{ $skill['evidence'] }} »" @endif>
                        <input type="checkbox" name="skills[]" value="{{ $i }}" @checked($isChecked('skills', $i)) class="rounded text-indigo-600">
                        {{ $skill['name'] }}
                    </label>
                    @endforeach
                </div>
            </div>
            @endif

            @if(!empty($parsed['experiences']))
            <div class="{{ $card }}">
                <h2 class="font-semibold mb-3">Expériences ({{ count($parsed['experiences']) }})</h2>
                <div class="space-y-4">
                    @foreach($parsed['experiences'] as $i => $exp)
                    @php
                        $start = old("experiences.$i.start_date", isset($exp['start_date']) ? substr($exp['start_date'], 0, 7) : null);
                        $end = old("experiences.$i.end_date", isset($exp['end_date']) ? substr($exp['end_date'], 0, 7) : null);
                        $current = $submitted ? old("experiences.$i.current") : $exp['current'];
                        $selected = $submitted ? old("experiences.$i.selected") : true;
                    @endphp
                    <div class="border-t border-gray-100 dark:border-gray-700 pt-4 first:border-0 first:pt-0" x-data="{ current: {{ $current ? 'true' : 'false' }} }">
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="checkbox" name="experiences[{{ $i }}][selected]" value="1" @checked($selected) class="mt-1 rounded text-indigo-600">
                            <span>
                                <span class="font-medium">{{ $exp['position'] }}</span> — {{ $exp['company_name'] }}
                                @if(!empty($exp['location']))<span class="text-gray-500 text-sm">· {{ $exp['location'] }}</span>@endif
                                @if(!empty($exp['description']))<span class="block text-sm text-gray-600 dark:text-gray-400 mt-1">{{ $exp['description'] }}</span>@endif
                            </span>
                        </label>
                        <div class="ml-6 mt-2 flex flex-wrap items-center gap-3 text-sm">
                            <label>Début <input type="month" name="experiences[{{ $i }}][start_date]" value="{{ $start }}" class="{{ $input }} @error("experiences.$i.start_date") border-red-500 @enderror"></label>
                            <label x-show="!current">Fin <input type="month" name="experiences[{{ $i }}][end_date]" value="{{ $end }}" class="{{ $input }} @error("experiences.$i.end_date") border-red-500 @enderror"></label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" name="experiences[{{ $i }}][current]" value="1" x-model="current" class="rounded text-indigo-600"> Poste actuel
                            </label>
                            @if(empty($exp['start_date']))<span class="text-amber-700 dark:text-amber-400 text-xs">Date de début non trouvée dans le CV</span>@endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if(!empty($parsed['educations']))
            <div class="{{ $card }}">
                <h2 class="font-semibold mb-3">Formations ({{ count($parsed['educations']) }})</h2>
                <div class="space-y-2 text-sm">
                    @foreach($parsed['educations'] as $i => $edu)
                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" name="educations[]" value="{{ $i }}" @checked($isChecked('educations', $i)) class="mt-0.5 rounded text-indigo-600">
                        <span>
                            {{ collect([$edu['degree'] ?? null, $edu['field_of_study'] ?? null])->filter()->join(', ') }}
                            {{ !empty($edu['degree']) || !empty($edu['field_of_study']) ? '—' : '' }} {{ $edu['school'] }}
                            <span class="text-gray-500">({{ $edu['start_year'] }} – {{ $edu['end_year'] ?? 'en cours' }})</span>
                        </span>
                    </label>
                    @endforeach
                </div>
            </div>
            @endif

            @if(!empty($parsed['languages']))
            <div class="{{ $card }}">
                <h2 class="font-semibold mb-3">Langues</h2>
                <div class="space-y-2 text-sm">
                    @foreach($parsed['languages'] as $i => $lang)
                    @php
                        $level = old("languages.$i.level", $lang['level'] ?? '');
                    @endphp
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 min-w-32 cursor-pointer">
                            <input type="checkbox" name="languages[{{ $i }}][selected]" value="1" @checked($submitted ? old("languages.$i.selected") : true) class="rounded text-indigo-600">
                            {{ $lang['name'] }}
                        </label>
                        <select name="languages[{{ $i }}][level]" class="{{ $input }} @error("languages.$i.level") border-red-500 @enderror">
                            <option value="">Niveau…</option>
                            @foreach($languageLevels as $code)
                                <option value="{{ $code }}" @selected($level === $code)>{{ $levelLabels[$code] ?? strtoupper($code) }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if(empty($parsed['skills']) && empty($parsed['experiences']) && empty($parsed['educations']) && empty($parsed['languages']))
                <p class="text-sm text-gray-500">Aucune compétence, expérience, formation ou langue n'a pu être extraite de ce fichier.</p>
            @endif

            <div class="flex gap-3">
                <a href="{{ route('candidate.cv.import') }}" class="px-6 py-3 border border-gray-300 dark:border-gray-600 rounded-xl font-medium hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Recommencer
                </a>
                <button type="submit" class="flex-1 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold transition-colors">
                    Ajouter la sélection à mon profil
                </button>
            </div>
        </form>
    @endif
</div>
@endsection
