@php
    $barColor = fn (?int $s) => match (true) {
        $s === null => 'bg-gray-300 dark:bg-gray-600',
        $s >= 75 => 'bg-emerald-500',
        $s >= 50 => 'bg-amber-500',
        default => 'bg-rose-500',
    };
    $skills = $criteria['skills'] ?? [];
@endphp

@if($compact)
    {{-- Version courte : score, compétences, détail dépliable --}}
    <div {{ $attributes->merge(['class' => 'text-xs']) }}>
        @if(!empty($skills['matched']) || !empty($skills['implied']) || !empty($skills['missing_required']))
            <div class="flex flex-wrap gap-1 mt-1">
                @foreach($skills['matched'] ?? [] as $name)
                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">{{ $name }}</span>
                @endforeach
                @foreach($skills['implied'] ?? [] as $item)
                    <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300" title="{{ __('matching.skills.implied_hint') }}">{{ __('matching.skills.implied_via', $item) }}</span>
                @endforeach
                @foreach($skills['missing_required'] ?? [] as $name)
                    <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 line-through dark:bg-rose-900/30 dark:text-rose-300">{{ $name }}</span>
                @endforeach
            </div>
        @endif
        @if($criteria && !$legacy)
            <details class="mt-1.5">
                <summary class="cursor-pointer text-indigo-600 hover:underline">{{ __('matching.title') }}</summary>
                <ul class="mt-1.5 space-y-1 text-gray-600 dark:text-gray-300">
                    @foreach($criteria as $key => $criterion)
                        <li>
                            <span class="font-medium">{{ __('matching.criteria.'.$key) }}</span>
                            — {{ $criterion['score'] === null ? __('matching.not_evaluated') : $criterion['score'].'/100' }}
                            @if($criterion['reason'])
                                <span class="text-gray-500">· {{ __($criterion['reason']['key'], $criterion['reason']['params']) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
@else
    <div {{ $attributes->merge(['class' => 'bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5']) }}>
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold">{{ __('matching.title') }}</h2>
            <div class="text-2xl font-bold text-indigo-600">{{ $score }}<span class="text-sm text-gray-400">/100</span></div>
        </div>

        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ __('matching.disclaimer') }}</p>
        @if($legacy)
            <p class="mt-1 text-xs text-gray-400">{{ __('matching.legacy') }}</p>
        @endif

        <div class="mt-4 space-y-4">
            @foreach($criteria as $key => $criterion)
                <div>
                    <div class="flex items-baseline justify-between text-sm">
                        <span class="font-medium">
                            {{ __('matching.criteria.'.$key) }}
                            <span class="text-xs font-normal text-gray-400">({{ __('matching.weight', ['weight' => $criterion['weight']]) }})</span>
                        </span>
                        @if($criterion['score'] === null)
                            <span class="text-xs text-gray-400" title="{{ __('matching.not_evaluated_hint') }}">{{ __('matching.not_evaluated') }}</span>
                        @else
                            <span class="font-semibold">{{ $criterion['score'] }}/100</span>
                        @endif
                    </div>
                    <div class="mt-1 h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                        <div class="h-full rounded-full {{ $barColor($criterion['score']) }}" style="width: {{ $criterion['score'] ?? 0 }}%"></div>
                    </div>
                    @if($criterion['reason'])
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">{{ __($criterion['reason']['key'], $criterion['reason']['params']) }}</p>
                    @endif

                    @if($key === 'skills')
                        <dl class="mt-2 grid gap-1.5 text-xs">
                            @foreach([
                                'matched' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
                                'implied' => 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300',
                                'missing_required' => 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300',
                                'missing_optional' => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
                            ] as $group => $chipClass)
                                @if(!empty($criterion[$group]))
                                    <div class="flex flex-wrap items-center gap-1">
                                        <dt class="w-40 shrink-0 text-gray-500" @if($group === 'implied') title="{{ __('matching.skills.implied_hint') }}" @endif>
                                            {{ __('matching.skills.'.$group) }}
                                        </dt>
                                        @foreach($criterion[$group] as $item)
                                            <dd class="px-1.5 py-0.5 rounded {{ $chipClass }}">
                                                {{ is_array($item) ? __('matching.skills.implied_via', $item) : $item }}
                                            </dd>
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </dl>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif
