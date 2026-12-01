<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SchoolManagement\Models\FeeReceipt;

class StoreFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_fee.collect');
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:school_students,id'],
            'months' => ['required', 'array', 'min:1', 'max:24'],
            'months.*' => ['required', 'date_format:Y-m', 'distinct'],
            'amount_paid' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'payment_method' => ['required', 'in:' . implode(',', FeeReceipt::METHODS)],
            'payment_date' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'student_id' => bi('Student'),
            'months' => bi('Months'),
            'amount_paid' => bi('Amount Received'),
            'discount' => bi('Discount'),
            'payment_method' => bi('Payment Method'),
            'payment_date' => bi('Payment Date'),
            'notes' => bi('Notes'),
        ];
    }

    public function messages(): array
    {
        return [
            'months.required' => bi('Select at least one month.'),
        ];
    }
}
