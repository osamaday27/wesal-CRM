<?php

namespace App\Providers;

use App\Services\LookupService;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(LookupService::class);
    }

    public function boot()
    {
        Paginator::useBootstrap();

        // Surface N+1 queries and silently-discarded attributes: fail hard in tests, log in local dev.
        if (! $this->app->isProduction()) {
            Model::preventLazyLoading();
            Model::preventSilentlyDiscardingAttributes($this->app->runningUnitTests());

            if (! $this->app->runningUnitTests()) {
                Model::handleLazyLoadingViolationUsing(function ($model, $relation) {
                    logger()->warning('N+1 lazy load detected', ['model' => get_class($model), 'relation' => $relation]);
                });
            }
        }

        // Re-apply auth on every Livewire round-trip (not just the initial page load).
        Livewire::addPersistentMiddleware([
            \App\Http\Middleware\Authenticate::class,
            EnsureEmailIsVerified::class,
        ]);
    }
}
