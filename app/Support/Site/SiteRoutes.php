<?php

namespace App\Support\Site;

/**
 * Plan du site public (maquette « Proposition C · style Dialo »).
 *
 * Chaque page est identifiée par son chemin canonique français
 * (ex. « /services/sms »). Les URL publiques sont préfixées par la langue :
 * /fr/services/sms et /en/services/sms. L'anglais utilise des segments
 * traduits (voir EN_SEGMENTS) pour le référencement.
 */
class SiteRoutes
{
    public const LOCALES = ['fr', 'en'];

    /** Chemins canoniques de toutes les pages de la maquette (hors accueil). */
    public const PAGES = [
        '/services', '/services/sms', '/services/voix', '/services/numeros-did', '/services/sip-trunking',
        '/services/whatsapp-business', '/services/ussd',
        '/plateformes/dialo', '/plateformes/esim-zone',
        '/developpeurs/api', '/developpeurs/quickstart', '/developpeurs/smpp-sip', '/developpeurs/api-esim', '/developpeurs/statut',
        '/couverture', '/couverture/corridors', '/couverture/pays',
        '/ressources/blog', '/ressources/guides', '/ressources/guides/article', '/ressources/etudes-de-cas',
        '/ressources/etudes-de-cas/article', '/ressources/aide', '/ressources/aide/article',
        '/operateurs', '/operateurs/sms-wholesale', '/operateurs/voice-wholesale', '/operateurs/numerotation',
        '/operateurs/interconnexion', '/operateurs/corridors', '/operateurs/agregateurs',
        '/entreprises', '/entreprises/messagerie', '/entreprises/telephonie',
        '/entreprises/secteurs/finance', '/entreprises/secteurs/retail', '/entreprises/secteurs/tourisme-transport',
        '/entreprises/secteurs/sante-assurances', '/entreprises/secteurs/administrations', '/entreprises/secteurs/saas',
        '/mobilite', '/mobilite/voyageurs', '/mobilite/entreprises', '/mobilite/partenaires',
        '/mobilite/forfaits/locaux', '/mobilite/forfaits/regionaux', '/mobilite/forfaits/globaux',
        '/tarifs', '/tarifs/sms', '/tarifs/demande',
        '/contact', '/contact/commercial', '/contact/interconnexion', '/contact/support',
        '/legal/confidentialite', '/legal/conditions-utilisation', '/legal/suppression-des-donnees',
        '/legal/consentement-messagerie', '/legal/politique-utilisation-acceptable', '/legal/mentions-legales',
        '/legal/cookies', '/legal/securite', '/legal/conditions-generales-de-vente',
        '/a-propos', '/a-propos/infrastructure', '/a-propos/partenariats', '/a-propos/carrieres',
        '/recherche',
    ];

    /** Traduction des segments d'URL pour la version anglaise. */
    public const EN_SEGMENTS = [
        'voix' => 'voice', 'numeros-did' => 'did-numbers', 'plateformes' => 'platforms',
        'developpeurs' => 'developers', 'api-esim' => 'esim-api', 'statut' => 'status',
        'couverture' => 'coverage', 'pays' => 'countries', 'ressources' => 'resources',
        'etudes-de-cas' => 'case-studies', 'aide' => 'help',
        'operateurs' => 'carriers', 'numerotation' => 'numbering', 'interconnexion' => 'interconnection',
        'agregateurs' => 'aggregators', 'entreprises' => 'business', 'messagerie' => 'messaging',
        'telephonie' => 'telephony', 'secteurs' => 'industries', 'tourisme-transport' => 'travel-transport',
        'sante-assurances' => 'healthcare-insurance', 'administrations' => 'public-sector',
        'mobilite' => 'mobility', 'voyageurs' => 'travellers', 'partenaires' => 'partners',
        'forfaits' => 'plans', 'locaux' => 'local', 'regionaux' => 'regional', 'globaux' => 'global',
        'tarifs' => 'pricing', 'demande' => 'request', 'commercial' => 'sales',
        'confidentialite' => 'privacy', 'conditions-utilisation' => 'terms-of-use',
        'suppression-des-donnees' => 'data-deletion', 'consentement-messagerie' => 'messaging-consent',
        'politique-utilisation-acceptable' => 'acceptable-use-policy', 'mentions-legales' => 'legal-notice',
        'securite' => 'security', 'conditions-generales-de-vente' => 'terms-of-sale',
        'a-propos' => 'about', 'partenariats' => 'partnerships', 'carrieres' => 'careers',
        'recherche' => 'search',
    ];

