<?php

namespace App\Providers;

use App\Infrastructure\WhatsApp\LogWhatsAppGateway;
use App\Infrastructure\WhatsApp\WhatsAppGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WhatsAppGateway::class, LogWhatsAppGateway::class);
    }

    public function boot(): void
    {
        //
    }
}
