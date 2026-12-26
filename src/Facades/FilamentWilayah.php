<?php

namespace FikFikk\FilamentWilayah\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \FikFikk\FilamentWilayah\FilamentWilayah
 */
class FilamentWilayah extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \FikFikk\FilamentWilayah\FilamentWilayah::class;
    }
}
