<?php

namespace FikFikk\FilamentWilayah\Commands;

use FikFikk\FilamentWilayah\WilayahRepository;
use Illuminate\Console\Command;

class ClearCacheCommand extends Command
{
    protected $signature = 'filament-wilayah:clear-cache';

    protected $description = 'Clear the cached region lists so changes to the laravolt/indonesia data show up';

    public function handle(WilayahRepository $repository): int
    {
        $version = $repository->flush();

        $this->components->info("Cache wilayah dibersihkan (versi {$version}).");

        return self::SUCCESS;
    }
}
