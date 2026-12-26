<?php

namespace FikFikk\FilamentWilayah\Forms\Components;

use Closure;
use FikFikk\FilamentWilayah\Enums\Level;
use FikFikk\FilamentWilayah\Support\RegionSelect;
use FikFikk\FilamentWilayah\WilayahRepository;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Concerns\EntanglesStateWithSingularRelationship;
use Filament\Schemas\Components\Contracts\CanEntangleWithSingularRelationships;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Components\Contracts\HasEmbeddedView;
use Filament\Support\View\ComponentAttributeBag as FilamentComponentAttributeBag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Cascading Provinsi → Kabupaten/Kota → Kecamatan → Desa/Kelurahan selects.
 *
 * A layout component like `Group`: it adds no state path of its own, so each
 * level is saved to its own field (`province_code`, `city_code`, ...).
 */
class WilayahSelect extends Component implements CanEntangleWithSingularRelationships, HasEmbeddedView
{
    use EntanglesStateWithSingularRelationship;

    protected Level $depth = Level::Village;

    /**
     * @var array<string, string> level value => field name
     */
    protected array $fieldNames = [];

    protected ?string $postalCodeField = null;

    protected bool | Closure $isRequired = false;

    final public function __construct() {}

    public static function make(): static
    {
        $static = app(static::class);
        $static->configure();

        return $static;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->schema(fn (): array => $this->getRegionComponents());
    }

    public function depth(Level | string $level): static
    {
        $level = ($level instanceof Level) ? $level : Level::from($level);

        foreach (array_keys($this->fieldNames) as $configuredLevel) {
            if (Level::from($configuredLevel)->codeLength() > $level->codeLength()) {
                throw new InvalidArgumentException("A field name is configured for [{$configuredLevel}], which is deeper than the depth [{$level->value}].");
            }
        }

        $this->depth = $level;

        return $this;
    }

    public function fields(?string $province = null, ?string $city = null, ?string $district = null, ?string $village = null): static
    {
        $names = array_filter(
            [
                Level::Province->value => $province,
                Level::City->value => $city,
                Level::District->value => $district,
                Level::Village->value => $village,
            ],
            fn (?string $name): bool => filled($name),
        );

        foreach (array_keys($names) as $level) {
            if (Level::from($level)->codeLength() > $this->depth->codeLength()) {
                throw new InvalidArgumentException("Cannot name the [{$level}] field: the depth is [{$this->depth->value}].");
            }
        }

        $this->fieldNames = [...$this->fieldNames, ...$names];

        return $this;
    }

    /**
     * Render a postal code input that is filled when a village is chosen.
     * Only used when the depth is `village`.
     */
    public function postalCode(?string $field = 'postal_code'): static
    {
        $this->postalCodeField = $field;

        return $this;
    }

    public function required(bool | Closure $condition = true): static
    {
        $this->isRequired = $condition;

        return $this;
    }

    public function getDepth(): Level
    {
        return $this->depth;
    }

    public function getFieldName(Level $level): string
    {
        return $this->fieldNames[$level->value] ?? "{$level->value}_code";
    }

    public function getPostalCodeField(): ?string
    {
        return ($this->depth === Level::Village) ? $this->postalCodeField : null;
    }

    public function isRequired(): bool
    {
        return (bool) $this->evaluate($this->isRequired);
    }

    /**
     * @return array<Select | TextInput>
     */
    protected function getRegionComponents(): array
    {
        $components = array_map(
            fn (Level $level): Select => $this->makeLevelSelect($level),
            Level::upTo($this->depth),
        );

        if (filled($postalCodeField = $this->getPostalCodeField())) {
            $components[] = TextInput::make($postalCodeField)
                ->label(__('filament-wilayah::wilayah.postal_code'));
        }

        return $components;
    }

