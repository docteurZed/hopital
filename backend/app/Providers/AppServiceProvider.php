<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use App\Events\OrderItemReadyForExecution;
use App\Listeners\RouteOrderItemToClinicalModule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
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
        Schema::defaultStringLength(131);
        Event::listen(OrderItemReadyForExecution::class, RouteOrderItemToClinicalModule::class);

        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.frontend_url')."/password-reset/$token?email={$notifiable->getEmailForPasswordReset()}";
        });
    }
}
