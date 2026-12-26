<?php

namespace FikFikk\FilamentWilayah;

use FikFikk\FilamentWilayah\Commands\ClearCacheCommand;
use FikFikk\FilamentWilayah\Commands\InstallCommand;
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
            ->hasTranslations()
            ->hasCommands([
                ClearCacheCommand::class,
                InstallCommand::class,
            ]);
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(WilayahRepository::class);
    }
}
