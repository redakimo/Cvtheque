{{--
    Champ de formulaire d'un élément du profil.
    Plusieurs formulaires coexistent sur la page : seule la saisie du formulaire
    envoyé (champ caché _form) est reprise, avec les erreurs de son sac.
--}}
@props([
    'label',
    'name',
    'form',
    'value' => null,
    'type' => 'text',
    'options' => null,
    'required' => false,
    'placeholder' => null,
    'rows' => 3,
])

@php
    $current = old('_form') === $form ? old($name) : $value;
    $error = $errors->getBag($form)->first($name);
    $id = $form.'-'.$name;
    $input = 'w-full px-3 py-2 border rounded-lg text-sm bg-white dark:bg-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none disabled:opacity-50 '
        .($error ? 'border-red-400' : 'border-gray-300 dark:border-gray-600');
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
        {{ $label }}@if($required)<span class="text-red-500"> *</span>@endif
    </label>

    @if($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" class="{{ $input }}" @required($required) {{ $attributes->except('class') }}>
            @unless($required)<option value="">—</option>@endunless
            @foreach($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}" class="{{ $input }} resize-y" @required($required) {{ $attributes->except('class') }}>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" placeholder="{{ $placeholder }}" class="{{ $input }}" @required($required) {{ $attributes->except('class') }}>
    @endif

    @if($error)
        <p class="mt-1 text-xs text-red-600">{{ $error }}</p>
    @endif
</div>
