<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <div class="flex flex-col gap-3">
        <x-card class="form-card w-full">
            <h2 class="form-card-title mb-3">{{ bi('Daily Lesson') }}</h2>
            <form method="GET" action="{{ route('school.hifz.index') }}" class="flex flex-wrap items-end justify-center gap-3">
                <div>
                    <label class="form-label" for="hifz-class">{{ bi('Class') }}</label>
                    <select id="hifz-class" name="class_id" class="form-control">
                        <option value="">{{ bi('Select Class') }}</option>
                        @foreach ($classes as $id => $name)
                            <option value="{{ $id }}" @selected($classId === (int) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="hifz-date">{{ bi('Date') }}</label>
                    <input id="hifz-date" type="date" name="date" class="form-control" value="{{ $date }}" max="{{ now()->toDateString() }}">
                </div>
                <button type="submit" class="btn btn-primary">
                    <iconify-icon icon="lucide:list-checks" width="16" aria-hidden="true"></iconify-icon>
                    {{ bi('Show List') }}
                </button>
            </form>
        </x-card>

        @if (! $classId)
            <x-card>
                <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('Select a class to record lessons.') }}</p>
            </x-card>
        @elseif ($sheet->isEmpty())
            <x-card>
                <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('No records found.') }}</p>
            </x-card>
        @else
            <form method="POST" action="{{ route('school.hifz.store') }}">
                @csrf
                <input type="hidden" name="class_id" value="{{ $classId }}">
                <input type="hidden" name="date" value="{{ $date }}">

                <x-card>
                    <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">{{ bi('Leave a row empty if the student had no lesson today.') }}</p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-start">
                            <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                                <tr>
                                    <th class="px-2 py-2">{{ bi('Name') }}</th>
                                    <th class="px-2 py-2">{{ bi('Sabaq') }}</th>
                                    <th class="px-2 py-2">{{ bi('Sabqi') }}</th>
                                    <th class="px-2 py-2">{{ bi('Manzil') }}</th>
                                    <th class="px-2 py-2">{{ bi('Quality') }}</th>
                                    <th class="px-2 py-2">{{ bi('Remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sheet as $row)
                                    @php
                                        $s = $row['student'];
                                        $r = $row['record'];
                                        $name = "entries[{$s->id}]";
                                    @endphp
                                    <tr class="border-b border-gray-100 dark:border-gray-700 align-top">
                                        <td class="px-2 py-1 min-w-36">
                                            @can('school_hifz.view')
                                                <a href="{{ route('school.hifz.student', $s->id) }}" class="font-medium text-gray-900 hover:text-brand-600 dark:text-white">{{ $s->student_name }}</a>
                                            @else
                                                <span class="font-medium text-gray-900 dark:text-white">{{ $s->student_name }}</span>
                                            @endcan
                                            <div class="text-xs text-gray-500">{{ bi('Paras') }}: <span class="tabular-nums">{{ $s->para_quantity ?? '-' }}</span></div>
                                        </td>
                                        @foreach (['sabaq', 'sabqi', 'manzil'] as $field)
                                            <td class="px-2 py-1">
                                                <input type="text" name="{{ $name }}[{{ $field }}]" value="{{ old("entries.{$s->id}.{$field}", $r?->{$field}) }}"
                                                       class="form-control !h-8 text-xs min-w-28" maxlength="255"
                                                       aria-label="{{ bi(ucfirst($field)) }}: {{ $s->student_name }}">
                                            </td>
                                        @endforeach
                                        <td class="px-2 py-1">
                                            <select name="{{ $name }}[quality]" class="form-control !h-8 text-xs" aria-label="{{ bi('Quality') }}: {{ $s->student_name }}">
                                                <option value="">—</option>
                                                @foreach ($qualities as $value => $label)
                                                    <option value="{{ $value }}" @selected(old("entries.{$s->id}.quality", $r?->quality) === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-2 py-1">
                                            <input type="text" name="{{ $name }}[remarks]" value="{{ old("entries.{$s->id}.remarks", $r?->remarks) }}"
                                                   class="form-control !h-8 text-xs min-w-28" maxlength="255"
                                                   aria-label="{{ bi('Remarks') }}: {{ $s->student_name }}">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 flex justify-end">
                        <button type="submit" class="btn btn-primary">
                            <iconify-icon icon="lucide:save" width="16" aria-hidden="true"></iconify-icon>
                            {{ bi('Save') }}
                        </button>
                    </div>
                </x-card>
            </form>
        @endif
    </div>
</x-layouts.backend-layout>
