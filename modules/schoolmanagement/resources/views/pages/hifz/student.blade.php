<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <div class="flex flex-col gap-3">
        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ $student->student_name }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $student->father_name }}
                        @if ($student->schoolClass) · {{ $student->schoolClass->name }} @endif
                        · <span class="ltr">{{ $student->admission_no }}</span>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge badge-primary">{{ bi('Paras') }}: <span class="tabular-nums">{{ $student->para_quantity ?? '-' }}</span></span>
                    @foreach ($summary as $quality => $count)
                        <span class="badge">{{ $qualities[$quality] }}: <span class="tabular-nums">{{ $count }}</span></span>
                    @endforeach
                    <a target="_blank" rel="noopener" href="{{ route('school.hifz.student', ['student' => $student->id, 'print' => 1]) }}" class="btn btn-default btn-sm">
                        <iconify-icon icon="lucide:printer" width="14" aria-hidden="true"></iconify-icon>
                        {{ bi('Print') }}
                    </a>
                </div>
            </div>
        </x-card>

        <x-card>
            <div class="overflow-x-auto">
                @include('schoolmanagement::pages.hifz.partials.history-table', ['records' => $records])
            </div>
            <div class="mt-3">{{ $records->links() }}</div>
        </x-card>
    </div>
</x-layouts.backend-layout>
