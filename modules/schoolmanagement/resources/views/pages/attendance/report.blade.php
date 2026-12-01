<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <div class="flex flex-col gap-3">
        <x-card class="form-card w-full">
            <h2 class="form-card-title mb-3">{{ bi('Attendance Report') }}</h2>
            <form method="GET" action="{{ route('school.attendance.report') }}" class="flex flex-wrap items-end justify-center gap-3" x-data="{ type: '{{ $type }}' }">
                <div>
                    <label class="form-label" for="rep-type">{{ bi('Attendance for') }}</label>
                    <select id="rep-type" name="type" class="form-control" x-model="type">
                        <option value="student">{{ bi('Students') }}</option>
                        <option value="teacher">{{ bi('Teachers') }}</option>
                    </select>
                </div>
                <div x-show="type === 'student'">
                    <label class="form-label" for="rep-class">{{ bi('Class') }}</label>
                    <select id="rep-class" name="class_id" class="form-control" :disabled="type !== 'student'">
                        <option value="">{{ bi('Select Class') }}</option>
                        @foreach ($classes as $id => $name)
                            <option value="{{ $id }}" @selected($classId === (int) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="rep-month">{{ bi('Month') }}</label>
                    <input id="rep-month" type="month" name="month" class="form-control" value="{{ $month }}">
                </div>
                <button type="submit" class="btn btn-primary">{{ bi('Show') }}</button>
                @if ($grid['rows']->isNotEmpty())
                    <a target="_blank" rel="noopener" class="btn btn-default"
                       href="{{ route('school.attendance.report', array_filter(['type' => $type, 'class_id' => $classId, 'month' => $month, 'print' => 1])) }}">
                        <iconify-icon icon="lucide:printer" width="16" aria-hidden="true"></iconify-icon>
                        {{ bi('Print') }}
                    </a>
                @endif
            </form>
        </x-card>

        <x-card>
            @if ($type === 'student' && ! $classId)
                <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('Select a class to see attendance.') }}</p>
            @elseif ($grid['rows']->isEmpty())
                <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('No records found.') }}</p>
            @else
                <div class="overflow-x-auto">
                    @include('schoolmanagement::pages.attendance.partials.grid', ['grid' => $grid])
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.backend-layout>
