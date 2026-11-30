<?php

namespace App\Http\Requests\Crm;

use Illuminate\Validation\Rule;

class RoleRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        return [
            'name'         => ['required', 'string', 'max:125', Rule::unique('roles', 'name')->ignore($context['id'] ?? null)],
            'permission'   => ['required', 'array', 'min:1'],
            'permission.*' => ['integer', 'exists:permissions,id'],
        ];
    }

    public function rules(): array
    {
        return static::ruleset(['id' => $this->route('role')]);
    }

    public function authorize(): bool
    {
        return $this->user()?->can($this->route('role') ? 'role-edit' : 'role-create') ?? false;
    }
}
