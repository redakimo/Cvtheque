@props(['id', 'title', 'hint' => null, 'count' => null])

<section id="{{ $id }}" class="scroll-mt-24 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
    <div class="mb-3">
        <h2 class="font-semibold text-lg">
            {{ $title }}
            @if($count)<span class="ml-1 text-sm font-normal text-gray-400">({{ $count }})</span>@endif
        </h2>
        @if($hint)<p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $hint }}</p>@endif
    </div>

    {{ $slot }}
</section>
