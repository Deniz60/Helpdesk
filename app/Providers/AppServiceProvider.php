<?php

namespace App\Providers;

use App\Events\CommentCreated;
use App\Events\TicketStatusChanged;
use App\Listeners\SendCommentNotification;
use App\Listeners\SendTicketStatusNotification;
use Illuminate\Support\Facades\Event;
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
        Event::listen(
            TicketStatusChanged::class,
            SendTicketStatusNotification::class
        );

        Event::listen(
            CommentCreated::class,
            SendCommentNotification::class
        );
    }
}
