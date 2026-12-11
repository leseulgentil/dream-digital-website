<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\ServiceIncident;
use App\Models\ServiceStatus;
use App\Support\Site\SiteContent;
use App\Support\Site\SiteRoutes;
use App\Support\Site\SiteSeo;
use App\Support\Site\SiteView;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Pages du site public (nouveau design « Proposition C · style Dialo »).
 *
 * Une seule route sert les ~70 pages : le chemin demandé est ramené à son
 * chemin canonique français (SiteRoutes), le contenu est lu en base ou dans
 * resources/site/content (SiteContent), puis rendu avec le gabarit indiqué
 * dans _meta.template (vues site/templates/*).
 */
class SitePageController extends Controller
{
    /** Formulaires : clé du contenu → route de traitement. */
    private const DATA_DELETION_FORM = 'data-deletion';

    public function home(Request $request, string $locale): Response
    {
        $locale = $this->useLocale($request, $locale);
        $found = SiteContent::find('/', $locale);
        // Les textes de la maquette (FR) servent de valeurs par défaut aux clés absentes.
        $data = self::withDefaults($found['data'] ?? [], SiteContent::fromFile('/', 'fr') ?? []);
        $meta = $data['_meta'] ?? [];

        $seo = [
            'title' => $meta['seo_title'] ?? $meta['title'] ?? ($locale === 'en'
                ? 'Dream Digital — Messaging, voice and connectivity for Africa'
                : 'Dream Digital — Messagerie, voix et connectivité pour l’Afrique'),
            'description' => $meta['description'] ?? null,
            'image' => SiteView::media($meta['image'] ?? null),
            'canonical' => SiteRoutes::url('/', $locale),
            'noindex' => ! empty($meta['noindex']),
            'keywords' => ! empty($meta['keywords']) ? implode(', ', (array) $meta['keywords']) : null,
        ];

        return response()->view('site.home', [
            'locale' => $locale,
            'current' => '',
            'seo' => $seo,
            'altHref' => SiteRoutes::alternate('/', $locale),
            'home' => $data,
            'contentLang' => $found['locale'] ?? 'fr',
            'jsonLd' => [SiteSeo::organization($locale)],
        ]);
    }

    /**
     * Complète $data avec les clés associatives absentes de $defaults, sans
     * fusionner les listes par indice : une liste enregistrée (diapositives,
     * cartes…) est reprise telle quelle, pour qu'un élément retiré dans
     * l'admin ne réapparaisse pas depuis la maquette.
     *
     * @param  array<array-key, mixed>  $data
     * @param  array<array-key, mixed>  $defaults
     * @return array<array-key, mixed>
     */
    public static function withDefaults(array $data, array $defaults): array
    {
        if (array_is_list($data) && $data !== []) {
            return $data;
        }

        foreach ($defaults as $key => $default) {
            if (! array_key_exists($key, $data)) {
                $data[$key] = $default;
            } elseif (is_array($data[$key]) && is_array($default) && $data[$key] !== [] && ! array_is_list($data[$key])) {
                $data[$key] = self::withDefaults($data[$key], $default);
            }
        }

        return $data;
    }

    public function show(Request $request, string $locale, string $path): Response|\Illuminate\Http\RedirectResponse
    {
        $locale = $this->useLocale($request, $locale);
        $canonical = SiteRoutes::canonicalFor($path, $locale);

        if ($canonical === null) {
            if ($target = SiteRoutes::legacy($path)) {
                return $this->redirectTo($target, $locale);
            }
            $slug = $this->blogSlug($path, $locale);

            return $slug !== null ? $this->blogArticle($locale, $slug) : $this->notFound($locale);
        }

        // En anglais, les segments français (ou un mélange) ne doivent pas
        // servir la page en double : 301 vers la forme anglaise canonique.
        if (trim($path, '/') !== trim(SiteRoutes::localizedPath($canonical, $locale), '/')) {
            return $this->redirectTo($canonical, $locale);
        }

        $found = SiteContent::find($canonical, $locale);
        if ($found === null) {
            return $this->notFound($locale);
        }

        $data = $found['data'];
        $extra = [];

        if ($canonical === '/ressources/blog') {
            $data = $this->withBlogPosts($data, $locale);
        }
        if ($canonical === '/tarifs/sms') {
            $data = $this->withPublishedPrices($data, $locale);
        }
        if ($canonical === '/contact') {
            $data = $this->withCompanyOffices($data, $locale);
        }
        if ($canonical === '/developpeurs/statut') {
            $data = $this->withServiceStatus($data, $locale);
        }
        if (! empty($data['form'])) {
            $extra['action'] = $data['form'] === self::DATA_DELETION_FORM
                ? route('front.data-deletion.store', ['locale' => $locale])
                : route('front.forms.store', ['locale' => $locale, 'form' => $data['form']]);
        }
        if ($canonical === '/recherche') {
            $extra['q'] = (string) $request->query('q', '');
        }

        return $this->render($canonical, $locale, $data, $found['locale'], $extra);
    }

    /** Anciennes URL sans langue (/pricing, /products/sms-a2p, /blog/…) : 301 vers la page française. */
    public function legacy(string $path): Response|\Illuminate\Http\RedirectResponse
    {
        $target = SiteRoutes::legacy($path);
        abort_if($target === null, 404);

        return $this->redirectTo($target, 'fr');
    }

    private function redirectTo(string $canonical, string $locale): \Illuminate\Http\RedirectResponse
    {
        $query = request()->getQueryString();

        return redirect()->to(SiteRoutes::url($canonical, $locale).($query ? '?'.$query : ''), 301);
    }

    /** Article de blog publié depuis l'admin (section « blog »). */
    private function blogArticle(string $locale, string $slug): Response
    {
        $page = rescue(fn () => Schema::hasTable('pages') ? Page::published()
            ->where('section', 'blog')
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->whereNull('country_id')
            ->first() : null, null, false);

        if (! $page instanceof Page) {
            return $this->notFound($locale);
        }

        $blocks = $page->content_blocks ?? [];
        $isEn = $locale === 'en';
        $blogLabel = $isEn ? 'Blog' : 'Blog et actualités';
        $data = [
            'cat' => $blocks['eyebrow'] ?? 'Blog',
            'title' => $page->title,
            'lead' => $blocks['lead'] ?? ($page->meta_description ?? ''),
            'author' => $blocks['author'] ?? 'Dream Digital',
            'date' => ($page->published_at ?? $page->created_at)?->locale($locale)->translatedFormat('j F Y') ?? '',
            'reading' => $blocks['reading_time'] ?? null,
            'icon' => 'doc',
            'image' => $blocks['hero_image_path'] ?? $page->meta_image_path,
            'imageAlt' => $blocks['hero_image_alt'] ?? ($blocks['image_alt'] ?? ''),
            'imageCredit' => $blocks['image_credit'] ?? null,
            'imageCreditUrl' => $blocks['image_source_url'] ?? null,
            'faq' => array_values(array_filter(array_map(fn ($q) => is_array($q) ? [$q['question'] ?? ($q[0] ?? ''), $q['answer'] ?? ($q[1] ?? '')] : null, $blocks['faq'] ?? []))),
            'secs' => array_map(fn ($s) => [
                $s['heading'] ?? '',
                empty($s['body_html']) ? array_values(array_filter(preg_split("/\r?\n\r?\n/", trim((string) ($s['body'] ?? ''))))) : [],
                [],
                'html' => $s['body_html'] ?? null,
            ], $blocks['sections'] ?? []),
            'tags' => $blocks['tags'] ?? [],
            'related' => Page::published()
                ->where('section', 'blog')->where('locale', $locale)->whereNull('country_id')
                ->where('id', '!=', $page->id)->orderByDesc('published_at')->limit(3)->get()
                ->map(fn (Page $r) => [$r->title, $r->content_blocks['eyebrow'] ?? 'Blog', $this->blogPath($r->slug)])
                ->all(),
            'crumbs' => [[$isEn ? 'Home' : 'Accueil', '/'], [$isEn ? 'Resources' : 'Ressources', '/ressources/blog'], [$blogLabel, '/ressources/blog'], [$page->title, null]],
            'band' => SiteContent::fromFile('/ressources/blog', 'fr')['band'] ?? null,
            '_meta' => [
                'template' => 'TplArticle',
                'menu' => 'res',
                'seo_title' => ($blocks['seo_title'] ?? $page->title).' — Dream Digital',
                'description' => $page->meta_description,
                'image' => $page->meta_image_path,
                'noindex' => (bool) ($blocks['noindex'] ?? false),
                'canonical' => $blocks['canonical_url'] ?? null,
                'keywords' => $blocks['seo_focus_keywords'] ?? ($blocks['tags'] ?? []),
            ],
        ];

        $path = $this->blogPath($slug);
        $other = $isEn ? 'fr' : 'en';
        $hasTranslation = Page::published()->where('section', 'blog')->where('locale', $other)->where('slug', $slug)->exists();

        return $this->render($path, $locale, $data, $locale, [], [
            'ogType' => 'article',
            'canonical' => $data['_meta']['canonical'] ?: SiteRoutes::url($path, $locale),
            'altHref' => $hasTranslation ? SiteRoutes::url($path, $other) : SiteRoutes::url('/ressources/blog', $other),
            'article' => SiteSeo::article($page, $locale),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $extra
     * @param  array<string, mixed>  $opts
     */
    private function render(string $canonical, string $locale, array $data, string $contentLocale, array $extra = [], array $opts = [], int $status = 200): Response
    {
        $meta = $data['_meta'] ?? [];
        $template = $meta['template'] ?? 'TplCorporate';
        $view = 'site.templates.'.Str::kebab(Str::after($template, 'Tpl'));
        if (! view()->exists($view)) {
            $view = 'site.templates.corporate';
            $template = 'TplCorporate';
        }

        $vals = (new SiteView($locale, $canonical))->build($template, $data, $extra);
        $canonicalUrl = $opts['canonical'] ?? SiteRoutes::url($canonical, $locale);
        $seo = [
            'title' => $meta['seo_title'] ?? $meta['title'] ?? (($data['title'] ?? $data['hero']['title'] ?? 'Dream Digital').' — Dream Digital'),
            'description' => $meta['description'] ?? SiteSeo::excerpt($data['hero']['lead'] ?? $data['lead'] ?? null),
            'image' => SiteView::media($meta['image'] ?? null),
            'canonical' => $canonicalUrl,
            'noindex' => ! empty($meta['noindex']) || $status !== 200 || $canonical === '/recherche',
            'ogType' => $opts['ogType'] ?? ($template === 'TplJuridique' ? 'article' : 'website'),
            'noAlternates' => $status !== 200,
            'keywords' => ! empty($meta['keywords']) ? implode(', ', (array) $meta['keywords']) : null,
        ];

        $jsonLd = [SiteSeo::organization($locale)];
        if ($crumbs = SiteSeo::breadcrumb($data['crumbs'] ?? [], $locale)) {
            $jsonLd[] = $crumbs;
        }
        if ($faq = SiteSeo::faq($data['faq'] ?? [])) {
            $jsonLd[] = $faq;
        }
        if (! empty($opts['article'])) {
            $jsonLd[] = $opts['article'];
        }

        return response()->view('site.page', array_merge($vals, [
            'locale' => $locale,
            'current' => $meta['menu'] ?? '',
            'seo' => $seo,
            'altHref' => $opts['altHref'] ?? SiteRoutes::alternate($canonical, $locale),
            'contentLang' => $contentLocale,
            'jsonLd' => $jsonLd,
            'templateView' => $view,
        ]), $status);
    }

    private function notFound(string $locale): Response
    {
        $found = SiteContent::find('/404', $locale);

        return $this->render('/404', $locale, $found['data'] ?? ['_meta' => ['template' => 'TplErreur']], $found['locale'] ?? $locale, [], [
            'canonical' => request()->url(),
            'altHref' => SiteRoutes::url('/', $locale === 'fr' ? 'en' : 'fr'),
        ], 404);
    }

    /**
     * Ajoute les articles publiés depuis l'admin en tête de la liste du blog.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withBlogPosts(array $data, string $locale): array
    {
        $posts = rescue(fn () => Schema::hasTable('pages') ? Page::published()
            ->where('section', 'blog')->where('locale', $locale)->whereNull('country_id')
            ->orderByDesc('published_at')->orderByDesc('updated_at')->limit(60)->get() : collect(), collect(), false);

        if ($posts->isEmpty()) {
            return $data;
        }

        $items = $posts->map(function (Page $page) use ($locale) {
            $blocks = $page->content_blocks ?? [];
            $date = ($page->published_at ?? $page->created_at)?->locale($locale)->translatedFormat('j M Y');
            $reading = $blocks['reading_time'] ?? null;

            return [
                'cat' => $blocks['eyebrow'] ?? 'Blog',
                'title' => $page->title,
                'text' => $blocks['lead'] ?? ($page->meta_description ?? ''),
                'meta' => trim($date.($reading ? ' · '.$reading.' min' : '')),
                'href' => $this->blogPath($page->slug),
                'icon' => 'doc',
                'image' => $blocks['hero_image_path'] ?? $page->meta_image_path,
                'imageAlt' => $blocks['hero_image_alt'] ?? ($blocks['image_alt'] ?? ''),
            ];
        })->all();

        // Les exemples de la maquette (lien « article » générique) cèdent la place aux vrais articles.
        $data['items'] = $items;

        return $data;
    }

    /**
     * Remplace les données de démonstration par l'état saisi dans l'admin
     * (Statut des services), dès qu'au moins un service est publié.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withServiceStatus(array $data, string $locale): array
    {
        $services = rescue(fn () => Schema::hasTable('service_statuses') ? ServiceStatus::query()->public()->get() : collect(), collect(), false);
        if ($services->isEmpty()) {
            return $data;
        }

        $map = [
            ServiceStatus::OPERATIONAL => 'ok',
            ServiceStatus::MAINTENANCE => 'warn',
            ServiceStatus::DEGRADED => 'warn',
            ServiceStatus::PARTIAL_OUTAGE => 'down',
            ServiceStatus::MAJOR_OUTAGE => 'down',
        ];
        $en = $locale === 'en';

        $incidents = ServiceIncident::query()->published()->with('service')
            ->where(fn ($q) => $q->whereNull('resolved_at')->orWhere('resolved_at', '>=', now()->subDays(30)))
            ->orderByDesc('started_at')->get();

        $worst = $services->reduce(
            fn (string $carry, ServiceStatus $s) => ServiceStatus::severityRank($s->status) > ServiceStatus::severityRank($carry) ? $s->status : $carry,
            ServiceStatus::OPERATIONAL,
        );

        $data['svcs'] = $services->map(function (ServiceStatus $s) use ($map, $en, $incidents) {
            // Jours (0 = il y a 29 jours, 29 = aujourd'hui) touchés par un incident.
            $bad = [];
            foreach ($incidents->where('service_status_id', $s->id) as $inc) {
                $start = $inc->started_at ?? now();
                $end = $inc->resolved_at ?? now();
                for ($d = $start->copy()->startOfDay(); $d <= $end; $d->addDay()) {
                    $i = 29 - (int) $d->diffInDays(now()->startOfDay(), true);
                    if ($i >= 0 && $i <= 29) {
                        $bad[] = $i;
                    }
                }
            }

            return [
                $en ? ($s->name_en ?: $s->name_fr) : $s->name_fr,
                $en ? ($s->description_en ?: $s->description_fr) : $s->description_fr,
                $map[$s->status] ?? 'ok',
                $s->statusLabel($en ? 'en' : 'fr'),
                array_values(array_unique($bad)),
            ];
        })->values()->all();

        $data['incidents'] = $incidents->map(fn (ServiceIncident $i) => [
            $i->started_at?->locale($en ? 'en' : 'fr')->translatedFormat('j M Y · H:i') ?? '',
            $en ? ($i->title_en ?: $i->title_fr) : $i->title_fr,
            $i->isOpen() ? ($en ? 'In progress' : 'En cours') : ($en ? 'Resolved' : 'Résolu'),
            $en ? ($i->body_en ?: $i->body_fr) : $i->body_fr,
            $i->isOpen() ? 'open' : 'done',
        ])->values()->all();

        $data['overall'] = $worst === ServiceStatus::OPERATIONAL
            ? ($en ? 'All systems operational' : 'Tous les services fonctionnent')
            : (ServiceStatus::STATUSES[$worst][$en ? 'en' : 'fr'] ?? $worst);
        $data['overallLevel'] = $map[$worst] ?? 'ok';
        $data['demo'] = '';

        return $data;
    }

    /**
     * Bureaux de la page Contact : les fiches « Profil entreprise » de l'admin
     * (une par pays) remplacent les valeurs « à valider » de la maquette.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withCompanyOffices(array $data, string $locale): array
    {
        $profiles = rescue(fn () => Schema::hasTable('company_profiles')
            ? \App\Models\CompanyProfile::query()->whereIn('locale', [$locale, 'fr'])->get()
                ->sortBy(fn ($p) => $p->locale === $locale ? 0 : 1)->unique('country_code')->keyBy(fn ($p) => strtoupper((string) $p->country_code))
            : collect(), collect(), false);
        if ($profiles->isEmpty()) {
            return $data;
        }

        $data['offices'] = array_map(function ($o) use ($profiles) {
            $p = $profiles->get(strtoupper($o[1] ?? ''));
            if (! $p) {
                return $o;
            }
            $map = ($p->latitude !== null && $p->longitude !== null && $p->latitude !== '' && $p->longitude !== '')
                ? 'https://www.google.com/maps?q='.trim((string) $p->latitude).','.trim((string) $p->longitude) : null;

            // Hors RDC, seuls le pays et son drapeau sont affichés tant que l'admin
            // n'a pas renseigné d'adresse pour ce bureau.
            $hasAddress = filled($p->address_line);

            return [
                $o[0], $o[1], $o[2], $hasAddress ? ($p->city ?: $o[3]) : $o[3], $p->address_line ?: $o[4],
                $hasAddress ? ($p->public_phone ?: $o[5]) : $o[5], $p->email_sales ?: $o[6], $p->support_hours ?: $o[7],
                'map' => $hasAddress ? $map : null, 'wa' => $hasAddress ? ($p->whatsapp_number ?: '') : '',
            ];
        }, $data['offices'] ?? []);

        return $data;
    }

    /**
     * Grille tarifaire : les prix publiés dans l'admin « Tarifs » (ServicePrice)
     * remplacent les lignes de démonstration de la maquette.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withPublishedPrices(array $data, string $locale): array
    {
        $prices = rescue(fn () => Schema::hasTable('service_prices')
            ? \App\Models\ServicePrice::published()->with('service')->orderBy('service_id')->orderByDesc('quality')->get()
            : collect(), collect(), false);
        if ($prices->isEmpty()) {
            return $data;
        }

        $en = $locale === 'en';
        $data['rows'] = $prices->map(fn ($sp) => [
            $en ? ($sp->label_en ?: $sp->label_fr) : $sp->label_fr,
            $sp->destination_country ? strtoupper($sp->destination_country) : ($en ? 'Global' : 'Monde'),
            $sp->service ? ($en ? ($sp->service->name_en ?: $sp->service->name_fr) : $sp->service->name_fr) : '',
            $sp->unit ?? '',
            $sp->price_usd !== null ? rtrim(rtrim(number_format((float) $sp->price_usd, 4, $en ? '.' : ',', ' '), '0'), '.,').' $US' : ($en ? 'On quote' : 'Sur devis'),
            ($en ? ($sp->status_en ?: $sp->status_fr) : $sp->status_fr) ?: ($en ? 'Published' : 'Publié'),
            'ok',
        ])->values()->all();
        $data['demo'] = '';

        return $data;
    }

    private function blogPath(string $slug): string
    {
        return '/ressources/blog/'.$slug;
    }

    private function blogSlug(string $path, string $locale): ?string
    {
        $prefix = trim(SiteRoutes::localizedPath('/ressources/blog', $locale), '/').'/';
        $path = trim($path, '/');
        if (! Str::startsWith($path, $prefix)) {
            return null;
        }
        $slug = Str::after($path, $prefix);

        return preg_match('/^[a-z0-9-]+$/', $slug) ? $slug : null;
    }

    private function useLocale(Request $request, string $locale): string
    {
        $locale = SiteRoutes::normalizeLocale($locale);
        app()->setLocale($locale);
        if ($request->hasSession()) {
            $request->session()->put('locale', $locale);
        }

        return $locale;
    }
}
