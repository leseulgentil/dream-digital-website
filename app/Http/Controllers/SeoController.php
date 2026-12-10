<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\Redirects;
use App\Support\Site\SiteContent;
use App\Support\Site\SiteRoutes;
use App\Support\SiteSettings;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SeoController extends Controller
{
    /**
     * robots.txt dynamique :
     *  - DD_PUBLIC_INDEXABLE=true  -> User-agent: * + Allow: / + Sitemap
     *  - sinon -> Disallow: / (alignement avec meta robots noindex)
     */
    public function robots(): Response
    {
        $indexable = $this->isPublicIndexable();
        $base = rtrim(config('app.url'), '/');

        $lines = ['User-agent: *'];
        if ($indexable) {
            $lines[] = 'Allow: /';
            $lines[] = 'Disallow: /admin';
            foreach (preg_split('/\r?\n/', (string) SiteSettings::get('seo.robots_extra', '')) ?: [] as $line) {
                if (preg_match('/^(Allow|Disallow|Crawl-delay|User-agent):\s*\S/i', trim($line))) {
                    $lines[] = trim($line);
                }
            }
            $lines[] = '';
            $lines[] = "Sitemap: {$base}/sitemap.xml";
        } else {
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * sitemap.xml dynamique, aligné sur le site public du design C :
     *  - accueil de chaque langue ;
     *  - pages de App\Support\Site\SiteRoutes::PAGES qui ont un contenu propre
     *    à la langue (pas de repli FR), hors noindex et hors pages légales non
     *    publiées ;
     *  - articles de blog publiés (/ressources/blog/{slug}, /resources/blog/{slug}) ;
     *  - chemins ajoutés en config ou dans Admin > SEO.
     *
     * Renvoie un 410 Gone si DD_PUBLIC_INDEXABLE=false, pour aligner avec
     * la posture noindex (rien a indexer tant que le site n'est pas
     * ouvert publiquement).
     */
    public function sitemap(): Response
    {
        $indexable = $this->isPublicIndexable();

        if (!$indexable) {
            return response("Sitemap unavailable: site not yet publicly indexable.\n", 410, ['Content-Type' => 'text/plain']);
        }

        $base = rtrim(config('app.url'), '/');
        $urls = [];
        $today = now()->toDateString();

        foreach (SiteRoutes::LOCALES as $locale) {
            $urls[] = ['loc' => "{$base}/{$locale}", 'priority' => '1.0', 'changefreq' => 'weekly', 'lastmod' => $today];

            foreach ($this->sitePageUrls($base, $locale, $today) as $pageUrl) {
                $urls[] = $pageUrl;
            }
        }

        foreach ($this->blogUrls($base, $today) as $blogUrl) {
            $urls[] = $blogUrl;
        }

        foreach ($this->extraUrls($base, $today) as $extraUrl) {
            $urls[] = $extraUrl;
        }

        $urls = $this->filterUrls($urls, $base);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($u['loc'], ENT_XML1) . "</loc>\n";
            $xml .= "    <lastmod>{$u['lastmod']}</lastmod>\n";
            $xml .= "    <changefreq>{$u['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$u['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>' . "\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function isPublicIndexable(): bool
    {
        return filter_var(config('dream-digital.launch.public_indexable', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Pages du site public dans une langue : seulement celles qui ont leur propre
     * contenu dans cette langue (fichier ou admin), indexables, et pour les pages
     * légales, seulement celles dont le texte est publié.
     */
    private function sitePageUrls(string $base, string $locale, string $today): array
    {
        $urls = [];
        foreach (SiteRoutes::PAGES as $canonical) {
            if ($canonical === '/recherche') {
                continue;
            }

            $found = SiteContent::find($canonical, $locale);
            if ($found === null || $found['locale'] !== $locale || ! empty($found['data']['_meta']['noindex'])) {
                continue;
            }

            $isLegal = str_starts_with($canonical, '/legal/');
            $depth = substr_count($canonical, '/');
            $urls[] = [
                'loc' => $base.'/'.$locale.SiteRoutes::localizedPath($canonical, $locale),
                'priority' => $isLegal ? '0.3' : ($depth === 1 ? '0.8' : '0.7'),
                'changefreq' => $isLegal ? 'yearly' : 'monthly',
                'lastmod' => optional($found['page']?->updated_at)->toDateString() ?? $today,
            ];
        }

        return $urls;
    }

    /**
     * Chemins ajoutés par les vues du nouveau design (config) ou par l'admin (Admin > SEO).
     */
    private function extraUrls(string $base, string $today): array
    {
        $paths = array_merge(
            (array) config('dream-digital.sitemap.paths', []),
            preg_split('/\r?\n/', (string) SiteSettings::get('seo.sitemap_extra', '')) ?: [],
        );

        return collect($paths)
            ->map(fn ($path) => trim((string) $path))
            ->filter(fn (string $path) => str_starts_with($path, '/'))
            ->map(fn (string $path) => [
                'loc' => $base . $path,
                'priority' => '0.7',
                'changefreq' => 'monthly',
                'lastmod' => $today,
            ])
            ->values()
            ->all();
    }

    /**
     * Retire doublons, URL redirigées et exclusions saisies dans l'admin.
     */
    private function filterUrls(array $urls, string $base): array
    {
        $excluded = collect(preg_split('/\r?\n/', (string) SiteSettings::get('seo.sitemap_exclude', '')) ?: [])
            ->map(fn ($path) => Redirects::normalize((string) $path))
            ->filter(fn (string $path) => $path !== '/' || false)
            ->merge(Redirects::sources())
            ->flip();

        return collect($urls)
            ->unique('loc')
            ->reject(function (array $url) use ($excluded, $base): bool {
                $path = Redirects::normalize(substr($url['loc'], strlen($base)) ?: '/');

                // Anciennes URL du site précédent : redirigées en 301 par le front.
                $withoutLocale = preg_replace('#^/(fr|en)(?=/|$)#', '', $path) ?: '/';

                $legacyTarget = SiteRoutes::legacy($withoutLocale);

                return $excluded->has($path) || ($legacyTarget !== null && $legacyTarget !== $withoutLocale);
            })
            ->values()
            ->all();
    }

    private function blogUrls(string $base, string $fallback): array
    {
        if (!Schema::hasTable('pages')) {
            return [];
        }

        return Page::published()
            ->where('section', 'blog')
            ->whereNull('country_id')
            ->orderBy('locale')
            ->orderBy('slug')
            ->get()
            ->reject(fn (Page $page) => (bool) data_get($page->content_blocks, 'noindex', false))
            ->map(fn (Page $page) => [
                'loc' => $base.'/'.$page->locale.SiteRoutes::localizedPath('/ressources/blog/'.$page->slug, $page->locale),
                'priority' => '0.6',
                'changefreq' => 'monthly',
                'lastmod' => optional($page->updated_at)->toDateString() ?? $fallback,
            ])
            ->all();
    }
}
