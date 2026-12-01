<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveExamMarksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_exam.marks');
    }

    public function rules(): array
    {
        return [
            'marks' => ['required', 'array'],
            'marks.*' => ['array'],
            // A number, or "A" / "غ" for absent; empty means not entered yet.
            'marks.*.*' => ['nullable', 'string', 'regex:/^(\d{1,4}(\.\d{1,2})?|[aA]|غ)$/u'],
        ];
    }

    public function messages(): array
    {
        return [
            'marks.*.*.regex' => bi('Enter marks as a number, or A for absent.'),
        ];
    }
}
