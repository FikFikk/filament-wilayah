<?php

use FikFikk\FilamentWilayah\Enums\Level;
use FikFikk\FilamentWilayah\Tests\Fixtures\WilayahFixtures;
use FikFikk\FilamentWilayah\Wilayah;
use FikFikk\FilamentWilayah\WilayahRepository;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function repository(): WilayahRepository
{
    app()->forgetScopedInstances();

    return app(WilayahRepository::class);
}

function countRegionQueries(Closure $callback): int
{
    $count = 0;

    DB::listen(function (QueryExecuted $query) use (&$count): void {
        if (str_contains($query->sql, config('laravolt.indonesia.table_prefix'))) {
            $count++;
        }
    });

    $callback();

    return $count;
}

it('lists provinces with formatted names', function () {
    expect(repository()->options(Level::Province))
        ->toMatchArray(['32' => 'Jawa Barat', '33' => 'Jawa Tengah', '95' => 'Papua Pegunungan']);
});

it('sorts options by name', function () {
    expect(array_values(repository()->options(Level::City, '32')))
        ->toBe(['Kabupaten Bogor', 'Kota Bandung']);
});

it('lists only the children of the given parent', function () {
    // PHP turns numeric string keys into integers, so cast before comparing.
    expect(array_map(strval(...), array_keys(repository()->options(Level::Village, '320101'))))
        ->toHaveCount(13)
        ->each->toStartWith('320101');
});

it('returns no child options without a parent', function (mixed $parent) {
    expect(repository()->options(Level::City, $parent))->toBe([]);
})->with([null, '']);

it('accepts integer codes', function () {
    expect(repository()->name(3201))->toBe('Kabupaten Bogor')
        ->and(repository()->options(Level::City, 32))->toHaveKey('3201');
});

it('names a code at any level', function (string $code, string $name) {
    expect(repository()->name($code))->toBe($name);
})->with([
    ['32', 'Jawa Barat'],
    ['3273', 'Kota Bandung'],
    ['327302', 'Coblong'],
    ['3201011001', 'Pondok Rajeg'],
]);

it('builds the full address from the deepest code', function () {
    expect(repository()->fullName('3201011001'))->toBe('Pondok Rajeg, Cibinong, Kabupaten Bogor, Jawa Barat')
        ->and(repository()->fullName('3273'))->toBe('Kota Bandung, Jawa Barat');
});

it('returns null for unknown or empty codes', function (mixed $code) {
    expect(repository()->name($code))->toBeNull()
        ->and(repository()->fullName($code))->toBeNull()
        ->and(repository()->exists($code))->toBeFalse();
})->with(['3201019999', '123', '', null]);

it('reads the village postal code from laravolt meta', function () {
    expect(repository()->postalCode('3201011001'))->toBe('16914')
        ->and(repository()->postalCode('3201019999'))->toBeNull()
        ->and(repository()->postalCode(null))->toBeNull();
});

it('memoizes lists within a request', function () {
    $repository = repository();
    $repository->options(Level::City, '32');

    expect(countRegionQueries(fn () => $repository->name('3201')))->toBe(0);
});

it('serves lists from the cache in later requests', function () {
    repository()->fullName('3201011001');

    expect(countRegionQueries(fn () => repository()->fullName('3201011001')))->toBe(0);
});

it('sees data changes after flushing the cache', function () {
    repository()->options(Level::City, '32');
    DB::table('indonesia_cities')->where('code', '3201')->update(['name' => 'KABUPATEN BOGOR BARU']);

    expect(repository()->name('3201'))->toBe('Kabupaten Bogor');

    $version = repository()->flush();

    expect($version)->toBe(2)
        ->and(repository()->name('3201'))->toBe('Kabupaten Bogor Baru');
});

it('flushes through the artisan command', function () {
    repository()->options(Level::Province);

    $this->artisan('filament-wilayah:clear-cache')->assertSuccessful();

    DB::table('indonesia_provinces')->where('code', '32')->update(['name' => 'JABAR']);

    expect(repository()->name('32'))->toBe('Jabar');
});

it('honours the laravolt connection and table prefix', function () {
    config()->set('database.connections.wilayah', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
    config()->set('laravolt.indonesia.database.connection', 'wilayah');
    config()->set('laravolt.indonesia.table_prefix', 'wil_');

    $this->artisan('migrate', [
        '--database' => 'wilayah',
        '--path' => realpath(__DIR__ . '/../vendor/laravolt/indonesia/database/migrations'),
        '--realpath' => true,
    ])->assertSuccessful();

    WilayahFixtures::seed('wilayah', 'wil_');
    DB::connection('wilayah')->table('wil_provinces')->where('code', '32')->update(['name' => 'JAWA BARAT (WILAYAH DB)']);

    expect(repository()->name('32'))->toBe('Jawa Barat (Wilayah DB)');
});

it('exposes names through the Wilayah helper', function () {
    expect(Wilayah::name('3201'))->toBe('Kabupaten Bogor')
        ->and(Wilayah::fullName('327302'))->toBe('Coblong, Kota Bandung, Jawa Barat');
});

it('does not query or cache lists for parent codes that do not exist', function (string $parent) {
    $repository = repository();

    $queries = countRegionQueries(fn () => expect($repository->options(Level::City, $parent))->toBe([]));

    expect(Cache::has("filament-wilayah:1:city:{$parent}"))->toBeFalse()
        ->and($queries)->toBeLessThanOrEqual(1);
})->with(['zzz-1', '99', str_repeat('3', 400)]);

it('does not cache lookups below a parent that does not exist', function () {
    expect(repository()->name('9999011001'))->toBeNull()
        ->and(Cache::has('filament-wilayah:1:village:999901'))->toBeFalse()
        ->and(Cache::has('filament-wilayah:1:district:9999'))->toBeFalse();
});

it('does not cache empty lists before the data is seeded', function () {
    Schema::disableForeignKeyConstraints();
    foreach (['villages', 'districts', 'cities', 'provinces'] as $table) {
        DB::table("indonesia_{$table}")->delete();
    }
    Schema::enableForeignKeyConstraints();

    expect(repository()->options(Level::Province))->toBe([]);

    WilayahFixtures::seed();

    expect(repository()->options(Level::Province))->toHaveCount(3);
});
