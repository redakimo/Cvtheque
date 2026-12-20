{{-- $item : Certification|null, $form : id du formulaire --}}
<div class="grid sm:grid-cols-2 gap-3">
    <x-form.field :form="$form" name="kind" required :label="__('profile.fields.kind')" :options="__('profile.certification_kinds')" :value="$item?->kind ?? 'training'" />
    <x-form.field :form="$form" name="name" required :label="__('profile.fields.name_training')" :value="$item?->name" maxlength="200" placeholder="Ex. AWS Certified Developer, Gestion de projet Agile" />
    <x-form.field :form="$form" name="issuer" :label="__('profile.fields.issuer')" :value="$item?->issuer" maxlength="200" placeholder="Ex. OFPPT, Coursera, Microsoft" />
    <x-form.field :form="$form" name="duration_hours" type="number" min="1" max="5000" :label="__('profile.fields.duration_hours')" :value="$item?->duration_hours" />
    <x-form.field :form="$form" name="issued_at" type="month" :label="__('profile.fields.issued_at')" :value="$item?->issued_at?->format('Y-m')" />
    <x-form.field :form="$form" name="expires_at" type="month" :label="__('profile.fields.expires_at')" :value="$item?->expires_at?->format('Y-m')" />
    <x-form.field :form="$form" name="credential_id" :label="__('profile.fields.credential_id')" :value="$item?->credential_id" maxlength="100" />
    <x-form.field :form="$form" name="credential_url" type="url" :label="__('profile.fields.credential_url')" :value="$item?->credential_url" maxlength="255" placeholder="https://" />
    <x-form.field class="sm:col-span-2" :form="$form" name="description" type="textarea" rows="2" :label="__('profile.fields.description')" :value="$item?->description" maxlength="2000" />
</div>