    protected function makeLevelSelect(Level $level): Select
    {
        $parent = $level->parent();
        $parentField = $parent ? $this->getFieldName($parent) : null;
        $dependentFields = $this->getDependentFields($level);

        $select = RegionSelect::make(
            $this->getFieldName($level),
            $level,
            fn (Select $component, Get $get): array => $this->getLevelOptions(
                $component,
                $level,
                $parentField ? $get($parentField) : null,
            ),
        )
            ->required(fn (): bool => $this->isRequired());

        if ($parentField !== null) {
            $select
                ->disabled(fn (Get $get): bool => blank($get($parentField)))
                // Disabled fields are not saved by default; saving keeps the
                // database in sync when a parent is cleared.
                ->saved()
                ->placeholder(fn (Get $get): ?string => blank($get($parentField))
                    ? __('filament-wilayah::wilayah.placeholders.select_parent_first', ['parent' => Str::lower($parent->getLabel())])
                    : null);
        }

        if (filled($dependentFields)) {
            $select
                ->live()
                ->afterStateUpdated(function (Set $set) use ($dependentFields): void {
                    foreach ($dependentFields as $field) {
                        $set($field, null);
                    }
                })
                ->partiallyRenderComponentsAfterStateUpdated($dependentFields);
        }

        if (($level === Level::Village) && filled($postalCodeField = $this->getPostalCodeField())) {
            $select->afterStateUpdated(function (Set $set, mixed $state) use ($postalCodeField): void {
                $set($postalCodeField, app(WilayahRepository::class)->postalCode($state));
            });
        }

        return $select;
    }

    /**
     * Fields that must be cleared (and re-rendered) when this level changes.
     *
     * @return array<string>
     */
    protected function getDependentFields(Level $level): array
    {
        $fields = [];

        for ($child = $level->child(); $child !== null; $child = $child->child()) {
            if ($child->codeLength() > $this->depth->codeLength()) {
                break;
            }

            $fields[] = $this->getFieldName($child);
        }

        if (filled($postalCodeField = $this->getPostalCodeField())) {
            $fields[] = $postalCodeField;
        }

        return $fields;
    }

    /**
     * @return array<string, string>
     */
    protected function getLevelOptions(Select $component, Level $level, mixed $parentCode): array
    {
        $options = app(WilayahRepository::class)->options($level, is_scalar($parentCode) ? (string) $parentCode : null);

        // Keep a code that is no longer in the data (e.g. after a regional
        // split), but only if it is the value already saved on the record.
        $state = $component->getState();

        if (is_scalar($state) && filled($state) && (! array_key_exists((string) $state, $options)) && $this->isSavedValue($component, (string) $state)) {
            $options[(string) $state] = __('filament-wilayah::wilayah.unknown_code', ['code' => $state]);
        }

        return $options;
    }

    protected function isSavedValue(Select $component, string $state): bool
    {
        $record = $component->getRecord();

        if (($record instanceof Model) && ((string) $record->getAttribute($component->getName()) === $state)) {
            return true;
        }

        // Items of a repeater saved as JSON have no record of their own, so
        // look the value up at the same path in the root record's data.
        $root = $component->getRootContainer();
        $rootRecord = $root->getRecord();

        if (! $rootRecord instanceof Model) {
            return false;
        }

        $path = $component->getStatePath();

        if (filled($rootStatePath = $root->getStatePath())) {
            $path = Str::after($path, "{$rootStatePath}.");
        }

        return in_array($state, $this->getSavedValuesAt($rootRecord->attributesToArray(), explode('.', $path)), strict: true);
    }

    /**
     * Values found at a state path, where repeater item keys (UUIDs in the
     * form state, list indexes in the saved JSON) match every item.
     *
     * @param  array<string>  $segments
     * @return array<string>
     */
    protected function getSavedValuesAt(mixed $data, array $segments): array
    {
        if ($segments === []) {
            return is_scalar($data) ? [(string) $data] : [];
        }

        if (! is_array($data)) {
            return [];
        }

        $segment = array_shift($segments);

        if (array_key_exists($segment, $data)) {
            return $this->getSavedValuesAt($data[$segment], $segments);
        }

        if (! array_is_list($data)) {
            return [];
        }

        return array_merge(...array_map(
            fn (mixed $item): array => $this->getSavedValuesAt($item, $segments),
            $data,
        ));
    }

    public function toEmbeddedHtml(): string
    {
        $attributes = (new FilamentComponentAttributeBag)
            ->merge(['id' => $this->getId()], escape: false)
            ->merge($this->getExtraAttributes(), escape: false);

        ob_start(); ?>

        <div <?= $attributes->toHtml() ?>>
            <?= $this->getChildSchema()->toHtml() ?>
        </div>

        <?php return ob_get_clean();
    }
}
