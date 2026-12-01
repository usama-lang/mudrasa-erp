<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @php
        $statusLabels = [
            'present' => bi('Present'),
            'absent' => bi('Absent'),
            'leave' => bi('Leave'),
            'late' => bi('Late'),
        ];
        $statusStyles = [
            'present' => 'peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-600',
            'absent' => 'peer-checked:bg-red-600 peer-checked:text-white peer-checked:border-red-600',
            'leave' => 'peer-checked:bg-amber-500 peer-checked:text-white peer-checked:border-amber-500',
            'late' => 'peer-checked:bg-sky-600 peer-checked:text-white peer-checked:border-sky-600',
        ];
    @endphp

    <div class="flex flex-col gap-3">
        {{-- Selection --}}
        <x-card class="form-card w-full">
            <h2 class="form-card-title mb-3">{{ bi('Mark Attendance') }}</h2>
            <form method="GET" action="{{ route('school.attendance.index') }}" class="flex flex-wrap items-end justify-center gap-3" x-data="{ type: '{{ $type }}' }">
                <div>
                    <label class="form-label" for="att-type">{{ bi('Attendance for') }}</label>
                    <select id="att-type" name="type" class="form-control" x-model="type">
                        <option value="student">{{ bi('Students') }}</option>
                        <option value="teacher">{{ bi('Teachers') }}</option>
                    </select>
                </div>
                <div x-show="type === 'student'">
                    <label class="form-label" for="att-class">{{ bi('Class') }}</label>
                    <select id="att-class" name="class_id" class="form-control" :disabled="type !== 'student'">
                        <option value="">{{ bi('Select Class') }}</option>
                        @foreach ($classes as $id => $name)
                            <option value="{{ $id }}" @selected($classId === (int) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="att-date">{{ bi('Date') }}</label>
                    <input id="att-date" type="date" name="date" class="form-control" value="{{ $date }}" max="{{ now()->toDateString() }}">
                </div>
                <button type="submit" class="btn btn-primary">
                    <iconify-icon icon="lucide:list-checks" width="16" aria-hidden="true"></iconify-icon>
                    {{ bi('Show List') }}
                </button>
                @can('school_attendance.view')
                    <a href="{{ route('school.attendance.report', array_filter(['type' => $type, 'class_id' => $classId, 'month' => substr($date, 0, 7)])) }}" class="btn btn-default">
                        <iconify-icon icon="lucide:calendar-days" width="16" aria-hidden="true"></iconify-icon>
                        {{ bi('Attendance Report') }}
                    </a>
                @endcan
            </form>
        </x-card>

        {{-- Roster --}}
        @if ($type === 'student' && ! $classId)
            <x-card>
                <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('Select a class to mark attendance.') }}</p>
            </x-card>
        @elseif ($roster->isEmpty())
            <x-card>
                <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('No records found.') }}</p>
            </x-card>
        @else
            <form method="POST" action="{{ route('school.attendance.store') }}"
                  x-data="{
                      counts() {
                          const c = { present: 0, absent: 0, leave: 0, late: 0 };
                          this.$root.querySelectorAll('input[type=radio]:checked').forEach(r => c[r.value]++);
                          return c;
                      },
                      tally: { present: 0, absent: 0, leave: 0, late: 0 },
                      refresh() { this.tally = this.counts(); },
                      markAll(status) {
                          this.$root.querySelectorAll(`input[type=radio][value=${status}]`).forEach(r => r.checked = true);
                          this.refresh();
                      }
                  }"
                  x-init="refresh()" @change="refresh()">
                @csrf
                <input type="hidden" name="type" value="{{ $type }}">
                <input type="hidden" name="date" value="{{ $date }}">
                @if ($classId)
                    <input type="hidden" name="class_id" value="{{ $classId }}">
                @endif

                <x-card>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div class="flex flex-wrap gap-2 text-sm" aria-live="polite">
                            <span class="badge badge-success">{{ bi('Present') }}: <span x-text="tally.present"></span></span>
                            <span class="badge badge-danger">{{ bi('Absent') }}: <span x-text="tally.absent"></span></span>
                            <span class="badge badge-warning">{{ bi('Leave') }}: <span x-text="tally.leave"></span></span>
                            <span class="badge badge-info">{{ bi('Late') }}: <span x-text="tally.late"></span></span>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" class="btn btn-default btn-sm" @click="markAll('present')">{{ bi('Mark all present') }}</button>
                            <button type="button" class="btn btn-default btn-sm" @click="markAll('absent')">{{ bi('Mark all absent') }}</button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-start">
                            <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                                <tr>
                                    <th class="px-3 py-2 w-10">#</th>
                                    <th class="px-3 py-2">{{ bi('Name') }}</th>
                                    <th class="px-3 py-2">{{ bi('Attendance') }}</th>
                                    <th class="px-3 py-2">{{ bi('Remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($roster as $person)
                                    <tr class="border-b border-gray-100 dark:border-gray-700">
                                        <td class="px-3 py-1 text-gray-400 tabular-nums">{{ $loop->iteration }}</td>
                                        <td class="px-3 py-1">
                                            <div class="font-medium text-gray-900 dark:text-white">{{ $person['name'] }}</div>
                                            @if ($person['sub'])
                                                <div class="text-xs text-gray-500">{{ $person['sub'] }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-1">
                                            <fieldset class="flex flex-wrap gap-1">
                                                <legend class="sr-only">{{ bi('Attendance') }}: {{ $person['name'] }}</legend>
                                                @foreach ($statusLabels as $value => $label)
                                                    <label class="cursor-pointer">
                                                        <input type="radio" class="peer sr-only"
                                                               name="entries[{{ $person['id'] }}][status]" value="{{ $value }}"
                                                               @checked($person['status'] === $value)>
                                                        <span class="inline-block rounded-md border border-gray-300 px-2.5 text-xs text-gray-700 dark:border-gray-600 dark:text-gray-300 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 {{ $statusStyles[$value] }}">{{ $label }}</span>
                                                    </label>
                                                @endforeach
                                            </fieldset>
                                        </td>
                                        <td class="px-3 py-1">
                                            <input type="text" name="entries[{{ $person['id'] }}][remarks]" value="{{ $person['remarks'] }}"
                                                   class="form-control !h-8 text-xs" maxlength="255" aria-label="{{ bi('Remarks') }}: {{ $person['name'] }}">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 flex justify-end">
                        <button type="submit" class="btn btn-primary">
                            <iconify-icon icon="lucide:save" width="16" aria-hidden="true"></iconify-icon>
                            {{ bi('Save Attendance') }}
                        </button>
                    </div>
                </x-card>
            </form>
        @endif
    </div>
</x-layouts.backend-layout>
