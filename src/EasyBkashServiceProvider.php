<?php

namespace EasyBkash;

use Illuminate\Support\ServiceProvider;

class EasyBkashServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/easybkash.php', 'easybkash');

        $this->app->singleton(Manager::class, fn ($app) => new Manager($app['config']->get('easybkash', []), $app->make(\Illuminate\Http\Client\Factory::class), $app['cache.store']));
        $this->app->alias(Manager::class, 'easybkash');
        $this->app->bind(Client::class, fn ($app) => $app->make(Manager::class)->default());
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__ . '/../config/easybkash.php' => config_path('easybkash.php')], 'easybkash-config');

            // Optional demo checkout (controller, routes, view). For trying the package; replace with your own order flow.
            $this->publishes([
                __DIR__ . '/../stubs/EasyBkashDemoController.stub' => app_path('Http/Controllers/EasyBkashDemoController.php'),
                __DIR__ . '/../stubs/easybkash-routes.stub'        => base_path('routes/easybkash.php'),
                __DIR__ . '/../stubs/pay.blade.stub'               => resource_path('views/easybkash/pay.blade.php'),
            ], 'easybkash-example');
        }
    }
}
