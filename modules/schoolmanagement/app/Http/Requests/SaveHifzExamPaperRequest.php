<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveHifzExamPaperRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_exam.manage');
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer'],
            'questions' => ['required', 'array'],
            'questions.*' => ['array', 'max:20'],
            'questions.*.*' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => bi('Category'),
            'questions.*.*' => bi('Question'),
        ];
    }
}
