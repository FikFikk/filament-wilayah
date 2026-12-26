# Filament Wilayah

[![Latest Version on Packagist](https://img.shields.io/packagist/v/fikfikk/filament-wilayah.svg?style=flat-square)](https://packagist.org/packages/fikfikk/filament-wilayah)
[![Tests](https://img.shields.io/github/actions/workflow/status/FikFikk/filament-wilayah/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/FikFikk/filament-wilayah/actions/workflows/tests.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/fikfikk/filament-wilayah.svg?style=flat-square)](https://packagist.org/packages/fikfikk/filament-wilayah)

Dropdown wilayah Indonesia bertingkat untuk Filament 5: **Provinsi → Kabupaten/Kota → Kecamatan → Desa/Kelurahan**, ditambah kolom tabel, entry infolist, dan filter tabel. Datanya memakai [laravolt/indonesia](https://github.com/laravolt/indonesia) (Kepmendagri No. 300.2.2-2138 Tahun 2025: 38 provinsi, 514 kabupaten/kota, 7.285 kecamatan, 83.762 desa/kelurahan).

```php
WilayahSelect::make()->required();
```

*English summary at the [bottom](#english).*

## Fitur

- Satu komponen untuk empat dropdown yang saling bergantung. Ganti provinsi, level di bawahnya otomatis kosong.
- Menyimpan **kode resmi Kemendagri** (`32`, `3201`, `320101`, `3201011001`), jadi bisa di-join ke tabel laravolt dan dipakai di relasi Eloquent.
- Kode pos terisi otomatis saat desa dipilih (opsional).
- Cepat: daftar wilayah di-cache. Setelah cache terisi, form dan tabel tidak query ke tabel wilayah lagi.
- Aman untuk data lama: kode yang sudah tidak ada (misalnya karena pemekaran) tetap tersimpan dan diberi label "tidak ditemukan".
- Tidak butuh aset JS/CSS. Tema, Vite, dan `@source` tidak perlu diubah.
- Bisa dipakai di panel maupun form Filament standalone, di dalam `Repeater`, dan dengan `->relationship()`.
- Label Bahasa Indonesia dan Inggris, mengikuti locale aplikasi.

## Kebutuhan

- PHP 8.3+
- Laravel 12.68+ atau 13.29+
- Filament 5.12+
- `laravolt/indonesia` ~0.46 (terpasang otomatis)

## Instalasi

```bash
composer require fikfikk/filament-wilayah
php artisan filament-wilayah:install
```

Perintah install:

1. mem-publish migration laravolt, kalau tabel `indonesia_villages` belum ada;
2. bertanya apakah `php artisan migrate` dijalankan sekarang;
3. bertanya apakah data wilayah diisi sekarang (`php artisan laravolt:indonesia:seed`). Kalau data sudah ada, pertanyaannya berubah menjadi "isi ulang?" dengan jawaban default **tidak**, karena seeder laravolt mengosongkan tabel wilayah dulu (lihat [Memperbarui data wilayah](#memperbarui-data-wilayah));
4. membersihkan cache plugin.

Mau manual? Jalankan sendiri:

```bash
php artisan vendor:publish --provider="Laravolt\Indonesia\ServiceProvider" --tag=migrations
php artisan migrate
php artisan laravolt:indonesia:seed
php artisan filament-wilayah:clear-cache
```

Supaya lebih rapi, set `APP_LOCALE=id` agar label tampil dalam Bahasa Indonesia.

## Kolom di tabel kamu

Plugin tidak mengubah tabel kamu. Tambahkan kolom kodenya sendiri:

```php
Schema::table('customers', function (Blueprint $table) {
    $table->char('province_code', 2)->nullable()->index();
    $table->char('city_code', 4)->nullable()->index();
    $table->char('district_code', 6)->nullable()->index();
    $table->char('village_code', 10)->nullable()->index();
    $table->string('postal_code', 5)->nullable(); // kalau memakai ->postalCode()
});
```

Index dipakai oleh filter tabel dan join.

## Form

```php
use FikFikk\FilamentWilayah\Forms\Components\WilayahSelect;

public static function form(Schema $schema): Schema
{
    return $schema->components([
        TextInput::make('name'),
        WilayahSelect::make()
            ->required()
            ->postalCode()
            ->columns(2),
    ]);
}
```

| Method | Fungsi |
| --- | --- |
| `->depth('district')` | Berhenti di level tertentu: `province`, `city`, `district`, `village` (default), atau enum `Level`. |
| `->fields(province: 'provinsi_kode', city: 'kota_kode', ...)` | Nama kolom kamu. Default `province_code`, `city_code`, `district_code`, `village_code`. |
| `->postalCode('kode_pos')` | Tampilkan input kode pos yang terisi otomatis saat desa dipilih. Default kolom `postal_code`. Tetap bisa diedit. |
| `->required()` | Semua level wajib diisi. |
| `->relationship('alamat')` | Simpan ke relasi one-to-one, seperti `Group::make()->relationship()`. |
| `->columns(2)`, `->hidden()`, `->disabled()` | Method layout Filament biasa. |

Konfigurasi global bisa lewat `WilayahSelect::configureUsing()` di service provider:

```php
WilayahSelect::configureUsing(fn (WilayahSelect $select) => $select->columns(2));
```

Perilaku form:

- Dropdown di bawah nonaktif sampai induknya dipilih.
- Mengganti suatu level mengosongkan level di bawahnya (dan kode pos). Saat halaman edit dibuka, nilai yang tersimpan tidak disentuh.
- Daftar opsi dimuat utuh per induk (maksimal 108 desa per kecamatan) dan dicari langsung di browser.
- Kode yang tidak cocok dengan induknya ditolak oleh validasi.

### Kode lama

Kalau record berisi kode yang sudah tidak ada di data laravolt, form menampilkan "Kode 3201019999 (tidak ditemukan)" dan nilainya tetap tersimpan. Kode tidak valid lain yang dikirim pengguna tetap ditolak.

## Tabel dan infolist

```php
use FikFikk\FilamentWilayah\Infolists\Components\WilayahEntry;
use FikFikk\FilamentWilayah\Tables\Columns\WilayahColumn;

WilayahColumn::make('village_code')->label('Alamat');
// "Pondok Rajeg, Cibinong, Kabupaten Bogor, Jawa Barat"

WilayahColumn::make('city_code');
// "Kabupaten Bogor, Jawa Barat"

WilayahEntry::make('village_code');
```

Keduanya turunan `TextColumn` dan `TextEntry`, jadi method biasa seperti `->label()` dan `->toggleable()` tetap jalan. Nama wilayah tidak ada di tabel kamu, jadi `->searchable()` dan `->sortable()` tidak berlaku untuk kolom ini. Kalau butuh, pakai join (lihat di bawah).

## Filter tabel

```php
use FikFikk\FilamentWilayah\Tables\Filters\WilayahFilter;

public static function table(Table $table): Table
{
    return $table->filters([
        WilayahFilter::make(),
        // atau: WilayahFilter::make()->fields(province: 'provinsi_kode', city: 'kota_kode'),
    ]);
}
```

## Join dan relasi Eloquent

Kolom `code` di tabel laravolt unik, jadi bisa langsung dipakai sebagai kunci. Relasi bawaan laravolt juga memakai `code`.

```php
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\Village;

class Customer extends Model
{
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_code', 'code');
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'village_code', 'code');
    }
}

// Jumlah pelanggan per kota
DB::table('customers')
    ->join('indonesia_cities', 'customers.city_code', '=', 'indonesia_cities.code')
    ->select('indonesia_cities.name', DB::raw('count(*) as total'))
    ->groupBy('indonesia_cities.name')
    ->get();
```

Nama di tabel laravolt ditulis HURUF KAPITAL. Untuk tampilan, pakai helper:

```php
use FikFikk\FilamentWilayah\Wilayah;

Wilayah::name('3201');              // "Kabupaten Bogor"
Wilayah::fullName('3201011001');    // "Pondok Rajeg, Cibinong, Kabupaten Bogor, Jawa Barat"
```

## Cache

Daftar wilayah disimpan di cache default aplikasi, tanpa batas waktu. Atur lewat `.env`:

```dotenv
FILAMENT_WILAYAH_CACHE_STORE=redis   # kosong = store default
FILAMENT_WILAYAH_CACHE_TTL=86400     # detik, kosong = selamanya
```

Atau publish config-nya:

```bash
php artisan vendor:publish --tag=filament-wilayah-config
```

Plugin juga mengikuti `table_prefix` dan `database.connection` dari config laravolt (`config/laravolt/indonesia.php`).

## Memperbarui data wilayah

Saat laravolt merilis data baru:

```bash
composer update laravolt/indonesia
php artisan laravolt:indonesia:seed
php artisan filament-wilayah:clear-cache
```

> [!WARNING]
> `laravolt:indonesia:seed` mengosongkan (`TRUNCATE`) keempat tabel `indonesia_*` sebelum mengisinya lagi. Selama proses itu (sekitar 20 detik), daftar wilayah yang belum ada di cache tampil kosong, dan `id` angka laravolt bisa berubah. Di **PostgreSQL**, Laravel menjalankan `TRUNCATE ... CASCADE`, sehingga tabel kamu yang punya foreign key ke tabel `indonesia_*` **ikut dikosongkan**. Jangan buat foreign key dari tabel kamu ke tabel laravolt, cukup simpan kodenya (seperti contoh migration di atas). Jalankan seed ulang di luar jam sibuk dan backup database dulu.

## Kustomisasi

Format nama default mengubah "KABUPATEN BOGOR" menjadi "Kabupaten Bogor", dengan angka Romawi dan singkatan tetap kapital ("Sukamaju II", "SP 1"). Untuk menggantinya:

```php
use FikFikk\FilamentWilayah\Wilayah;

// AppServiceProvider::boot()
Wilayah::formatNamesUsing(fn (string $raw): string => ucwords(strtolower($raw)));
```

Label dan pesan bisa diubah dengan publish terjemahan:

```bash
php artisan vendor:publish --tag=filament-wilayah-translations
```

## Testing

```bash
composer test
```

<a name="english"></a>
## English

Cascading Indonesian region selects (province → regency/city → district → village) for Filament 5, plus a table column, an infolist entry and a table filter. Data comes from `laravolt/indonesia`. The plugin stores the official Kemendagri codes in your own columns (`province_code`, `city_code`, `district_code`, `village_code`), so you can join them to the laravolt tables. Install with `composer require fikfikk/filament-wilayah` and `php artisan filament-wilayah:install`, then add `WilayahSelect::make()` to a form. Labels follow the app locale (English and Indonesian included).

## Changelog

Lihat [CHANGELOG](CHANGELOG.md).

## Contributing

Lihat [CONTRIBUTING](.github/CONTRIBUTING.md).

## Security Vulnerabilities

Lihat [kebijakan keamanan](.github/SECURITY.md).

## Credits

- [Mochammad Fikri Dwi Fardian](https://github.com/FikFikk)
- Data wilayah: [laravolt/indonesia](https://github.com/laravolt/indonesia) (MIT)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Lihat [License File](LICENSE.md).
