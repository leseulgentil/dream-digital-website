<?php

namespace App\Support\Site;

/**
 * Menu principal « MENU2 » de la maquette (méga-menu + menu mobile).
 *
 * Source : resources/site/menu.json (libellés français) et
 * resources/site/menu-en.json (traductions des libellés et des liens).
 */
class SiteMenu
{
    private static ?array $menu = null;

    private static ?array $en = null;

    /** Libellés anglais des points clés (absents de la maquette). */
    private const EN_BENEFITS = 'benefits';

    /** Page (section « site ») dont content_blocks.menu remplace le menu de la maquette quand l'admin l'a publiée. */
    public const ADMIN_SLUG = '/_menu';

    public static function raw(): array
    {
        // once() : mémorisé pour la requête en cours seulement (le menu publié dans l'admin s'applique tout de suite).
        return self::$menu ?? once(fn () => self::fromAdmin() ?? (json_decode((string) file_get_contents(resource_path('site/menu.json')), true) ?: []));
    }

    /** Vide le cache mémoire (tests, édition du menu dans l'admin). */
    public static function flush(): void
    {
        self::$menu = null;
    }

    private static function fromAdmin(): ?array
    {
        $menu = rescue(fn () => \Illuminate\Support\Facades\Schema::hasTable('pages')
            ? \App\Models\Page::published()->where('section', SiteContent::SECTION)->where('slug', self::ADMIN_SLUG)
                ->where('locale', 'fr')->whereNull('country_id')->value('content_blocks')
            : null, null, false);
        $menu = is_string($menu) ? json_decode($menu, true) : $menu;

        return is_array($menu['menu'] ?? null) && $menu['menu'] !== [] ? $menu['menu'] : null;
    }

    private static function en(): array
    {
        return self::$en ??= json_decode((string) file_get_contents(resource_path('site/menu-en.json')), true) ?: [];
    }

    public static function entry(string $id): ?array
    {
        foreach (self::raw() as $entry) {
            if ($entry['id'] === $id) {
                return $entry;
            }
        }

        return null;
    }

    public static function label(string $fr, string $locale): string
    {
        return $locale === 'en' ? (self::en()['EN_LABELS'][$fr] ?? $fr) : $fr;
    }

    /** @return array{0: string, 1: string}|null */
    public static function itemEn(string $href): ?array
    {
        return self::en()['EN_ITEMS'][$href] ?? null;
    }

    /** @return list<string> */
    private static function benefits(array $x, string $locale): array
    {
        if ($locale !== 'en') {
            return $x['k'] ?? [];
        }

        return self::en()[self::EN_BENEFITS][$x['href']] ?? [];
    }

    /** Données prêtes pour resources/views/site/partials/header.blade.php. */
    public static function forHeader(string $locale, string $current): array
    {
        $isEn = $locale === 'en';
        $url = fn (?string $h) => SiteRoutes::url($h, $locale);
        $L = fn (string $fr) => self::label($fr, $locale);

        $entries = [];
        foreach (self::raw() as $entry) {
            $cats = [];
            foreach ($entry['cats'] ?? [] as $ci => $cat) {
                $items = [];
                foreach ($cat['items'] as $x) {
                    $en = $isEn ? self::itemEn($x['href']) : null;
                    $title = $isEn ? (self::en()['EN_LABELS'][$x['t']] ?? $en[0] ?? $x['t']) : $x['t'];
                    $items[] = [
                        't' => $title,
                        'd' => $en[1] ?? $x['d'],
                        'href' => $url($x['href']),
                        'icon' => SiteView::icon($x['i']),
                        'code' => $x['i'],
                        'tileSt' => SiteView::tileSt($x['c']),
                        'isDialo' => $x['brand'] === 'dialo',
                        'isEsim' => $x['brand'] === 'esim',
                        'isOffice' => ! empty($cat['office']),
                        'plain' => empty($x['brand']) && empty($cat['office']),
                        'badges' => array_map($L, $x['b'] ?? []),
                        'benefits' => self::benefits($x, $locale),
                    ];
                }
                $cats[] = ['label' => $L($cat['label']), 'col' => $cat['col'] ?? $ci, 'office' => ! empty($cat['office']), 'items' => $items];
            }

            $cols = [];
            foreach ($cats as $cat) {
                $cols[$cat['col']][] = $cat;
            }

            $entries[] = [
                'id' => $entry['id'],
                'label' => $L($entry['label']),
                'icon' => SiteView::icon($entry['icon']),
                'href' => $url($entry['link']),
                'hasDD' => $cats !== [],
                'current' => $entry['id'] === $current,
                'cats' => $cats,
                'cols' => array_values($cols),
                'w' => $entry['w'] ?? 1384,
                'off' => $entry['off'] ?? 0,
                'cta' => isset($entry['cta']) ? $L($entry['cta']) : null,
                'ctaHref' => $url($entry['ctaHref'] ?? null),
                'foot' => isset($entry['foot']) ? $L($entry['foot']) : null,
                'footLabel' => isset($entry['footLink']) ? $L($entry['footLink'][0]) : null,
                'footHref' => isset($entry['footLink']) ? $url($entry['footLink'][1]) : null,
            ];
        }

        return $entries;
    }
}
