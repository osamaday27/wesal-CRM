<?php

namespace App\Http\Requests\Crm;

use App\Models\Account;
use Illuminate\Validation\Rule;

class AccountRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        return [
            'name'            => ['required', 'string', 'min:3', 'max:100'],
            'account_number'  => ['nullable', 'string', 'regex:/^[\d\-\s]+$/', 'max:30'],
            'type'            => ['required', Rule::in(Account::TYPES)],
            'opening_balance' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'bank'            => ['nullable', 'string', 'min:2', 'max:100'],
            'is_main'         => ['boolean'],
            'status'          => ['boolean'],
            'notes'           => ['nullable', 'string', 'max:500'],
        ];
    }
}
