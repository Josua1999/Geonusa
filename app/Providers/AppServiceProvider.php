<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        if (! $this->app->runningInConsole()) {
            $host = request()->headers->get('x-forwarded-host') ?? request()->getHost();
            if (! in_array($host, ['localhost', '127.0.0.1', '::1', 'geonusa.test'], true)) {
                Vite::useHotFile(storage_path('framework/vite-disabled.hot'));
            }
        }
    }
}
