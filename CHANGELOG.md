# Changelog

All notable changes to `filament-wilayah` will be documented in this file.

## v1.0.0 - 2026-12-26

First release.

- `WilayahSelect`: cascading Provinsi → Kabupaten/Kota → Kecamatan → Desa/Kelurahan selects with optional postal code.
- `WilayahColumn` and `WilayahEntry`: full address from a region code.
- `WilayahFilter`: province and regency/city table filter.
- `filament-wilayah:install` and `filament-wilayah:clear-cache` commands.
- `Wilayah::name()`, `Wilayah::fullName()` and `Wilayah::formatNamesUsing()` helpers.

Requires PHP 8.3+, Laravel 12.68+/13.29+, Filament 5.12+ and `laravolt/indonesia` \~0.46.
