<?php

namespace FikFikk\FilamentWilayah\Commands;

use FikFikk\FilamentWilayah\WilayahRepository;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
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
            $this->components->warn("Tabel {$table} belum ada. Jalankan `php artisan migrate`, `php artisan laravolt:indonesia:seed`, lalu `php artisan filament-wilayah:clear-cache`.");
        } elseif ($this->shouldSeed()) {
            $this->call('laravolt:indonesia:seed');
        }

        $repository->flush();

        $this->components->info('Selesai. Cache wilayah sudah dibersihkan.');

        return self::SUCCESS;
    }

    protected function shouldSeed(): bool
    {
        $villages = $this->regionTable('villages')->count();

        if ($villages === 0) {
            return $this->confirm('Isi data wilayah sekarang?', true);
        }

        // Laravolt's seeder truncates the region tables before inserting. On
        // PostgreSQL the truncate cascades to tables with foreign keys to them.
        $prefix = config('laravolt.indonesia.table_prefix');

        return $this->confirm('Data wilayah sudah ada (' . number_format($villages, thousands_separator: '.') . " desa). Isi ulang? Laravolt mengosongkan tabel {$prefix}* lalu mengisinya lagi.", false);
    }

    protected function regionTable(string $table): Builder
    {
        return DB::connection(config('laravolt.indonesia.database.connection'))
            ->table(config('laravolt.indonesia.table_prefix') . $table);
    }

    protected function hasRegionTables(): bool
    {
        return Schema::connection(config('laravolt.indonesia.database.connection'))
            ->hasTable(config('laravolt.indonesia.table_prefix') . 'villages');
    }
}
