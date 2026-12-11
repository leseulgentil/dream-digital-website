<?php

namespace App\Support\Site;

use Illuminate\Support\Str;

/**
 * Prépare les données des gabarits du site public.
 *
 * Port PHP des fonctions renderVals() des gabarits de la maquette
 * (components/templates/Tpl*.dc.html). Les clés produites sont celles
 * qu'attendent les vues resources/views/site/templates/*.blade.php.
 */
class SiteView
{
    public const ACCENT = '#0B4847';

    public const COLOR_PATTERN = '/^#[0-9a-fA-F]{3,8}$/';

    public const ESIM_MARK = 'img/site/esim-zone-mark.png';

    private static ?array $icons = null;

    private static ?array $labels = null;

    public function __construct(public readonly string $locale, public readonly string $canonical = '/')
    {
    }

    // ------------------------------------------------------------------
    // Ressources partagées
    // ------------------------------------------------------------------

    public static function icons(): array
    {
        return self::$icons ??= json_decode((string) file_get_contents(resource_path('site/icons.json')), true) ?: [];
    }

    public static function icon(?string $name): string
    {
        $icons = self::icons();
        if ($name && isset($icons[$name])) {
            return $icons[$name];
        }

        // Un tracé SVG déjà résolu est accepté tel quel.
        return $name && preg_match('/^[MmLlHhVvCcSsQqTtAaZz0-9 .,-]+$/', $name) ? $name : $icons['grid'];
    }

    /** @return array<string, string> */
    public static function labels(string $locale): array
    {
        self::$labels ??= json_decode((string) file_get_contents(resource_path('site/labels.json')), true) ?: [];

        return self::$labels[$locale] ?? self::$labels['fr'] ?? [];
    }

    public function t(): array
    {
        return self::labels($this->locale);
    }

    public function url(?string $href): string
    {
        return SiteRoutes::url($href, $this->locale);
    }

    /** URL externe saisie dans l'admin : seules http(s) sont gardées (pas de javascript:, data:…). */
    public static function httpUrl(?string $url): ?string
    {
        $url = trim((string) $url);

        return preg_match('#^https?://#i', $url) ? $url : null;
    }

    public static function media(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://', '//']) ? $path : asset(ltrim($path, '/'));
    }

    public static function esimMark(): string
    {
        return asset(self::ESIM_MARK);
    }

    /** Couleur au format #rgb à #rrggbbaa ; sinon la couleur par défaut (les couleurs finissent dans des attributs style). */
    public static function color(mixed $value, string $default = self::ACCENT): string
    {
        return is_string($value) && preg_match(self::COLOR_PATTERN, $value) ? $value : $default;
    }

    public static function tileSt(mixed $color): string
    {
        $c = self::color($color);

        return 'background: color-mix(in oklab, '.$c.' 13%, #FFFFFF); color: '.$c;
    }

    // ------------------------------------------------------------------
    // Helpers communs (crumbsOf, head, cards, steps, heroOf, bandOf…)
    // ------------------------------------------------------------------

    public function btn(?array $b): array
    {
        return $b ? ['label' => $b[0] ?? '', 'href' => $this->url($b[1] ?? null)] : ['label' => '', 'href' => '#'];
    }

    public function crumbs(?array $crumbs): array
    {
        $crumbs = $crumbs ?? [];
        $n = count($crumbs);

        return array_map(fn ($c, $i) => [
            'label' => $c[0] ?? '',
            'href' => ! empty($c[1]) ? $this->url($c[1]) : '#',
            'link' => ! empty($c[1]) && $i < $n - 1,
            'last' => empty($c[1]) || $i === $n - 1,
        ], $crumbs, array_keys($crumbs));
    }

    public function head(?array $h): array
    {
        return $h
            ? ['eyebrow' => $h[0] ?? '', 'title' => $h[1] ?? '', 'lead' => $h[2] ?? '', 'hasLead' => ! empty($h[2])]
            : ['eyebrow' => '', 'title' => '', 'lead' => '', 'hasLead' => false];
    }

