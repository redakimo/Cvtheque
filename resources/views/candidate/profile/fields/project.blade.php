{{-- $item : Project|null, $form : id du formulaire --}}
@php $current = old('_form') === $form ? (bool) old('current') : (bool) $item?->current; @endphp

<div class="grid sm:grid-cols-2 gap-3" x-data="{ current: @js($current) }">
    <x-form.field class="sm:col-span-2" :form="$form" name="name" required :label="__('profile.fields.project_name')" :value="$item?->name" maxlength="200" />
    <x-form.field class="sm:col-span-2" :form="$form" name="description" type="textarea" :label="__('profile.fields.description')" :value="$item?->description" maxlength="3000" />
    <x-form.field :form="$form" name="start" type="month" :label="__('profile.fields.start')" :value="$item?->start_date?->format('Y-m')" />
    <div>
        <x-form.field :form="$form" name="end" type="month" :label="__('profile.fields.end')" :value="$item?->end_date?->format('Y-m')" x-bind:disabled="current" />
        <x-form.checkbox class="mt-2" :form="$form" name="current" :checked="$item?->current" :label="__('profile.fields.current_project')" x-model="current" />
    </div>
    <x-form.field :form="$form" name="url" type="url" :label="__('profile.fields.url')" :value="$item?->url" maxlength="255" placeholder="https://" />
    <x-form.field :form="$form" name="github_url" type="url" :label="__('profile.fields.github_url')" :value="$item?->github_url" maxlength="255" placeholder="https://github.com/…" />
    <x-form.field class="sm:col-span-2" :form="$form" name="technologies" :label="__('profile.fields.technologies')" :value="implode(', ', $item?->technologies ?? [])" maxlength="500" placeholder="Ex. Laravel, Vue.js, PostgreSQL" />
</div>
