<?php

namespace FikFikk\FilamentWilayah\Commands;

use FikFikk\FilamentWilayah\WilayahRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Laravolt\Indonesia\ServiceProvider as LaravoltIndonesiaServiceProvider;

class InstallCommand extends Command
{
    protected $signature = 'filament-wilayah:install';

    protected $description = 'Set up the laravolt/indonesia region tables and data used by filament-wilayah';

    public function handle(WilayahRepository $repository): int
    {
        $table = config('laravolt.indonesia.table_prefix') . 'villages';

        if ($this->hasRegionTables()) {
            $this->components->info("Tabel {$table} sudah ada, migration dilewati.");
        } else {
            $this->call('vendor:publish', [
                '--provider' => LaravoltIndonesiaServiceProvider::class,
                '--tag' => 'migrations',
            ]);

            if ($this->confirm('Jalankan `php artisan migrate` sekarang?', true)) {
                $this->call('migrate');
            }
        }

        if (! $this->hasRegionTables()) {
            $this->components->warn("Tabel {$table} belum ada. Jalankan `php artisan migrate`, lalu `php artisan laravolt:indonesia:seed`.");
        } elseif ($this->confirm('Isi data wilayah sekarang? Aman dijalankan ulang.', true)) {
            $this->call('laravolt:indonesia:seed');
        }

        $repository->flush();

        $this->components->info('Selesai. Cache wilayah sudah dibersihkan.');

        return self::SUCCESS;
    }

    protected function hasRegionTables(): bool
    {
        return Schema::connection(config('laravolt.indonesia.database.connection'))
            ->hasTable(config('laravolt.indonesia.table_prefix') . 'villages');
    }
}
