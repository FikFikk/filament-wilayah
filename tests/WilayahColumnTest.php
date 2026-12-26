<?php

use FikFikk\FilamentWilayah\Tables\Columns\WilayahColumn;
use FikFikk\FilamentWilayah\Tests\Fixtures\Customer;
use FikFikk\FilamentWilayah\Tests\Fixtures\CustomerInfolist;
use FikFikk\FilamentWilayah\Tests\Fixtures\CustomerTable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

use function Pest\Livewire\livewire;

beforeEach(function () {
    CustomerTable::$columns = fn (): array => [
        WilayahColumn::make('village_code'),
        WilayahColumn::make('city_code'),
    ];
});

afterEach(fn () => CustomerTable::$columns = null);

it('shows the full address of the code in a column', function () {
    $customer = Customer::create(['city_code' => '3273', 'village_code' => '3201011001']);

    livewire(CustomerTable::class)
        ->assertTableColumnFormattedStateSet('village_code', 'Pondok Rajeg, Cibinong, Kabupaten Bogor, Jawa Barat', $customer)
        ->assertTableColumnFormattedStateSet('city_code', 'Kota Bandung, Jawa Barat', $customer)
        ->assertSee('Pondok Rajeg, Cibinong, Kabupaten Bogor, Jawa Barat');
});

it('labels a code that is not in the data', function () {
    $customer = Customer::create(['village_code' => '3201019999']);

    livewire(CustomerTable::class)
        ->assertTableColumnFormattedStateSet('village_code', 'Code 3201019999 (not found)', $customer);
});

it('renders empty codes without errors', function () {
    Customer::create(['name' => 'Tanpa alamat']);

    livewire(CustomerTable::class)->assertSuccessful();
});

it('does not query the region tables once the cache is warm', function () {
    Customer::create(['city_code' => '3273', 'village_code' => '3201011001']);
    Customer::create(['city_code' => '3201', 'village_code' => '3201011002']);
    Customer::create(['city_code' => '9506', 'village_code' => '9506032001']);

    livewire(CustomerTable::class);
    app()->forgetScopedInstances();

    $regionQueries = 0;
    DB::listen(function (QueryExecuted $query) use (&$regionQueries): void {
        if (str_contains($query->sql, 'indonesia_')) {
            $regionQueries++;
        }
    });

    livewire(CustomerTable::class)->assertSee('Kabupaten Yalimo');

    expect($regionQueries)->toBe(0);
});

it('shows the full address in an infolist entry', function () {
    $customer = Customer::create(['village_code' => '3201011001']);

    livewire(CustomerInfolist::class, ['record' => $customer])
        ->assertSee('Pondok Rajeg, Cibinong, Kabupaten Bogor, Jawa Barat');
});
