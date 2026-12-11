<?php

namespace App\Http\Controllers;

use App\Models\Country;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Point d'entrée « / » : choisit la langue du site.
 *
 * Ordre :
 *  1. choix déjà fait par le visiteur (cookie dd_locale, posé par le sélecteur de langue) ;
 *  2. langue du navigateur (Accept-Language) : la première langue fr ou en de la liste ;
 *  3. pays de l'adresse IP, donné par le proxy ou le CDN (Cloudflare CF-IPCountry,
 *     CloudFront, en-tête X-Country-Code, variable GEOIP_COUNTRY_CODE du module GeoIP
 *     de nginx) : pays francophone → fr, sinon en ;
 *  4. sinon le français.
 *
 * Les adresses /fr/… et /en/… ne sont jamais redirigées : un lien partagé ou un
 * résultat Google ouvre toujours la langue demandée.
 */
class GeoDetectController extends Controller
{
    public const LOCALE_COOKIE = 'dd_locale';

    /** Pays où le français est langue officielle ou d'usage courant. */
    public const FRENCH_COUNTRIES = [
        'fr', 'be', 'ch', 'lu', 'mc',
        'cd', 'cg', 'ci', 'sn', 'ml', 'bf', 'ne', 'td', 'cm', 'ga', 'gn', 'bj', 'tg', 'cf', 'bi', 'dj', 'km', 'mg', 'mr', 'rw', 'sc',
        'ht', 'ma', 'dz', 'tn', 're', 'gp', 'mq', 'gf', 'yt', 'nc', 'pf',
    ];

    public function index(Request $request): RedirectResponse
    {
        if ($pref = $request->cookie('dd_country_pref')) {
            if ($country = $this->countryByCode($pref)) {
                return redirect("/{$country->code}/{$country->default_locale}");
            }
        }

        // Choix explicite d'un site pays par lien (?country=cd).
        if ($country = $this->countryByCode(strtolower((string) $request->query('country', '')))) {
            return redirect("/{$country->code}/{$country->default_locale}")
                ->cookie('dd_country_pref', $country->code, 60 * 24 * 90);
        }

        $locale = $this->detectLocale($request);

        return redirect('/' . $locale)
            ->header('Vary', 'Accept-Language, Cookie')
            ->header('Cache-Control', 'private, no-store');
    }

    public function detectLocale(Request $request): string
    {
        $saved = $request->cookie(self::LOCALE_COOKIE);
        if (in_array($saved, ['fr', 'en'], true)) {
            return $saved;
        }

        foreach ($request->getLanguages() as $language) {
            $primary = strtolower(substr(str_replace('_', '-', (string) $language), 0, 2));
            if (in_array($primary, ['fr', 'en'], true)) {
                return $primary;
            }
        }

        $country = $this->countryFromIp($request);
        if ($country !== null) {
            return in_array($country, self::FRENCH_COUNTRIES, true) ? 'fr' : 'en';
        }

        return 'fr';
    }

    /** Code pays ISO (2 lettres, minuscules) fourni par le proxy / CDN, ou null. */
    private function countryFromIp(Request $request): ?string
    {
        $candidates = [
            $request->headers->get('CF-IPCountry'),
            $request->headers->get('CloudFront-Viewer-Country'),
            $request->headers->get('X-Country-Code'),
            $request->headers->get('X-DreamDigital-Country'),
            $request->server('GEOIP_COUNTRY_CODE'),
            $request->server('GEOIP2_COUNTRY_CODE'),
        ];

        foreach ($candidates as $code) {
            $code = strtolower(trim((string) $code));
            // XX / T1 : pays inconnu ou Tor (Cloudflare).
            if (preg_match('/^[a-z]{2}$/', $code) && $code !== 'xx') {
                return $code;
            }
        }

        return null;
    }

    public function resetToGlobal(Request $request): RedirectResponse
    {
        $locale = $request->query('locale', 'fr');
        $locale = in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';

        return redirect("/{$locale}")->withoutCookie('dd_country_pref');
    }

    private function countryByCode(?string $code): ?object
    {
        if (!$code || !in_array($code, ['cd', 'cg', 'ci'], true)) {
            return null;
        }

        if (!Schema::hasTable('countries')) {
            return (object) [
                'code' => $code,
                'default_locale' => 'fr',
            ];
        }

        return Country::active()
            ->where('is_global', false)
            ->where('code', $code)
            ->first();
    }
}
