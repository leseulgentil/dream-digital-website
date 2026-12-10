<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class LegalController extends Controller
{
    public function show(Request $request, string $locale, string $slug): View
    {
        $locale = in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';

        $legal = $this->resolveLegal($slug, $locale);
        abort_if($legal === null, 404);

        app()->setLocale($locale);
        $request->session()->put('locale', $locale);

        return view('content.front-pages.legal-page', [
            'pageConfigs' => ['myLayout' => 'front'],
            'locale'      => $locale,
            'page'        => 'legal-' . $slug,
            'legal'       => $legal,
            'site'        => config('dream-digital.site'),
            'allPages'    => $this->resolveAllPages($locale),
        ]);
    }

    /**
     * Lookup en DB d'abord (table `pages`, section='legal'), fallback
     * sur config('dream-digital.legal') seulement si aucune ligne n'existe.
     * Des qu'une ligne existe (via LegalPageSeeder ou edition admin), la DB
     * est la seule source de verite : une page depubliee donne une 404.
     */
    private function resolveLegal(string $slug, string $locale): ?array
    {
        $page = Schema::hasTable('pages')
            ? $this->legalPagesQuery($locale)->where('slug', $slug)->first()
            : null;

        if ($page !== null) {
            return $page->is_published ? $this->pageToLegalArray($page) : null;
        }

        $cfg = config("dream-digital.legal.pages.$slug");
        // Les pages marquees requires_validation (textes a faire valider par
        // un juriste) ne s'affichent jamais depuis le config : seulement une
        // fois publiees en base depuis l'admin.
        if (empty($cfg) || !empty($cfg['requires_validation'])) {
            return null;
        }

        return [
            'slug'         => $cfg['slug'] ?? $slug,
            'title'        => $cfg['title'][$locale] ?? $cfg['title']['fr'] ?? $slug,
            'eyebrow'      => $cfg['eyebrow'][$locale] ?? $cfg['eyebrow']['fr'] ?? '',
            'lead'         => $cfg['lead'][$locale] ?? $cfg['lead']['fr'] ?? '',
            'last_updated' => $cfg['last_updated'] ?? null,
            'sections'     => array_map(
                fn ($section) => [
                    'heading' => $section['heading'][$locale] ?? $section['heading']['fr'] ?? '',
                    'body' => $section['body'][$locale] ?? $section['body']['fr'] ?? '',
                ],
                $cfg['sections'] ?? []
            ),
            'source'       => 'config',
        ];
    }

    private function pageToLegalArray(Page $page): array
    {
        $blocks = $page->content_blocks ?? [];
        return [
            'slug'         => $page->slug,
            'title'        => $page->title,
            'eyebrow'      => $blocks['eyebrow'] ?? '',
            'lead'         => $blocks['lead'] ?? '',
            'last_updated' => $blocks['last_updated'] ?? optional($page->updated_at)->format('Y-m-d'),
            'sections'     => $blocks['sections'] ?? [],
            'source'       => 'db',
        ];
    }

    /**
     * Liste des slugs legal disponibles pour la ToC : pages publiees en DB,
     * plus les pages du config qui n'ont encore aucune ligne en DB.
     */
    private function resolveAllPages(string $locale): array
    {
        $dbPages = Schema::hasTable('pages')
            ? $this->legalPagesQuery($locale)->orderBy('slug')->get()
            : collect();

        $fromDb = $dbPages
            ->filter(fn (Page $p) => $p->is_published)
            ->mapWithKeys(fn (Page $p) => [$p->slug => ['slug' => $p->slug, 'title' => $p->title]]);

        $knownSlugs = $dbPages->pluck('slug')->all();

        $fromConfig = collect(config('dream-digital.legal.pages', []))
            ->reject(fn ($cfg) => !empty($cfg['requires_validation']))
            ->mapWithKeys(fn ($cfg, $slug) => [($cfg['slug'] ?? $slug) => [
                'slug' => $cfg['slug'] ?? $slug,
                'title' => $cfg['title'][$locale] ?? $cfg['title']['fr'] ?? $slug,
            ]])
            ->reject(fn ($item, $slug) => in_array($slug, $knownSlugs, true));

        return $fromDb->union($fromConfig)->all();
    }

    private function legalPagesQuery(string $locale)
    {
        return Page::query()
            ->where('section', 'legal')
            ->where('locale', $locale)
            ->whereNull('country_id');
    }
}
