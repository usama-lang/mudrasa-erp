{{-- Monthly attendance grid, shared by the report screen and the print view. --}}
@php
    $short = ['present' => bi('P'), 'absent' => bi('A'), 'leave' => bi('L'), 'late' => bi('Lt')];
    $cellClass = ['present' => 'text-emerald-700', 'absent' => 'text-red-600 font-bold', 'leave' => 'text-amber-600', 'late' => 'text-sky-700'];
@endphp
<table class="tiny w-full text-xs">
    <thead>
        <tr>
            <th class="px-1 py-1 text-start">{{ bi('Name') }}</th>
            @for ($d = 1; $d <= $grid['days']; $d++)
                <th class="px-0.5 py-1 num">{{ $d }}</th>
            @endfor
            <th class="px-1 py-1 num">{{ bi('P') }}</th>
            <th class="px-1 py-1 num">{{ bi('A') }}</th>
            <th class="px-1 py-1 num">{{ bi('L') }}</th>
            <th class="px-1 py-1 num">{{ bi('Lt') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($grid['rows'] as $row)
            <tr class="border-b border-gray-100 dark:border-gray-700">
                <td class="px-1 py-0.5 text-start whitespace-nowrap">{{ $row['name'] }}</td>
                @foreach ($row['days'] as $status)
                    <td class="px-0.5 py-0.5 num {{ $status ? $cellClass[$status] : 'text-gray-300' }}">{{ $status ? $short[$status] : '·' }}</td>
                @endforeach
                <td class="px-1 py-0.5 num font-semibold">{{ $row['totals']['present'] }}</td>
                <td class="px-1 py-0.5 num font-semibold">{{ $row['totals']['absent'] }}</td>
                <td class="px-1 py-0.5 num font-semibold">{{ $row['totals']['leave'] }}</td>
                <td class="px-1 py-0.5 num font-semibold">{{ $row['totals']['late'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
