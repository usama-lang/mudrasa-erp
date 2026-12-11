{{--
    Average percentage and top three per subject. Shared by the results screen and the print view.
    $groups: one item per class or category; $structure: the exam's subjects; $groupLabel: heading of the first column.
--}}
@php
    $columns = collect($structure['subjects'])->map(fn ($s) => ['key' => $s['id'], 'name' => $s['name'], 'total' => $s['total']])
        ->prepend(['key' => 'total', 'name' => bi('Whole exam'), 'total' => array_sum(array_column($structure['subjects'], 'total'))]);
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
@endphp
<table class="w-full text-sm text-start report">
    <thead class="bg-gray-50 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">
        <tr>
            <th class="px-2 py-2 text-start">{{ $groupLabel }}</th>
            @foreach ($columns as $column)
                <th class="px-2 py-2 text-start">{{ $column['name'] }} <span class="font-normal tabular-nums">({{ $column['total'] }})</span></th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($groups as $group)
            <tr class="border-b border-gray-100 align-top dark:border-gray-700">
                <td class="whitespace-nowrap px-2 py-2">
                    <bdi class="font-semibold text-gray-900 dark:text-white">{{ $group['label'] }}</bdi>
                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ bi('Students') }}: {{ $group['students'] }}</div>
                </td>
                @foreach ($columns as $column)
                    @php $cell = $group['cells'][$column['key']]; @endphp
                    <td class="px-2 py-2">
                        @if ($cell['average'] === null)
                            <span class="text-gray-400">—</span>
                        @else
                            <div class="mb-1 text-xs text-gray-500 dark:text-gray-400">{{ bi('Average marks') }}: <bdi dir="ltr" class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ $fmt($cell['average']) }}%</bdi></div>
                            <ol class="flex flex-col gap-1">
                                @foreach ($cell['top'] as $i => $top)
                                    <li class="flex items-baseline gap-1 whitespace-nowrap">
                                        <span class="text-xs tabular-nums text-gray-400">{{ $i + 1 }}.</span>
                                        <span class="text-gray-900 dark:text-white">{{ $top['name'] }}</span>
                                        <bdi dir="ltr" class="text-xs tabular-nums text-gray-500 dark:text-gray-400">{{ $fmt($top['obtained']) }} ({{ $fmt($top['percentage']) }}%)</bdi>
                                    </li>
                                @endforeach
                            </ol>
                            @if ($cell['more'])
                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ bi('Others equal to third:') }} {{ $cell['more'] }}</div>
                            @endif
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
