@props(['label', 'name', 'form', 'checked' => false])

@php
    $isChecked = old('_form') === $form ? (bool) old($name) : (bool) $checked;
@endphp

<label {{ $attributes->only('class')->merge(['class' => 'flex items-center gap-2 text-sm cursor-pointer']) }}>
    <input type="checkbox" name="{{ $name }}" value="1" @checked($isChecked) class="rounded text-indigo-600" {{ $attributes->except('class') }}>
    {{ $label }}
</label>
