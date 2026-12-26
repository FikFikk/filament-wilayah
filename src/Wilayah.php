<?php

namespace FikFikk\FilamentWilayah;

use Closure;
use FikFikk\FilamentWilayah\Support\NameFormatter;

class Wilayah
{
    protected static ?Closure $formatNamesUsing = null;

    /**
     * Replace the default name formatting everywhere the plugin shows a name.
     * Pass null to restore the default. The callback receives laravolt's raw name.
     *
     * @param  (Closure(string): string) | null  $callback
     */
    public static function formatNamesUsing(?Closure $callback): void
    {
        static::$formatNamesUsing = $callback;
    }

    public static function formatName(string $raw): string
    {
        if (static::$formatNamesUsing instanceof Closure) {
            return (string) (static::$formatNamesUsing)($raw);
        }

        return NameFormatter::format($raw);
    }
}
