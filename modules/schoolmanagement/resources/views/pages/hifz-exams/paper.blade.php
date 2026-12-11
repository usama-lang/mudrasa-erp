<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @include('schoolmanagement::partials.school-fetch-script')

    @push('scripts')
    <script>
    window.hifzExamPaper = (papers, students) => ({
        papers,
        students,
        current: papers[0]?.category_id ?? null,
        classId: '',
        dirty: {},      // category id -> has unsaved text
        saving: false,
        error: '',
        init() {
            window.addEventListener('beforeunload', (e) => { if (this.unsaved) e.preventDefault(); });
        },
        get unsaved() { return Object.values(this.dirty).some(Boolean); },
        get studentCount() {
            return this.students.filter(s => s.category_id === this.current && (this.classId === '' || s.class_id === Number(this.classId))).length;
        },
        written(paper) { return paper.subjects.reduce((n, s) => n + s.questions.filter(q => q.text.trim() !== '').length, 0); },
        asked(paper) { return paper.subjects.reduce((n, s) => n + s.questions.length, 0); },
        async save() {
            if (this.saving) return;
            this.saving = true;
            this.error = '';
            try {
                for (const paper of this.papers.filter(p => this.dirty[p.category_id])) {
                    this.dirty[paper.category_id] = false;
                    try {
                        await schoolFetch('PUT', @js(route('school.hifz-exams.paper.update', $exam->id)), {
                            category_id: paper.category_id,
                            questions: Object.fromEntries(paper.subjects.map(s => [s.id, s.questions.map(q => q.text)])),
                        });
                    } catch (e) {
                        this.dirty[paper.category_id] = true;
                        throw e;
                    }
                }
                window.showToast?.('success', @js(bi('Question paper saved.')), '');
            } catch (e) {
                this.error = e.message;
            } finally {
                this.saving = false;
            }
        },
        printUrl(named) {
            const query = new URLSearchParams({ category_id: this.current });
            if (named) { query.set('students', 1); query.set('class_id', this.classId); }
            return @js(route('school.hifz-exams.paper.print', $exam->id)) + '?' + query;
        },
    });
    </script>
    @endpush

    <div class="flex flex-col gap-4" x-data="hifzExamPaper({{ \Illuminate\Support\Js::from($papers) }}, {{ \Illuminate\Support\Js::from($students) }})">
        <x-card>
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <div role="tablist" aria-label="{{ bi('Category') }}" class="flex flex-wrap gap-1">
                    <template x-for="paper in papers" :key="paper.category_id">
                        <button type="button" role="tab" class="btn btn-sm" :class="current === paper.category_id ? 'btn-primary' : 'btn-default'" :aria-selected="current === paper.category_id" @click="current = paper.category_id">
                            {{ bi('Category') }} <bdi dir="ltr" class="tabular-nums" x-text="paper.category"></bdi>
                            <bdi dir="ltr" class="text-xs tabular-nums" x-text="'(' + written(paper) + '/' + asked(paper) + ')'"></bdi>
                        </button>
                    </template>
                </div>
                <a href="{{ route('school.hifz-exams.setup') }}" class="btn btn-default btn-sm ms-auto">
                    <iconify-icon icon="lucide:sliders-horizontal" width="14" aria-hidden="true"></iconify-icon>
                    {{ bi('Number of questions') }}
                </a>
            </div>

            <template x-for="paper in papers" :key="paper.category_id">
                <div x-show="current === paper.category_id" role="tabpanel" class="flex flex-col gap-4">
                    <template x-for="subject in paper.subjects" :key="subject.id">
                        <section class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                            <h2 class="mb-2 flex items-center justify-between gap-2 font-semibold text-gray-900 dark:text-white">
                                <span x-text="subject.name"></span>
                                <span class="text-sm font-normal text-gray-500 dark:text-gray-400">{{ bi('Total Marks') }}: <span class="tabular-nums" x-text="subject.total"></span></span>
                            </h2>
                            <div class="flex flex-col gap-3">
                                <template x-for="(question, i) in subject.questions" :key="i">
                                    <div class="flex items-start gap-3">
                                        <label class="w-20 shrink-0 py-2 text-sm text-gray-700 dark:text-gray-300" :for="'q-' + paper.category_id + '-' + subject.id + '-' + i">
                                            {{ bi('Question') }} <span class="tabular-nums" x-show="subject.questions.length > 1" x-text="i + 1"></span>
                                        </label>
                                        <textarea rows="2" maxlength="1000" class="form-control-textarea grow" :id="'q-' + paper.category_id + '-' + subject.id + '-' + i"
                                                  x-model="question.text" @input="dirty[paper.category_id] = true" @disabled(! $canEdit)
                                                  placeholder="{{ bi('e.g. para, surah and the ayah to start from') }}"></textarea>
                                        <span class="w-16 shrink-0 py-2 text-center text-sm tabular-nums text-gray-500 dark:text-gray-400"><span x-text="question.marks"></span> {{ bi('Marks') }}</span>
                                    </div>
                                </template>
                            </div>
                        </section>
                    </template>
                    <p x-show="paper.subjects.length === 0" class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('No subject is on the paper. Tick "On the paper" in the exam setup.') }}</p>
                </div>
            </template>
            @if ($papers->isEmpty())
                <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('Add at least one category.') }}</p>
            @endif

            @if ($canEdit)
                <div class="mt-4 flex flex-wrap items-center justify-end gap-3">
                    <p x-show="error" x-text="error" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
                    <p x-show="unsaved && ! error" class="text-sm text-amber-600 dark:text-amber-400">{{ bi('Not saved yet') }}</p>
                    <button type="button" class="btn btn-primary" @click="save()" :disabled="saving || ! unsaved">
                        <iconify-icon icon="lucide:save" width="16" aria-hidden="true"></iconify-icon>
                        <span x-text="saving ? @js(bi('Saving...')) : @js(bi('Save'))"></span>
                    </button>
                </div>
            @endif
        </x-card>

        <x-card>
            <h2 class="mb-3 font-semibold text-gray-900 dark:text-white">{{ bi('Print') }}</h2>
            <div class="flex flex-wrap items-end gap-3" x-show="! unsaved">
                <a :href="printUrl(false)" target="_blank" rel="noopener" class="btn btn-default">
                    <iconify-icon icon="lucide:printer" width="16" aria-hidden="true"></iconify-icon>
                    {{ bi('Paper without name') }}
                </a>
                <div>
                    <label class="form-label" for="paper-class">{{ bi('Class') }}</label>
                    <select id="paper-class" class="form-control w-40" x-model="classId">
                        <option value="">{{ bi('All Classes') }}</option>
                        @foreach ($classes as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <a x-show="studentCount > 0" :href="printUrl(true)" target="_blank" rel="noopener" class="btn btn-default">
                    <iconify-icon icon="lucide:users" width="16" aria-hidden="true"></iconify-icon>
                    {{ bi('One paper per student, with name') }} (<span class="tabular-nums" x-text="studentCount"></span>)
                </a>
                <p x-show="studentCount === 0" class="py-2 text-sm text-gray-500 dark:text-gray-400">{{ bi('No student has paras in this category yet.') }}</p>
            </div>
            <p x-show="unsaved" class="text-sm text-amber-600 dark:text-amber-400">{{ bi('Save first, then print.') }}</p>
        </x-card>
    </div>
</x-layouts.backend-layout>
