<?php

namespace FikFikk\FilamentWilayah\Infolists\Components;

use FikFikk\FilamentWilayah\Concerns\FormatsWilayahState;
use Filament\Infolists\Components\TextEntry;

/**
 * Shows the full address of a region code in an infolist.
 */
class WilayahEntry extends TextEntry
{
    use FormatsWilayahState;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpFormatsWilayahState();
    }
}
