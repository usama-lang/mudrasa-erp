{{-- Class result sheet table, shared by the results screen and its print view. --}}
@php $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); @endphp
<table class="w-full text-sm text-start">
    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
        <tr>
            <th class="px-2 py-2 num">{{ bi('Position') }}</th>
            <th class="px-2 py-2">{{ bi('Name') }}</th>
            @foreach ($subjects as $subject)
                <th class="px-2 py-2 num">{{ $subject->name }}<div class="font-normal text-gray-400">{{ $subject->total_marks }}</div></th>
            @endforeach
            <th class="px-2 py-2 num">{{ bi('Total') }}<div class="font-normal text-gray-400">{{ $max_total }}</div></th>
            <th class="px-2 py-2 num">%</th>
            <th class="px-2 py-2 num">{{ bi('Grade') }}</th>
            @if (! empty($withActions))
                <th class="px-2 py-2">{{ bi('Actions') }}</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            <tr class="border-b border-gray-100 dark:border-gray-700">
                <td class="px-2 py-1 num font-semibold">{{ $row['position'] ?? '—' }}</td>
                <td class="px-2 py-1 whitespace-nowrap">
                    <div class="font-medium">{{ $row['student']->student_name }}</div>
                    <div class="text-xs text-gray-500">{{ $row['student']->father_name }}</div>
                </td>
                @foreach ($subjects as $subject)
                    @php $cell = $row['cells'][$subject->id]; @endphp
                    <td class="px-2 py-1 num {{ $cell['failed'] ? 'text-red-600 font-semibold badge-fail' : '' }}">
                        @if ($cell['absent'])
                            {{ bi('Absent') }}
                        @elseif ($cell['value'] === null)
                            <span class="text-gray-300">·</span>
                        @else
                            {{ $fmt($cell['value']) }}
                        @endif
                    </td>
                @endforeach
                <td class="px-2 py-1 num font-semibold">{{ $fmt($row['obtained']) }}</td>
                <td class="px-2 py-1 num">{{ $fmt($row['percentage']) }}</td>
                <td class="px-2 py-1 num {{ $row['passed'] ? 'text-emerald-700 badge-pass' : 'text-red-600 badge-fail' }}">
                    {{ $row['grade'] ?? bi('Incomplete') }}
                </td>
                @if (! empty($withActions))
                    <td class="px-2 py-1">
                        <a target="_blank" rel="noopener" class="btn btn-default btn-xs"
                           href="{{ route('school.exams.card', ['exam' => $exam->id, 'student' => $row['student']->id]) }}">
                            <iconify-icon icon="lucide:printer" width="14" aria-hidden="true"></iconify-icon>
                            {{ bi('Result Card') }}
                        </a>
                    </td>
                @endif
            </tr>
        @endforeach
    </tbody>
</table>
