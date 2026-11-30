<?php

namespace App\Http\Requests\Crm;

class ChangePasswordRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ];
    }
}
