<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @php
        $classes = $rows->pluck('class', 'class_id')->filter()->sortKeys();
        $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        $tabs = ['list' => bi('Result List'), 'class' => bi('Class-wise'), 'category' => bi('Category-wise')];
        $cards = [
            [bi('Students'), $summary['students']],
            [bi('Appeared'), $summary['appeared']],
            [bi('Passed'), $summary['passed']],
            [bi('Failed'), $summary['failed']],
            [bi('Pass %'), $fmt($summary['pass_percentage']) . '%'],
            [bi('Overall average'), $fmt($summary['overall_average']) . '%'],
        ];
        $states = [
            'passed' => bi('Passed'), 'failed' => bi('Failed'), 'missing' => bi('Result not complete'),
            'full_attendance' => bi('Full attendance'), 'gardan' => bi('Gardan'),
        ];
        $attendance = collect($structure['subjects'])->firstWhere('source', 'attendance');
        $labels = [
            'absent' => bi('Absent'), 'missing' => bi('Not entered'), 'number' => bi('Admission No.'), 'name' => bi('Name'), 'father' => bi('Father Name'),
            'class' => bi('Class'), 'paras' => bi('Paras'), 'category' => bi('Category'), 'total' => bi('Total'), 'grade' => bi('Grade'),
            'class_position' => bi('Class position'), 'category_position' => bi('Category position'), 'overall_position' => bi('Overall position'),
        ];
    @endphp

    @push('scripts')
    <script>
    window.hifzExamResults = (rows, subjects, attendance, labels) => ({
        tab: 'list',
        rows,
        subjects,
        labels,
        classId: '', categoryId: '', paraFrom: '', paraTo: '', state: '', search: '',
        // Positions come from the server, worked out among everyone: filters only hide rows.
        get visible() {
            const term = this.search.trim().toLowerCase();
            return this.rows.filter(r =>
                (this.classId === '' || r.class_id === Number(this.classId))
                && (this.categoryId === '' || r.category_id === Number(this.categoryId))
                && (! this.paraFrom || (r.paras !== null && r.paras >= Number(this.paraFrom)))
                && (! this.paraTo || (r.paras !== null && r.paras <= Number(this.paraTo)))
                && this.inState(r)
                && (term === '' || [r.name, r.father, r.admission_no].some(v => String(v ?? '').toLowerCase().includes(term))));
        },
        inState(r) {
            switch (this.state) {
                case 'passed': return r.passed;
                case 'failed': return r.complete && ! r.passed;
                case 'missing': return ! r.complete;
                case 'full_attendance': return !! attendance && r.subjects[attendance.id].obtained === attendance.total;
                case 'gardan': return r.gardan;
                default: return true;
            }
        },
        status(r) { return r.is_absent ? labels.absent : labels.missing; },
        medal(position) { return ({ 1: '🥇 ', 2: '🥈 ', 3: '🥉 ' })[position] ?? ''; },
        query() {
            const all = { class_id: this.classId, category_id: this.categoryId, para_from: this.paraFrom, para_to: this.paraTo, state: this.state };
            return new URLSearchParams(Object.entries(all).filter(([, v]) => v !== '' && v !== null)).toString();
        },
        excel() {
            const positions = ['class_position', 'category_position', 'overall_position'];
            const head = [labels.number, labels.name, labels.father, labels.class, labels.paras, labels.category,
                ...subjects.map(s => s.name + ' (' + s.total + ')'), labels.total, '%', labels.grade, ...positions.map(p => labels[p])];
            const lines = this.visible.map(r => [r.admission_no, r.name, r.father, r.class, r.paras, r.category,
                ...subjects.map(s => r.subjects[s.id].obtained), r.complete ? r.obtained : '', r.complete ? r.percentage : '', r.grade ?? this.status(r), ...positions.map(p => r[p])]);
            // A leading = + - @ would be run as a formula by Excel. "1–13" uses a long dash, so it is not read as a date.
            const cell = v => { v = String(v ?? ''); return '"' + (/^[=+\-@]/.test(v) ? "'" + v : v).replace(/"/g, '""') + '"'; };
            const blob = new Blob(['﻿' + [head, ...lines].map(l => l.map(cell).join(',')).join('\r\n')], { type: 'text/csv;charset=utf-8' });
            const link = Object.assign(document.createElement('a'), { href: URL.createObjectURL(blob), download: @js('hifz-exam-' . $exam->id . '.csv') });
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        },
    });
    </script>
    @endpush

    <div class="flex flex-col gap-4"
         x-data="hifzExamResults({{ \Illuminate\Support\Js::from($rows) }}, {{ \Illuminate\Support\Js::from($structure['subjects']) }}, {{ \Illuminate\Support\Js::from($attendance) }}, {{ \Illuminate\Support\Js::from($labels) }})">
        <section aria-label="{{ __('Statistics') }}" class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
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
                <div class="ms-auto flex flex-wrap gap-2">
                    @can('school_exam.marks')
                        <a href="{{ route('school.hifz-exams.marks', $exam->id) }}" class="btn btn-default btn-sm">
                            <iconify-icon icon="lucide:pencil-line" width="14" aria-hidden="true"></iconify-icon>
                            {{ bi('Enter Marks') }}
                        </a>
                    @endcan
                    <a href="{{ route('school.hifz-exams.print', [$exam->id, 'report' => 'summary']) }}" target="_blank" rel="noopener" class="btn btn-default btn-sm">
                        <iconify-icon icon="lucide:chart-no-axes-column" width="14" aria-hidden="true"></iconify-icon>
                        {{ bi('Madrasa Summary') }}
                    </a>
                </div>
            </div>

            <div x-show="tab === 'list'" role="tabpanel">
                <div class="mb-3 flex flex-wrap items-center gap-2">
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
                    <input type="number" min="1" max="30" class="form-control w-24" x-model="paraFrom" placeholder="{{ bi('From Para') }}" aria-label="{{ bi('From Para') }}">
                    <input type="number" min="1" max="30" class="form-control w-24" x-model="paraTo" placeholder="{{ bi('To Para') }}" aria-label="{{ bi('To Para') }}">
                    <select class="form-control w-40" x-model="state" aria-label="{{ bi('Status') }}">
                        <option value="">{{ bi('All') }}</option>
                        @foreach ($states as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="search" class="form-control w-40" x-model.debounce.250ms="search" placeholder="{{ bi('Search') }}" aria-label="{{ bi('Search') }}">
                </div>
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ bi('Students') }}: <span class="tabular-nums" x-text="visible.length"></span></span>
                    <a :href="@js(route('school.hifz-exams.cards', $exam->id)) + '?' + query()" target="_blank" rel="noopener" class="btn btn-success btn-sm ms-auto">
                        <iconify-icon icon="lucide:id-card" width="14" aria-hidden="true"></iconify-icon>
                        {{ bi('Result cards (4 per page)') }}
                    </a>
                    <a :href="@js(route('school.hifz-exams.print', $exam->id)) + '?' + query()" target="_blank" rel="noopener" class="btn btn-default btn-sm">
                        <iconify-icon icon="lucide:printer" width="14" aria-hidden="true"></iconify-icon>
                        {{ bi('Print') }}
                    </a>
                    <button type="button" class="btn btn-default btn-sm" @click="excel()">
                        <iconify-icon icon="lucide:sheet" width="14" aria-hidden="true"></iconify-icon>
                        {{ bi('Excel') }}
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-start">
                        <thead class="bg-gray-50 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-2 py-2 text-start">{{ bi('Student') }}</th>
                                <th class="px-2 py-2 text-center">{{ bi('Paras') }}</th>
                                @foreach ($structure['subjects'] as $subject)
                                    <th class="px-2 py-2 text-center">{{ $subject['name'] }}<div class="font-normal tabular-nums">{{ $subject['total'] }}</div></th>
                                @endforeach
                                <th class="px-2 py-2 text-center">{{ bi('Total') }}<div class="font-normal tabular-nums">{{ array_sum(array_column($structure['subjects'], 'total')) }}</div></th>
                                <th class="px-2 py-2 text-center">%</th>
                                <th class="px-2 py-2 text-center">{{ bi('Grade') }}</th>
                                <th class="px-2 py-2 text-center">{{ bi('Class position') }}</th>
                                <th class="px-2 py-2 text-center">{{ bi('Category position') }}</th>
                                <th class="px-2 py-2 text-center">{{ bi('Overall position') }}</th>
                                <th class="px-2 py-2"><span class="sr-only">{{ bi('Result Card') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="row in visible" :key="row.id">
                                <tr class="border-b border-gray-100 dark:border-gray-700">
                                    <td class="whitespace-nowrap px-2 py-1">
                                        <div class="font-medium text-gray-900 dark:text-white" x-text="row.name"></div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400"><span x-text="row.father"></span> · <bdi x-text="row.class"></bdi></div>
                                    </td>
                                    <td class="px-2 py-1 text-center tabular-nums">
                                        <div x-text="row.paras ?? '—'"></div>
                                        <bdi dir="ltr" class="text-xs text-gray-500 dark:text-gray-400" x-text="row.category ?? ''"></bdi>
                                    </td>
                                    <template x-for="subject in subjects" :key="subject.id">
                                        <td class="px-2 py-1 text-center tabular-nums" x-text="row.subjects[subject.id].obtained ?? '·'"></td>
                                    </template>
                                    <td class="px-2 py-1 text-center font-semibold tabular-nums text-gray-900 dark:text-white" x-text="row.complete ? row.obtained : '—'"></td>
                                    <td class="px-2 py-1 text-center tabular-nums" x-text="row.complete ? row.percentage : '—'"></td>
                                    <td class="whitespace-nowrap px-2 py-1 text-center font-semibold" :class="row.complete && ! row.passed ? 'text-rose-700 dark:text-rose-400' : ''"><bdi dir="ltr" x-text="row.grade ?? status(row)"></bdi></td>
                                    <td class="whitespace-nowrap px-2 py-1 text-center tabular-nums" x-text="medal(row.class_position) + (row.class_position ?? '—')"></td>
                                    <td class="whitespace-nowrap px-2 py-1 text-center tabular-nums" x-text="medal(row.category_position) + (row.category_position ?? '—')"></td>
                                    <td class="whitespace-nowrap px-2 py-1 text-center tabular-nums" x-text="row.overall_position ?? '—'"></td>
                                    <td class="px-2 py-1">
                                        <a :href="@js(route('school.hifz-exams.card', [$exam->id, '__ID__'])).replace('__ID__', row.id)" target="_blank" rel="noopener" class="btn btn-default btn-xs" title="{{ bi('Result Card') }}" :aria-label="'{{ bi('Result Card') }}: ' + row.name">
                                            <iconify-icon icon="lucide:id-card" width="14" aria-hidden="true"></iconify-icon>
                                        </a>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="visible.length === 0"><td colspan="30" class="px-3 py-8 text-center text-gray-500 dark:text-gray-400">{{ bi('No records found.') }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            @foreach (['class' => bi('Class'), 'category' => bi('Category')] as $by => $label)
                <div x-show="tab === '{{ $by }}'" x-cloak role="tabpanel" class="flex flex-col gap-4">
                    @if ($groups[$by] === [])
                        <p class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('No records found.') }}</p>
                    @else
                        <div class="overflow-x-auto">
                            @include('schoolmanagement::pages.hifz-exams.partials.summary-table', ['groups' => $groups[$by], 'groupLabel' => $label])
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="font-semibold text-gray-900 dark:text-white">{{ bi('First three in every subject') }}</h2>
                            <div class="flex gap-2">
                                @if ($by === 'class')
                                    <a href="{{ route('school.hifz-exams.print', [$exam->id, 'report' => 'classes']) }}" target="_blank" rel="noopener" class="btn btn-default btn-sm">
                                        <iconify-icon icon="lucide:printer" width="14" aria-hidden="true"></iconify-icon>
                                        {{ bi('Class-wise Result') }}
                                    </a>
                                @endif
                                <a href="{{ route('school.hifz-exams.print', [$exam->id, 'report' => 'top_' . $by]) }}" target="_blank" rel="noopener" class="btn btn-default btn-sm">
                                    <iconify-icon icon="lucide:printer" width="14" aria-hidden="true"></iconify-icon>
                                    {{ bi('Print the first three') }}
                                </a>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            @include('schoolmanagement::pages.hifz-exams.partials.top-three', ['groups' => $groups[$by], 'groupLabel' => $label])
                        </div>
                    @endif
                </div>
            @endforeach
        </x-card>
    </div>
</x-layouts.backend-layout>
