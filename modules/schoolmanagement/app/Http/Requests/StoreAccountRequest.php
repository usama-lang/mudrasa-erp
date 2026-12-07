<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\SchoolManagement\Models\Account;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_accounts.manage');
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('school_acc_accounts', 'code')->ignore($this->route('account'))],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:' . implode(',', Account::TYPES)],
            'parent_id' => ['nullable', 'integer', Rule::exists('school_acc_accounts', 'id')->where('is_group', true)],
            'is_group' => ['nullable', 'boolean'],
            'sub_type' => ['nullable', 'in:cash,bank'],
            'zakat_eligible' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => bi('Code'),
            'name' => bi('Account Name'),
            'type' => bi('Account Type'),
            'parent_id' => bi('Group'),
        ];
    }
}
