{{-- $item : Experience|null, $form : id du formulaire, $internship : bool --}}
@php
    $types = $internship ? \App\Models\Experience::INTERNSHIP_TYPES : \App\Models\Experience::EMPLOYMENT_TYPES;
    $labels = __($internship ? 'profile.internship_types' : 'profile.employment_types');
    $current = old('_form') === $form ? (bool) old('current') : (bool) $item?->current;
@endphp

<div class="grid sm:grid-cols-2 gap-3" x-data="{ current: @js($current) }">
    <x-form.field class="sm:col-span-2" :form="$form" name="position" required
        :label="__($internship ? 'profile.fields.internship_subject' : 'profile.fields.position')"
        :value="$item?->position" maxlength="150" />
    <x-form.field :form="$form" name="company_name" required :label="__('profile.fields.company_name')" :value="$item?->company_name" maxlength="150" />
    <x-form.field :form="$form" name="employment_type" required
        :label="__($internship ? 'profile.fields.internship_type' : 'profile.fields.employment_type')"
        :options="collect($types)->mapWithKeys(fn ($t) => [$t => $labels[$t]])->all()"
        :value="$item?->employment_type ?? ($internship ? 'stage_pfe' : 'cdi')" />
    <x-form.field :form="$form" name="sector" :label="__('profile.fields.sector')" :value="$item?->sector" maxlength="100" placeholder="Ex. Banque, Télécoms, Industrie…" />
    <x-form.field :form="$form" name="location" :label="__('profile.fields.location')" :value="$item?->location" maxlength="150" placeholder="Ex. Casablanca" />
    <x-form.field :form="$form" name="start" type="month" required :label="__('profile.fields.start')" :value="$item?->start_date?->format('Y-m')" />
    <div>
        <x-form.field :form="$form" name="end" type="month" :label="__('profile.fields.end')" :value="$item?->end_date?->format('Y-m')" x-bind:disabled="current" />
        <x-form.checkbox class="mt-2" :form="$form" name="current" :checked="$item?->current"
            :label="__($internship ? 'profile.fields.current_internship' : 'profile.fields.current')" x-model="current" />
    </div>
    <x-form.field class="sm:col-span-2" :form="$form" name="description" type="textarea" :label="__('profile.fields.description')" :value="$item?->description" maxlength="3000" />
    <x-form.field class="sm:col-span-2" :form="$form" name="achievements" type="textarea" rows="3" :label="__('profile.fields.achievements')"
        :value="implode(PHP_EOL, $item?->achievements ?? [])" maxlength="3000" />
</div>
