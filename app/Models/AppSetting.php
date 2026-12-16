<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class AppSetting extends Model
{
    public const CACHE_KEY = 'app_branding_settings_v1';

    private static ?array $memo = null;

    protected $table = 'app_settings';

    protected $fillable = ['key', 'value'];

    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Return branding settings with sensible defaults.
     *
     * @return array{
     *     brand_name: string,
     *     brand_subtitle: string,
     *     logo_path: string|null,
     *     logo_url: string|null,
     *     favicon_path: string|null,
     *     favicon_url: string|null
     * }
     */
    public static function branding(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        try {
            return self::$memo = Cache::remember(self::CACHE_KEY, 3600, function () {
                $rows = static::whereIn('key', [
                    'brand_name',
                    'brand_subtitle',
                    'logo_path',
                    'favicon_path',
                ])->pluck('value', 'key');

                $logoPath = $rows['logo_path'] ?? null;
                $faviconPath = $rows['favicon_path'] ?? null;

                $logoUrl = ($logoPath && Storage::disk('public')->exists($logoPath))
                    ? '/storage/' . ltrim($logoPath, '/') . '?v=' . Storage::disk('public')->lastModified($logoPath)
                    : null;

                $faviconUrl = ($faviconPath && Storage::disk('public')->exists($faviconPath))
                    ? '/storage/' . ltrim($faviconPath, '/') . '?v=' . Storage::disk('public')->lastModified($faviconPath)
                    : null;

                return [
                    'brand_name' => filled($rows['brand_name'] ?? null) ? (string) $rows['brand_name'] : 'SuperNOC',
                    'brand_subtitle' => filled($rows['brand_subtitle'] ?? null) ? (string) $rows['brand_subtitle'] : 'GMDP Operations',
                    'logo_path' => $logoPath,
                    'logo_url' => $logoUrl,
                    'favicon_path' => $faviconPath,
                    'favicon_url' => $faviconUrl,
                ];
            });
        } catch (\Throwable) {
            return self::defaults();
        }
    }

    private static function defaults(): array
    {
        return [
            'brand_name' => 'SuperNOC',
            'brand_subtitle' => 'GMDP Operations',
            'logo_path' => null,
            'logo_url' => null,
            'favicon_path' => null,
            'favicon_url' => null,
        ];
    }
}
