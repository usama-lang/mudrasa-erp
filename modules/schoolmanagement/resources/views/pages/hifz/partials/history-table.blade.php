{{-- Lesson history table, shared by the progress screen and its print view. --}}
<table class="w-full text-sm text-start">
    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
        <tr>
            <th class="px-3 py-2">{{ bi('Date') }}</th>
            <th class="px-3 py-2">{{ bi('Sabaq') }}</th>
            <th class="px-3 py-2">{{ bi('Sabqi') }}</th>
            <th class="px-3 py-2">{{ bi('Manzil') }}</th>
            <th class="px-3 py-2">{{ bi('Quality') }}</th>
            <th class="px-3 py-2">{{ bi('Remarks') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($records as $record)
            <tr class="border-b border-gray-100 dark:border-gray-700">
                <td class="px-3 py-1 ltr whitespace-nowrap">{{ $record->date->format('d-m-Y') }}</td>
                <td class="px-3 py-1">{{ $record->sabaq ?? '—' }}</td>
                <td class="px-3 py-1">{{ $record->sabqi ?? '—' }}</td>
                <td class="px-3 py-1">{{ $record->manzil ?? '—' }}</td>
                <td class="px-3 py-1">{{ $record->quality ? ($qualities[$record->quality] ?? $record->quality) : '—' }}</td>
                <td class="px-3 py-1">{{ $record->remarks ?? '' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-3 py-6 text-center text-gray-500">{{ bi('No records found.') }}</td></tr>
        @endforelse
    </tbody>
</table>
