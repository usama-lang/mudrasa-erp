<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <div class="flex flex-col gap-3">
        @can('school_exam.manage')
            <x-card>
                <h3 class="mb-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ bi('New Exam') }}</h3>
                <form method="POST" action="{{ route('school.exams.store') }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <div>
                        <label class="form-label" for="exam-class">{{ bi('Class') }}</label>
                        <select id="exam-class" name="class_id" class="form-control" required>
                            <option value="">{{ bi('Select Class') }}</option>
                            @foreach ($classes as $id => $name)
                                <option value="{{ $id }}" @selected((int) old('class_id', $classId) === (int) $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="exam-name">{{ bi('Exam Name') }}</label>
                        <input id="exam-name" name="name" class="form-control" required maxlength="150" list="exam-name-options" value="{{ old('name') }}">
                        <datalist id="exam-name-options">
                            <option value="{{ bi('Quarterly Exam') }}">
                            <option value="{{ bi('Half-yearly Exam') }}">
                            <option value="{{ bi('Annual Exam') }}">
                        </datalist>
                    </div>
                    <div class="w-28">
                        <label class="form-label" for="exam-session">{{ bi('Session') }}</label>
                        <input id="exam-session" name="session" class="form-control ltr" maxlength="30" placeholder="1448" value="{{ old('session') }}">
                    </div>
                    <div>
                        <label class="form-label" for="exam-start">{{ bi('Start Date') }}</label>
                        <input id="exam-start" name="start_date" type="date" class="form-control" value="{{ old('start_date') }}">
                    </div>
                    <div>
                        <label class="form-label" for="exam-end">{{ bi('End Date') }}</label>
                        <input id="exam-end" name="end_date" type="date" class="form-control" value="{{ old('end_date') }}">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <iconify-icon icon="lucide:plus" width="16" aria-hidden="true"></iconify-icon>
                        {{ bi('Create') }}
                    </button>
                </form>
            </x-card>
        @endcan

        <x-card>
            <form method="GET" action="{{ route('school.exams.index') }}" class="mb-3 flex items-end gap-2">
                <select name="class_id" class="form-control w-56" aria-label="{{ bi('All Classes') }}" onchange="this.form.submit()">
                    <option value="">{{ bi('All Classes') }}</option>
                    @foreach ($classes as $id => $name)
                        <option value="{{ $id }}" @selected($classId === (int) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                        <tr>
                            <th class="px-3 py-2">{{ bi('Exam Name') }}</th>
                            <th class="px-3 py-2">{{ bi('Class') }}</th>
                            <th class="px-3 py-2">{{ bi('Session') }}</th>
                            <th class="px-3 py-2">{{ bi('Date') }}</th>
                            <th class="px-3 py-2">{{ bi('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($exams as $exam)
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <td class="px-3 py-1 font-medium">{{ $exam->name }}</td>
                                <td class="px-3 py-1">{{ $exam->schoolClass?->name }}</td>
                                <td class="px-3 py-1 ltr">{{ $exam->session }}</td>
                                <td class="px-3 py-1 ltr whitespace-nowrap">{{ $exam->start_date?->format('d-m-Y') }}</td>
                                <td class="px-3 py-1">
                                    <div class="flex flex-wrap gap-1">
                                        @can('school_exam.marks')
                                            <a href="{{ route('school.exams.marks', $exam->id) }}" class="btn btn-default btn-xs">
                                                <iconify-icon icon="lucide:pencil-line" width="14" aria-hidden="true"></iconify-icon>
                                                {{ bi('Enter Marks') }}
                                            </a>
                                        @endcan
                                        @can('school_exam.view')
                                            <a href="{{ route('school.exams.results', $exam->id) }}" class="btn btn-default btn-xs">
                                                <iconify-icon icon="lucide:trophy" width="14" aria-hidden="true"></iconify-icon>
                                                {{ bi('Results') }}
                                            </a>
                                        @endcan
                                        @can('school_exam.manage')
                                            <form method="POST" action="{{ route('school.exams.destroy', $exam->id) }}" onsubmit="return confirm('{{ bi('Delete this exam and all its marks?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-xs" title="{{ bi('Delete') }}" aria-label="{{ bi('Delete') }}">
                                                    <iconify-icon icon="lucide:trash-2" width="14" aria-hidden="true"></iconify-icon>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">{{ bi('No records found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $exams->links() }}</div>
        </x-card>
    </div>
</x-layouts.backend-layout>
