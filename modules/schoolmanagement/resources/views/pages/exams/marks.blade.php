<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <div class="flex flex-col gap-3">
        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    {{ $exam->schoolClass?->name }}
                    @if ($exam->session) · <span class="ltr">{{ $exam->session }}</span> @endif
                </p>
                <div class="flex gap-2">
                    @can('school_exam.manage')
                        <a href="{{ route('school.subjects.index', ['class_id' => $exam->class_id]) }}" class="btn btn-default btn-sm">
                            <iconify-icon icon="lucide:book-marked" width="14" aria-hidden="true"></iconify-icon>
                            {{ bi('Subjects') }}
                        </a>
                    @endcan
                    @can('school_exam.view')
                        <a href="{{ route('school.exams.results', $exam->id) }}" class="btn btn-default btn-sm">
                            <iconify-icon icon="lucide:trophy" width="14" aria-hidden="true"></iconify-icon>
                            {{ bi('Results') }}
                        </a>
                    @endcan
                </div>
            </div>
        </x-card>

        @if ($subjects->isEmpty())
            <x-card>
                <p class="py-6 text-center text-sm text-gray-500">{{ bi('This class has no subjects yet. Add subjects first.') }}</p>
            </x-card>
        @elseif ($students->isEmpty())
            <x-card>
                <p class="py-6 text-center text-sm text-gray-500">{{ bi('No records found.') }}</p>
            </x-card>
        @else
            <form method="POST" action="{{ route('school.exams.marks.save', $exam->id) }}">
                @csrf
                <x-card>
                    <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">{{ bi('Type A for absent. Leave empty if not entered yet.') }}</p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-start">
                            <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                                <tr>
                                    <th class="px-2 py-2">{{ bi('Name') }}</th>
                                    @foreach ($subjects as $subject)
                                        <th class="px-2 py-2 text-center">
                                            {{ $subject->name }}
                                            <div class="font-normal text-gray-400 tabular-nums">{{ $subject->total_marks }}</div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($students as $student)
                                    <tr class="border-b border-gray-100 dark:border-gray-700">
                                        <td class="px-2 py-1 whitespace-nowrap">
                                            <div class="font-medium">{{ $student->student_name }}</div>
                                            <div class="text-xs text-gray-500">{{ $student->father_name }}</div>
                                        </td>
                                        @foreach ($subjects as $subject)
                                            @php
                                                $mark = $marks->get($student->id . ':' . $subject->id);
                                                $value = $mark ? ($mark->is_absent ? 'A' : rtrim(rtrim((string) $mark->obtained_marks, '0'), '.')) : '';
                                                $field = "marks.{$student->id}.{$subject->id}";
                                            @endphp
                                            <td class="px-1 py-1 text-center">
                                                <input type="text" inputmode="decimal" name="marks[{{ $student->id }}][{{ $subject->id }}]"
                                                       value="{{ old($field, $value) }}"
                                                       class="form-control !h-8 w-16 text-center ltr @error($field) ring-red-500 @enderror"
                                                       aria-label="{{ $student->student_name }} — {{ $subject->name }}">
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 flex justify-end">
                        <button type="submit" class="btn btn-primary">
                            <iconify-icon icon="lucide:save" width="16" aria-hidden="true"></iconify-icon>
                            {{ bi('Save Marks') }}
                        </button>
                    </div>
                </x-card>
            </form>
        @endif
    </div>
</x-layouts.backend-layout>
