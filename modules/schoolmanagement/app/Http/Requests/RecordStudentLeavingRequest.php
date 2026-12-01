<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SchoolManagement\Models\Student;

class RecordStudentLeavingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_student.edit');
    }

    public function rules(): array
    {
        return [
            'enrollment_status' => ['required', 'in:' . implode(',', Student::LEAVING_STATUSES)],
            'leaving_date' => ['required', 'date', 'before_or_equal:today'],
            'status_remarks' => ['required', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'enrollment_status' => bi('Reason for leaving'),
            'leaving_date' => bi('Leaving Date'),
            'status_remarks' => bi('Remarks'),
        ];
    }

    public function messages(): array
    {
        return [
            'leaving_date.before_or_equal' => bi('Leaving date cannot be in the future.'),
        ];
    }
}
