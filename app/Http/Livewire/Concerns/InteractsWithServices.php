<?php

namespace App\Http\Livewire\Concerns;

use App\Exceptions\BusinessRuleException;
use App\Services\LookupService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Shared plumbing for CRM Livewire components: policy authorization and
 * translation of service-layer business rule violations into UI errors.
 */
trait InteractsWithServices
{
    use AuthorizesRequests;

    /** Runs a service call; business-rule violations become validation/flash errors. */
    protected function attempt(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (BusinessRuleException $e) {
            if ($e->field) {
                $this->addError($e->field, $e->getMessage());
            } else {
                session()->flash('error', $e->getMessage());
            }

            return null;
        }
    }

    protected function lookups(): LookupService
    {
        return app(LookupService::class);
    }
}
