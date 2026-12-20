{{-- Sections du parcours, modifiables. Inclus dans candidate/profile/edit. --}}
@php
    $byDate = fn ($items) => $items->sortByDesc(fn ($i) => [$i->current ? 1 : 0, $i->start_date?->timestamp ?? 0])->values();
    $experiences = $byDate($candidate->experiences->reject->isInternship());
    $internships = $byDate($candidate->experiences->filter->isInternship());
    $educations = $candidate->educations->sortByDesc(fn ($e) => [$e->current ? 1 : 0, $e->end_year ?? $e->start_year])->values();
    $trainings = $candidate->certifications->sortByDesc(fn ($c) => $c->issued_at?->timestamp ?? 0)->values();
    $projects = $byDate($candidate->projects);
    $period = fn ($start, $end, $current) => ($start?->format('m/Y') ?? '…').' — '.($current ? __('profile.present') : ($end?->format('m/Y') ?? '…'));
@endphp

{{-- ─── Expériences et stages ─── --}}
@foreach(['experiences' => ['internships' => false, 'items' => $experiences], 'stages' => ['internships' => true, 'items' => $internships]] as $section => $conf)
    @php $anchor = $conf['internships'] ? 'internships' : 'experiences'; @endphp
    <x-profile.section :id="$anchor" :title="__('profile.sections.'.$anchor)" :hint="__('profile.hints.'.$anchor)" :count="$conf['items']->count()">
        @forelse($conf['items'] as $exp)
            <x-profile.item :form="$section.'-'.$exp->id"
                :update-url="route('candidate.profile.items.update', [$section, $exp->id])"
                :delete-url="route('candidate.profile.items.destroy', [$section, $exp->id])">
                <x-slot:summary>
                    <div class="font-medium">{{ $exp->position }}</div>
                    <div class="text-indigo-600 dark:text-indigo-400">
                        {{ $exp->company_name }}@if($exp->sector) · {{ $exp->sector }}@endif @if($exp->location) · {{ $exp->location }}@endif
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ __($conf['internships'] ? 'profile.internship_types' : 'profile.employment_types')[$exp->employment_type] ?? '' }}
                        · {{ $period($exp->start_date, $exp->end_date, $exp->current) }}
                    </div>
                    @if($exp->description)<p class="text-xs text-gray-600 dark:text-gray-400 mt-1 line-clamp-2">{{ $exp->description }}</p>@endif
                </x-slot:summary>
                @include('candidate.profile.fields.experience', ['item' => $exp, 'form' => $section.'-'.$exp->id, 'internship' => $conf['internships']])
            </x-profile.item>
        @empty
            <p class="text-sm text-gray-400">{{ __('profile.none') }}</p>
        @endforelse

        <x-profile.add-form :form="$section.'-new'" :store-url="route('candidate.profile.items.store', $section)"
            :label="$conf['internships'] ? 'Ajouter un stage' : 'Ajouter une expérience'">
            @include('candidate.profile.fields.experience', ['item' => null, 'form' => $section.'-new', 'internship' => $conf['internships']])
        </x-profile.add-form>
    </x-profile.section>
@endforeach

