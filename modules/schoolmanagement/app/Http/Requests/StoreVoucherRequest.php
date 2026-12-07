<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SchoolManagement\Models\Voucher;

class StoreVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_accounts.entry');
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:' . implode(',', Voucher::TYPES)],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'fund_id' => ['required', 'integer', 'exists:school_acc_funds,id'],
            'party' => ['nullable', 'string', 'max:150'],
            'reference' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'cash_account_id' => ['required_unless:type,journal', 'nullable', 'integer', 'exists:school_acc_accounts,id'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.account_id' => ['required', 'integer', 'exists:school_acc_accounts,id'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'items.*.debit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'items.*.credit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'allow_restricted' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => bi('Voucher Type'),
            'date' => bi('Date'),
            'fund_id' => bi('Fund'),
            'party' => bi('Party'),
            'reference' => bi('Reference'),
            'description' => bi('Description'),
            'cash_account_id' => bi('Cash / Bank'),
            'items' => bi('Entries'),
            'items.*.account_id' => bi('Account'),
            'items.*.amount' => bi('Amount'),
        ];
    }

    public function messages(): array
    {
        return [
            'date.before_or_equal' => bi('A voucher cannot be dated in the future.'),
        ];
    }
}
