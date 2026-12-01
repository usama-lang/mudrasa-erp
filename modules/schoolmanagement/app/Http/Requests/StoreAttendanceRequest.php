<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SchoolManagement\Models\Attendance;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_attendance.mark');
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:' . implode(',', Attendance::TYPES)],
            'class_id' => ['required_if:type,' . Attendance::TYPE_STUDENT, 'nullable', 'integer', 'exists:school_classes,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'entries' => ['required', 'array'],
            'entries.*.status' => ['required', 'in:' . implode(',', Attendance::STATUSES)],
            'entries.*.remarks' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => bi('Attendance for'),
            'class_id' => bi('Class'),
            'date' => bi('Date'),
            'entries' => bi('Attendance'),
        ];
    }

    public function messages(): array
    {
        return [
            'date.before_or_equal' => bi('Attendance cannot be marked for a future date.'),
            'entries.required' => bi('There is nobody to mark on this list.'),
        ];
    }
}
