<?php

namespace App\Providers;

use App\Support\WordedValidator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Validator;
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
        // Cuba is Bootstrap 5, so Laravel's Tailwind pagination views are never used.
        Paginator::useBootstrapFive();

        // A refused field is named in words: "The price (₹) field", never "The form.price rupees field".
        Validator::resolver(fn (...$arguments): WordedValidator => new WordedValidator(...$arguments));
    }
}
