<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Modules\SchoolManagement\Models\HifzExamSubject;

class SaveHifzExamSetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_exam.manage');
    }

    public function rules(): array
    {
        return [
            'categories' => ['required', 'array', 'min:1', 'max:30'],
            'categories.*.id' => ['nullable', 'integer'],
            // Temporary name of the row, so a new category can be used by the questions below.
            'categories.*.key' => ['required', 'string', 'max:40', 'distinct'],
            'categories.*.from' => ['required', 'integer', 'min:1', 'max:30'],
            'categories.*.to' => ['required', 'integer', 'min:1', 'max:30', 'gte:categories.*.from'],
            'subjects' => ['required', 'array', 'min:1', 'max:30'],
            'subjects.*.id' => ['nullable', 'integer'],
            'subjects.*.name' => ['required', 'string', 'max:100', 'distinct'],
            'subjects.*.total' => ['required', 'integer', 'min:1', 'max:1000'],
            'subjects.*.source' => ['required', 'in:' . implode(',', HifzExamSubject::SOURCES)],
            'subjects.*.in_paper' => ['nullable', 'boolean'],
            'subjects.*.in_average' => ['nullable', 'boolean'],
            'subjects.*.questions' => ['nullable', 'array'],
            'subjects.*.questions.*' => ['nullable', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $ranges = collect($this->input('categories'))->map(fn ($c) => (int) $c['from'] . '-' . (int) $c['to']);
                if ($ranges->duplicates()->isNotEmpty()) {
                    $validator->errors()->add('categories', bi('Two categories have the same range.'));
                }

                $split = collect($this->input('subjects'))->filter(fn ($s) => collect($s['questions'] ?? [])->max() > 1);
                if ($split->count() > 1) {
                    $validator->errors()->add('subjects', bi('Only one subject can have questions.'));
                }

                foreach ($this->input('subjects') as $i => $subject) {
                    if (collect($subject['questions'] ?? [])->max() > (int) $subject['total']) {
                        $validator->errors()->add("subjects.{$i}.questions", $subject['name'] . ': ' . bi('Questions cannot be more than the total marks.'));
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'categories.required' => bi('Add at least one category.'),
            'categories.*.to.gte' => bi('The end of a range cannot be before its start.'),
            'subjects.required' => bi('Add at least one subject.'),
            'subjects.*.name.distinct' => bi('Two subjects have the same name.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'categories.*.from' => bi('From Para'),
            'categories.*.to' => bi('To Para'),
            'subjects.*.name' => bi('Subject'),
            'subjects.*.total' => bi('Total Marks'),
            'subjects.*.questions.*' => bi('Questions'),
        ];
    }
}
