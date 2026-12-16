# Modul Procedure / Vendor (Trouble Companies)

Ekstraksi fitur dari panel Filament `/operational/procedure` pada project ERP.
URL tersebut dipetakan oleh `TroubleCompanyResource` (`slug = 'procedure'`, nav label **Vendor**).

Modul ini mencakup **3 tabel**: Company (vendor) + Contact + Procedure, di-merge dalam satu form wizard.

---

## Isi Paket (25 file)

| Layer | File |
|---|---|
| Migration (4) | `create_trouble_companies_table`, `create_trouble_procedures_table`, `create_trouble_contacts_table`, `add_company_and_contact_fields_to_trouble_contacts_table` |
| Model (3) | `TroubleCompany`, `TroubleContact`, `TroubleProcedure` |
| Enum (1) | `TroubleCategory` |
| Resource Companies (8) | `TroubleCompanyResource`, `Pages/{Create,Edit,List,View}TroubleCompany`, `RelationManagers/ProceduresRelationManager`, `Schemas/{TroubleCompanyForm,TroubleCompanyInfolist}` |
| Resource Contacts (8) | `TroubleContactResource`, `Pages/{Create,Edit,List,View}TroubleContact`, `Schemas/{TroubleContactForm,TroubleContactInfolist}`, `Tables/TroubleContactsTable` |
| Test (1) | `TroubleCompanyMergeTest` |

Struktur folder sudah sesuai path asli project, jadi cukup disalin apa adanya (copy 1:1).
Namespace yang dipakai: `App\Enums\Operational`, `App\Models\Operational`, `App\Filament\Operational\Resources\...`

---

## Prasyarat WAJIB di project target

Pastikan semua ini sudah ada sebelum menyalin file:

1. **Filament `^5.0`**
   Kode memakai API v5: `Filament\Schemas\Schema`, `->recordActions()`, `->components()`, `FileUpload`, `RelationManager`.
   TIDAK jalan di Filament v4 / v3.

2. **PHP 8.4+ / Laravel 12+**

3. **Package composer:**
   ```bash
   composer require spatie/laravel-activitylog:^5.0 secondnetwork/blade-tabler-icons:^3.35
   ```
   - `spatie/laravel-activitylog` → dipakai oleh trait `App\Traits\ActivityLogs` (semua 3 model memakainya).
   - `secondnetwork/blade-tabler-icons` → ikon `tabler-*` yang dipakai di navigasi & form.

4. **Database PostgreSQL**
   Tabel `trouble_contacts` memakai kolom `jsonb` (kolom `phone`, `email`, `portal_link`).
   - Kalau target memakai MySQL/SQLite, ganti `->jsonb(` menjadi `->json(` di `2026_09_22_114203_create_trouble_contacts_table.php`.
   - Query SQL mentah di migration `2026_10_16_154506_...` juga PostgreSQL-specific (`UPDATE ... FROM`), sesuaikan bila perlu.

---

## Yang Tidak Disalin — Harus Ditambahkan Manual di Target

| Kebutuhan | Kenapa wajib |
|---|---|
| `App\Traits\ActivityLogs` | Dipakai ketiga model. Salin trait ini dari project asal, ATAU ganti penggunaan trait di model dengan `Spatie\Activitylog\Models\Concerns\LogsActivity` secara inline. |
| `NavigationGroup::make()->label('Support')` | Menu navigasi grup **Support** harus terdaftar di `PanelProvider` agar menu Vendor muncul di sidebar. |
| Panel dengan `id: 'operational'` | Path `/operational/procedure` hanya hidup jika project punya panel Filament ber-`id: 'operational'`. |

---

## Langkah Install

### 1. Salin file
Salin isi `app/`, `database/migrations/`, dan `tests/` ke project Laravel target, pertahankan struktur path.

### 2. Pastikan trait & navigasi
Salin `app/Traits/ActivityLogs.php` ke project target.
Daftarkan grup navigasi **Support** di `PanelProvider` milik panel target:
```php
->navigationGroups([
    NavigationGroup::make()->label('Support'),
])
```

### 3. Link storage (untuk upload gambar prosedur)
Form prosedur memakai `FileUpload` dengan disk `public` dan direktori `trouble-procedures`:
```bash
php artisan storage:link
```

### 4. Migrasi database
```bash
php artisan migrate
```