{{-- ─── Diplômes ─── --}}
<x-profile.section id="educations" :title="__('profile.sections.educations')" :hint="__('profile.hints.educations')" :count="$educations->count()">
    @forelse($educations as $edu)
        <x-profile.item :form="'diplomes-'.$edu->id"
            :update-url="route('candidate.profile.items.update', ['diplomes', $edu->id])"
            :delete-url="route('candidate.profile.items.destroy', ['diplomes', $edu->id])">
            <x-slot:summary>
                <div class="font-medium">
                    {{ $edu->degree ?? '—' }}
                    @if($edu->level)<span class="ml-1 text-xs font-normal px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">{{ __('profile.education_levels')[$edu->level] ?? $edu->level }}</span>@endif
                </div>
                <div class="text-indigo-600 dark:text-indigo-400">{{ $edu->school }}@if($edu->field_of_study) · {{ $edu->field_of_study }}@endif</div>
                <div class="text-xs text-gray-500">
                    {{ $edu->start_year }} — {{ $edu->current ? __('profile.in_progress').($edu->end_year ? " ({$edu->end_year})" : '') : $edu->end_year }}
                    @if($edu->grade) · {{ __('profile.fields.grade') }} : {{ $edu->grade }}@endif
                </div>
            </x-slot:summary>
            @include('candidate.profile.fields.education', ['item' => $edu, 'form' => 'diplomes-'.$edu->id])
        </x-profile.item>
    @empty
        <p class="text-sm text-gray-400">{{ __('profile.none') }}</p>
    @endforelse

    <x-profile.add-form form="diplomes-new" :store-url="route('candidate.profile.items.store', 'diplomes')" label="Ajouter un diplôme">
        @include('candidate.profile.fields.education', ['item' => null, 'form' => 'diplomes-new'])
    </x-profile.add-form>
</x-profile.section>

{{-- ─── Formations et certifications ─── --}}
<x-profile.section id="trainings" :title="__('profile.sections.trainings')" :hint="__('profile.hints.trainings')" :count="$trainings->count()">
    @forelse($trainings as $cert)
        <x-profile.item :form="'formations-'.$cert->id"
            :update-url="route('candidate.profile.items.update', ['formations', $cert->id])"
            :delete-url="route('candidate.profile.items.destroy', ['formations', $cert->id])">
            <x-slot:summary>
                <div class="font-medium">
                    {{ $cert->name }}
                    <span class="ml-1 text-xs font-normal px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ __('profile.certification_kinds')[$cert->kind] ?? $cert->kind }}</span>
                </div>
                <div class="text-xs text-gray-500">
                    {{ collect([$cert->issuer, $cert->issued_at?->format('m/Y'), $cert->duration_hours ? $cert->duration_hours.' h' : null])->filter()->implode(' · ') }}
                </div>
            </x-slot:summary>
            @include('candidate.profile.fields.training', ['item' => $cert, 'form' => 'formations-'.$cert->id])
        </x-profile.item>
    @empty
        <p class="text-sm text-gray-400">{{ __('profile.none') }}</p>
    @endforelse

    <x-profile.add-form form="formations-new" :store-url="route('candidate.profile.items.store', 'formations')" label="Ajouter une formation ou une certification">
        @include('candidate.profile.fields.training', ['item' => null, 'form' => 'formations-new'])
    </x-profile.add-form>
</x-profile.section>

{{-- ─── Compétences ─── --}}
<x-profile.section id="skills" :title="__('profile.sections.skills')" :hint="__('profile.hints.skills')" :count="$candidate->skills->count()">
    @forelse($candidate->skills->sortBy('name') as $skill)
        <x-profile.item :form="'skills-'.$skill->id"
            :update-url="route('candidate.profile.skills.update', $skill)"
            :delete-url="route('candidate.profile.skills.destroy', $skill)">
            <x-slot:summary>
                <span class="font-medium">{{ $skill->name }}</span>
                <span class="text-xs text-gray-500">
                    · {{ __('profile.skill_levels')[$skill->pivot->level] ?? $skill->pivot->level }}
                    @if($skill->pivot->years) · {{ $skill->pivot->years }} an(s)@endif
                </span>
            </x-slot:summary>
            <div class="grid sm:grid-cols-2 gap-3">
                <x-form.field :form="'skills-'.$skill->id" name="level" required :label="__('profile.fields.skill_level')" :options="__('profile.skill_levels')" :value="$skill->pivot->level" />
                <x-form.field :form="'skills-'.$skill->id" name="years" type="number" min="0" max="50" :label="__('profile.fields.years')" :value="$skill->pivot->years" />
            </div>
        </x-profile.item>
    @empty
        <p class="text-sm text-gray-400">{{ __('profile.none') }}</p>
    @endforelse

    <x-profile.add-form form="skills-new" :store-url="route('candidate.profile.skills.store')" label="Ajouter une compétence">
        <div class="grid sm:grid-cols-3 gap-3">
            <x-form.field form="skills-new" name="name" required :label="__('profile.fields.skill')" maxlength="100" placeholder="Ex. Laravel, Excel, Gestion de projet" list="skill-suggestions" autocomplete="off" />
            <x-form.field form="skills-new" name="level" required :label="__('profile.fields.skill_level')" :options="__('profile.skill_levels')" value="intermediate" />
            <x-form.field form="skills-new" name="years" type="number" min="0" max="50" :label="__('profile.fields.years')" />
        </div>
        <datalist id="skill-suggestions">
            @foreach($skillSuggestions as $name)<option value="{{ $name }}">@endforeach
        </datalist>
    </x-profile.add-form>
