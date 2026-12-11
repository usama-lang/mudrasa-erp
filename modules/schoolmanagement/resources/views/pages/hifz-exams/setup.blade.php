<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @include('schoolmanagement::partials.school-fetch-script')

    @push('scripts')
    <script>
    window.hifzExamSetup = (structure) => ({
        categories: [],
        subjects: [],
        // Only one subject (zabt) is split into questions; every other subject has one direct mark.
        questionKey: '',
        questions: {},   // category key -> number of questions
        saving: false,
        dirty: false,
        error: '',
        counter: 0,
        init() {
            this.load(structure);
            window.addEventListener('beforeunload', (e) => { if (this.dirty) e.preventDefault(); });
        },
        load(data) {
            this.categories = data.categories.map(c => ({ ...c, key: String(c.id) }));
            this.subjects = data.subjects.map(s => ({ ...s, key: 's' + s.id }));
            const split = this.subjects.find(s => Object.keys(s.questions).length)
                ?? this.subjects.find(s => s.name === 'ضبط') ?? this.subjects[0];
            this.questions = Object.fromEntries(this.categories.map(c => [c.key, split?.questions[c.id] ?? 1]));
            // The options of the select are drawn first, then its value is set.
            this.$nextTick(() => { this.questionKey = split?.key ?? ''; });
            this.$nextTick(() => { this.dirty = false; });
        },
        get questionSubject() { return this.subjects.find(s => s.key === this.questionKey); },
        get total() { return this.subjects.reduce((sum, s) => sum + (Number(s.total) || 0), 0); },
        addCategory() {
            const key = 'new' + (++this.counter);
            this.categories.push({ id: null, key, from: 1, to: 30 });
            this.questions[key] = 1;
            this.dirty = true;
        },
        addSubject() {
            this.subjects.push({
                id: null, key: 'new' + (++this.counter), name: '', total: 10, source: 'manual', in_paper: false, in_average: false,
            });
            this.dirty = true;
            this.$nextTick(() => [...this.$root.querySelectorAll('[data-subject-name]')].pop()?.focus());
        },
        removeCategory(index) {
            const [gone] = this.categories.splice(index, 1);
            delete this.questions[gone.key];
            this.dirty = true;
        },
        removeSubject(index) { this.subjects.splice(index, 1); this.dirty = true; },
        move(index, step) {
            const to = index + step;
            if (to < 0 || to >= this.subjects.length) return;
            this.subjects.splice(to, 0, this.subjects.splice(index, 1)[0]);
            this.dirty = true;
        },
        // Whole marks, larger shares first: 50 over 3 is 17 + 17 + 16.
        shares(total, count) {
            total = Math.floor(Number(total)) || 0;
            count = Math.floor(Number(count)) || 1;
            if (count < 2 || count > 20 || count > total) return '';
            const base = Math.floor(total / count), extra = total % count;
            return Array.from({ length: count }, (_, i) => base + (i < extra ? 1 : 0)).join(' + ');
        },
        async save() {
            if (this.saving) return;
            this.saving = true;
            this.error = '';
            try {
                const data = await schoolFetch('PUT', @js(route('school.hifz-exams.setup.update')), {
                    categories: this.categories,
                    subjects: this.subjects.map(s => ({ ...s, questions: s.key === this.questionKey ? this.questions : {} })),
                });
                this.load(data.structure);
                window.showToast?.('success', @js(bi('Setup saved.')), '');
            } catch (e) {
                this.error = e.message;
            } finally {
                this.saving = false;
            }
        },
    });
    </script>
    @endpush

    <div class="flex flex-col gap-4" x-data="hifzExamSetup({{ \Illuminate\Support\Js::from($structure) }})" @input="dirty = true">
        <x-card>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-semibold text-gray-900 dark:text-white">{{ bi('1. Categories (para range)') }}</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ bi('A student goes into the smallest range that covers their paras.') }}</p>
                </div>
                <button type="button" class="btn btn-default btn-sm" @click="addCategory()">
                    <iconify-icon icon="lucide:plus" width="14" aria-hidden="true"></iconify-icon>
                    {{ bi('Add Category') }}
                </button>
            </div>

            <div class="flex flex-wrap gap-3">
                <template x-for="(category, index) in categories" :key="category.key">
                    <div class="flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 p-2 dark:border-gray-700 dark:bg-gray-800">
                        <input type="number" min="1" max="30" class="form-control w-20 text-center" x-model.number="category.from" aria-label="{{ bi('From Para') }}">
                        <span class="text-sm text-gray-500 dark:text-gray-400">{{ bi('to') }}</span>
                        <input type="number" min="1" max="30" class="form-control w-20 text-center" x-model.number="category.to" aria-label="{{ bi('To Para') }}">
                        <button type="button" class="btn btn-default btn-xs" @click="removeCategory(index)" aria-label="{{ bi('Delete') }}">
                            <iconify-icon icon="lucide:trash-2" width="14" aria-hidden="true"></iconify-icon>
                        </button>
                    </div>
                </template>
            </div>
        </x-card>

        <x-card>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-semibold text-gray-900 dark:text-white">{{ bi('2. Subjects and total marks') }}</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ bi('The examiner writes one direct mark out of the total. Only the subject in part 3 is split into questions.') }}</p>
                </div>
                <button type="button" class="btn btn-default btn-sm" @click="addSubject()">
                    <iconify-icon icon="lucide:plus" width="14" aria-hidden="true"></iconify-icon>
                    {{ bi('Add Subject') }}
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-gray-50 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                        <tr>
                            <th class="px-2 py-2 text-start">{{ bi('Subject') }}</th>
                            <th class="px-2 py-2 text-start">{{ bi('Total Marks') }}</th>
                            <th class="px-2 py-2 text-start">{{ bi('Marks come from') }}</th>
                            <th class="px-2 py-2 text-center">{{ bi('On the paper') }}</th>
                            <th class="px-2 py-2 text-center" title="{{ bi('Subjects that make up the overall average in reports') }}">{{ bi('In overall average') }}</th>
                            <th class="px-2 py-2"><span class="sr-only">{{ bi('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(subject, index) in subjects" :key="subject.key">
                            <tr class="border-b border-gray-100 align-top dark:border-gray-700">
                                <td class="px-2 py-2"><input type="text" maxlength="100" data-subject-name class="form-control w-40" x-model="subject.name" aria-label="{{ bi('Subject') }}"></td>
                                <td class="px-2 py-2"><input type="number" min="1" max="1000" class="form-control w-24 text-center" x-model.number="subject.total" :aria-label="'{{ bi('Total Marks') }}: ' + subject.name"></td>
                                <td class="px-2 py-2">
                                    <select class="form-control w-40" x-model="subject.source" @change="dirty = true" :aria-label="'{{ bi('Marks come from') }}: ' + subject.name">
                                        <option value="manual">{{ bi('Written by the examiner') }}</option>
                                        <option value="attendance">{{ bi('Attendance record') }}</option>
                                        <option value="previous_exam">{{ bi('Previous hifz exam') }}</option>
                                    </select>
                                </td>
                                <td class="px-2 py-2 text-center">
                                    <input type="checkbox" class="form-checkbox mt-2" x-model="subject.in_paper" @change="dirty = true" :aria-label="'{{ bi('On the paper') }}: ' + subject.name">
                                </td>
                                <td class="px-2 py-2 text-center">
                                    <input type="checkbox" class="form-checkbox mt-2" x-model="subject.in_average" @change="dirty = true" :aria-label="'{{ bi('In overall average') }}: ' + subject.name">
                                </td>
                                <td class="px-2 py-2">
                                    <div class="flex gap-1">
                                        <button type="button" class="btn btn-default btn-xs" @click="move(index, -1)" :disabled="index === 0" aria-label="{{ bi('Move up') }}"><iconify-icon icon="lucide:arrow-up" width="14" aria-hidden="true"></iconify-icon></button>
                                        <button type="button" class="btn btn-default btn-xs" @click="move(index, 1)" :disabled="index === subjects.length - 1" aria-label="{{ bi('Move down') }}"><iconify-icon icon="lucide:arrow-down" width="14" aria-hidden="true"></iconify-icon></button>
                                        <button type="button" class="btn btn-default btn-xs" @click="removeSubject(index)" aria-label="{{ bi('Delete') }}"><iconify-icon icon="lucide:trash-2" width="14" aria-hidden="true"></iconify-icon></button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot>
                        <tr class="font-semibold text-gray-900 dark:text-white">
                            <td class="px-2 py-2">{{ bi('Total') }}</td>
                            <td class="px-2 py-2 text-center tabular-nums" x-text="total"></td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>

        <x-card>
            <div class="mb-3">
                <h2 class="font-semibold text-gray-900 dark:text-white">{{ bi('3. Questions of each category') }}</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ bi('Write how many questions each category gets. The marks are shared by themselves.') }}</p>
            </div>

            <div class="flex flex-wrap items-start gap-4">
                <div>
                    <label class="form-label" for="question-subject">{{ bi('Subject with questions') }}</label>
                    <select id="question-subject" class="form-control w-40" x-model="questionKey" @change="dirty = true">
                        <template x-for="subject in subjects" :key="subject.key">
                            <option :value="subject.key" x-text="subject.name"></option>
                        </template>
                    </select>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ bi('Total Marks') }}: <span class="tabular-nums" x-text="questionSubject?.total"></span></p>
                </div>
                <template x-for="category in categories" :key="category.key">
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-center dark:border-gray-700 dark:bg-gray-800">
                        <label class="block text-sm font-semibold text-gray-900 dark:text-white" :for="'questions-' + category.key">
                            {{ bi('Category') }} <bdi dir="ltr" class="tabular-nums" x-text="category.from + '–' + category.to"></bdi>
                        </label>
                        <input type="number" min="1" max="20" class="form-control mx-auto w-20 text-center" :id="'questions-' + category.key" x-model.number="questions[category.key]">
                        <bdi dir="ltr" class="block text-xs text-gray-500 tabular-nums dark:text-gray-400" x-text="shares(questionSubject?.total, questions[category.key]) || questionSubject?.total"></bdi>
                    </div>
                </template>
            </div>
        </x-card>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <p x-show="error" x-text="error" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
            <p x-show="dirty && ! error" class="text-sm text-amber-600 dark:text-amber-400">{{ bi('Not saved yet') }}</p>
            <button type="button" class="btn btn-primary" @click="save()" :disabled="saving">
                <iconify-icon icon="lucide:save" width="16" aria-hidden="true"></iconify-icon>
                <span x-text="saving ? @js(bi('Saving...')) : @js(bi('Save'))"></span>
            </button>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400">{{ bi('Exams that already have marks keep the setup they started with.') }}</p>
    </div>
</x-layouts.backend-layout>