    public function cards(?array $xs, mixed $defaultColor = null): array
    {
        return array_map(fn ($x) => [
            'icon' => self::icon($x[0] ?? null),
            't' => $x[1] ?? '',
            'd' => $x[2] ?? '',
            'href' => ! empty($x[3]) ? $this->url($x[3]) : '#',
            'hasHref' => ! empty($x[3]),
            'tileSt' => self::tileSt($x[4] ?? $defaultColor),
        ], $xs ?? []);
    }

    public function steps(?array $xs): array
    {
        return array_map(fn ($x, $i) => ['n' => $i + 1, 't' => $x[0] ?? '', 'd' => $x[1] ?? ''], $xs ?? [], array_keys($xs ?? []));
    }

    public function hero(?array $h, bool $dark): array
    {
        $h = $h ?? [];
        $c = self::color($h['color'] ?? null);

        return [
            'eyebrow' => $h['eyebrow'] ?? '', 'title' => $h['title'] ?? '', 'lead' => $h['lead'] ?? '',
            'icon' => self::icon($h['icon'] ?? null),
            'badges' => $h['badges'] ?? [], 'hasBadges' => ! empty($h['badges']),
            'cta1' => $this->btn($h['cta1'] ?? null), 'cta2' => $this->btn($h['cta2'] ?? null), 'has2' => ! empty($h['cta2']),
            'points' => $h['points'] ?? [], 'hasPoints' => ! empty($h['points']), 'pointsTitle' => $h['pointsTitle'] ?? '',
            'isDialo' => ($h['brand'] ?? '') === 'dialo', 'isEsim' => ($h['brand'] ?? '') === 'esim', 'plain' => empty($h['brand']),
            // Image d'illustration téléversée depuis l'admin (facultative).
            'image' => self::media($h['image'] ?? null), 'imageAlt' => $h['imageAlt'] ?? '',
            'secSt' => $dark ? 'background: '.$c.'; color: #FFFFFF; border-color: '.$c : 'background: #FFFFFF',
            'tileSt' => $dark ? 'background: rgba(255,255,255,0.16); color: #FFFFFF' : self::tileSt($c),
            'eyeSt' => $dark ? 'color: rgba(255,255,255,0.86)' : 'color: '.$c,
            'leadSt' => $dark ? 'color: rgba(255,255,255,0.88)' : 'color: #555555',
            'badgeSt' => $dark ? 'border: 1px solid rgba(255,255,255,0.4); background: rgba(255,255,255,0.12); color: #FFFFFF' : 'background: #E2E9E9; color: #083433',
            'b1St' => $dark ? 'background: #FFFFFF; color: '.$c : 'background: #0B4847; color: #FFFFFF',
            'b2St' => $dark ? 'border: 1px solid rgba(255,255,255,0.55); color: #FFFFFF' : 'border: 1px solid #d0d0d0; background: #FFFFFF; color: #2d2d2d',
            'asideSt' => $dark ? 'background: rgba(255,255,255,0.1); color: #FFFFFF' : 'background: #E2E9E9; color: #083433',
        ];
    }

    public function band(?array $b): ?array
    {
        return $b ? [
            'title' => $b['title'] ?? '', 'text' => $b['text'] ?? '',
            'cta1' => $this->btn($b['cta1'] ?? null), 'cta2' => $this->btn($b['cta2'] ?? null), 'has2' => ! empty($b['cta2']),
        ] : null;
    }

    public function faq(?array $xs): array
    {
        return array_map(fn ($q) => ['q' => $q[0] ?? '', 'a' => $q[1] ?? '', 'open' => false, 'sign' => '+'], $xs ?? []);
    }

