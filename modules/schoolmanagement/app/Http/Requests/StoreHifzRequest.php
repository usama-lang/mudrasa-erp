<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SchoolManagement\Models\HifzRecord;

class StoreHifzRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_hifz.record');
    }

    public function rules(): array
    {
        return [
            'class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'entries' => ['required', 'array'],
            'entries.*.sabaq' => ['nullable', 'string', 'max:255'],
            'entries.*.sabqi' => ['nullable', 'string', 'max:255'],
            'entries.*.manzil' => ['nullable', 'string', 'max:255'],
            'entries.*.quality' => ['nullable', 'in:' . implode(',', HifzRecord::QUALITIES)],
            'entries.*.remarks' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'class_id' => bi('Class'),
            'date' => bi('Date'),
        ];
    }

    public function messages(): array
    {
        return [
            'date.before_or_equal' => bi('Lessons cannot be recorded for a future date.'),
        ];
    }
}
