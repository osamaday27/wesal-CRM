<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Client;
use App\Models\countries;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Project;
use App\Models\Shift;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;

/**
 * Cached, read-mostly lookup lists used by dropdowns across the CRM.
 * Entries are invalidated by the FlushesLookupCache model trait.
 */
class LookupService
{
    public const TTL = 3600;

    private const KEYS = [
        countries::class => ['lookup.countries'],
        Client::class    => ['lookup.clients'],
        Account::class   => ['lookup.accounts'],
        Item::class      => ['lookup.items.expense', 'lookup.items.income'],
        Employee::class  => ['lookup.employees'],
        Shift::class     => ['lookup.shifts'],
        Project::class   => [],
        Role::class      => ['lookup.roles'],
    ];

    /** @return array<int,string> id => Arabic name */
    public function countries(): array
    {
        return Cache::remember('lookup.countries', self::TTL, function () {
            return countries::query()->get(['id', 'name'])
                ->mapWithKeys(fn ($c) => [$c->id => $this->translated($c, 'name')])
                ->sort()
                ->all();
        });
    }

    /** Countries as {id,name} objects for views that iterate model-like rows. */
    public function countryOptions(): Collection
    {
        return collect($this->countries())->map(fn ($name, $id) => (object) ['id' => $id, 'name' => $name])->values();
    }

    public function clients(): Collection
    {
        return Cache::remember('lookup.clients', self::TTL,
            fn () => Client::query()->orderBy('name')->get(['id', 'name']));
    }

    public function accounts(): Collection
    {
        return Cache::remember('lookup.accounts', self::TTL,
            fn () => Account::query()->orderBy('name')->get(['id', 'name', 'type', 'current_balance']));
    }

    public function expenseItems(): Collection
    {
        return Cache::remember('lookup.items.expense', self::TTL,
            fn () => Item::query()->whereIn('type', Item::EXPENSE_TYPES)->orderBy('name')->get(['id', 'name', 'type']));
    }

    public function incomeItems(): Collection
    {
        return Cache::remember('lookup.items.income', self::TTL,
            fn () => Item::query()->whereIn('type', Item::INCOME_TYPES)->orderBy('name')->get(['id', 'name', 'type']));
    }

    public function employees(): Collection
    {
        return Cache::remember('lookup.employees', self::TTL,
            fn () => Employee::query()->orderBy('full_name')->get(['id', 'full_name', 'shift_id', 'basic_salary']));
    }

    public function shifts(): Collection
    {
        return Cache::remember('lookup.shifts', self::TTL,
            fn () => Shift::query()->orderBy('name')->get(['id', 'name', 'leave_allowance']));
    }

    /** @return array<string,string> */
    public function roles(): array
    {
        return Cache::remember('lookup.roles', self::TTL,
            fn () => Role::query()->orderBy('name')->pluck('name', 'name')->all());
    }

    public function flush(?string $modelClass = null): void
    {
        $keys = $modelClass
            ? (self::KEYS[$modelClass] ?? [])
            : array_merge(...array_values(self::KEYS));

        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }

    private function translated($model, string $attr): string
    {
        if (method_exists($model, 'getTranslation')) {
            return (string) ($model->getTranslation($attr, 'ar', false) ?: $model->getTranslation($attr, 'en', false));
        }

        return (string) $model->{$attr};
    }
}