    /**
     * Champs de formulaire. Les valeurs déjà saisies (old()) sont reprises
     * après une erreur de validation.
     */
    public function fields(?array $xs, ?string $preset = null): array
    {
        return array_map(function ($f) use ($preset) {
            $type = $f['type'] ?? 'text';
            $opts = array_map(fn ($o) => is_array($o) ? ['v' => $o[0], 'l' => $o[1]] : ['v' => $o, 'l' => $o], $f['opts'] ?? []);
            $default = ($f['id'] === 'service' && $preset) ? $preset : '';
            $val = old($f['id'], $default);

            return [
                'id' => 'f-'.$f['id'], 'name' => $f['id'], 'label' => $f['label'] ?? '', 'req' => ! empty($f['req']),
                'ph' => $f['ph'] ?? '', 'hint' => $f['hint'] ?? '', 'hasHint' => ! empty($f['hint']), 'type' => $type, 'ac' => $f['ac'] ?? 'off',
                'isText' => in_array($type, ['text', 'email', 'tel', 'url', 'number'], true), 'isArea' => $type === 'area',
                'isSelect' => $type === 'select', 'isChecks' => $type === 'checks',
                'opts' => $opts, 'val' => is_array($val) ? '' : (string) $val, 'vals' => is_array($val) ? $val : [],
                'span' => (! empty($f['wide']) || in_array($type, ['area', 'checks'], true)) ? 'grid-column: 1 / -1' : '',
            ];
        }, $xs ?? []);
    }

    public static function chipSt(bool $on): string
    {
        return $on
            ? 'background: #0B4847; border-color: #0B4847; color: #FFFFFF'
            : 'background: #FFFFFF; border-color: #d0d0d0; color: #2d2d2d';
    }

    // ------------------------------------------------------------------
    // Gabarits
    // ------------------------------------------------------------------

    /** @param array<string, mixed> $p */
    public function build(string $template, array $p, array $extra = []): array
    {
        $method = 'tpl'.Str::after($template, 'Tpl');
        $base = ['t' => $this->t(), 'p' => $p, 'esimMark' => self::esimMark(), 'crumbs' => $this->crumbs($p['crumbs'] ?? null)];

        return array_merge($base, method_exists($this, $method) ? $this->{$method}($p, $extra) : [], $extra);
    }

    private function tplSecteur(array $p): array
    {
        $t = $this->t();

        return [
            'hero' => $this->hero($p['hero'] ?? null, false),
            'issuesHead' => $this->head($p['issuesHead'] ?? null), 'issues' => $this->cards($p['issues'] ?? null),
            'svcHead' => $this->head($p['svcHead'] ?? null), 'svcs' => $this->cards($p['svcs'] ?? null),
            'scenHead' => $this->head($p['scenHead'] ?? null), 'scen' => $this->steps($p['scen'] ?? null),
            'faqHead' => $this->head([$t['faqEye'], $t['faq']]), 'faq' => $this->faq($p['faq'] ?? null), 'band' => $this->band($p['band'] ?? null),
        ];
    }

    private function tplProduit(array $p): array
    {
        $t = $this->t();
        $c = $p['hero']['color'] ?? null;

        return [
            'hero' => $this->hero($p['hero'] ?? null, false),
            'proofsHead' => $this->head($p['proofsHead'] ?? [$t['proofsEye'], $t['proofs']]), 'proofs' => $this->cards($p['proofs'] ?? null, $c),
            'stepsHead' => $this->head($p['stepsHead'] ?? [$t['stepsEye'], $t['steps']]), 'steps' => $this->steps($p['steps'] ?? null),
            'casesHead' => $this->head($p['casesHead'] ?? [$t['casesEye'], $t['cases']]), 'cases' => $this->cards($p['cases'] ?? null, $c),
            'specsHead' => $this->head([$t['specsEye'], $t['specs']]),
            'specs' => array_map(fn ($r) => ['k' => $r[0] ?? '', 'v' => $r[1] ?? ''], $p['specs'] ?? []),
            'faqHead' => $this->head([$t['faqEye'], $t['faq']]), 'faq' => $this->faq($p['faq'] ?? null), 'band' => $this->band($p['band'] ?? null),
        ];
    }

