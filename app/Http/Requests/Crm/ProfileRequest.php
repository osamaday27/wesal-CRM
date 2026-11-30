<?php

namespace App\Http\Requests\Crm;

use Illuminate\Validation\Rule;

class ProfileRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        return [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($context['id'] ?? null)],
        ];
    }

    public function rules(): array
    {
        return static::ruleset(['id' => $this->user()?->id]);
    }
}
