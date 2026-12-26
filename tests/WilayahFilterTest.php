<?php

use FikFikk\FilamentWilayah\Tables\Filters\WilayahFilter;
use FikFikk\FilamentWilayah\Tests\Fixtures\Customer;
use FikFikk\FilamentWilayah\Tests\Fixtures\CustomerTable;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\Indicator;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->bogor = Customer::create(['name' => 'Bogor', 'province_code' => '32', 'city_code' => '3201']);
    $this->bandung = Customer::create(['name' => 'Bandung', 'province_code' => '32', 'city_code' => '3273']);
    $this->papua = Customer::create(['name' => 'Papua', 'province_code' => '95', 'city_code' => '9506']);

    CustomerTable::$filters = fn (): array => [WilayahFilter::make()];
});

afterEach(fn () => CustomerTable::$filters = null);

/**
 * @return array<string>
 */
function indicatorLabels(mixed $component): array
{
    return array_values(array_map(
        fn (Indicator $indicator): string => (string) $indicator->getLabel(),
        $component->instance()->getTable()->getFilter('wilayah')->getIndicators(),
    ));
}

it('is named wilayah by default', function () {
    livewire(CustomerTable::class)->assertTableFilterExists('wilayah');
});

it('filters by province', function () {
    livewire(CustomerTable::class)
        ->filterTable('wilayah', ['province' => '32'])
        ->assertCanSeeTableRecords([$this->bogor, $this->bandung])
        ->assertCanNotSeeTableRecords([$this->papua]);
});

it('narrows down by city', function () {
    $component = livewire(CustomerTable::class)
        ->filterTable('wilayah', ['province' => '32', 'city' => '3273'])
        ->assertCanSeeTableRecords([$this->bandung])
        ->assertCanNotSeeTableRecords([$this->bogor, $this->papua]);

    expect(indicatorLabels($component))->toBe(['Province: Jawa Barat', 'Regency/City: Kota Bandung']);
});

it('offers the cities of the chosen province', function () {
    livewire(CustomerTable::class)
        ->set('tableDeferredFilters.wilayah.province', '32')
        ->assertSchemaComponentExists(
            'wilayah.city',
            'tableFiltersForm',
            fn (Select $field): bool => array_map(strval(...), array_keys($field->getOptions())) === ['3201', '3273'],
        );
});

it('filters custom columns', function () {
    CustomerTable::$filters = fn (): array => [WilayahFilter::make()->fields(province: 'provinsi_kode', city: 'kota_kode')];
    $custom = Customer::create(['name' => 'Kolom lain', 'provinsi_kode' => '33', 'kota_kode' => '3301']);

    livewire(CustomerTable::class)
        ->filterTable('wilayah', ['province' => '33'])
        ->assertCanSeeTableRecords([$custom])
        ->assertCanNotSeeTableRecords([$this->bogor, $this->bandung, $this->papua]);
});