    private function tplLanding(array $p): array
    {
        $menu = SiteMenu::entry($p['menu'] ?? 'svc') ?? SiteMenu::entry('svc');
        $en = $p['en'] ?? [];
        $isEn = $this->locale === 'en';
        $groups = array_map(fn ($cat) => [
            'eyebrow' => SiteMenu::label($menu['label'], $this->locale),
            'label' => $en[$cat['label']] ?? SiteMenu::label($cat['label'], $this->locale),
            'items' => array_map(function ($x) use ($en, $isEn) {
                $e = $en[$x['href']] ?? ($isEn ? SiteMenu::itemEn($x['href']) : null);

                return [
                    't' => $e[0] ?? $x['t'], 'd' => $e[1] ?? $x['d'], 'href' => $this->url($x['href']), 'icon' => self::icon($x['i']),
                    'tileSt' => self::tileSt($x['c']), 'plain' => empty($x['brand']), 'isDialo' => $x['brand'] === 'dialo', 'isEsim' => $x['brand'] === 'esim',
                    'b' => array_map(fn ($b) => SiteMenu::label($b, $this->locale), $x['b']), 'hasB' => ! empty($x['b']), 'k' => $isEn ? [] : $x['k'], 'hasK' => ! $isEn && ! empty($x['k']),
                ];
            }, $cat['items']),
        ], $menu['cats'] ?? []);

        return [
            'hero' => $this->hero($p['hero'] ?? null, true), 'groups' => $groups,
            'proofsHead' => $this->head($p['proofsHead'] ?? null), 'proofs' => $this->cards($p['proofs'] ?? null), 'band' => $this->band($p['band'] ?? null),
        ];
    }

    private function tplArticle(array $p): array
    {
        return [
            'icon' => self::icon($p['icon'] ?? null), 'coverBg' => self::color($p['color'] ?? null), 'hasConsent' => ! empty($p['consentNote']),
            'cover' => self::media($p['image'] ?? null), 'coverAlt' => $p['imageAlt'] ?? '',
            'credit' => $p['imageCredit'] ?? null, 'creditUrl' => self::httpUrl($p['imageCreditUrl'] ?? null), 'faq' => $this->faq($p['faq'] ?? null),
            'secs' => array_map(fn ($s) => [
                'h' => $s[0] ?? '', 'paras' => $s[1] ?? [], 'bul' => $s[2] ?? [], 'hasBul' => ! empty($s[2]), 'html' => $s['html'] ?? null,
            ], $p['secs'] ?? []),
            'related' => array_map(fn ($r) => ['t' => $r[0] ?? '', 'd' => $r[1] ?? '', 'href' => $this->url($r[2] ?? null)], $p['related'] ?? []),
            'band' => $this->band($p['band'] ?? null),
        ];
    }

    private function tplContact(array $p): array
    {
        return [
            'hero' => $this->hero($p['hero'] ?? null, false), 'officesHead' => $this->head($p['officesHead'] ?? null),
            'offices' => array_map(fn ($o) => [
                'id' => $o[0] ?? '', 'code' => $o[1] ?? '', 'country' => $o[2] ?? '', 'city' => $o[3] ?? '', 'addr' => $o[4] ?? '',
                'tel' => $o[5] ?? '', 'mail' => $o[6] ?? '', 'hours' => $o[7] ?? '', 'map' => $o['map'] ?? null,
                'telHref' => preg_match('/^\+?[0-9 ().-]{6,}$/', (string) ($o[5] ?? '')) ? 'tel:'.preg_replace('/[^+0-9]/', '', $o[5]) : null,
                'wa' => $o['wa'] ?? '',
                'waHref' => preg_match('/^\+?[0-9 ().-]{6,}$/', (string) ($o['wa'] ?? '')) ? 'https://wa.me/'.preg_replace('/[^0-9]/', '', $o['wa']) : null,
            ], $p['offices'] ?? []),
            'formsHead' => $this->head($p['formsHead'] ?? null), 'forms' => $this->cards($p['forms'] ?? null),
        ];
    }

    private function tplCorporate(array $p): array
    {
        return [
            'hero' => $this->hero($p['hero'] ?? null, false),
            'blocks' => array_map(fn ($b) => [
                'eyebrow' => $b['eyebrow'] ?? '', 'title' => $b['title'] ?? '', 'lead' => $b['lead'] ?? '', 'hasLead' => ! empty($b['lead']),
                'paras' => $b['paras'] ?? [], 'hasParas' => ! empty($b['paras']),
                'cards' => $this->cards($b['cards'] ?? null), 'hasCards' => ! empty($b['cards']),
                'jobs' => array_map(fn ($j) => ['t' => $j[0] ?? '', 'd' => $j[1] ?? '', 's' => $j[2] ?? '', 'href' => $this->url($j[3] ?? '/contact/commercial')], $b['jobs'] ?? []),
                'hasJobs' => ! empty($b['jobs']),
            ], $p['blocks'] ?? []),
            'band' => $this->band($p['band'] ?? null),
        ];
    }

