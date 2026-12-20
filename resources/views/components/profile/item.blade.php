{{-- Élément existant : résumé, puis formulaire de modification dépliable. --}}
@props(['form', 'updateUrl', 'deleteUrl'])

@php $open = $errors->getBag($form)->any(); @endphp

<div x-data="{ editing: @js($open) }" class="py-3 border-t border-gray-100 dark:border-gray-700 first:border-t-0">
    <div x-show="!editing" class="flex items-start justify-between gap-4">
        <div class="min-w-0 text-sm">{{ $summary }}</div>
        <div class="flex items-center gap-3 shrink-0 text-xs">
            <button type="button" @click="editing = true" class="text-indigo-600 hover:underline">{{ __('profile.edit') }}</button>
            <form method="POST" action="{{ $deleteUrl }}" onsubmit="return confirm(@js(__('profile.confirm_delete')))">
                @csrf @method('DELETE')
                <button type="submit" class="text-red-600 hover:underline">{{ __('profile.delete') }}</button>
            </form>
        </div>
    </div>

    <form x-show="editing" @unless($open) x-cloak @endunless method="POST" action="{{ $updateUrl }}" class="space-y-3 p-4 bg-gray-50 dark:bg-gray-900/40 rounded-lg">
        @csrf @method('PUT')
        <input type="hidden" name="_form" value="{{ $form }}">
        {{ $slot }}
        <div class="flex gap-2 pt-1">
            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium">{{ __('profile.save') }}</button>
            <button type="button" @click="editing = false" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm">{{ __('profile.cancel') }}</button>
        </div>
    </form>
</div>
