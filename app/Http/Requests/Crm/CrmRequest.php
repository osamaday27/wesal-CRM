<?php

namespace App\Http\Requests\Crm;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for CRM validation rules. Each subclass defines its rules once in
 * static ruleset()/messageset() so they are shared by HTTP controllers
 * (as a FormRequest) and Livewire components (via $this->validate()).
 */
abstract class CrmRequest extends FormRequest
{
    abstract public static function ruleset(array $context = []): array;

    public static function messageset(): array
    {
        return [];
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return static::ruleset(['id' => $this->route('id') ?? $this->route('user')]);
    }

    public function messages(): array
    {
        return static::messageset();
    }

    /** Prefixes every rule key (e.g. "clients.*."). */
    protected static function prefixed(string $prefix, array $rules): array
    {
        if ($prefix === '') {
            return $rules;
        }

        $out = [];
        foreach ($rules as $key => $rule) {
            $out[$prefix . $key] = $rule;
        }

        return $out;
    }
}