    private function tplErreur(array $p): array
    {
        return ['searchHref' => $this->url('/recherche'), 'links' => $this->cards($p['links'] ?? null)];
    }

    private function tplFormulaire(array $p, array $extra = []): array
    {
        return [
            'icon' => self::icon($p['icon'] ?? null),
            'fields' => $this->fields($p['fields'] ?? null, $extra['service'] ?? request()->query('service')),
            'submit' => $p['submit'] ?? ($this->locale === 'en' ? 'Send' : 'Envoyer'),
            'confText' => $p['conf'] ?? '', 'consent' => (bool) old('consent'), 'privacyHref' => $this->url('/legal/confidentialite'),
            'next' => $this->steps($p['next'] ?? null), 'alts' => $this->cards($p['alts'] ?? null),
        ];
    }

    private function tplGrille(array $p): array
    {
        $t = $this->t();
        $rows = array_map(fn ($x) => [
            'c' => $x[0] ?? '', 'p' => $x[1] ?? '', 'reg' => $x[2] ?? '', 'u' => $x[3] ?? '', 'price' => $x[4] ?? '', 's' => $x[5] ?? '',
            'st' => ($x[6] ?? '') === 'ok' ? 'background: #e6f5f0; color: #075c46' : 'background: #fef3e2; color: #8a5a10',
            'search' => Str::lower(($x[0] ?? '').' '.($x[1] ?? '')),
        ], $p['rows'] ?? []);
        $regs = array_merge(['all'], array_values(array_unique(array_map(fn ($x) => $x[2] ?? '', $p['rows'] ?? []))));

        return [
            'demoText' => $p['demo'] ?? $t['demo'],
            'rows' => $rows, 'q' => '', 'reqHref' => $this->url('/tarifs/demande'),
            'chips' => array_map(fn ($x) => ['key' => $x, 'label' => $x === 'all' ? $t['all'] : $x, 'on' => $x === 'all', 'st' => self::chipSt($x === 'all')], $regs),
        ];
    }

    private function tplStatut(array $p): array
    {
        $t = $this->t();
        $S = ['ok' => ['color: #075c46', 'background: #0b8b6b'], 'warn' => ['color: #8a5a10', 'background: #d98a0b'], 'down' => ['color: #9b1c1c', 'background: #d33']];

        $level = $p['overallLevel'] ?? 'ok';
        $ov = ['ok' => ['background: #e6f5f0; color: #075c46', 'background: #0b8b6b'], 'warn' => ['background: #fef3e2; color: #8a5a10', 'background: #d98a0b'], 'down' => ['background: #fdecec; color: #9b1c1c', 'background: #d33']][$level] ?? null;

        return [
            'demoText' => $p['demo'] ?? $t['demo'],
            'overallSt' => $ov[0] ?? null, 'overallDot' => $ov[1] ?? null,
            'svcs' => array_map(function ($x) use ($S) {
                $k = $S[$x[2] ?? 'ok'] ?? $S['ok'];
                $bad = $x[4] ?? [];

                return [
                    'name' => $x[0] ?? '', 'desc' => $x[1] ?? '', 'label' => $x[3] ?? '', 'st' => $k[0], 'dot' => $k[1],
                    'bars' => array_map(fn ($i) => in_array($i, $bad, true) ? 'background: #d98a0b' : 'background: #9fd7c4', range(0, 29)),
                ];
            }, $p['svcs'] ?? []),
            'incs' => array_map(fn ($x) => [
                'date' => $x[0] ?? '', 'title' => $x[1] ?? '', 'status' => $x[2] ?? '', 'text' => $x[3] ?? '',
                'st' => ($x[4] ?? '') === 'open' ? 'background: #fef3e2; color: #8a5a10' : 'background: #e6f5f0; color: #075c46',
            ], $p['incidents'] ?? []),
        ];
    }

