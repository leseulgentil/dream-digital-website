<?php

namespace App\Services\Site;

use App\Models\Page;
use App\Support\Site\SiteContent;
use App\Support\Site\SiteMenu;
use App\Support\Site\SiteRoutes;
use Illuminate\Validation\ValidationException;

/**
 * Edition dans l'admin des pages du nouveau site (section « site »).
 *
 * Le contenu de reference est le JSON de la maquette
 * (resources/site/content/{langue}/{chemin}.json, lu par SiteContent) ;
 * l'admin enregistre une copie modifiee dans `pages` (section site,
 * slug = chemin canonique, langue), que SiteContent lit en priorite.
 * Le menu est la page « /_menu » (francais), content_blocks.menu.
 */
class SiteContentEditor
{
    public const MAX_BYTES = 400_000;

    public const MAX_STRING = 20_000;

    /** Cles de _meta modifiables depuis la fiche SEO. */
    public const META_KEYS = ['seo_title', 'description', 'keywords', 'noindex', 'image'];

    /** @return list<string> */
    public function paths(): array
    {
        return array_values(array_unique(['/', ...SiteRoutes::PAGES]));
    }

    public function isEditable(string $path): bool
    {
        return $path === SiteMenu::ADMIN_SLUG || in_array($path, $this->paths(), true);
    }

    /**
     * Contenu de la maquette pour cette page et cette langue.
     *
     * @return array{data: array<string, mixed>, locale: ?string}
     */
    public function base(string $path, string $locale): array
    {
        if ($path === SiteMenu::ADMIN_SLUG) {
            $menu = json_decode((string) @file_get_contents(resource_path('site/menu.json')), true);

            return ['data' => ['menu' => is_array($menu) ? $menu : []], 'locale' => 'fr'];
        }

        $own = SiteContent::fromFile($path, $locale);
        if ($own !== null) {
            return ['data' => $own, 'locale' => $locale];
        }

        $fr = $locale !== 'fr' ? SiteContent::fromFile($path, 'fr') : null;

        return ['data' => $fr ?? [], 'locale' => $fr !== null ? 'fr' : null];
    }

    public function page(string $path, string $locale): ?Page
    {
        return Page::query()
            ->where('section', SiteContent::SECTION)
            ->where('slug', $path)
            ->where('locale', $locale)
            ->whereNull('country_id')
            ->first();
    }

    /**
     * Statut de chaque page dans chaque langue, en une requete.
     *
     * @return array<string, array<string, array{state: string, updated_at: ?\Illuminate\Support\Carbon}>>
     */
    public function statuses(): array
    {
        $rows = Page::query()
            ->where('section', SiteContent::SECTION)
            ->whereNull('country_id')
            ->get(['slug', 'locale', 'is_published', 'content_blocks', 'updated_at'])
            ->groupBy(fn (Page $page) => $page->slug . '|' . $page->locale);

        $out = [];
        foreach ([...$this->paths(), SiteMenu::ADMIN_SLUG] as $path) {
            foreach (SiteRoutes::LOCALES as $locale) {
                $page = $rows->get($path . '|' . $locale)?->first();
                if ($page !== null && empty($page->content_blocks)) {
                    $page = null; // fiche videe : le site affiche la maquette
                }
                $state = match (true) {
                    $page !== null && $page->is_published => 'published',
                    $page !== null => 'draft',
                    $path === SiteMenu::ADMIN_SLUG => 'mockup',
                    SiteContent::fromFile($path, $locale) !== null => 'mockup',
                    $locale !== 'fr' && SiteContent::fromFile($path, 'fr') !== null => 'fallback',
                    default => 'missing',
                };
                $out[$path][$locale] = ['state' => $state, 'updated_at' => $page?->updated_at];
            }
        }

        return $out;
    }

    /**
     * Verifie le contenu envoye par l'editeur : meme forme que la maquette
     * (types identiques pour les cles connues), taille raisonnable, aucun
     * lien dangereux. Renvoie le contenu nettoye.
     *
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    public function sanitize(mixed $content, array $base): array
    {
        if (! is_array($content) || array_is_list($content) && $content !== []) {
            throw ValidationException::withMessages(['content' => 'Le contenu doit être un objet JSON.']);
        }

        if (strlen((string) json_encode($content)) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['content' => 'Contenu trop volumineux.']);
        }

        // La fiche SEO gere _meta ; le gabarit reste celui de la maquette.
        unset($content['_meta']);

        $errors = [];
        $clean = $this->walk($content, $base, '', $errors);
        if ($errors !== []) {
            throw ValidationException::withMessages(['content' => array_slice($errors, 0, 5)]);
        }

        return $clean;
    }

    /** @param list<string> $errors */
    private function walk(mixed $value, mixed $base, string $path, array &$errors): mixed
    {
        if (is_array($value)) {
            if ($base !== null && ! is_array($base)) {
                $errors[] = "« {$path} » doit rester un texte.";

                return $base;
            }

            $out = [];
            $list = array_is_list($value);
            foreach ($value as $key => $item) {
                if (! $list && is_string($key) && str_starts_with($key, '_')) {
                    continue;
                }
                if (! $list && is_array($base) && $base !== [] && ! array_is_list($base) && ! array_key_exists($key, $base)) {
                    $errors[] = "Champ inconnu : « " . ltrim($path . '.' . $key, '.') . " ».";

                    continue;
                }
                // Pour une liste, chaque nouvel element suit la forme du premier element de la maquette.
                $itemBase = is_array($base) ? ($list ? ($base[$key] ?? $base[0] ?? null) : ($base[$key] ?? null)) : null;
                $out[$key] = $this->walk($item, $itemBase, ltrim($path . '.' . $key, '.'), $errors);
            }

            return $list ? array_values($out) : $out;
        }

        if (is_array($base)) {
            $errors[] = "« {$path} » doit rester une liste ou un groupe.";

            return $base;
        }

        if (is_string($value)) {
            if (mb_strlen($value) > self::MAX_STRING) {
                $errors[] = "« {$path} » est trop long.";
            }
            if (preg_match('/^\s*(javascript|data|vbscript)\s*:/i', $value)) {
                $errors[] = "Lien refusé dans « {$path} ».";

                return '';
            }

            return $value;
        }

        if (is_int($value) || is_float($value) || is_bool($value) || $value === null) {
            return $value;
        }

        $errors[] = "Valeur invalide dans « {$path} ».";

        return null;
    }

    /**
     * Fiche SEO → _meta (le gabarit de la maquette est conserve).
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $seo
     * @return array<string, mixed>
     */
    public function meta(array $base, array $seo): array
    {
        $meta = is_array($base['_meta'] ?? null) ? $base['_meta'] : [];
        foreach (self::META_KEYS as $key) {
            $value = $seo[$key] ?? null;
            if ($key === 'noindex') {
                $meta['noindex'] = (bool) $value;
            } elseif ($key === 'keywords') {
                $meta['keywords'] = array_values(array_filter(array_map('trim', is_array($value) ? $value : explode(',', (string) $value))));
            } elseif (filled($value)) {
                $meta[$key] = (string) $value;
            } else {
                unset($meta[$key]);
            }
        }

        return $meta;
    }

    /** Titre lisible d'une page (titre du contenu, sinon chemin). */
    public function title(string $path, array $data): string
    {
        if ($path === '/') {
            return 'Accueil';
        }
        if ($path === SiteMenu::ADMIN_SLUG) {
            return 'Menu principal';
        }

        $title = $data['_meta']['title'] ?? $data['hero']['title'] ?? $data['title'] ?? null;

        return is_string($title) && $title !== '' ? strip_tags($title) : $path;
    }
}
