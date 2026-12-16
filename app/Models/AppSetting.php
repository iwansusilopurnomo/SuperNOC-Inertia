<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class AppSetting extends Model
{
    public const CACHE_KEY = 'app_branding_settings_v1';

    public const WA_RECIPIENTS_CACHE_KEY = 'app_wa_recipients_settings_v1';

    private static ?array $memo = null;

    private static ?array $waRecipientsMemo = null;

    protected $table = 'app_settings';

    protected $fillable = ['key', 'value'];

    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        self::$memo = null;
        self::$waRecipientsMemo = null;
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::WA_RECIPIENTS_CACHE_KEY);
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
        if (self::$memo !== null && ! app()->runningUnitTests()) {
            return self::$memo;
        }

        try {
            $data = Cache::remember(self::CACHE_KEY, 3600, function () {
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

            if (! app()->runningUnitTests()) {
                self::$memo = $data;
            }

            return $data;
        } catch (\Throwable) {
            return self::defaults();
        }
    }

    /**
     * Return configurable WhatsApp notification & approval recipient numbers/JIDs.
     *
     * @return array{
     *     dc_visit_approval: string,
     *     metro_reminder: string,
     *     order_teknisi_tangerang: string,
     *     order_teknisi_kebumen: string,
     *     order_teknisi_karanganyar: string,
     *     order_noc: string,
     *     order_admin: string
     * }
     */
    public static function whatsappRecipients(): array
    {
        if (self::$waRecipientsMemo !== null && ! app()->runningUnitTests()) {
            return self::$waRecipientsMemo;
        }

        $defaults = [
            'dc_visit_approval' => (string) (config('services.wa_gateway.default_to') ?: config('services.gowa.to') ?: ''),
            'metro_reminder' => (string) (config('services.gowa.metro_reminder_recipients')
                ?: config('services.wa_gateway.metro_reminder_recipients')
                ?: '+62 812-7272-7953, +62 838-0634-7718, +62 895-0944-1945, +62 856-4311-1309'),
            'order_teknisi_tangerang' => '+62 821-1242-8434',
            'order_teknisi_kebumen' => '+62 821-1242-8434, +62 857-2620-1381',
            'order_teknisi_karanganyar' => '+62 819-0603-6230',
            'order_noc' => '+62 838-0634-7718',
            'order_admin' => '+62 896-0156-6813',
        ];

        $keyMap = [
            'wa_dc_visit_approval_to' => 'dc_visit_approval',
            'wa_metro_reminder_to' => 'metro_reminder',
            'wa_order_teknisi_tangerang' => 'order_teknisi_tangerang',
            'wa_order_teknisi_kebumen' => 'order_teknisi_kebumen',
            'wa_order_teknisi_karanganyar' => 'order_teknisi_karanganyar',
            'wa_order_noc' => 'order_noc',
            'wa_order_admin' => 'order_admin',
        ];

        try {
            $data = Cache::remember(self::WA_RECIPIENTS_CACHE_KEY, 3600, function () use ($defaults, $keyMap) {
                $rows = static::whereIn('key', array_keys($keyMap))->pluck('value', 'key');
                $result = $defaults;
                foreach ($keyMap as $dbKey => $field) {
                    $val = trim((string) ($rows[$dbKey] ?? ''));
                    if ($val !== '') {
                        $result[$field] = $val;
                    }
                }

                return $result;
            });

            if (! app()->runningUnitTests()) {
                self::$waRecipientsMemo = $data;
            }

            return $data;
        } catch (\Throwable) {
            return $defaults;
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
