<?php

namespace App\Http\Requests\Crm;

use Illuminate\Validation\Rule;

class UserRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        $id = $context['id'] ?? null;

        return [
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password'     => [$id ? 'nullable' : 'required', 'string', 'min:8', 'same:confirm-password'],
            'roles_name'   => ['required', 'array', 'min:1'],
            'roles_name.*' => ['string', Rule::exists('roles', 'name')],
            'Status'       => ['nullable', Rule::in(['Enabled', 'not_Enabled'])],
            'employee_id'  => ['nullable', 'integer', 'exists:employees,id'],
        ];
    }

    /** The legacy edit form posts the roles as "roles"; normalise to roles_name. */
    protected function prepareForValidation(): void
    {
        if (! $this->has('roles_name') && $this->has('roles')) {
            $this->merge(['roles_name' => (array) $this->input('roles')]);
        }
        if ($this->has('roles_name') && ! is_array($this->input('roles_name'))) {
            $this->merge(['roles_name' => (array) $this->input('roles_name')]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->can($this->route('user') ? 'users-edit' : 'users-create') ?? false;
    }
}
