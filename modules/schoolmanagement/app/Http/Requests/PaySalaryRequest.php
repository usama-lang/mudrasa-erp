<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SchoolManagement\Models\SalaryPayment;

class PaySalaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_salary.pay');
    }

    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m'],
            'allowances' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'deductions' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', 'in:' . implode(',', SalaryPayment::METHODS)],
            'remarks' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'month' => bi('Month'),
            'allowances' => bi('Allowances'),
            'deductions' => bi('Deductions'),
            'paid_on' => bi('Paid On'),
            'method' => bi('Payment Method'),
            'remarks' => bi('Remarks'),
        ];
    }
}
