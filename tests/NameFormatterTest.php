<?php

use FikFikk\FilamentWilayah\Support\NameFormatter;
use FikFikk\FilamentWilayah\Wilayah;

afterEach(fn () => Wilayah::formatNamesUsing(null));

it('formats laravolt upper-case names', function (string $raw, string $formatted) {
    expect(NameFormatter::format($raw))->toBe($formatted);
})->with([
    ['KABUPATEN BOGOR', 'Kabupaten Bogor'],
    ['DAERAH ISTIMEWA YOGYAKARTA', 'Daerah Istimewa Yogyakarta'],
    ['SUKAMAJU II', 'Sukamaju II'],
    ['AFD.II', 'Afd.II'],
    ["MA'U", "Ma'u"],
    ['KUPA-KUPA SELATAN (HALEHE)', 'Kupa-Kupa Selatan (Halehe)'],
    ['P.PUNTONG', 'P.Puntong'],
    ['KURAU  (TIMUR)', 'Kurau (Timur)'],
    ['SP 1', 'SP 1'],
    ['2 X 11 KAYU TANAM', '2 X 11 Kayu Tanam'],
    ['TGK.DIBANDA', 'Tgk.Dibanda'],
    ['DI', 'Di'],
]);

it('uses a custom formatter when one is registered', function () {
    Wilayah::formatNamesUsing(fn (string $raw): string => strtolower($raw));

    expect(Wilayah::formatName('KOTA BANDUNG'))->toBe('kota bandung');
});

it('restores the default formatter', function () {
    Wilayah::formatNamesUsing(fn (string $raw): string => 'x');
    Wilayah::formatNamesUsing(null);

    expect(Wilayah::formatName('KOTA BANDUNG'))->toBe('Kota Bandung');
});