### 5. Bersihkan cache
```bash
php artisan optimize:clear
```

---

## Verifikasi

Jalankan test bawaan yang sudah ikut dalam paket:
```bash
php artisan test --filter=TroubleCompanyMergeTest
```

Test ini membuktikan modul utuh:
- Create company + kontak + prosedur dalam satu form wizard.
- Edit tanpa kontak/prosedur tidak menyisakan record hantu (phantom).
- Kontak & prosedur sudah menyatu ke satu menu (TroubleContactResource disembunyikan dari navigasi, digabung ke Vendor).

---

## Opsi Lanjutan: Menjadikan Modul Ini Composer Package

Kalau modul ini mau dipakai di **lebih dari satu project**, jangan di-copy manual berulang kali.
Bungkus jadi package Composer sendiri supaya cukup `composer require` + satu baris daftarkan provider.

> Status: **tutorial saja** — paket ini belum dibuat. Salin langsung (cara di atas) tetap cara paling
> cepat untuk satu project.

### 1. Struktur package

```
vendor/nama-paket/procedure-module/
├── composer.json
├── README.md
├── config/procedure-module.php
├── database/migrations/            ← 4 file, pindahkan ke sini
├── src/
│   ├── ProcedureModuleServiceProvider.php
│   ├── Enums/Operational/TroubleCategory.php
│   ├── Models/Operational/{TroubleCompany,TroubleContact,TroubleProcedure}.php
│   ├── Traits/ActivityLogs.php      ← ikut, lihat catatan di bawah
│   └── Filament/Operational/Resources/
│       ├── TroubleCompanies/        (8 file)
│       └── TroubleContacts/         (8 file)
└── tests/
```

Semua namespace di file yang dipindah harus diubah dari `App\...` ke namespace package,
contoh `App\Models\Operational\TroubleCompany` → `NamaPaket\ProcedureModule\Models\Operational\TroubleCompany`.

### 2. composer.json

```json
{
    "name": "vendor/procedure-module",
    "description": "Modul Vendor & Prosedur Gangguan untuk Filament",
    "type": "library",
    "license": "MIT",
    "require": {
        "php": "^8.4",
        "filament/filament": "^5.0",
        "illuminate/database": "^12.0",
        "spatie/laravel-activitylog": "^5.0",
        "secondnetwork/blade-tabler-icons": "^3.35"
    },
    "require-dev": {
        "orchestra/testbench": "^10.0",
        "pestphp/pest": "^3.0"
    },
    "autoload": {
        "psr-4": {
            "NamaPaket\\ProcedureModule\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "NamaPaket\\ProcedureModule\\Tests\\": "tests/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "NamaPaket\\ProcedureModule\\ProcedureModuleServiceProvider"
            ]
        }
    },
    "config": {
        "sort-packages": true
    },
    "minimum-stability": "dev",
    "prefer-stable": true
}
```

`extra.laravel.providers` adalah yang membuat Laravel **package auto-discovery** — provider otomatis
dipanggil tanpa perlu daftarkan manual di `bootstrap/providers.php`.

### 3. Service provider

Berisi 4 hal wajib: daftarkan resource Filament, publish migration, publish config, daftarkan nav group.

```php
<?php

namespace NamaPaket\ProcedureModule;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Illuminate\Support\ServiceProvider;

class ProcedureModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/procedure-module.php', 'procedure-module');
    }

    public function boot(): void
    {
        // 1. Migration — publish supaya target bisa override
        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'procedure-module-migrations');

        $this->publishes([
            __DIR__.'/../config/procedure-module.php' => config_path('procedure-module.php'),
        ], 'procedure-module-config');

        if (! $this->app->runningInConsole()) {
            $this->loadViewsFrom(__DIR__.'/../resources/views', 'procedure-module');
        }

        // 2. Resource Filament didaftarkan ke panel secara runtime.
        //    Package TIDAK bisa pakai app_path() — harus arahkan ke folder miliknya sendiri.
        Filament::serving(function (): void {
            Filament::getCurrentOrDefaultPanel()?->discoverResources(
                in: __DIR__.'/Filament/Operational/Resources',
                for: 'NamaPaket\\ProcedureModule\\Filament\\Operational\\Resources',
            );
        });

        // 3. Nav group "Support" — hanya tambahkan kalau belum ada, supaya aman
        //    di panel yang sudah punya grup dengan nama sama.
        Filament::serving(function (): void {
            $panel = Filament::getCurrentOrDefaultPanel();

            if ($panel === null) {
                return;
            }

            $groups = array_keys($panel->getNavigationGroups());

            if (! in_array('Support', $groups, true)) {
                $panel->navigationGroups([
                    ...$panel->getNavigationGroups(),
                    NavigationGroup::make()->label('Support'),
                ]);
            }
        });
    }
}
```

