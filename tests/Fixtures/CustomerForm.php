<?php

namespace FikFikk\FilamentWilayah\Tests\Fixtures;

use Closure;
use FikFikk\FilamentWilayah\Forms\Components\WilayahSelect;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;

class CustomerForm extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    /**
     * Returns the form components under test. Defaults to `[WilayahSelect::make()]`.
     *
     * @var (Closure(): array<mixed>) | null
     */
    public static ?Closure $components = null;

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public ?Customer $record = null;

    public function mount(?Customer $record = null): void
    {
        $this->record = $record;
        $this->form->fill($record?->attributesToArray() ?? []);
    }

    public function form(Schema $schema): Schema
    {
        $components = static::$components ?? fn (): array => [WilayahSelect::make()];

        return $schema
            ->components($components())
            ->model($this->record ?? Customer::class)
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $record = $this->record ?? new Customer;
        $record->fill($data)->save();

        $this->form->model($record)->saveRelationships();
        $this->record = $record;
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}
