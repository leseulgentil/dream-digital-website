<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Réglages du site modifiables depuis l'admin (clé/valeur, mis en cache).
 *
 *   SiteSettings::get('seo.title_suffix', ' | Dream Digital')
 *   SiteSettings::set(['seo.title_suffix' => ' | Dream Digital'])
 */
class SiteSettings
{
    private const CACHE_KEY = 'dd.site_settings';

    private static ?array $values = null;

    /** Le memo est lie a l'instance de l'application (tests, workers longue duree). */
    private static ?int $appId = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::all()[$key] ?? null;

        return $value === null ? $default : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            SiteSetting::query()->updateOrCreate(['key' => $key], [
                'value' => is_bool($value) ? ($value ? '1' : '0') : ($value === null ? null : (string) $value),
                'updated_by_id' => auth()->id(),
            ]);
        }

        self::flush();
    }

    public static function all(): array
    {
        if (self::$appId !== spl_object_id(app())) {
            self::$appId = spl_object_id(app());
            self::$values = null;
        }

        if (self::$values !== null) {
            return self::$values;
        }

        try {
            return self::$values = Cache::rememberForever(self::CACHE_KEY, function (): array {
                if (! Schema::hasTable('site_settings')) {
                    return [];
                }

                return SiteSetting::query()->pluck('value', 'key')->all();
            });
        } catch (Throwable) {
            return self::$values = [];
        }
    }

    public static function flush(): void
    {
        self::$values = null;
        Cache::forget(self::CACHE_KEY);
    }
}
