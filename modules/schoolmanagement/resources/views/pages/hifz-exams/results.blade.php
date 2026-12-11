<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @php
        $classes = $rows->pluck('class', 'class_id')->filter()->sortKeys();
        $done = $rows->where('complete', true);
        $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        $tabs = ['list' => bi('Result List'), 'class' => bi('Class-wise: top 3'), 'category' => bi('Category-wise: top 3')];
        $cards = [
            [bi('Students'), $rows->count()],
            [bi('Result complete'), $done->count()],
            [bi('Absent'), $rows->where('is_absent', true)->count()],
            [bi('Average marks'), $done->isEmpty() ? '—' : $fmt(round($done->avg('percentage'), 1)) . '%'],
        ];
    @endphp

    @push('scripts')
    <script>
    window.hifzExamResults = (rows, subjects) => ({
        tab: 'list',
        rows,
        subjects,
        classId: '',
        categoryId: '',
        search: '',
        // Position is worked out again inside the chosen class or category. Rows arrive best first.
        get ranked() {
            let seen = 0, position = 0, last = null;
            return this.rows
                .filter(r => (this.classId === '' || r.class_id === Number(this.classId)) && (this.categoryId === '' || r.category_id === Number(this.categoryId)))
                .map(r => {
                    if (! r.complete) return { ...r, position: null };
                    seen++;
                    if (r.obtained !== last) { position = seen; last = r.obtained; }
                    return { ...r, position };
                });
        },
        get visible() {
            const term = this.search.trim().toLowerCase();
            return term === '' ? this.ranked : this.ranked.filter(r => [r.name, r.father, r.admission_no].some(v => String(v ?? '').toLowerCase().includes(term)));
        },
        printUrl() {
            const query = new URLSearchParams(this.tab === 'list' ? { class_id: this.classId, category_id: this.categoryId } : { report: this.tab });
            return @js(route('school.hifz-exams.print', $exam->id)) + '?' + query;
        },
    });
    </script>
    @endpush

    <div class="flex flex-col gap-4" x-data="hifzExamResults({{ \Illuminate\Support\Js::from($rows) }}, {{ \Illuminate\Support\Js::from($structure['subjects']) }})">
        <section aria-label="{{ __('Statistics') }}" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($cards as [$label, $value])
                <div class="info-card flex flex-col p-4">
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</span>
                    <span class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white"><bdi>{{ $value }}</bdi></span>
                </div>
            @endforeach
        </section>

        <x-card>
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <div role="tablist" aria-label="{{ bi('Results') }}" class="flex flex-wrap gap-1">
                    @foreach ($tabs as $key => $label)
                        <button type="button" role="tab" class="btn btn-sm" :class="tab === '{{ $key }}' ? 'btn-primary' : 'btn-default'" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'">{{ $label }}</button>
                    @endforeach
                </div>
                <div class="ms-auto flex gap-2">
                    @can('school_exam.marks')
                        <a href="{{ route('school.hifz-exams.marks', $exam->id) }}" class="btn btn-default">
                            <iconify-icon icon="lucide:pencil-line" width="16" aria-hidden="true"></iconify-icon>
                            {{ bi('Enter Marks') }}
                        </a>
                    @endcan
                    <a :href="printUrl()" target="_blank" rel="noopener" class="btn btn-default">
                        <iconify-icon icon="lucide:printer" width="16" aria-hidden="true"></iconify-icon>
                        {{ bi('Print') }}
                    </a>
                </div>
            </div>

            <div x-show="tab === 'list'" role="tabpanel">
                <div class="mb-3 flex flex-wrap gap-2">
                    <select class="form-control w-40" x-model="classId" aria-label="{{ bi('Class') }}">
                        <option value="">{{ bi('All Classes') }}</option>
                        @foreach ($classes as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    <select class="form-control w-40" x-model="categoryId" aria-label="{{ bi('Category') }}">
                        <option value="">{{ bi('All Categories') }}</option>
                        @foreach ($structure['categories'] as $category)
                            <option value="{{ $category['id'] }}">{{ $category['from'] }}–{{ $category['to'] }}</option>
                        @endforeach
                    </select>
                    <input type="search" class="form-control w-44" x-model.debounce.250ms="search" placeholder="{{ bi('Search') }}" aria-label="{{ bi('Search') }}">
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-start">
                        <thead class="bg-gray-50 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-2 py-2 text-center">{{ bi('Position') }}</th>
                                <th class="px-2 py-2 text-start">{{ bi('Student') }}</th>
                                <th class="px-2 py-2 text-start">{{ bi('Class') }}</th>
                                <th class="px-2 py-2 text-center">{{ bi('Paras') }}</th>
                                <th class="px-2 py-2 text-center">{{ bi('Category') }}</th>
                                @foreach ($structure['subjects'] as $subject)
                                    <th class="px-2 py-2 text-center">{{ $subject['name'] }}<div class="font-normal tabular-nums">{{ $subject['total'] }}</div></th>
                                @endforeach
                                <th class="px-2 py-2 text-center">{{ bi('Total') }}<div class="font-normal tabular-nums">{{ array_sum(array_column($structure['subjects'], 'total')) }}</div></th>
                                <th class="px-2 py-2 text-center">%</th>
                                <th class="px-2 py-2 text-center">{{ bi('Grade') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="row in visible" :key="row.id">
                                <tr class="border-b border-gray-100 dark:border-gray-700">
                                    <td class="px-2 py-1 text-center font-semibold tabular-nums" x-text="row.position ?? '—'"></td>
                                    <td class="whitespace-nowrap px-2 py-1">
                                        <div class="font-medium text-gray-900 dark:text-white" x-text="row.name"></div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400" x-text="row.father"></div>
                                    </td>
                                    <td class="px-2 py-1" x-text="row.class"></td>
                                    <td class="px-2 py-1 text-center tabular-nums" x-text="row.paras ?? '—'"></td>
                                    <td class="px-2 py-1 text-center"><bdi dir="ltr" class="tabular-nums" x-text="row.category ?? '—'"></bdi></td>
                                    <template x-for="subject in subjects" :key="subject.id">
                                        <td class="px-2 py-1 text-center tabular-nums" :title="row.subjects[subject.id].percentage !== null ? row.subjects[subject.id].percentage + '%' : ''" x-text="row.subjects[subject.id].obtained ?? '·'"></td>
                                    </template>
                                    <td class="px-2 py-1 text-center font-semibold tabular-nums text-gray-900 dark:text-white" x-text="row.obtained"></td>
                                    <td class="px-2 py-1 text-center tabular-nums" x-text="row.percentage"></td>
                                    <td class="whitespace-nowrap px-2 py-1 text-center" x-text="row.is_absent ? @js(bi('Absent')) : (row.grade ?? @js(bi('Incomplete')))"></td>
                                </tr>
                            </template>
                            <tr x-show="visible.length === 0"><td colspan="30" class="px-3 py-8 text-center text-gray-500 dark:text-gray-400">{{ bi('No records found.') }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            @foreach (['class' => bi('Class'), 'category' => bi('Category')] as $by => $label)
                <div x-show="tab === '{{ $by }}'" x-cloak role="tabpanel" class="overflow-x-auto">
                    @if ($reports[$by] === [])
                        <p class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('No records found.') }}</p>
                    @else
                        @include('schoolmanagement::pages.hifz-exams.partials.report-table', ['groups' => $reports[$by], 'groupLabel' => $label])
                    @endif
                </div>
            @endforeach
        </x-card>
    </div>
</x-layouts.backend-layout>
