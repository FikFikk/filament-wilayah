<?php

namespace FikFikk\FilamentWilayah;

use FikFikk\FilamentWilayah\Enums\Level;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The only class that reads the laravolt/indonesia tables.
 *
 * Every list is one parent's children (at most 108 rows in the 2025 data),
 * memoized for the request and stored in the Laravel cache under a version
 * number, so `flush()` invalidates everything without cache tags.
 */
class WilayahRepository
{
    protected const string CACHE_PREFIX = 'filament-wilayah:';

    /**
     * Raw rows per list: code => [laravolt name, postal code].
     *
     * @var array<string, array<string, array{0: string, 1: ?string}>>
     */
    protected array $rows = [];

    /**
     * @var array<string, array<string, string>>
     */
    protected array $options = [];

    protected ?int $version = null;

    /**
     * @return array<string, string> code => formatted name, sorted by name
     */
    public function options(Level $level, int | string | null $parentCode = null): array
    {
        $parentCode = $this->normalize($parentCode);

        // Parent codes come from the browser: only real codes reach the
        // database and the cache.
        if (($level !== Level::Province) && (($parentCode === null) || (! $this->exists($parentCode)) || (Level::fromCode($parentCode) !== $level->parent()))) {
            return [];
        }

        $key = $this->listKey($level, $parentCode);

        if (isset($this->options[$key])) {
            return $this->options[$key];
        }

        $options = [];

        foreach ($this->rows($level, $parentCode) as $code => [$name]) {
            $options[(string) $code] = Wilayah::formatName($name);
        }

        asort($options, SORT_NATURAL | SORT_FLAG_CASE);

        return $this->options[$key] = $options;
    }

    public function name(int | string | null $code): ?string
    {
        $row = $this->find($code);

        return ($row === null) ? null : Wilayah::formatName($row[0]);
    }

    /**
     * "Pondok Rajeg, Cibinong, Kabupaten Bogor, Jawa Barat" for a village code,
     * or the shorter chain for a code at a higher level.
     */
    public function fullName(int | string | null $code): ?string
    {
        $code = $this->normalize($code);
        $level = Level::fromCode($code);

        if (($level === null) || (! $this->exists($code))) {
            return null;
        }

        $names = [];

        for ($current = $level; $current !== null; $current = $current->parent()) {
            $name = $this->name(substr((string) $code, 0, $current->codeLength()));

            if ($name !== null) {
                $names[] = $name;
            }
        }

        return implode(', ', $names);
    }

    public function postalCode(int | string | null $villageCode): ?string
    {
        $villageCode = $this->normalize($villageCode);

        if (Level::fromCode($villageCode) !== Level::Village) {
            return null;
        }

        return $this->find($villageCode)[1] ?? null;
    }

    public function exists(int | string | null $code): bool
    {
        return $this->find($code) !== null;
    }

    /**
     * Invalidate every cached list and return the new cache version.
     */
    public function flush(): int
    {
        $version = $this->version() + 1;

        $this->cache()->forever(self::CACHE_PREFIX . 'version', $version);

        $this->version = $version;
        $this->rows = [];
        $this->options = [];

        return $version;
    }

    /**
     * @return array{0: string, 1: ?string} | null
     */
    protected function find(int | string | null $code): ?array
    {
        $code = $this->normalize($code);
        $level = Level::fromCode($code);

        if (($level === null) || (! ctype_digit((string) $code))) {
            return null;
        }

        $parentCode = null;

        if (($parent = $level->parent()) !== null) {
            $parentCode = substr((string) $code, 0, $parent->codeLength());

            if (! $this->exists($parentCode)) {
                return null;
            }
        }

        return $this->rows($level, $parentCode)[$code] ?? null;
    }

    /**
     * @return array<string, array{0: string, 1: ?string}>
     */
    protected function rows(Level $level, ?string $parentCode): array
    {
        $key = $this->listKey($level, $parentCode);

        if (isset($this->rows[$key])) {
            return $this->rows[$key];
        }

        $cacheKey = self::CACHE_PREFIX . $this->version() . ':' . $key;
        $rows = $this->cache()->get($cacheKey);

        if (! is_array($rows)) {
            $rows = $this->query($level, $parentCode);

            // An empty list means the data is not seeded yet: keep asking the
            // database instead of caching the gap.
            if ($rows !== []) {
                $ttl = config('filament-wilayah.cache.ttl');

                filled($ttl)
                    ? $this->cache()->put($cacheKey, $rows, (int) $ttl)
                    : $this->cache()->forever($cacheKey, $rows);
            }
        }

        return $this->rows[$key] = $rows;
    }

    /**
     * @return array<string, array{0: string, 1: ?string}>
     */
    protected function query(Level $level, ?string $parentCode): array
    {
        $columns = ($level === Level::Village) ? ['code', 'name', 'meta'] : ['code', 'name'];

        $query = DB::connection(config('laravolt.indonesia.database.connection'))
            ->table(config('laravolt.indonesia.table_prefix') . $level->table())
            ->select($columns)
            ->orderBy('code');

        if (($parentColumn = $level->parentColumn()) !== null) {
            $query->where($parentColumn, $parentCode);
        }

        $rows = [];

        foreach ($query->get() as $row) {
            $rows[(string) $row->code] = [(string) $row->name, $this->postalCodeFromMeta($row->meta ?? null)];
        }

        return $rows;
    }

    protected function postalCodeFromMeta(mixed $meta): ?string
    {
        if (is_string($meta)) {
            $meta = json_decode($meta, associative: true);
        }

        $postalCode = is_array($meta) ? ($meta['pos'] ?? null) : null;

        return filled($postalCode) ? (string) $postalCode : null;
    }

    protected function version(): int
    {
        return $this->version ??= (int) $this->cache()->get(self::CACHE_PREFIX . 'version', 1);
    }

    protected function cache(): CacheRepository
    {
        return Cache::store(config('filament-wilayah.cache.store'));
    }

    protected function listKey(Level $level, ?string $parentCode): string
    {
        return $level->value . ':' . ($parentCode ?? 'all');
    }

    protected function normalize(int | string | null $code): ?string
    {
        $code = trim((string) $code);

        return ($code === '') ? null : $code;
    }
}
