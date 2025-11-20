<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Artisan;
use App\Storage\InMemoryProviderStore;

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
     * Auto-seed in-memory data on application boot for convenience.
     */
    public function boot(): void
    {
        // Only in local environment
        if (config('app.env') === 'local') {
            // Check if data is empty and seed
            $providerStore = InMemoryProviderStore::getInstance();
            if (empty($providerStore->all())) {
                Artisan::call('app:seed');
            }
        }
    }
}