    private function tplTarifs(array $p): array
    {
        return [
            'profiles' => array_map(fn ($x) => ['key' => $x[0], 'label' => $x[1], 'on' => $x[0] === 'all', 'st' => $x[0] === 'all' ? 'background: #0B4847; color: #FFFFFF' : 'background: transparent; color: #2d2d2d'], $p['profiles'] ?? []),
            'cards' => array_map(fn ($c) => [
                't' => $c['t'] ?? '', 'd' => $c['d'] ?? '', 's' => $c['s'] ?? '', 'pub' => ! empty($c['see']), 'icon' => self::icon($c['icon'] ?? null),
                'bg' => 'background: '.self::color($c['color'] ?? null), 'aud' => implode(' ', $c['aud'] ?? []),
                'plain' => empty($c['brand']), 'isDialo' => ($c['brand'] ?? '') === 'dialo', 'isEsim' => ($c['brand'] ?? '') === 'esim',
                'sst' => ! empty($c['see']) ? 'background: #e6f5f0; color: #075c46' : 'background: #f0f0f0; color: #5e5e5e',
                'seeHref' => $this->url($c['see'] ?? '/tarifs'),
                'reqHref' => $this->url('/tarifs/demande?service='.rawurlencode($c['t'] ?? '')),
            ], $p['cards'] ?? []),
        ];
    }

    private function tplListe(array $p): array
    {
        $t = $this->t();
        $acc = self::color($p['accent'] ?? null);
        $items = array_map(fn ($x) => [
            'title' => $x['title'] ?? '', 'text' => $x['text'] ?? '', 'cat' => $x['cat'] ?? '', 'meta' => $x['meta'] ?? '',
            'href' => $this->url($x['href'] ?? null), 'icon' => self::icon($x['icon'] ?? null), 'big' => $x['big'] ?? '',
            'badge' => $x['badge'] ?? '', 'hasBadge' => ! empty($x['badge']), 'cta' => $x['cta'] ?? $t['readMore'],
            'coverSt' => 'background: '.self::color($x['color'] ?? null, $acc), 'image' => self::media($x['image'] ?? null), 'imageAlt' => $x['imageAlt'] ?? '',
        ], $p['items'] ?? []);
        $cats = array_merge(['all'], array_values(array_unique(array_map(fn ($x) => $x['cat'] ?? '', $p['items'] ?? []))));

        return [
            'accent' => $acc, 'hasNote' => ! empty($p['note']), 'items' => $items, 'empty' => $items === [],
            'chips' => array_map(fn ($c) => ['key' => $c, 'label' => $c === 'all' ? $t['all'] : $c, 'on' => $c === 'all', 'st' => self::chipSt($c === 'all')], $cats),
            'band' => $this->band($p['band'] ?? null),
        ];
    }

    private function tplCouverture(array $p): array
    {
        $t = $this->t();
        $C = $p['countries'] ?? [];
        $names = $p['svcNames'] ?? [];

        return [
            'hero' => $this->hero($p['hero'] ?? null, false), 'demoText' => $p['demo'] ?? $t['demo'],
            'showMap' => ($p['focus'] ?? '') !== 'pays', 'mapImg' => self::media($p['mapImg'] ?? null), 'mapHead' => $this->head($p['mapHead'] ?? null),
            'regions' => array_map(fn ($r) => ['label' => $r[0] ?? '', 'role' => $r[1] ?? '', 'dot' => ! empty($r[2]) ? 'background: #0B4847; box-shadow: 0 0 0 3px #BEEFCE' : 'background: #FFFFFF; border: 2px solid #767676'], $p['regions'] ?? []),
            'countryHead' => $this->head($p['countryHead'] ?? null), 'q' => '',
            'chips' => array_map(fn ($c) => ['key' => $c[0], 'label' => $c[1], 'on' => $c[0] === 'all', 'st' => self::chipSt($c[0] === 'all')], $p['chips'] ?? []),
            'rows' => array_map(fn ($c) => [
                'name' => $c[0] ?? '', 'region' => $c[1] ?? '', 'svcs' => array_map(fn ($s) => $names[$s] ?? $s, $c[2] ?? []),
                'keys' => implode(' ', $c[2] ?? []), 'status' => $c[3] ?? '', 'search' => Str::lower(($c[0] ?? '').' '.($c[1] ?? '')),
            ], $C),
            'count' => count($C).' / '.count($C), 'total' => count($C), 'orderCountries' => ($p['focus'] ?? '') === 'corridors' ? 'order: 2' : '',
            'corrHead' => $this->head($p['corrHead'] ?? null),
            'corrs' => array_map(fn ($c) => ['from' => $c[0] ?? '', 'to' => $c[1] ?? '', 'd' => $c[2] ?? '', 'svcs' => $c[3] ?? '', 'status' => $c[4] ?? ''], $p['corridors'] ?? []),
            'band' => $this->band($p['band'] ?? null),
        ];
    }

