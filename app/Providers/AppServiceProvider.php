<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Contracts\ProfileProvider;
use App\Services\ApifyProfileProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
{
    $this->app->bind(ProfileProvider::class, ApifyProfileProvider::class);
}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
