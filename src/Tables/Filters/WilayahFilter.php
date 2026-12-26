<?php

namespace FikFikk\FilamentWilayah\Tables\Filters;

use FikFikk\FilamentWilayah\Enums\Level;
use FikFikk\FilamentWilayah\Support\RegionSelect;
use FikFikk\FilamentWilayah\WilayahRepository;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Province → regency/city filter for tables that store region codes.
 */
class WilayahFilter extends Filter
{
    /**
     * @var array<string, string> level value => column name
     */
    protected array $fieldNames = [];

    public static function getDefaultName(): ?string
    {
        return 'wilayah';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament-wilayah::wilayah.filter.label'));

        $this->schema([
            RegionSelect::make('province', Level::Province, fn (): array => app(WilayahRepository::class)->options(Level::Province))
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('city', null)),
            RegionSelect::make('city', Level::City, fn (Get $get): array => app(WilayahRepository::class)->options(Level::City, $this->stringOrNull($get('province'))))
                ->disabled(fn (Get $get): bool => blank($get('province'))),
        ]);

        $this->query(function (Builder $query, array $data): Builder {
            foreach ([Level::Province, Level::City] as $level) {
                $code = $this->stringOrNull($data[$level->value] ?? null);

                if ($code !== null) {
                    $query->where($query->qualifyColumn($this->getFieldName($level)), $code);
                }
            }

            return $query;
        });

        $this->indicateUsing(function (array $data): array {
            $indicators = [];

            foreach ([Level::Province, Level::City] as $level) {
                $code = $this->stringOrNull($data[$level->value] ?? null);

                if ($code !== null) {
                    $name = app(WilayahRepository::class)->name($code) ?? $code;

                    $indicators[$level->value] = Indicator::make("{$level->getLabel()}: {$name}")
                        ->removeField($level->value);
                }
            }

            return $indicators;
        });
    }

    public function fields(?string $province = null, ?string $city = null): static
    {
        $this->fieldNames = [
            ...$this->fieldNames,
            ...array_filter([Level::Province->value => $province, Level::City->value => $city], fn (?string $name): bool => filled($name)),
        ];

        return $this;
    }

    public function getFieldName(Level $level): string
    {
        return $this->fieldNames[$level->value] ?? "{$level->value}_code";
    }

    protected function stringOrNull(mixed $code): ?string
    {
        return (is_scalar($code) && filled($code)) ? (string) $code : null;
    }
}
