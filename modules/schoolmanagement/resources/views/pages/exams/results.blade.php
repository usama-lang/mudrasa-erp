<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <div class="flex flex-col gap-3">
        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    {{ $exam->schoolClass?->name }}
                    @if ($exam->session) · <span class="ltr">{{ $exam->session }}</span> @endif
                    · {{ bi('Students') }}: <span class="tabular-nums">{{ $rows->count() }}</span>
                    · {{ bi('Passed') }}: <span class="tabular-nums">{{ $rows->where('passed', true)->count() }}</span>
                </p>
                @if ($rows->isNotEmpty())
                    <div class="flex gap-2">
                        <a target="_blank" rel="noopener" href="{{ route('school.exams.results', ['exam' => $exam->id, 'print' => 1]) }}" class="btn btn-default btn-sm">
                            <iconify-icon icon="lucide:printer" width="14" aria-hidden="true"></iconify-icon>
                            {{ bi('Print Result Sheet') }}
                        </a>
                        <a target="_blank" rel="noopener" href="{{ route('school.exams.card', ['exam' => $exam->id, 'student' => 'all']) }}" class="btn btn-default btn-sm">
                            <iconify-icon icon="lucide:id-card" width="14" aria-hidden="true"></iconify-icon>
                            {{ bi('Print All Result Cards') }}
                        </a>
                    </div>
                @endif
            </div>
        </x-card>

        <x-card>
            @if ($subjects->isEmpty() || $rows->isEmpty())
                <p class="py-6 text-center text-sm text-gray-500">{{ bi('No records found.') }}</p>
            @else
                <div class="overflow-x-auto">
                    @include('schoolmanagement::pages.exams.partials.result-table', ['withActions' => true])
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.backend-layout>
