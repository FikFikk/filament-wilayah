<?php

namespace FikFikk\FilamentWilayah\Tests\Fixtures;

use Closure;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Component;

class CustomerTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    /**
     * @var (Closure(): array<mixed>) | null
     */
    public static ?Closure $columns = null;

    /**
     * @var (Closure(): array<mixed>) | null
     */
    public static ?Closure $filters = null;

    public function table(Table $table): Table
    {
        return $table
            ->query(Customer::query())
            ->columns(static::$columns ? (static::$columns)() : [TextColumn::make('name')])
            ->filters(static::$filters ? (static::$filters)() : []);
    }

    public function render(): string
    {
        return '<div>{{ $this->table }}</div>';
    }
}
