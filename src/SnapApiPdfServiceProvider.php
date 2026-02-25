<?php

namespace SnapApi\LaravelPdf;

use Illuminate\Support\ServiceProvider;
use Spatie\LaravelPdf\PdfBuilder;

class SnapApiPdfServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/snapapi-pdf.php',
            'snapapi-pdf'
        );
    }

    public function boot(): void
    {
        // Publish config
        $this->publishes([
            __DIR__ . '/../config/snapapi-pdf.php' => config_path('snapapi-pdf.php'),
        ], 'snapapi-pdf-config');

        // Register the 'snapapi' driver with spatie/laravel-pdf
        // spatie/laravel-pdf v2 resolves drivers by class name or registered alias
        $this->app->bind('snapapi-pdf-driver', function () {
            return new SnapApiDriver(config('snapapi-pdf'));
        });

        // Register using the PdfBuilder driver extension
        if (class_exists(PdfBuilder::class)) {
            PdfBuilder::macro('snapapiDriver', function () {
                /** @var PdfBuilder $this */
                return $this->driver(SnapApiDriver::class);
            });
        }

        // Register the driver alias so ->driver('snapapi') works
        $this->app->bind(
            'snapapi-pdf.driver',
            fn () => new SnapApiDriver(config('snapapi-pdf'))
        );
    }
}
