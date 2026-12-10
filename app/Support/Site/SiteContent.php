<?php

namespace App\Support\Site;

use App\Models\Page;
use Illuminate\Support\Facades\Schema;

/**
 * Charge le contenu d'une page du site public.
 *
 * Ordre de résolution :
 *  1. page publiée en base (section « site », slug = chemin canonique, langue) :
 *     c'est ce que l'admin modifie ; content_blocks a la même forme que le JSON ;
 *  2. fichier resources/site/content/{langue}/{chemin}.json (contenu de la maquette) ;
 *  3. en anglais seulement : le fichier français, en attendant la traduction.
 */
class SiteContent
{
    public const SECTION = 'site';

    /**
     * @return array{data: array<string, mixed>, locale: string, source: string, page: ?Page}|null
     */
    public static function find(string $canonical, string $locale): ?array
    {
        $db = self::fromDatabase($canonical, $locale) ?? self::fromLegalSection($canonical, $locale);
        if ($db !== null) {
            return $db;
        }

        $file = self::fromFile($canonical, $locale);
        if ($file !== null) {
            return ['data' => $file, 'locale' => $locale, 'source' => 'file', 'page' => null];
        }

        if ($locale !== 'fr') {
            $fallback = self::fromFile($canonical, 'fr');
            if ($fallback !== null) {
                return ['data' => $fallback, 'locale' => 'fr', 'source' => 'file-fallback', 'page' => null];
            }
        }

        return null;
    }

    /** @return array<string, mixed>|null */
    public static function fromFile(string $canonical, string $locale): ?array
    {
        $file = self::filePath($canonical, $locale);
        if (! is_file($file)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($file), true);

        return is_array($data) ? $data : null;
    }

    public static function filePath(string $canonical, string $locale): string
    {
        $name = trim($canonical, '/') ?: 'index';

        return resource_path('site/content/'.$locale.'/'.$name.'.json');
    }

    /** Chemin public → slug en base des pages légales historiques. */
    private const LEGAL_SLUGS = ['mentions-legales' => 'mentions', 'conditions-utilisation' => 'cgu', 'confidentialite' => 'rgpd'];

    /**
     * Pages légales gérées dans l'admin (section « legal », avec révisions) :
     * leur texte publié remplace celui de la maquette, la mise en page reste
     * celle du gabarit Juridique (sommaire, autres documents, formulaire).
     *
     * @return array{data: array<string, mixed>, locale: string, source: string, page: Page}|null
     */
    private static function fromLegalSection(string $canonical, string $locale): ?array
    {
        if (! str_starts_with($canonical, '/legal/')) {
            return null;
        }
        $public = substr($canonical, strlen('/legal/'));
        // config('dream-digital.legal.public_slugs') : slug en base → chemin public (ex. rgpd → confidentialite).
        $toDb = array_flip((array) config('dream-digital.legal.public_slugs', [])) + self::LEGAL_SLUGS;
        $slugs = array_values(array_unique([$toDb[$public] ?? $public, $public]));

        $page = rescue(fn () => Schema::hasTable('pages') ? Page::published()
            ->where('section', 'legal')->whereIn('slug', $slugs)->where('locale', $locale)->whereNull('country_id')
            ->first() : null, null, false);
        if (! $page instanceof Page || empty($page->content_blocks['sections'])) {
            return null;
        }

        $blocks = $page->content_blocks;
        $base = self::fromFile($canonical, $locale) ?? self::fromFile($canonical, 'fr') ?? [];
        $data = array_merge($base, [
            'eyebrow' => $blocks['eyebrow'] ?? ($base['eyebrow'] ?? null),
            'title' => $page->title,
            'lead' => $blocks['lead'] ?? ($base['lead'] ?? null),
            'updated' => $blocks['last_updated'] ?? optional($page->updated_at)->format('d/m/Y'),
            'version' => '',
            'secs' => array_map(fn ($s) => [$s['heading'] ?? '', [], null, null, 'html' => $s['body'] ?? ($s['body_html'] ?? '')], $blocks['sections']),
        ]);
        $data['_meta'] = array_merge($base['_meta'] ?? ['template' => 'TplJuridique'], [
            'seo_title' => $page->title.' — Dream Digital',
            'description' => $page->meta_description ?: null,
        ]);

        return ['data' => $data, 'locale' => $locale, 'source' => 'db-legal', 'page' => $page];
    }

    /** @return array{data: array<string, mixed>, locale: string, source: string, page: Page}|null */
    private static function fromDatabase(string $canonical, string $locale): ?array
    {
        $page = rescue(function () use ($canonical, $locale) {
            if (! Schema::hasTable('pages')) {
                return null;
            }

            return Page::published()
                ->where('section', self::SECTION)
                ->where('slug', $canonical)
                ->where('locale', $locale)
                ->whereNull('country_id')
                ->first();
        }, null, false);

        if (! $page instanceof Page || ! is_array($page->content_blocks) || $page->content_blocks === []) {
            return null;
        }

        $data = $page->content_blocks;
        // Le titre et la description SEO de la fiche admin priment.
        $data['_meta'] = array_merge(self::fromFile($canonical, $locale)['_meta'] ?? self::fromFile($canonical, 'fr')['_meta'] ?? [], $data['_meta'] ?? []);
        $data['_meta']['seo_title'] = $data['_meta']['seo_title'] ?? $page->title;
        $data['_meta']['description'] = $page->meta_description ?: ($data['_meta']['description'] ?? null);
        $data['_meta']['image'] = $page->meta_image_path ?: ($data['_meta']['image'] ?? null);

        return ['data' => $data, 'locale' => $locale, 'source' => 'db', 'page' => $page];
    }
}