> `getNavigationGroups()` menambah grup **Support** ke panel target apa adanya. Kalau grup Support
> sudah ada di panel target (mis. berisi resource lain), kode ini diam-diam tidak menambahkan duplikat.

### 4. config/procedure-module.php

```php
return [
    // Nama grup navigasi tempat menu Vendor muncul
    'navigation_group' => env('PROCEDURE_MODULE_NAV_GROUP', 'Support'),

    // Prefix URL resource, mis. 'procedure' -> /operational/procedure
    'slug' => env('PROCEDURE_MODULE_SLUG', 'procedure'),

    // Disk & folder untuk upload gambar prosedur
    'upload_disk' => env('PROCEDURE_MODULE_DISK', 'public'),
    'upload_directory' => env('PROCEDURE_MODULE_DIRECTORY', 'trouble-procedures'),
];
```

Lalu di `TroubleCompanyForm.php` dan `ProceduresRelationManager.php`, ganti hardcode
`->directory('trouble-procedures')` → `->directory(config('procedure-module.upload_directory'))`
dan `->disk('public')` → `->disk(config('procedure-module.upload_disk'))`.

### 5. Install di project target

```bash
# 1. Dari lokal / path
composer require vendor/procedure-module:@dev

# 2. Publish migration (opsional — kalau mau edit skema)
php artisan vendor:publish --tag=procedure-module-migrations

# 3. Publish config (opsional)
php artisan vendor:publish --tag=procedure-module-config

# 4. Migrasi + link storage
php artisan migrate
php artisan storage:link
```

Selesai. Tabel + menu Vendor muncul otomatis, tanpa sentuh `PanelProvider` sama sekali.

### 6. Jebakan yang Wajib Diketahui

| Masalah | Solusi |
|---|---|
| **Trait `ActivityLogs` bermula di namespace `App\`** | Package **tidak boleh** memakai namespace `App\` (bisa bentrok dengan app user). Pindahkan trait ke `src/Traits/ActivityLogs.php` dan ganti `use App\Traits\ActivityLogs` di ketiga model. |
| **Timestamps migration harus urut** | `2026_10_16_...` bergantung pada 3 migration `2026_09_22_...`. Jangan diubah acak, atau migration dependent akan jalan sebelum tabel ada. |
| **`discoverResources(in: app_path(...))` tidak jalan di package** | Wajib arahkan `in:` ke `__DIR__` milik package. Contoh ada di service provider di atas. |
| **Asumsi PostgreSQL (`jsonb`)** | Kalau package harus jalan di MySQL/SQLite juga, ganti `jsonb` → `json` (SQLite & MySQL menerima `json`; `jsonb` hanya Postgres). |
| **Resource tidak ikut termigrate** | Kalau tabel sudah ada dan mau reset dari nol di dev: `php artisan migrate:fresh`. Jangan `migrate:rollback` di produksi tanpa backup. |
| **Test package butuh Testbench** | `Pest.php` di package harus extend `Orchestra\Testbench\TestCase` dan didaftarkan provider-nya, bukan `Tests\TestCase` app. |

### 7. Upload ke Packagist / repo privat

```bash
#Buat tag versi
git tag v1.0.0 && git push origin v1.0.0

# Di project target, pakai tag spesifik (stabil, bukan @dev)
composer require vendor/procedure-module:^1.0
```

---

## Catatan Tambahan

- `TroubleContacts` resource sengaja ikut disertakan meski `$shouldRegisterNavigation = false` (menu-nya disembunyikan karena sudah di-merge ke form Vendor). File ini dibiarkan utuh agar halaman `/operational/contact` tetap bisa diakses langsung bila dibutuhkan.
- Modularitas: modul ini **terisolasi penuh** — tidak ada referensi silang dari model/service/resource lain di project asal selain 1 file test.