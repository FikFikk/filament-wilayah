<?php

use FikFikk\FilamentWilayah\Enums\Level;
use FikFikk\FilamentWilayah\WilayahRepository;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Stands in for laravolt's seeder, which inserts 83,762 villages.
 */
class FakeLaravoltSeedCommand extends Command
{
    public static int $runs = 0;

    protected $signature = 'laravolt:indonesia:seed';

    public function handle(): int
    {
        static::$runs++;

        return self::SUCCESS;
    }
}

/**
 * Stands in for `migrate`: laravolt's migrations declare named classes that
 * are already loaded in this process, so they cannot be run a second time.
 */
class FakeMigrateCommand extends Command
{
    public static int $runs = 0;

    protected $signature = 'migrate';

    public function handle(): int
    {
        static::$runs++;

        return self::SUCCESS;
    }
}

beforeEach(function () {
    FakeLaravoltSeedCommand::$runs = 0;
    FakeMigrateCommand::$runs = 0;
    app(Kernel::class)->registerCommand(new FakeLaravoltSeedCommand);
});

function publishedLaravoltMigrations(): array
{
    return File::glob(database_path('migrations/2016_08_03_*.php'));
}

afterEach(fn () => File::delete(publishedLaravoltMigrations()));

function dropLaravoltTables(): void
{
    foreach (['villages', 'districts', 'cities', 'provinces'] as $table) {
        Schema::drop("indonesia_{$table}");
    }

    // Keep testbench's teardown rollback from dropping them a second time.
    DB::table('migrations')->where('migration', 'like', '2016_08_03_%')->delete();

    app(Kernel::class)->registerCommand(new FakeMigrateCommand);
}

it('skips the migrations when the laravolt tables exist', function () {
    $this->artisan('filament-wilayah:install')
        ->expectsOutputToContain('indonesia_villages')
        ->expectsConfirmation('Isi data wilayah sekarang? Aman dijalankan ulang.', 'no')
        ->assertSuccessful();

    expect(publishedLaravoltMigrations())->toBeEmpty()
        ->and(FakeLaravoltSeedCommand::$runs)->toBe(0);
});

it('seeds the data when confirmed', function () {
    $this->artisan('filament-wilayah:install')
        ->expectsConfirmation('Isi data wilayah sekarang? Aman dijalankan ulang.', 'yes')
        ->assertSuccessful();

    expect(FakeLaravoltSeedCommand::$runs)->toBe(1);
});

it('publishes and runs the laravolt migrations when the tables are missing', function () {
    dropLaravoltTables();

    $this->artisan('filament-wilayah:install')
        ->expectsConfirmation('Jalankan `php artisan migrate` sekarang?', 'yes')
        ->assertSuccessful();

    expect(publishedLaravoltMigrations())->toHaveCount(4)
        ->and(FakeMigrateCommand::$runs)->toBe(1);
});

it('does not seed when the migrations were not run', function () {
    dropLaravoltTables();

    $this->artisan('filament-wilayah:install')
        ->expectsConfirmation('Jalankan `php artisan migrate` sekarang?', 'no')
        ->expectsOutputToContain('belum ada')
        ->assertSuccessful();

    expect(FakeMigrateCommand::$runs)->toBe(0)
        ->and(FakeLaravoltSeedCommand::$runs)->toBe(0);
});

it('clears the region cache', function () {
    app(WilayahRepository::class)->options(Level::Province);
    DB::table('indonesia_provinces')->where('code', '32')->update(['name' => 'JABAR']);

    $this->artisan('filament-wilayah:install')
        ->expectsConfirmation('Isi data wilayah sekarang? Aman dijalankan ulang.', 'no')
        ->assertSuccessful();

    app()->forgetScopedInstances();

    expect(app(WilayahRepository::class)->name('32'))->toBe('Jabar');
});
