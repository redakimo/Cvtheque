{{--
    Parcours du candidat en lecture seule : expériences, stages, diplômes,
    formations et certifications, projets. Utilisé par la page profil du
    candidat et par la fiche candidat côté recruteur.
--}}
@php
    $byDate = fn ($items) => $items->sortByDesc(fn ($i) => [$i->current ? 1 : 0, $i->start_date?->timestamp ?? 0])->values();
    $period = fn ($start, $end, $current) => ($start?->format('m/Y') ?? '…').' — '.($current ? __('profile.present') : ($end?->format('m/Y') ?? '…'));
    $groups = [
        'experiences' => $byDate($candidate->experiences->reject->isInternship()),
        'internships' => $byDate($candidate->experiences->filter->isInternship()),
    ];
    $educations = $candidate->educations->sortByDesc(fn ($e) => [$e->current ? 1 : 0, $e->end_year ?? $e->start_year])->values();
    $trainings = $candidate->certifications->sortByDesc(fn ($c) => $c->issued_at?->timestamp ?? 0)->values();
    $projects = $byDate($candidate->projects ?? collect());
    $card = 'bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5';
@endphp

@foreach($groups as $key => $items)
    @if($items->count())
    <div class="{{ $card }}">
        <h3 class="font-semibold mb-3">{{ __('profile.sections.'.$key) }}</h3>
        @foreach($items as $exp)
        <div class="mb-4 last:mb-0 pl-3 border-l-2 border-indigo-200 dark:border-indigo-800">
            <div class="font-medium">{{ $exp->position }}</div>
            <div class="text-indigo-600 dark:text-indigo-400 text-sm">
                {{ $exp->company_name }}@if($exp->sector) · {{ $exp->sector }}@endif @if($exp->location) · {{ $exp->location }}@endif
            </div>
            <div class="text-xs text-gray-400">
                {{ __($exp->isInternship() ? 'profile.internship_types' : 'profile.employment_types')[$exp->employment_type] ?? '' }}
                @if($exp->employment_type) · @endif{{ $period($exp->start_date, $exp->end_date, $exp->current) }}
            </div>
            @if($exp->description)<p class="text-sm text-gray-600 dark:text-gray-400 mt-1 whitespace-pre-line">{{ $exp->description }}</p>@endif
            @if($exp->achievements)
                <ul class="mt-1 text-sm text-gray-600 dark:text-gray-400 list-disc pl-5">
                    @foreach($exp->achievements as $achievement)<li>{{ $achievement }}</li>@endforeach
                </ul>
            @endif
        </div>
        @endforeach
    </div>
    @endif
@endforeach

@if($educations->count())
<div class="{{ $card }}">
    <h3 class="font-semibold mb-3">{{ __('profile.sections.educations') }}</h3>
    @foreach($educations as $edu)
    <div class="mb-3 last:mb-0">
        <div class="font-medium text-sm">
            {{ $edu->degree ?? $edu->school }}
            @if($edu->level)<span class="ml-1 text-xs font-normal px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">{{ __('profile.education_levels')[$edu->level] ?? $edu->level }}</span>@endif
        </div>
        <div class="text-indigo-600 dark:text-indigo-400 text-sm">
            {{ $edu->school }}@if($edu->field_of_study) · {{ $edu->field_of_study }}@endif @if($edu->location) · {{ $edu->location }}@endif
        </div>
        <div class="text-xs text-gray-400">
            {{ $edu->start_year }} — {{ $edu->current ? __('profile.in_progress') : $edu->end_year }}
            @if($edu->grade) · {{ __('profile.fields.grade') }} : {{ $edu->grade }}@endif
        </div>
        @if($edu->description)<p class="text-xs text-gray-500 mt-0.5">{{ $edu->description }}</p>@endif
    </div>
    @endforeach
</div>
@endif

@if($trainings->count())
<div class="{{ $card }}">
    <h3 class="font-semibold mb-3">{{ __('profile.sections.trainings') }}</h3>
    @foreach($trainings as $cert)
    <div class="mb-3 last:mb-0">
        <div class="font-medium text-sm">
            {{ $cert->name }}
            <span class="ml-1 text-xs font-normal px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ __('profile.certification_kinds')[$cert->kind] ?? $cert->kind }}</span>
        </div>
        <div class="text-xs text-gray-400">
            {{ collect([$cert->issuer, $cert->issued_at?->format('m/Y'), $cert->duration_hours ? $cert->duration_hours.' h' : null, $cert->expires_at ? __('profile.fields.expires_at').' : '.$cert->expires_at->format('m/Y') : null])->filter()->implode(' · ') }}
        </div>
        @if($cert->description)<p class="text-xs text-gray-500 mt-0.5">{{ $cert->description }}</p>@endif
        @if($cert->credential_url)
            <a href="{{ $cert->credential_url }}" target="_blank" rel="noopener noreferrer nofollow" class="text-xs text-indigo-600 hover:underline">{{ __('profile.fields.credential_url') }} ↗</a>
        @endif
    </div>
    @endforeach
</div>
@endif

@if($projects->count())
<div class="{{ $card }}">
    <h3 class="font-semibold mb-3">{{ __('profile.sections.projects') }}</h3>
    @foreach($projects as $project)
    <div class="mb-3 last:mb-0">
        <div class="font-medium text-sm">{{ $project->name }}</div>
        <div class="text-xs text-gray-400">
            @if($project->start_date){{ $period($project->start_date, $project->end_date, $project->current) }}@endif
            @if($project->technologies) · {{ implode(', ', $project->technologies) }}@endif
        </div>
        @if($project->description)<p class="text-sm text-gray-600 dark:text-gray-400 mt-1 whitespace-pre-line">{{ $project->description }}</p>@endif
        <div class="flex gap-3 text-xs mt-1">
            @if($project->url)<a href="{{ $project->url }}" target="_blank" rel="noopener noreferrer nofollow" class="text-indigo-600 hover:underline">{{ __('profile.fields.url') }} ↗</a>@endif
            @if($project->github_url)<a href="{{ $project->github_url }}" target="_blank" rel="noopener noreferrer nofollow" class="text-indigo-600 hover:underline">{{ __('profile.fields.github_url') }} ↗</a>@endif
        </div>
    </div>
    @endforeach
</div>
@endif
