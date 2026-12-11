{{-- First three of every subject, one line per class or category. $groups, $structure, $groupLabel. Used on screen and in print. --}}
@php
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $columns = collect($structure['subjects'])->map(fn ($s) => [$s['id'], $s['name'], $s['total']])
        ->prepend(['total', bi('Whole exam'), array_sum(array_column($structure['subjects'], 'total'))]);
@endphp
<table class="w-full text-sm text-start report">
    <thead class="bg-gray-50 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">
        <tr>
            <th class="px-2 py-2 text-start">{{ $groupLabel }}</th>
            @foreach ($columns as [$key, $name, $total])
                <th class="px-2 py-2 text-start">{{ $name }} <span class="font-normal tabular-nums">({{ $total }})</span></th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($groups as $group)
            <tr class="border-b border-gray-100 align-top dark:border-gray-700">
                <td class="whitespace-nowrap px-2 py-2 font-semibold text-gray-900 dark:text-white"><bdi>{{ $group['label'] }}</bdi></td>
                @foreach ($columns as [$key, $name, $total])
                    @php $top = $group['top'][$key]; @endphp
                    <td class="px-2 py-2">
                        @if ($top['names'] === [])
                            <span class="text-gray-400">—</span>
                        @endif
                        <ol class="flex flex-col gap-1">
                            @foreach ($top['names'] as $entry)
                                <li class="flex items-baseline gap-1 whitespace-nowrap">
                                    <span class="text-xs tabular-nums text-gray-400">{{ $entry['position'] }}.</span>
                                    <span class="text-gray-900 dark:text-white">{{ $entry['name'] }}</span>
                                    <bdi dir="ltr" class="text-xs tabular-nums text-gray-500 dark:text-gray-400">{{ $fmt($entry['obtained']) }} ({{ $fmt($entry['percentage']) }}%)</bdi>
                                </li>
                            @endforeach
                        </ol>
                        @if ($top['more'])
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ bi('More with the same marks as the last name:') }} {{ $top['more'] }}</div>
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
