<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountFundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_accounts.manage');
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('school_acc_funds', 'code')->ignore($this->route('fund'))],
            'name' => ['required', 'string', 'max:150'],
            'is_restricted' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => bi('Code'),
            'name' => bi('Fund Name'),
        ];
    }
}