</x-profile.section>

{{-- ─── Langues ─── --}}
<x-profile.section id="languages" :title="__('profile.sections.languages')" :count="$candidate->languages->count()">
    @forelse($candidate->languages as $lang)
        <x-profile.item :form="'langues-'.$lang->id"
            :update-url="route('candidate.profile.items.update', ['langues', $lang->id])"
            :delete-url="route('candidate.profile.items.destroy', ['langues', $lang->id])">
            <x-slot:summary>
                <span class="font-medium">{{ $lang->name }}</span>
                <span class="text-xs text-gray-500">· {{ __('profile.language_levels')[$lang->level] ?? $lang->level }}</span>
            </x-slot:summary>
            <div class="grid sm:grid-cols-2 gap-3">
                <x-form.field :form="'langues-'.$lang->id" name="name" required :label="__('profile.fields.language')" :value="$lang->name" maxlength="100" />
                <x-form.field :form="'langues-'.$lang->id" name="level" required :label="__('profile.fields.language_level')" :options="__('profile.language_levels')" :value="$lang->level" />
            </div>
        </x-profile.item>
    @empty
        <p class="text-sm text-gray-400">{{ __('profile.none') }}</p>
    @endforelse

    <x-profile.add-form form="langues-new" :store-url="route('candidate.profile.items.store', 'langues')" label="Ajouter une langue">
        <div class="grid sm:grid-cols-2 gap-3">
            <x-form.field form="langues-new" name="name" required :label="__('profile.fields.language')" maxlength="100" placeholder="Ex. Arabe, Français, Anglais, Amazigh" />
            <x-form.field form="langues-new" name="level" required :label="__('profile.fields.language_level')" :options="__('profile.language_levels')" value="b2" />
        </div>
    </x-profile.add-form>
</x-profile.section>

{{-- ─── Projets ─── --}}
<x-profile.section id="projects" :title="__('profile.sections.projects')" :hint="__('profile.hints.projects')" :count="$projects->count()">
    @forelse($projects as $project)
        <x-profile.item :form="'projets-'.$project->id"
            :update-url="route('candidate.profile.items.update', ['projets', $project->id])"
            :delete-url="route('candidate.profile.items.destroy', ['projets', $project->id])">
            <x-slot:summary>
                <div class="font-medium">{{ $project->name }}</div>
                <div class="text-xs text-gray-500">
                    @if($project->start_date){{ $period($project->start_date, $project->end_date, $project->current) }}@endif
                    @if($project->technologies) · {{ implode(', ', $project->technologies) }}@endif
                </div>
            </x-slot:summary>
            @include('candidate.profile.fields.project', ['item' => $project, 'form' => 'projets-'.$project->id])
        </x-profile.item>
    @empty
        <p class="text-sm text-gray-400">{{ __('profile.none') }}</p>
    @endforelse

    <x-profile.add-form form="projets-new" :store-url="route('candidate.profile.items.store', 'projets')" label="Ajouter un projet">
        @include('candidate.profile.fields.project', ['item' => null, 'form' => 'projets-new'])
    </x-profile.add-form>
</x-profile.section>