    /** Anciennes URL (site précédent) → chemin canonique du nouveau site. Redirections 301. */
    public const LEGACY = [
        '/products' => '/services', '/products/sms-a2p' => '/services/sms', '/products/voice' => '/services/voix',
        '/products/did' => '/services/numeros-did', '/products/sip' => '/services/sip-trunking',
        '/products/dialo' => '/plateformes/dialo', '/products/esim' => '/plateformes/esim-zone',
        '/developers' => '/developpeurs/api', '/solutions' => '/entreprises', '/coverage' => '/couverture',
        '/pricing' => '/tarifs', '/company' => '/a-propos', '/contact' => '/contact', '/blog' => '/ressources/blog',
        '/legal/mentions' => '/legal/mentions-legales', '/legal/cgu' => '/legal/conditions-utilisation',
        '/legal/rgpd' => '/legal/confidentialite',
    ];

    /** Chemin canonique correspondant à une ancienne URL (sans la langue), ou null. */
    public static function legacy(string $path): ?string
    {
        $path = '/'.trim($path, '/');
        if (isset(self::LEGACY[$path])) {
            return self::LEGACY[$path];
        }
        if (preg_match('#^/blog/([a-z0-9-]+)$#', $path, $m)) {
            return '/ressources/blog/'.$m[1];
        }

        return null;
    }

    public static function normalizeLocale(?string $locale): string
    {
        return in_array($locale, self::LOCALES, true) ? $locale : 'fr';
    }

    /** Chemin public (sans langue) pour un chemin canonique. */
    public static function localizedPath(string $canonical, string $locale): string
    {
        $canonical = '/'.trim($canonical, '/');
        if ($locale !== 'en' || $canonical === '/') {
            return $canonical === '/' ? '' : $canonical;
        }

        $segments = array_map(fn ($s) => self::EN_SEGMENTS[$s] ?? $s, explode('/', trim($canonical, '/')));

        return '/'.implode('/', $segments);
    }

    /** Retrouve le chemin canonique à partir du chemin demandé (après la langue). */
    public static function canonicalFor(string $path, string $locale): ?string
    {
        $path = '/'.trim($path, '/');
        if ($path === '/') {
            return '/';
        }
        if ($locale === 'en') {
            $map = array_flip(self::EN_SEGMENTS);
            $path = '/'.implode('/', array_map(fn ($s) => $map[$s] ?? $s, explode('/', trim($path, '/'))));
        }

        return in_array($path, self::PAGES, true) ? $path : null;
    }

    /**
     * Équivalent PHP de toBoard() de la maquette : transforme un lien
     * de la maquette (« /services/sms#x », « tel: », « https:// ») en URL du site.
     */
    public static function url(?string $href, string $locale): string
    {
        if ($href === null || $href === '') {
            return '#';
        }
        if (preg_match('#^(https?:|tel:|mailto:|\#)#', $href)) {
            return $href;
        }

        [$pathAndQuery, $hash] = array_pad(explode('#', $href, 2), 2, null);
        [$path, $query] = array_pad(explode('?', $pathAndQuery, 2), 2, null);
        $path = '/'.trim($path, '/');

        $special = self::specialUrl($path, $locale);
        $url = $special ?? url('/'.$locale.self::localizedPath($path, $locale));

        return $url.($query ? '?'.$query : '').($hash ? '#'.$hash : '');
    }

    /** Liens de la maquette qui pointent vers des pages servies par d'autres contrôleurs. */
    private static function specialUrl(string $path, string $locale): ?string
    {
        if ($path === '/ressources/blog/article') {
            return url('/'.$locale.self::localizedPath('/ressources/blog', $locale));
        }

        return null;
    }

    /** URL de la même page dans l'autre langue. */
    public static function alternate(string $canonical, string $locale): string
    {
        return self::url($canonical, $locale === 'fr' ? 'en' : 'fr');
    }
}
