<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('school_accounts.cancel');
    }

    public function rules(): array
    {
        return [
            'cancel_reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['cancel_reason' => bi('Reason for cancelling')];
    }
}
