<?php

namespace App\Support\Site;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Index de la recherche interne : construit à partir du contenu réel des pages
 * (titre et chapeau de chaque page), donc toujours à jour après une modification
 * dans l'admin. Mis en cache 10 minutes.
 */
class SiteSearch
{
    private const RUBRICS = [
        'services' => 'svc', 'plateformes' => 'svc', 'tarifs' => 'svc',
        'operateurs' => 'op', 'entreprises' => 'ent', 'mobilite' => 'mob',
        'developpeurs' => 'res', 'couverture' => 'res', 'ressources' => 'res',
        'contact' => 'soc', 'legal' => 'soc', 'a-propos' => 'soc',
    ];

    private const CACHE_KEY = 'site-search-index:';

    /** Vide l'index (après une modification des pages dans l'admin). */
    public static function flush(): void
    {
        foreach (SiteRoutes::LOCALES as $locale) {
            Cache::forget(self::CACHE_KEY.$locale);
        }
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string}> [titre, description, rubrique, chemin] */
    public static function index(string $locale): array
    {
        return Cache::remember(self::CACHE_KEY.$locale, now()->addMinutes(10), function () use ($locale) {
            $index = [];
            foreach (SiteRoutes::PAGES as $path) {
                $rubric = self::RUBRICS[explode('/', trim($path, '/'))[0]] ?? null;
                if ($rubric === null || str_ends_with($path, '/article')) {
                    continue;
                }
                $found = SiteContent::find($path, $locale);
                if ($found === null) {
                    continue;
                }
                $d = $found['data'];
                $title = $d['hero']['title'] ?? $d['title'] ?? $d['_meta']['title'] ?? $path;
                $desc = $d['hero']['lead'] ?? $d['lead'] ?? $d['intro'] ?? '';
                $index[] = [
                    (string) Str::of((string) $title)->before(' — ')->squish(),
                    Str::limit(strip_tags((string) $desc), 180),
                    $rubric,
                    $path,
                ];
            }

            return $index;
        });
    }
}