    private function tplDoc(array $p): array
    {
        $route = $this->canonical;

        return [
            'secs' => array_map(function ($x) {
                $tabs = $x['code'] ?? [];

                return [
                    'id' => $x['id'] ?? '', 'title' => $x['title'] ?? '', 'paras' => $x['paras'] ?? [], 'bul' => $x['bul'] ?? [], 'hasBul' => ! empty($x['bul']),
                    'hasTable' => ! empty($x['table']), 'th' => $x['table'][0] ?? [], 'rows' => array_slice($x['table'] ?? [], 1),
                    'hasCode' => $tabs !== [], 'code' => $tabs[0][1] ?? '',
                    'tabs' => array_map(fn ($tb, $i) => [
                        'label' => $tb[0] ?? '', 'code' => $tb[1] ?? '', 'sel' => $i === 0,
                        'st' => $i === 0 ? 'color: #FFFFFF; box-shadow: inset 0 -3px 0 #BEEFCE' : 'color: #a9b8b6',
                    ], $tabs, array_keys($tabs)),
                ];
            }, $p['secs'] ?? []),
            'accent' => self::color($p['accent'] ?? null, '#4338ca'), 'sbHref' => $this->url($p['sandbox']['href'] ?? '/developpeurs/quickstart'),
            'docs' => array_map(fn ($d) => [
                't' => $d[0] ?? '', 'href' => $this->url($d[1] ?? null), 'icon' => self::icon($d[2] ?? null),
                'cur' => ($d[1] ?? '') === $route ? 'page' : 'false',
                'st' => ($d[1] ?? '') === $route ? 'background: #EEF0FF; color: #3730a3' : 'color: #2d2d2d',
            ], $p['docs'] ?? []),
        ];
    }

    private function tplJuridique(array $p): array
    {
        $route = $this->canonical;

        return [
            'secs' => array_map(fn ($s, $i) => [
                'n' => $i + 1, 'id' => 's'.($i + 1), 'title' => $s[0] ?? '', 'paras' => $s[1] ?? [], 'bul' => $s[2] ?? [], 'hasBul' => ! empty($s[2]),
                'hasTable' => ! empty($s[3]), 'th' => $s[3][0] ?? [], 'rows' => array_slice($s[3] ?? [], 1), 'html' => $s['html'] ?? null,
            ], $p['secs'] ?? [], array_keys($p['secs'] ?? [])),
            'hasForm' => ! empty($p['fields']), 'fields' => $this->fields($p['fields'] ?? null), 'submit' => $p['submit'] ?? '',
            'confText' => $p['conf'] ?? '', 'consent' => (bool) old('consent'), 'privacyHref' => $this->url('/legal/confidentialite'),
            'others' => array_map(fn ($o) => [
                't' => $o[0] ?? '', 'href' => $this->url($o[1] ?? null), 'cur' => ($o[1] ?? '') === $route ? 'page' : 'false',
                'st' => ($o[1] ?? '') === $route ? 'background: #E2E9E9; color: #083433; font-weight: 700' : 'color: #555555',
            ], array_values(array_filter($p['others'] ?? [], fn ($o) => ($o[1] ?? '') === $route || SiteContent::legalVisible((string) ($o[1] ?? ''), $this->locale)))),
        ];
    }

