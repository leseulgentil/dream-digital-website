<?php

namespace App\Support;

/**
 * Point unique pour savoir quel chat afficher sur le site public.
 */
class SiteChat
{
    public static function provider(): string
    {
        $provider = (string) config('dream-digital.chat.provider', 'dialo');

        return in_array($provider, ['dialo', 'local', 'none'], true) ? $provider : 'none';
    }

    public static function usesLocalAssistant(): bool
    {
        return self::provider() === 'local';
    }

    public static function dialoEnabled(): bool
    {
        return self::provider() === 'dialo'
            && self::dialoScriptUrl() !== null
            && filled(config('dream-digital.chat.dialo.site_key'));
    }

    public static function dialoScriptUrl(): ?string
    {
        $url = (string) config('dream-digital.chat.dialo.script_url', '');

        return str_starts_with($url, 'https://') ? $url : null;
    }

    public static function dialoSiteKey(): string
    {
        return (string) config('dream-digital.chat.dialo.site_key', '');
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
        $scriptOrigin = self::origin(self::dialoScriptUrl());

        if ($scriptOrigin && ! in_array($scriptOrigin, $sources['script-src'] ?? [], true)) {
            $sources['script-src'][] = $scriptOrigin;
        }

        return array_map(
            fn ($hosts) => array_values(array_filter((array) $hosts, fn ($host) => is_string($host) && preg_match('#^(https|wss)://[A-Za-z0-9.*:-]+$#', $host))),
            $sources,
        );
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
