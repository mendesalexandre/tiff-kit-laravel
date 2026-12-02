<?php

namespace TiffKit\Laravel;

use Illuminate\Support\ServiceProvider;

class TiffKitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/tiff-kit.php', 'tiff-kit');

        $this->app->singleton(TiffKit::class, fn ($app) => new TiffKit(
            binary: $app['config']->get('tiff-kit.binary'),
            timeout: $app['config']->get('tiff-kit.timeout'),
            pdfaMode: $app['config']->get('tiff-kit.pdfa_mode'),
            defaultDpi: $app['config']->get('tiff-kit.default_dpi'),
            jobs: $app['config']->get('tiff-kit.jobs'),
        ));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/tiff-kit.php' => config_path('tiff-kit.php')], 'tiff-kit-config');
    }
}
