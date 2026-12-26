<?php

use FikFikk\FilamentWilayah\Enums\Level;
use FikFikk\FilamentWilayah\Forms\Components\WilayahSelect;
use FikFikk\FilamentWilayah\Tests\Fixtures\Address;
use FikFikk\FilamentWilayah\Tests\Fixtures\Customer;
use FikFikk\FilamentWilayah\Tests\Fixtures\CustomerForm;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

use function Pest\Livewire\livewire;

const BOGOR_ADDRESS = [
    'province_code' => '32',
    'city_code' => '3201',
    'district_code' => '320101',
    'village_code' => '3201011001',
];

function formWith(Closure $components): void
{
    CustomerForm::$components = $components;
}

/**
 * @return array<string>
 */
function optionKeys(Select $select): array
{
    return array_map(strval(...), array_keys($select->getOptions()));
}

afterEach(fn () => CustomerForm::$components = null);

it('renders one select per level', function () {
    livewire(CustomerForm::class)
        ->assertFormFieldExists('province_code', fn (Select $field): bool => $field->getLabel() === 'Province')
        ->assertFormFieldExists('city_code')
        ->assertFormFieldExists('district_code')
        ->assertFormFieldExists('village_code')
        ->assertSuccessful();
});

it('loads the children of the selected parent', function () {
    livewire(CustomerForm::class)
        ->fillForm(['province_code' => '32'])
        ->assertFormFieldExists('city_code', fn (Select $field): bool => optionKeys($field) === ['3201', '3273'])
        ->assertFormFieldExists('district_code', fn (Select $field): bool => $field->getOptions() === []);
});

it('disables a level until its parent is chosen', function () {
    livewire(CustomerForm::class)
        ->assertFormFieldDisabled('city_code')
        ->fillForm(['province_code' => '32'])
        ->assertFormFieldEnabled('city_code')
        ->assertFormFieldDisabled('district_code');
});

it('clears the deeper levels when a parent changes', function () {
    livewire(CustomerForm::class)
        ->fillForm(BOGOR_ADDRESS)
        ->fillForm(['province_code' => '33'])
        ->assertFormSet([
            'province_code' => '33',
            'city_code' => null,
            'district_code' => null,
            'village_code' => null,
        ]);
});

it('saves the code of every level', function () {
    livewire(CustomerForm::class)
        ->fillForm(BOGOR_ADDRESS)
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Customer::sole()->only(array_keys(BOGOR_ADDRESS)))->toBe(BOGOR_ADDRESS);
});

