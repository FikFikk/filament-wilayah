<?php

namespace FikFikk\FilamentWilayah\Commands;

use Illuminate\Console\Command;

class FilamentWilayahCommand extends Command
{
    public $signature = 'filament-wilayah';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}
