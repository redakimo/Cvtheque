{{-- Bouton « Ajouter » et formulaire d'ajout d'un élément. --}}
@props(['form', 'storeUrl', 'label'])

@php $open = $errors->getBag($form)->any(); @endphp

<div x-data="{ adding: @js($open) }" class="mt-3">
    <button type="button" x-show="!adding" @click="adding = true"
            class="px-3 py-1.5 text-sm border border-dashed border-indigo-300 dark:border-indigo-700 text-indigo-600 dark:text-indigo-400 rounded-lg hover:bg-indigo-50 dark:hover:bg-indigo-900/20">
        + {{ $label }}
    </button>

    <form x-show="adding" @unless($open) x-cloak @endunless method="POST" action="{{ $storeUrl }}" class="space-y-3 p-4 bg-indigo-50/50 dark:bg-indigo-900/10 border border-indigo-100 dark:border-indigo-900 rounded-lg">
        @csrf
        <input type="hidden" name="_form" value="{{ $form }}">
        {{ $slot }}
        <div class="flex gap-2 pt-1">
            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium">{{ __('profile.add') }}</button>
            <button type="button" @click="adding = false" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm">{{ __('profile.cancel') }}</button>
        </div>
    </form>
</div>
