<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @include('schoolmanagement::partials.school-fetch-script')

    @php
        $classes = $rows->pluck('class', 'class_id')->filter();
        $sourceHints = ['attendance' => bi('From attendance record'), 'previous_exam' => bi('From previous exam')];
    @endphp

    @push('scripts')
    <script>
    window.hifzExamMarks = (structure, rows, startClass) => ({
        structure,
        rows,
        classId: startClass,
        categoryId: '',
        search: '',
        pendingOnly: false,
        queue: {},      // student id -> changes waiting to be sent
        timers: {},
        state: {},      // student id -> saving | saved | error
        filling: false,
        saveUrl: @js(route('school.hifz-exams.rows.save', [$exam->id, '__ID__'])),
        init() {
            window.addEventListener('beforeunload', (e) => { if (Object.keys(this.queue).length) e.preventDefault(); });
        },

        // --- what the table shows ---
        get visible() {
            const term = this.search.trim().toLowerCase();
            return this.rows.filter(r =>
                (this.classId === '' || r.class_id === Number(this.classId))
                && (this.categoryId === '' || (this.categoryId === 'none' ? ! r.category_id : r.category_id === Number(this.categoryId)))
                && (! this.pendingOnly || ! (this.complete(r) || r.is_absent))
                && (term === '' || [r.name, r.father, r.admission_no].some(v => String(v ?? '').toLowerCase().includes(term))));
        },
        get doneCount() { return this.visible.filter(r => this.complete(r) || r.is_absent).length; },
        get noParas() { return this.visible.filter(r => ! r.category_id).length; },

        // --- same rules as HifzExamSetupService ---
        categoryFor(paras) {
            if (paras === null || paras <= 0) return null;
            return this.structure.categories
                .filter(c => Math.max(paras, 1) >= c.from && paras <= c.to)
                .sort((a, b) => a.to - b.to || b.from - a.from)[0] ?? null;
        },
        maxes(subject, categoryId) {
            if (! categoryId) return [];
            const count = subject.questions[categoryId] ?? 1;
            const base = Math.floor(subject.total / count), extra = subject.total % count;
            return Array.from({ length: count }, (_, i) => base + (i < extra ? 1 : 0));
        },
        marks(row, subject) { return row.subjects[subject.id]?.marks ?? []; },
        sum(row, subject) { return this.marks(row, subject).reduce((t, v) => t + (v ?? 0), 0); },
        filled(row, subject) { const m = this.marks(row, subject); return m.length > 0 && m.every(v => v !== null); },
        complete(row) { return !! row.category_id && ! row.is_absent && this.structure.subjects.every(s => this.filled(row, s)); },
        total(row) { return this.number(this.structure.subjects.reduce((t, s) => t + this.sum(row, s), 0)); },
        get maxTotal() { return this.structure.subjects.reduce((t, s) => t + s.total, 0); },
        percent(row) { return this.maxTotal ? Math.round(this.total(row) / this.maxTotal * 10000) / 100 : 0; },
        number(v) { return Math.round(v * 100) / 100; },

        // --- edits ---
        setMark(row, subject, index, max, input) {
            const value = input.value.trim() === '' ? null : Number(input.value);
            if (value !== null && (! Number.isFinite(value) || value < 0 || value > max)) {
                window.showToast?.('error', subject.name, @js(bi('Marks cannot be more than')) + ' ' + max);
                input.value = this.marks(row, subject)[index] ?? '';
                input.focus();
                return;
            }
            const marks = this.maxes(subject, row.category_id).map((_, i) => i === index ? value : (this.marks(row, subject)[i] ?? null));
            row.subjects[subject.id] = { marks };
            this.send(row, { marks: { [subject.id]: marks } });
        },
        setParas(row, input) {
            const paras = input.value.trim() === '' ? null : Number(input.value);
            if (paras !== null && (! Number.isFinite(paras) || paras < 0 || paras > 30)) {
                window.showToast?.('error', row.name, @js(bi('Paras must be between 0 and 30.')));
                input.value = row.paras ?? '';
                return;
            }
            const category = this.categoryFor(paras);
            const lost = this.structure.subjects.filter(s => this.marks(row, s).length
                && this.marks(row, s).length !== this.maxes(s, category?.id).length);
            if (lost.length && ! confirm(@js(bi('The new category has different questions. These marks will be removed:')) + ' ' + lost.map(s => s.name).join('، '))) {
                input.value = row.paras ?? '';
                return;
            }
            lost.forEach(s => { row.subjects[s.id] = { marks: [] }; });
            row.paras = paras;
            row.category_id = category?.id ?? null;
            row.category = category ? category.from + '–' + category.to : null;
            this.send(row, { paras });
        },
        setFlag(row, flag, value) { row[flag] = value; this.send(row, { [flag]: value }); },

        // --- saving: changes of one student are collected for a moment, then sent together ---
        send(row, change) {
            const waiting = this.queue[row.id] ?? {};
            this.queue[row.id] = { ...waiting, ...change, ...(change.marks || waiting.marks ? { marks: { ...waiting.marks, ...change.marks } } : {}) };
            this.state[row.id] = 'saving';
            clearTimeout(this.timers[row.id]);
            this.timers[row.id] = setTimeout(() => this.flush(row.id), 600);
        },
        async flush(id) {
            clearTimeout(this.timers[id]);
            const change = this.queue[id];
            if (! change) return;
            delete this.queue[id];
            try {
                await schoolFetch('PATCH', this.saveUrl.replace('__ID__', id), change);
                if (! this.queue[id]) this.state[id] = 'saved';
            } catch (e) {
                // Keep the change, so "try again" (or the next edit) sends it once more.
                const newer = this.queue[id] ?? {};
                this.queue[id] = { ...change, ...newer, ...(change.marks || newer.marks ? { marks: { ...change.marks, ...newer.marks } } : {}) };
                this.state[id] = 'error';
                window.showToast?.('error', this.rows.find(r => r.id === id)?.name ?? '', e.message);
            }
        },
        async autofill(subject) {
            if (this.filling) return;
            this.filling = true;
            try {
                await Promise.all(Object.keys(this.queue).map(id => this.flush(Number(id))));
                if (Object.keys(this.queue).length) return;
                const data = await schoolFetch('POST', @js(route('school.hifz-exams.autofill', $exam->id)), { subject_id: subject.id });
                this.rows = data.rows;
                window.showToast?.(data.filled ? 'success' : 'info', subject.name,
                    data.filled ? @js(bi('Students filled:')) + ' ' + data.filled : @js(bi('No record found to fill from. Write the marks by hand.')));
            } catch (e) {
                window.showToast?.('error', subject.name, e.message);
            } finally {
                this.filling = false;
            }
        },
        async applySetup() {
            if (! confirm(@js(bi('Use the new setup in this exam? Marks that no longer fit will be removed.')))) return;
            try {
                await schoolFetch('POST', @js(route('school.hifz-exams.apply-setup', $exam->id)));
                window.location.reload();
            } catch (e) {
                window.showToast?.('error', e.message, '');
            }
        },
        next(event) {
            const list = [...this.$root.querySelectorAll('tbody input:not([type=checkbox]):not(:disabled)')];
            const input = list[list.indexOf(event.target) + 1];
            event.target.blur();
            this.$nextTick(() => { input?.focus(); input?.select(); });
        },
    });
    </script>
    @endpush

    <div class="flex flex-col gap-4"
         x-data="hifzExamMarks({{ \Illuminate\Support\Js::from($structure) }}, {{ \Illuminate\Support\Js::from($rows) }}, '{{ $rows->count() > 40 ? $classes->keys()->first() : '' }}')">

        @if ($oldSetup)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300">
                <span>{{ bi('The categories or subjects were changed after this exam started. This exam still uses the old ones.') }}</span>
                @can('school_exam.manage')
                    <button type="button" class="btn btn-default btn-sm" @click="applySetup()">{{ bi('Use the new setup') }}</button>
                @endcan
            </div>
        @endif

        <x-card>
            <div class="mb-3 flex flex-wrap items-end gap-2">
                <div>
                    <label class="form-label" for="hm-class">{{ bi('Class') }}</label>
                    <select id="hm-class" class="form-control w-40" x-model="classId">
                        <option value="">{{ bi('All Classes') }}</option>
                        @foreach ($classes as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="hm-category">{{ bi('Category') }}</label>
                    <select id="hm-category" class="form-control w-40" x-model="categoryId">
                        <option value="">{{ bi('All') }}</option>
                        @foreach ($structure['categories'] as $category)
                            <option value="{{ $category['id'] }}">{{ $category['from'] }}–{{ $category['to'] }}</option>
                        @endforeach
                        <option value="none">{{ bi('Paras not written') }}</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="hm-search">{{ bi('Search') }}</label>
                    <input id="hm-search" type="search" class="form-control w-44" x-model.debounce.250ms="search">
                </div>
                <label class="flex items-center gap-2 py-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" class="form-checkbox" x-model="pendingOnly">
                    {{ bi('Only unfinished') }}
                </label>
                @can('school_exam.view')
                    <a href="{{ route('school.hifz-exams.results', $exam->id) }}" class="btn btn-default ms-auto">
                        <iconify-icon icon="lucide:trophy" width="16" aria-hidden="true"></iconify-icon>
                        {{ bi('Results') }}
                    </a>
                @endcan
            </div>

            <p class="mb-2 flex flex-wrap gap-4 text-xs text-gray-500 dark:text-gray-400">
                <span>{{ bi('Finished') }}: <bdi dir="ltr" class="tabular-nums" x-text="doneCount + ' / ' + visible.length"></bdi></span>
                <span x-show="noParas" class="text-amber-700 dark:text-amber-400">{{ bi('Paras not written') }}: <span class="tabular-nums" x-text="noParas"></span></span>
                <span>{{ bi('Every change saves by itself. Press Enter for the next box.') }}</span>
            </p>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-gray-50 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                        <tr>
                            <th class="px-2 py-2 text-start">{{ bi('Student') }}</th>
                            <th class="px-2 py-2 text-center">{{ bi('Paras') }}</th>
                            <th class="px-2 py-2 text-center">{{ bi('Category') }}</th>
                            @foreach ($structure['subjects'] as $index => $subject)
                                <th class="px-2 py-2 text-center">
                                    <div>{{ $subject['name'] }}</div>
                                    <div class="font-normal tabular-nums">{{ $subject['total'] }}</div>
                                    @if (isset($sourceHints[$subject['source']]))
                                        <button type="button" class="btn btn-default btn-xs" title="{{ $sourceHints[$subject['source']] }}" :disabled="filling"
                                                @click="autofill(structure.subjects[{{ $index }}])" aria-label="{{ bi('Fill') }}: {{ $subject['name'] }} — {{ $sourceHints[$subject['source']] }}">
                                            {{ bi('Fill') }}
                                        </button>
                                    @endif
                                </th>
                            @endforeach
                            <th class="px-2 py-2 text-center">{{ bi('Total') }}<div class="font-normal tabular-nums" x-text="maxTotal"></div></th>
                            <th class="px-2 py-2 text-center">%</th>
                            <th class="px-2 py-2 text-center">{{ bi('Gardan') }}</th>
                            <th class="px-2 py-2 text-center">{{ bi('Absent') }}</th>
                            <th class="px-2 py-2"><span class="sr-only">{{ bi('Status') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="row in visible" :key="row.id">
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <td class="whitespace-nowrap px-2 py-1">
                                    <div class="font-medium text-gray-900 dark:text-white" x-text="row.name"></div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400"><span x-text="row.father"></span> · <span x-text="row.class"></span></div>
                                </td>
                                <td class="px-1 py-1">
                                    <input type="number" min="0" max="30" step="0.5" class="form-control mx-auto !h-8 w-16 text-center" :value="row.paras"
                                           @change="setParas(row, $el)" @keydown.enter.prevent="next($event)" @focus="$el.select()" :aria-label="'{{ bi('Paras') }}: ' + row.name">
                                </td>
                                <td class="px-2 py-1 text-center">
                                    <bdi dir="ltr" x-show="row.category" class="badge badge-info tabular-nums" x-text="row.category"></bdi>
                                    <span x-show="! row.category" class="text-gray-400">—</span>
                                </td>
                                <template x-for="subject in structure.subjects" :key="subject.id">
                                    <td class="px-1 py-1 text-center">
                                        <div class="flex items-center justify-center gap-1">
                                            <template x-for="(max, i) in maxes(subject, row.category_id)" :key="i">
                                                <input type="number" min="0" :max="max" step="any" class="form-control !h-8 w-14 !px-1 text-center" :placeholder="max" :disabled="row.is_absent"
                                                       :value="marks(row, subject)[i]" @change="setMark(row, subject, i, max, $el)" @keydown.enter.prevent="next($event)" @focus="$el.select()"
                                                       :aria-label="row.name + ' — ' + subject.name + ' ' + (i + 1) + ' / ' + max">
                                            </template>
                                            <span x-show="marks(row, subject).length > 1" class="w-8 text-xs font-semibold tabular-nums text-gray-700 dark:text-gray-300" x-text="number(sum(row, subject))"></span>
                                        </div>
                                    </td>
                                </template>
                                <td class="px-2 py-1 text-center font-semibold tabular-nums text-gray-900 dark:text-white" x-text="total(row)"></td>
                                <td class="px-2 py-1 text-center tabular-nums" x-text="percent(row)"></td>
                                <td class="px-2 py-1 text-center">
                                    <input type="checkbox" class="form-checkbox" :checked="row.gardan" @change="setFlag(row, 'gardan', $el.checked)" :aria-label="'{{ bi('Gardan') }}: ' + row.name">
                                </td>
                                <td class="px-2 py-1 text-center">
                                    <input type="checkbox" class="form-checkbox" :checked="row.is_absent" @change="setFlag(row, 'is_absent', $el.checked)" :aria-label="'{{ bi('Absent') }}: ' + row.name">
                                </td>
                                <td class="w-10 px-1 py-1 text-center" aria-live="polite">
                                    <span x-show="state[row.id] === 'saving'" class="text-gray-400"><iconify-icon icon="lucide:loader-circle" class="animate-spin" width="16" aria-hidden="true"></iconify-icon><span class="sr-only">{{ bi('Saving...') }}</span></span>
                                    <span x-show="state[row.id] === 'saved'" class="text-emerald-600"><iconify-icon icon="lucide:check" width="16" aria-hidden="true"></iconify-icon><span class="sr-only">{{ bi('Saved') }}</span></span>
                                    <button type="button" x-show="state[row.id] === 'error'" class="text-red-600" @click="state[row.id] = 'saving'; flush(row.id)" title="{{ bi('Not saved. Try again') }}" aria-label="{{ bi('Not saved. Try again') }}">
                                        <iconify-icon icon="lucide:rotate-cw" width="16" aria-hidden="true"></iconify-icon>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="visible.length === 0"><td colspan="30" class="px-3 py-8 text-center text-gray-500 dark:text-gray-400">{{ bi('No records found.') }}</td></tr>
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.backend-layout>
