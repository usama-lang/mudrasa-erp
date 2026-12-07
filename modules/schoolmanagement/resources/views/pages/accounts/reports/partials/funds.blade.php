@php $m = fn ($v) => number_format((float) $v, 2); @endphp
<table class="w-full text-sm text-start">
    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
        <tr>
            <th class="px-2 py-2">{{ bi('Fund') }}</th>
            <th class="px-2 py-2 num text-end">{{ bi('Brought forward') }}</th>
            <th class="px-2 py-2 num text-end">{{ bi('Received') }}</th>
            <th class="px-2 py-2 num text-end">{{ bi('Spent') }}</th>
            <th class="px-2 py-2 num text-end">{{ bi('Balance') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            <tr class="border-b border-gray-100 dark:border-gray-700">
                <td class="px-2 py-1">
                    {{ $row['fund']->name }}
                    @if ($row['fund']->is_restricted)<span class="badge badge-warning ms-1">{{ bi('Restricted') }}</span>@endif
                </td>
                <td class="px-2 py-1 num text-end tabular-nums">{{ $m($row['opening']) }}</td>
                <td class="px-2 py-1 num text-end tabular-nums">{{ $m($row['received']) }}</td>
                <td class="px-2 py-1 num text-end tabular-nums">{{ $m($row['spent']) }}</td>
                <td class="px-2 py-1 num text-end font-semibold tabular-nums {{ $row['closing'] < 0 ? 'text-red-600 badge-fail' : '' }}">{{ $m($row['closing']) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr class="totals font-semibold bg-gray-50 dark:bg-white/5">
            <td class="px-2 py-2">{{ bi('Total') }}</td>
            <td class="px-2 py-2 num text-end tabular-nums">{{ $m($rows->sum('opening')) }}</td>
            <td class="px-2 py-2 num text-end tabular-nums">{{ $m($rows->sum('received')) }}</td>
            <td class="px-2 py-2 num text-end tabular-nums">{{ $m($rows->sum('spent')) }}</td>
            <td class="px-2 py-2 num text-end tabular-nums">{{ $m($rows->sum('closing')) }}</td>
        </tr>
    </tfoot>
</table>
