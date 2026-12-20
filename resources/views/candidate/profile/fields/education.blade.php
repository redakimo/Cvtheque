{{-- $item : Education|null, $form : id du formulaire --}}
@php
    $levels = collect(\App\Models\Education::LEVELS)->mapWithKeys(fn ($l) => [$l => __('profile.education_levels')[$l]])->all();
    $current = old('_form') === $form ? (bool) old('current') : (bool) $item?->current;
@endphp

<div class="grid sm:grid-cols-2 gap-3" x-data="{ current: @js($current) }">
    <x-form.field class="sm:col-span-2" :form="$form" name="degree" required :label="__('profile.fields.degree')" :value="$item?->degree" maxlength="200" placeholder="Ex. Diplôme d'ingénieur d'État en génie informatique" />
    <x-form.field :form="$form" name="level" :label="__('profile.fields.level')" :options="$levels" :value="$item?->level" />
    <x-form.field :form="$form" name="field_of_study" :label="__('profile.fields.field_of_study')" :value="$item?->field_of_study" maxlength="200" />
    <x-form.field :form="$form" name="school" required :label="__('profile.fields.school')" :value="$item?->school" maxlength="200" placeholder="Ex. ENSIAS, Université Hassan II…" />
    <x-form.field :form="$form" name="location" :label="__('profile.fields.location')" :value="$item?->location" maxlength="150" />
    <x-form.field :form="$form" name="start_year" type="number" required min="1950" :max="date('Y') + 1" :label="__('profile.fields.start_year')" :value="$item?->start_year" />
    <div>
        <x-form.field :form="$form" name="end_year" type="number" min="1950" :max="date('Y') + 8" :label="__('profile.fields.end_year')" :value="$item?->end_year" />
        <x-form.checkbox class="mt-2" :form="$form" name="current" :checked="$item?->current" :label="__('profile.fields.current_education')" x-model="current" />
    </div>
    <x-form.field :form="$form" name="grade" :label="__('profile.fields.grade')" :value="$item?->grade" maxlength="100" placeholder="Ex. Bien, Très bien" />
    <x-form.field class="sm:col-span-2" :form="$form" name="description" :label="__('profile.fields.description')" :value="$item?->description" maxlength="255" placeholder="Ex. Projet de fin d'études, options suivies…" />
</div>