it('clears saved deeper levels when the parent is emptied', function () {
    $customer = Customer::create(BOGOR_ADDRESS);

    livewire(CustomerForm::class, ['record' => $customer])
        ->fillForm(['province_code' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($customer->refresh()->only(array_keys(BOGOR_ADDRESS)))
        ->toBe(['province_code' => null, 'city_code' => null, 'district_code' => null, 'village_code' => null]);
});

it('treats an empty string and an integer like their code', function () {
    livewire(CustomerForm::class)
        ->set('data.province_code', 32)
        ->assertFormFieldExists('city_code', fn (Select $field): bool => optionKeys($field) === ['3201', '3273'])
        ->set('data.province_code', '')
        ->assertFormFieldExists('city_code', fn (Select $field): bool => $field->getOptions() === []);
});

it('stops at the configured depth', function () {
    formWith(fn (): array => [WilayahSelect::make()->depth(Level::District)]);

    livewire(CustomerForm::class)
        ->assertFormFieldExists('district_code')
        ->assertFormFieldDoesNotExist('village_code');

    formWith(fn (): array => [WilayahSelect::make()->depth('city')]);

    livewire(CustomerForm::class)
        ->assertFormFieldExists('city_code')
        ->assertFormFieldDoesNotExist('district_code');
});

it('rejects field names deeper than the depth', function () {
    WilayahSelect::make()->depth('district')->fields(village: 'desa');
})->throws(InvalidArgumentException::class);

it('rejects a depth shallower than configured field names', function () {
    WilayahSelect::make()->fields(village: 'desa')->depth('district');
})->throws(InvalidArgumentException::class);

it('saves into custom field names', function () {
    formWith(fn (): array => [
        WilayahSelect::make()
            ->depth('district')
            ->fields(province: 'provinsi_kode', city: 'kota_kode', district: 'kecamatan_kode'),
    ]);

    livewire(CustomerForm::class)
        ->fillForm(['provinsi_kode' => '32', 'kota_kode' => '3273', 'kecamatan_kode' => '327302'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Customer::sole()->only(['provinsi_kode', 'kota_kode', 'kecamatan_kode']))
        ->toBe(['provinsi_kode' => '32', 'kota_kode' => '3273', 'kecamatan_kode' => '327302']);
});

it('rejects a code that does not belong to its parent', function () {
    livewire(CustomerForm::class)
        ->fillForm(['province_code' => '32'])
        ->set('data.city_code', '3301')
        ->call('save')
        ->assertHasFormErrors(['city_code']);

    expect(Customer::count())->toBe(0);
});

it('keeps an existing code that is no longer in the data', function () {
    $customer = Customer::create([...BOGOR_ADDRESS, 'village_code' => '3201019999', 'name' => 'Lama']);

    livewire(CustomerForm::class, ['record' => $customer])
        ->assertFormSet(['village_code' => '3201019999'])
        ->assertFormFieldExists('village_code', fn (Select $field): bool => $field->getOptionLabel() === 'Code 3201019999 (not found)')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($customer->refresh()->village_code)->toBe('3201019999');
});

it('rejects a different unknown code on a record with a stale code', function () {
    $customer = Customer::create([...BOGOR_ADDRESS, 'village_code' => '3201019999']);

    livewire(CustomerForm::class, ['record' => $customer])
        ->set('data.village_code', '3201018888')
        ->call('save')
        ->assertHasFormErrors(['village_code']);
});

it('shows the stale code label in a disabled form', function () {
    formWith(fn (): array => [WilayahSelect::make()->disabled()]);
    $customer = Customer::create([...BOGOR_ADDRESS, 'village_code' => '3201019999']);

    livewire(CustomerForm::class, ['record' => $customer])
        ->assertFormFieldExists('village_code', fn (Select $field): bool => $field->getOptionLabel() === 'Code 3201019999 (not found)')
        ->assertSee('Code 3201019999 (not found)');
});

it('fills the postal code when a village is chosen', function () {
    formWith(fn (): array => [WilayahSelect::make()->postalCode()]);

    livewire(CustomerForm::class)
        ->assertFormFieldExists('postal_code', fn (TextInput $field): bool => $field->getLabel() === 'Postal code')
        ->fillForm(BOGOR_ADDRESS)
        ->assertFormSet(['postal_code' => '16914'])
        ->fillForm(['postal_code' => '16915'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Customer::sole()->postal_code)->toBe('16915');
});

it('does not touch a saved postal code when the form loads', function () {
    formWith(fn (): array => [WilayahSelect::make()->postalCode('postal_code')]);
    $customer = Customer::create([...BOGOR_ADDRESS, 'postal_code' => '99999']);

    livewire(CustomerForm::class, ['record' => $customer])
        ->assertFormSet(['postal_code' => '99999']);
});

it('clears the postal code when a parent changes', function () {
    formWith(fn (): array => [WilayahSelect::make()->postalCode()]);

    livewire(CustomerForm::class)
        ->fillForm(BOGOR_ADDRESS)
        ->fillForm(['district_code' => '320102'])
        ->assertFormSet(['village_code' => null, 'postal_code' => null]);
});

it('shows every village of a district with more than 50 villages', function () {
    livewire(CustomerForm::class)
        ->fillForm(['province_code' => '95', 'city_code' => '9506', 'district_code' => '950603'])
        ->assertFormFieldExists('village_code', fn (Select $field): bool => (count($field->getOptions()) === 108) && ($field->getOptionsLimit() >= 108));
});

it('makes every level required', function () {
    formWith(fn (): array => [WilayahSelect::make()->required()]);

    livewire(CustomerForm::class)
        ->call('save')
        ->assertHasFormErrors([
            'province_code' => 'required',
            'city_code' => 'required',
            'district_code' => 'required',
            'village_code' => 'required',
        ]);
});

it('cascades independently inside a repeater', function () {
    formWith(fn (): array => [Repeater::make('addresses')->schema([WilayahSelect::make()])]);
    $customer = Customer::create(['addresses' => [
        BOGOR_ADDRESS,
        ['province_code' => '32', 'city_code' => '3273', 'district_code' => '327302', 'village_code' => null],
    ]]);

    $component = livewire(CustomerForm::class, ['record' => $customer]);
    [$first, $second] = array_keys($component->get('data.addresses'));

    $component
        ->set("data.addresses.{$first}.province_code", '33')
        ->assertSet("data.addresses.{$first}.city_code", null)
        ->assertSet("data.addresses.{$second}.city_code", '3273')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($customer->refresh()->addresses[1]['district_code'])->toBe('327302');
});

it('saves into a one-to-one relationship', function () {
    formWith(fn (): array => [WilayahSelect::make()->relationship('address')]);
    $customer = Customer::create(['name' => 'Budi']);

    livewire(CustomerForm::class, ['record' => $customer])
        ->fillForm(['address' => BOGOR_ADDRESS])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Address::sole()->only(['customer_id', ...array_keys(BOGOR_ADDRESS)]))
        ->toBe(['customer_id' => $customer->id, ...BOGOR_ADDRESS]);
});

it('applies global configuration', function () {
    WilayahSelect::configureUsing(
        fn (WilayahSelect $select) => $select->depth('city'),
        during: fn () => livewire(CustomerForm::class)
            ->assertFormFieldExists('city_code')
            ->assertFormFieldDoesNotExist('district_code'),
    );
});

it('keeps a stale code inside a repeater item', function () {
    formWith(fn (): array => [Repeater::make('addresses')->schema([WilayahSelect::make()])]);
    $customer = Customer::create(['addresses' => [[...BOGOR_ADDRESS, 'village_code' => '3201019999']]]);

    $component = livewire(CustomerForm::class, ['record' => $customer]);
    $item = array_key_first($component->get('data.addresses'));

    $component
        ->assertFormFieldExists("addresses.{$item}.village_code", fn (Select $field): bool => $field->getOptionLabel() === 'Code 3201019999 (not found)')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($customer->refresh()->addresses[0]['village_code'])->toBe('3201019999');
});

it('rejects an unknown code in a repeater item that was not saved before', function () {
    formWith(fn (): array => [Repeater::make('addresses')->schema([WilayahSelect::make()])]);
    $customer = Customer::create(['addresses' => [[...BOGOR_ADDRESS, 'village_code' => '3201019999']]]);

    $component = livewire(CustomerForm::class, ['record' => $customer]);
    $item = array_key_first($component->get('data.addresses'));

    $component
        ->set("data.addresses.{$item}.village_code", '3201018888')
        ->call('save')
        ->assertHasFormErrors(["addresses.{$item}.village_code"]);
});
