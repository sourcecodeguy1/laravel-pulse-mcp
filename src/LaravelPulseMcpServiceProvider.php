<?php

namespace Sourcecodeguy1\LaravelPulseMcp;

use Illuminate\Support\ServiceProvider;
use Sourcecodeguy1\LaravelPulseMcp\Commands\PulseMcpServeCommand;

class LaravelPulseMcpServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([PulseMcpServeCommand::class]);

            $this->publishes([
                __DIR__ . '/../config/laravel-pulse-mcp.php' => config_path('laravel-pulse-mcp.php'),
            ], 'laravel-pulse-mcp-config');
        }
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/laravel-pulse-mcp.php', 'laravel-pulse-mcp');
    }
}
