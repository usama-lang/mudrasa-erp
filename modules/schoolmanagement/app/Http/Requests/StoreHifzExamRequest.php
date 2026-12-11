<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHifzExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_exam.manage');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'session' => ['nullable', 'string', 'max:30'],
            'exam_date' => ['required', 'date'],
            'campus_id' => ['nullable', 'integer', 'exists:school_campuses,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => bi('Exam Name'),
            'session' => bi('Session'),
            'exam_date' => bi('Date'),
            'campus_id' => bi('Campus'),
        ];
    }
}
