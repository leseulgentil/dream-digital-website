<?php

namespace App\Support;

use App\Models\SiteImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Accès aux images remplaçables du site public.
 *
 * Dans une vue :
 *   <img src="{{ \App\Support\SiteImages::url('home.hero', '/img/site/hero.webp', 'Accueil · visuel principal') }}"
 *        alt="{{ \App\Support\SiteImages::alt('home.hero', app()->getLocale(), 'Texte par défaut') }}">
 *
 * Une clé inconnue est enregistrée au premier affichage avec son image par défaut,
 * ce qui la fait apparaître dans Admin > Images du site sans autre configuration.
 */
class SiteImages
{
    private const CACHE_KEY = 'dd.site_images.map';

    /** @var array<string, array{path: ?string, alt_fr: ?string, alt_en: ?string}>|null */
    private static ?array $map = null;

    /** Le memo est lie a l'instance de l'application (tests, workers longue duree). */
    private static ?int $appId = null;

    public static function url(string $key, ?string $default = null, ?string $label = null): ?string
    {
        $entry = self::entry($key, $default, $label);
        $path = $entry['path'] ?? $default;

        if ($path === null || $path === '') {
            return null;
        }

        return preg_match('#^https?://#i', $path) ? $path : asset(ltrim($path, '/'));
    }

    public static function path(string $key, ?string $default = null): ?string
    {
        return self::entry($key, $default)['path'] ?? $default;
    }

    public static function alt(string $key, ?string $locale = null, ?string $default = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $entry = self::entry($key);
        $alt = $entry[$locale === 'en' ? 'alt_en' : 'alt_fr'] ?? null;

        return (string) ($alt ?: $default ?: '');
    }

    public static function flush(): void
    {
        self::$map = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{path: ?string, alt_fr: ?string, alt_en: ?string}|array{}
     */
    private static function entry(string $key, ?string $default = null, ?string $label = null): array
    {
        $map = self::map();

        if (array_key_exists($key, $map)) {
            return $map[$key];
        }

        if ($map === [] && ! self::tableReady()) {
            return [];
        }

        self::register($key, $default, $label);

        return ['path' => $default, 'alt_fr' => null, 'alt_en' => null];
    }

    private static function map(): array
    {
        if (self::$appId !== spl_object_id(app())) {
            self::$appId = spl_object_id(app());
            self::$map = null;
        }

        if (self::$map !== null) {
            return self::$map;
        }

        try {
            return self::$map = Cache::rememberForever(self::CACHE_KEY, function (): array {
                if (! self::tableReady()) {
                    return [];
                }

                return SiteImage::query()
                    ->with('media:id,path,alt_text')
                    ->get()
                    ->mapWithKeys(fn (SiteImage $image) => [$image->key => [
                        'path' => $image->currentPath(),
                        'alt_fr' => $image->alt_fr ?: $image->media?->alt_text,
                        'alt_en' => $image->alt_en ?: $image->media?->alt_text,
                    ]])
                    ->all();
            });
        } catch (Throwable $exception) {
            Log::warning('Site images map unavailable.', ['message' => $exception->getMessage()]);

            return self::$map = [];
        }
    }

    private static function register(string $key, ?string $default, ?string $label): void
    {
        if (! preg_match('/^[a-z0-9][a-z0-9._-]{0,149}$/', $key)) {
            return;
        }

        try {
            SiteImage::query()->firstOrCreate(['key' => $key], [
                'label' => $label,
                'group' => explode('.', $key)[0],
                'default_path' => $default,
            ]);
        } catch (Throwable $exception) {
            Log::warning('Site image registration failed.', ['key' => $key, 'message' => $exception->getMessage()]);
        }
    }

    private static function tableReady(): bool
    {
        try {
            return Schema::hasTable('site_images');
        } catch (Throwable) {
            return false;
        }
    }
}
