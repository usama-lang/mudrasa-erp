<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <div class="flex flex-col gap-3">
        <x-card>
            <form method="GET" action="{{ route('school.subjects.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label class="form-label" for="sub-class">{{ bi('Class') }}</label>
                    <select id="sub-class" name="class_id" class="form-control" onchange="this.form.submit()">
                        @foreach ($classes as $id => $name)
                            <option value="{{ $id }}" @selected($classId === (int) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </x-card>

        @if ($classId)
            <x-card>
                <h3 class="mb-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ bi('Add Subject') }}</h3>
                <form method="POST" action="{{ route('school.subjects.store') }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $classId }}">
                    <div>
                        <label class="form-label" for="sub-name">{{ bi('Subject') }}</label>
                        <input id="sub-name" name="name" class="form-control" required maxlength="100" value="{{ old('name') }}">
                    </div>
                    <div class="w-28">
                        <label class="form-label" for="sub-total">{{ bi('Total Marks') }}</label>
                        <input id="sub-total" name="total_marks" type="number" min="1" max="1000" class="form-control" value="{{ old('total_marks', 100) }}" required>
                    </div>
                    <div class="w-28">
                        <label class="form-label" for="sub-pass">{{ bi('Pass Marks') }}</label>
                        <input id="sub-pass" name="pass_marks" type="number" min="0" max="1000" class="form-control" value="{{ old('pass_marks', 40) }}" required>
                    </div>
                    <div class="w-20">
                        <label class="form-label" for="sub-order">{{ bi('Order') }}</label>
                        <input id="sub-order" name="sort_order" type="number" min="0" max="999" class="form-control" value="{{ old('sort_order', $subjects->count() + 1) }}">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <iconify-icon icon="lucide:plus" width="16" aria-hidden="true"></iconify-icon>
                        {{ bi('Add') }}
                    </button>
                </form>
            </x-card>

            <x-card>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-start">
                        <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                            <tr>
                                <th class="px-3 py-2">{{ bi('Order') }}</th>
                                <th class="px-3 py-2">{{ bi('Subject') }}</th>
                                <th class="px-3 py-2">{{ bi('Total Marks') }}</th>
                                <th class="px-3 py-2">{{ bi('Pass Marks') }}</th>
                                <th class="px-3 py-2">{{ bi('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($subjects as $subject)
                                <tr class="border-b border-gray-100 dark:border-gray-700" x-data="{ editing: false }">
                                    <template x-if="!editing">
                                        <td class="px-3 py-1 tabular-nums">{{ $subject->sort_order }}</td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-1 font-medium">{{ $subject->name }}</td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-1 tabular-nums">{{ $subject->total_marks }}</td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-1 tabular-nums">{{ $subject->pass_marks }}</td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-1">
                                            <div class="flex gap-1">
                                                <button type="button" class="btn btn-default btn-xs" @click="editing = true" title="{{ bi('Edit') }}" aria-label="{{ bi('Edit') }}">
                                                    <iconify-icon icon="lucide:pencil" width="14" aria-hidden="true"></iconify-icon>
                                                </button>
                                                <form method="POST" action="{{ route('school.subjects.destroy', $subject->id) }}" onsubmit="return confirm('{{ bi('Delete this subject? Its marks will also be deleted.') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-xs" title="{{ bi('Delete') }}" aria-label="{{ bi('Delete') }}">
                                                        <iconify-icon icon="lucide:trash-2" width="14" aria-hidden="true"></iconify-icon>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td colspan="5" class="px-3 py-1">
                                            <form method="POST" action="{{ route('school.subjects.update', $subject->id) }}" class="flex flex-wrap items-center gap-2">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="class_id" value="{{ $subject->class_id }}">
                                                <input name="sort_order" type="number" min="0" class="form-control !h-8 w-16" value="{{ $subject->sort_order }}" aria-label="{{ bi('Order') }}">
                                                <input name="name" class="form-control !h-8 w-40" value="{{ $subject->name }}" required aria-label="{{ bi('Subject') }}">
                                                <input name="total_marks" type="number" min="1" class="form-control !h-8 w-20" value="{{ $subject->total_marks }}" required aria-label="{{ bi('Total Marks') }}">
                                                <input name="pass_marks" type="number" min="0" class="form-control !h-8 w-20" value="{{ $subject->pass_marks }}" required aria-label="{{ bi('Pass Marks') }}">
                                                <button type="submit" class="btn btn-primary btn-sm">{{ bi('Save') }}</button>
                                                <button type="button" class="btn btn-default btn-sm" @click="editing = false">{{ bi('Cancel') }}</button>
                                            </form>
                                        </td>
                                    </template>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">{{ bi('No subjects yet. Add the first one above.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        @else
            <x-card>
                <p class="py-6 text-center text-sm text-gray-500">{{ bi('Create a class first.') }}</p>
            </x-card>
        @endif
    </div>
</x-layouts.backend-layout>
