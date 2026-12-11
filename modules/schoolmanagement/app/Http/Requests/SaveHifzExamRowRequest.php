<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveHifzExamRowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_exam.marks');
    }

    public function rules(): array
    {
        return [
            'paras' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:30'],
            'is_absent' => ['sometimes', 'boolean'],
            'gardan' => ['sometimes', 'boolean'],
            'marks' => ['sometimes', 'array'],
            'marks.*' => ['array'],
            // Each question's highest mark is checked in HifzExamService.
            'marks.*.*' => ['nullable', 'numeric', 'min:0', 'max:9999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'paras' => bi('Para Quantity'),
            'marks.*.*' => bi('Marks'),
        ];
    }
}