    private function tplPlateforme(array $p): array
    {
        $t = $this->t();
        $c = self::color($p['hero']['color'] ?? null, '#1E3A8A');
        $on = 'color: '.$c.'; border-bottom-color: '.$c;
        $off = 'color: #6e6e6e; border-bottom-color: transparent';
        $SH = $p['shots'] ?? [];
        $FE = $p['feats'] ?? [];

        return [
            'hero' => $this->hero($p['hero'] ?? null, true),
            'shotsHead' => $this->head($p['shotsHead'] ?? null), 'shotsNote' => $p['shotsNote'] ?? '',
            'shots' => array_map(fn ($x, $i) => [
                'label' => $x[0] ?? '', 'desc' => $x[1] ?? '', 'src' => self::media($x[2] ?? null), 'sel' => $i === 0,
                'st' => $i === 0 ? $on : $off, 'on' => $on, 'off' => $off,
            ], $SH, array_keys($SH)),
            'shot' => isset($SH[0]) ? ['label' => $SH[0][0] ?? '', 'desc' => $SH[0][1] ?? '', 'src' => self::media($SH[0][2] ?? null)] : ['label' => '', 'desc' => '', 'src' => ''],
            'shotBg' => ! empty($p['phone']) ? '#0f1a19' : '#eef1f6', 'shotImgSt' => ! empty($p['phone']) ? 'max-width: 300px' : 'border: 1px solid #e6e6e6',
            'featHead' => $this->head($p['featHead'] ?? null),
            'feats' => array_map(fn ($x, $i) => [
                't' => $x['t'] ?? '', 'd' => $x['d'] ?? '', 'k' => $x['k'] ?? [], 'icon' => self::icon($x['i'] ?? null), 'sel' => $i === 0,
                'st' => $i === 0 ? 'background: #FFFFFF; color: '.$c.'; box-shadow: 0 1px 0 #e6e6e6, 0 0 0 1px #e6e6e6' : 'background: transparent; color: #2d2d2d',
                'on' => 'background: #FFFFFF; color: '.$c.'; box-shadow: 0 1px 0 #e6e6e6, 0 0 0 1px #e6e6e6', 'off' => 'background: transparent; color: #2d2d2d',
            ], $FE, array_keys($FE)),
            'feat' => ['t' => $FE[0]['t'] ?? '', 'd' => $FE[0]['d'] ?? '', 'k' => $FE[0]['k'] ?? []],
            'casesHead' => $this->head($p['casesHead'] ?? [$t['casesEye'], $t['cases']]), 'cases' => $this->cards($p['cases'] ?? null, $c),
            'faqHead' => $this->head([$t['faqEye'], $t['faq']]), 'faq' => $this->faq($p['faq'] ?? null), 'band' => $this->band($p['band'] ?? null),
        ];
    }

    private function tplRecherche(array $p): array
    {
        $t = $this->t();
        $q = (string) request()->query('q', $p['q'] ?? '');
        $IX = SiteSearch::index($this->locale);
        $RB = $p['rubrics'] ?? [];
        $ql = Str::lower(trim($q));
        $hit = array_values(array_filter($IX, fn ($x) => $ql === '' || Str::contains(Str::lower($x[0].' '.$x[1]), $ql)));
        $groups = array_values(array_filter(array_map(fn ($r) => [
            'key' => $r[0], 'label' => $r[1],
            'items' => array_values(array_map(fn ($x) => [
                't' => $x[0], 'd' => $x[1], 'href' => $this->url($x[3]),
                'route' => '/'.$this->locale.SiteRoutes::localizedPath($x[3], $this->locale),
                'search' => Str::lower($x[0].' '.$x[1]),
                'match' => $ql === '' || Str::contains(Str::lower($x[0].' '.$x[1]), $ql),
            ], array_filter($IX, fn ($x) => $x[2] === $r[0]))),
        ], $RB), fn ($g) => $g['items'] !== []));

        return [
            'q' => $q, 'action' => $this->url('/recherche'),
            'chips' => array_map(fn ($r) => [
                'key' => $r[0], 'label' => $r[1],
                'n' => $r[0] === 'all' ? count($hit) : count(array_filter($hit, fn ($x) => $x[2] === $r[0])),
                'on' => $r[0] === 'all', 'st' => self::chipSt($r[0] === 'all'),
            ], array_merge([['all', $t['all']]], $RB)),
            'groups' => $groups, 'total' => count($hit), 'empty' => $hit === [],
        ];
    }
}
