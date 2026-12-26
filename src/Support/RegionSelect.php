<?php

namespace FikFikk\FilamentWilayah\Support;

use Closure;
use FikFikk\FilamentWilayah\Enums\Level;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\StateCasts\OptionStateCast;

/**
 * The Select setup shared by the form component and the table filter.
 */
class RegionSelect
{
    public static function make(string $name, Level $level, Closure $options): Select
    {
        return Select::make($name)
            ->label($level->getLabel())
            ->options($options)
            // Codes stay strings ("32", not 32), like laravolt's char columns.
            ->stateCast(app(OptionStateCast::class, ['isNullable' => true, 'shouldCastToInteger' => false]))
            // Options are one parent's children (at most 108), searched in the browser.
            ->searchable()
            ->optionsLimit(fn (Select $component): int => max(50, count($component->getOptions())));
    }
}
