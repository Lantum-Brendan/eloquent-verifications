<?php

namespace Whilesmart\Verifications;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Whilesmart\Verifications\Models\Verification;

class VerificationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/verifications.php', 'verifications');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/verifications.php' => config_path('verifications.php'),
        ], 'verifications-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'verifications-migrations');

        Route::model('verification', config('verifications.model', Verification::class));

        if (config('verifications.register_routes', true)) {
            Route::middleware(config('verifications.route_middleware', ['api', 'auth:sanctum']))
                ->prefix(config('verifications.route_prefix', 'api'))
                ->group(__DIR__.'/../routes/api.php');
        }
    }
}
