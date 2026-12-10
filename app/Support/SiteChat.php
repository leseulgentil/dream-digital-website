<?php

namespace App\Support;

/**
 * Point unique pour savoir quel chat afficher sur le site public.
 *
 * Les reglages de l'admin (Admin > Chat du site, table site_settings, cles
 * chat.*) priment sur le .env (config dream-digital.chat). L'ancien assistant
 * IA local a ete retire : seuls "dialo" et "none" existent.
 */
class SiteChat
{
    public const PROVIDERS = ['dialo', 'none'];

    public static function provider(): string
    {
        $provider = (string) self::setting('chat.provider', config('dream-digital.chat.provider', 'dialo'));

        return in_array($provider, self::PROVIDERS, true) ? $provider : 'none';
    }

    public static function dialoEnabled(): bool
    {
        return self::provider() === 'dialo'
            && self::dialoScriptUrl() !== null
            && filled(self::dialoSiteKey());
    }

    public static function dialoScriptUrl(): ?string
    {
        $url = (string) self::setting('chat.dialo.script_url', config('dream-digital.chat.dialo.script_url', ''));

        return str_starts_with($url, 'https://') ? $url : null;
    }

    public static function dialoSiteKey(): string
    {
        return (string) self::setting('chat.dialo.site_key', config('dream-digital.chat.dialo.site_key', ''));
    }

    /**
     * @return array<string, list<string>>
     */
    public static function cspSources(): array
    {
        if (! self::dialoEnabled()) {
            return [];
        }

        $sources = config('dream-digital.chat.dialo.csp', []);
        foreach (['script-src', 'connect-src', 'frame-src', 'img-src'] as $directive) {
            $custom = self::hostList((string) self::setting('chat.dialo.csp.' . $directive, ''));
            if ($custom !== []) {
                $sources[$directive] = $custom;
            }
        }
        $scriptOrigin = self::origin(self::dialoScriptUrl());

        if ($scriptOrigin && ! in_array($scriptOrigin, $sources['script-src'] ?? [], true)) {
            $sources['script-src'][] = $scriptOrigin;
        }

        return array_map(
            fn ($hosts) => array_values(array_filter((array) $hosts, fn ($host) => is_string($host) && preg_match('#^(https|wss)://[A-Za-z0-9.*:-]+$#', $host))),
            $sources,
        );
    }

    /** @return list<string> */
    public static function hostList(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $value) ?: [])));
    }

    /** Valeur de l'admin si renseignee, sinon valeur par defaut (.env). */
    private static function setting(string $key, mixed $default): mixed
    {
        $value = SiteSettings::get($key);

        return $value === null || $value === '' ? $default : $value;
    }

    private static function origin(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $parts = parse_url($url);

        return isset($parts['scheme'], $parts['host'])
            ? $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '')
            : null;
    }
}
