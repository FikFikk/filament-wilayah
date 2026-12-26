<?php

namespace FikFikk\FilamentWilayah;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentWilayahServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-wilayah';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasTranslations();
    }
}
