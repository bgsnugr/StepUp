<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Memastikan URL menggunakan HTTPS di lingkungan production (Vercel)
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
