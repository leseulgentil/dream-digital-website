<?php

namespace App\Support;

use App\Models\Redirect;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Table des redirections actives, mise en cache (une seule requête SQL
 * après chaque modification dans l'admin).
 */
class Redirects
{
    private const CACHE_KEY = 'dd.redirects.map';

    private static ?array $map = null;

    /** Le memo est lie a l'instance de l'application (tests, workers longue duree). */
    private static ?int $appId = null;

    /**
     * Adresses qui ne peuvent jamais servir de source : admin, authentification,
     * sonde de sante, Livewire et fichiers SEO techniques.
     */
    private const PROTECTED_EXACT = ['/login', '/logout', '/up', '/sitemap.xml', '/robots.txt'];

    private const PROTECTED_PREFIXES = ['/admin', '/two-factor-challenge', '/forgot-password', '/reset-password', '/livewire', '/_debugbar'];

    public static function normalize(?string $path): string
    {
        $path = trim((string) $path);

        // Accepte une URL complète collée depuis le navigateur.
        if (preg_match('#^https?://#i', $path)) {
            $path = (string) (parse_url($path, PHP_URL_PATH) ?? '/');
        }

        $path = '/' . ltrim(strtok($path, '?#') ?: '/', '/');
        $path = rawurldecode($path);
        $path = preg_replace('#/+#', '/', $path) ?? $path;

        return $path === '/' ? '/' : rtrim(mb_strtolower($path), '/');
    }

    public static function isProtectedSource(?string $path): bool
    {
        $path = self::normalize($path);

        if (in_array($path, self::PROTECTED_EXACT, true)) {
            return true;
        }

        foreach (self::PROTECTED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cible relative au protocole (//evil.com, /\evil.com) : url() et les
     * navigateurs l'interpretent comme un autre domaine.
     */
    public static function isUnsafeTarget(?string $target): bool
    {
        $target = trim((string) $target);

        return str_starts_with($target, '//') || str_starts_with($target, '/\\');
    }

    /**
     * @return array{id: int, to: string, code: int}|null
     */
    public static function match(string $path): ?array
    {
        return self::map()[self::normalize($path)] ?? null;
    }

    /**
     * @return list<string>
     */
    public static function sources(): array
    {
        return array_keys(self::map());
    }

    public static function flush(): void
    {
        self::$map = null;
        Cache::forget(self::CACHE_KEY);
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
                if (! Schema::hasTable('redirects')) {
                    return [];
                }

                return Redirect::query()
                    ->where('is_active', true)
                    ->get(['id', 'from_path', 'to_url', 'status_code'])
                    ->mapWithKeys(fn (Redirect $redirect) => [$redirect->from_path => [
                        'id' => $redirect->id,
                        'to' => $redirect->to_url,
                        'code' => $redirect->status_code,
                    ]])
                    ->all();
            });
        } catch (Throwable) {
            return self::$map = [];
        }
    }
}
