<?php

namespace App\Http\Livewire\Finance\Transactions\Concerns;

use Illuminate\Support\Collection;

/** Filters the cached account list for the from/to search boxes (no per-keystroke queries). */
trait AccountSearch
{
    public $searchFromAccount = '';
    public $searchToAccount = '';

    protected function filterAccounts(string $term): Collection
    {
        $term = mb_strtolower(trim($term));
        $all  = $this->lookups()->accounts();

        return $term === '' ? $all : $all->filter(fn ($a) => str_contains(mb_strtolower($a->name), $term))->values();
    }
}
