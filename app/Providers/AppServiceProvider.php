<?php

namespace App\Providers;

use App\Services\ClaudeClient;
use App\Services\ClienteIA;
use App\Services\GroqClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Proveedor de IA de esta instancia: IA_PROVEEDOR=claude|groq (.env).
        $this->app->bind(ClienteIA::class, fn () => config('services.ia.proveedor') === 'claude'
            ? new ClaudeClient
            : new GroqClient);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
