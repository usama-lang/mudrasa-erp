<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveFeeSheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_fee.set');
    }

    public function rules(): array
    {
        return [
            'from_month' => ['required', 'date_format:Y-m', 'after_or_equal:2000-01', 'before_or_equal:' . now()->format('Y-m')],
            'class_id' => ['nullable', 'integer'],
            'campus_id' => ['nullable', 'integer'],
            'fees' => ['required', 'array'],
            'fees.*.monthly_fee' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'fees.*.food_charges' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'fees.required' => bi('No fee was changed.'),
            'from_month.before_or_equal' => bi('The month cannot be in the future.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'from_month' => bi('Applies from month'),
            'fees.*.monthly_fee' => bi('Monthly Fee'),
            'fees.*.food_charges' => bi('Food Charges'),
        ];
    }
}
