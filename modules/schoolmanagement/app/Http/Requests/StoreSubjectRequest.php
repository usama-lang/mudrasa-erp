<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_exam.manage');
    }

    public function rules(): array
    {
        $subjectId = $this->route('subject');

        return [
            'class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('school_subjects', 'name')->where('class_id', $this->input('class_id'))->ignore($subjectId),
            ],
            'total_marks' => ['required', 'integer', 'min:1', 'max:1000'],
            'pass_marks' => ['required', 'integer', 'min:0', 'lte:total_marks'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'class_id' => bi('Class'),
            'name' => bi('Subject'),
            'total_marks' => bi('Total Marks'),
            'pass_marks' => bi('Pass Marks'),
            'sort_order' => bi('Order'),
        ];
    }
}
