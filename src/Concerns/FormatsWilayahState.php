<?php

namespace FikFikk\FilamentWilayah\Concerns;

use FikFikk\FilamentWilayah\Wilayah;

trait FormatsWilayahState
{
    protected function setUpFormatsWilayahState(): void
    {
        $this->formatStateUsing(static function (mixed $state): ?string {
            if ((! is_scalar($state)) || blank($state)) {
                return null;
            }

            return Wilayah::fullName($state)
                ?? __('filament-wilayah::wilayah.unknown_code', ['code' => $state]);
        });
    }
}
