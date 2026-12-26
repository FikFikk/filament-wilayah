<?php

namespace FikFikk\FilamentWilayah\Enums;

enum Level: string
{
    case Province = 'province';
    case City = 'city';
    case District = 'district';
    case Village = 'village';

    public static function fromCode(int | string | null $code): ?self
    {
        $length = strlen((string) $code);

        foreach (self::cases() as $level) {
            if ($level->codeLength() === $length) {
                return $level;
            }
        }

        return null;
    }

    /**
     * @return array<self>
     */
    public static function upTo(self $depth): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $level): bool => $level->codeLength() <= $depth->codeLength(),
        ));
    }

    public function codeLength(): int
    {
        return match ($this) {
            self::Province => 2,
            self::City => 4,
            self::District => 6,
            self::Village => 10,
        };
    }

    /**
     * Laravolt table name, without the configured prefix.
     */
    public function table(): string
    {
        return match ($this) {
            self::Province => 'provinces',
            self::City => 'cities',
            self::District => 'districts',
            self::Village => 'villages',
        };
    }

    /**
     * Laravolt column that holds the parent code.
     */
    public function parentColumn(): ?string
    {
        return match ($this) {
            self::Province => null,
            self::City => 'province_code',
            self::District => 'city_code',
            self::Village => 'district_code',
        };
    }

    public function parent(): ?self
    {
        return match ($this) {
            self::Province => null,
            self::City => self::Province,
            self::District => self::City,
            self::Village => self::District,
        };
    }

    public function child(): ?self
    {
        return match ($this) {
            self::Province => self::City,
            self::City => self::District,
            self::District => self::Village,
            self::Village => null,
        };
    }

    public function getLabel(): string
    {
        return __("filament-wilayah::wilayah.levels.{$this->value}");
    }
}
