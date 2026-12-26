<?php

namespace FikFikk\FilamentWilayah\Tables\Columns;

use FikFikk\FilamentWilayah\Concerns\FormatsWilayahState;
use Filament\Tables\Columns\TextColumn;

/**
 * Shows the full address of a region code, e.g. "Pondok Rajeg, Cibinong,
 * Kabupaten Bogor, Jawa Barat" for `village_code`.
 */
class WilayahColumn extends TextColumn
{
    use FormatsWilayahState;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpFormatsWilayahState();
    }
}
