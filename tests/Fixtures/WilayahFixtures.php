<?php

namespace FikFikk\FilamentWilayah\Tests\Fixtures;

use Illuminate\Support\Facades\DB;

class WilayahFixtures
{
    /**
     * Insert a small subset of the real laravolt data:
     * provinces 32, 33, 95; cities 3201, 3273, 3301, 9506;
     * districts 320101, 320102, 327302, 950603 and all villages of
     * 320101 (13), 327302 (6) and 950603 (108).
     */
    public static function seed(?string $connection = null, ?string $prefix = null): void
    {
        $prefix ??= config('laravolt.indonesia.table_prefix');
        $data = require __DIR__ . '/data.php';

        foreach ($data as $table => $rows) {
            DB::connection($connection)->table($prefix . $table)->insert($rows);
        }
    }
}
