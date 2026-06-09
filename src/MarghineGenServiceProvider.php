<?php

namespace MarghineILabs\MarghineGen;

use Illuminate\Support\ServiceProvider;
use MarghineILabs\MarghineGen\Console\Commands\GenerateCommand;
use MarghineILabs\MarghineGen\Console\Commands\InitCommand;
use MarghineILabs\MarghineGen\Console\Commands\PermissionsCheckCommand;
use MarghineILabs\MarghineGen\Console\Commands\PublishStubsCommand;
use MarghineILabs\MarghineGen\Console\Commands\ScaffoldCommand;
use MarghineILabs\MarghineGen\Console\Commands\ValidateCommand;

class MarghineGenServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/marghineGen.php', 'marghineGen');

        $this->app->singleton('marghineGen', function ($app) {
            return new MarghineGen($app['config']->get('marghineGen'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Publish config
        $this->publishes([
            __DIR__.'/../config/marghineGen.php' => config_path('marghineGen.php'),
        ], 'marghineGen-config');

        // Publish stubs
        $this->publishes([
            __DIR__.'/../stubs' => base_path('stubs/marghineGen'),
        ], 'marghineGen-stubs');

        // Register artisan commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                GenerateCommand::class,
                ValidateCommand::class,
                InitCommand::class,
                PublishStubsCommand::class,
                PermissionsCheckCommand::class,
                ScaffoldCommand::class,
            ]);
        }
    }
}
