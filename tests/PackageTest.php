<?php

use FikFikk\FilamentWilayah\Enums\Level;
use FikFikk\FilamentWilayah\FilamentWilayahServiceProvider;
use Illuminate\Support\ServiceProvider;

it('registers the service provider', function () {
    expect(app()->getProviders(FilamentWilayahServiceProvider::class))->not->toBeEmpty();
});

it('merges the package config', function () {
    expect(config('filament-wilayah.cache'))
        ->toBeArray()
        ->toHaveKeys(['store', 'ttl']);
});

it('ships Indonesian and English labels', function (string $locale, string $label) {
    app()->setLocale($locale);

    expect(__('filament-wilayah::wilayah.levels.province'))->toBe($label);
})->with([
    ['id', 'Provinsi'],
    ['en', 'Province'],
]);

it('derives the level from a code length', function (string $code, ?Level $level) {
    expect(Level::fromCode($code))->toBe($level);
})->with([
    ['32', Level::Province],
    ['3201', Level::City],
    ['320101', Level::District],
    ['3201011001', Level::Village],
    ['123', null],
    ['', null],
]);

it('lists the levels up to a depth', function () {
    expect(Level::upTo(Level::District))->toBe([Level::Province, Level::City, Level::District]);
});

it('knows the laravolt table and parent column of each level', function () {
    expect(Level::Village->table())->toBe('villages')
        ->and(Level::Village->parentColumn())->toBe('district_code')
        ->and(Level::Province->parentColumn())->toBeNull()
        ->and(Level::City->parent())->toBe(Level::Province)
        ->and(Level::Village->child())->toBeNull();
});

it('loads the laravolt fixtures into the laravolt tables', function () {
    expect(DB::table('indonesia_villages')->count())->toBe(127);
});

it('offers the config and translations for publishing', function () {
    expect(ServiceProvider::pathsToPublish(FilamentWilayahServiceProvider::class, 'filament-wilayah-config'))->not->toBeEmpty()
        ->and(ServiceProvider::pathsToPublish(FilamentWilayahServiceProvider::class, 'filament-wilayah-translations'))->not->toBeEmpty();
});
