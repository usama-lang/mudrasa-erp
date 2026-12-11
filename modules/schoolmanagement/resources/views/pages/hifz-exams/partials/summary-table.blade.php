{{-- Counts and averages, one line per class or category. $groups, $structure, $groupLabel. Used on screen and in print. --}}
@php $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); @endphp
<table class="w-full text-sm text-start">
    <thead class="bg-gray-50 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">
        <tr>
            <th class="px-2 py-2 text-start">{{ $groupLabel }}</th>
            @foreach ([bi('Students'), bi('Appeared'), bi('Passed'), bi('Failed'), bi('Pass %')] as $label)
                <th class="px-2 py-2 text-center num">{{ $label }}</th>
            @endforeach
            @foreach ($structure['subjects'] as $subject)
                <th class="px-2 py-2 text-center num">{{ $subject['name'] }} %</th>
            @endforeach
            <th class="px-2 py-2 text-center num">{{ bi('Overall average') }} %</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($groups as $group)
            <tr class="border-b border-gray-100 dark:border-gray-700">
                <td class="whitespace-nowrap px-2 py-1.5 font-semibold text-gray-900 dark:text-white"><bdi>{{ $group['label'] }}</bdi></td>
                @foreach (['students', 'appeared', 'passed', 'failed'] as $key)
                    <td class="px-2 py-1.5 text-center tabular-nums num">{{ $group[$key] }}</td>
                @endforeach
                <td class="px-2 py-1.5 text-center tabular-nums num">{{ $fmt($group['pass_percentage']) }}</td>
                @foreach ($structure['subjects'] as $subject)
                    <td class="px-2 py-1.5 text-center tabular-nums num">{{ $fmt($group['averages'][$subject['id']]) }}</td>
                @endforeach
                <td class="px-2 py-1.5 text-center font-semibold tabular-nums num">{{ $fmt($group['overall_average']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
