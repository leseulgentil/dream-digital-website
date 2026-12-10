<?php

/*
|--------------------------------------------------------------------------
| Chat du site
|--------------------------------------------------------------------------
|
| Décision du 10/12/2026 : le chat public est le module « Chat du site » de
| Dialo, installé par un script. L'assistant IA local (RAG) a été retiré
| (ses tables sont conservées). Les réglages de Admin > Chat du site
| priment sur ces valeurs .env.
|
| provider : "dialo" (par défaut) ou "none".
| Le script Dialo n'est injecté que si DD_DIALO_CHAT_SCRIPT_URL et
| DD_DIALO_CHAT_SITE_KEY sont renseignés (valeurs fournies par Dialo,
| page « Chat du site > Installation »).
|
*/

$csv = static fn (?string $value): array => array_values(array_filter(array_map('trim', explode(',', (string) $value))));

return [
    'provider' => env('DD_CHAT_PROVIDER', 'dialo'),

    'dialo' => [
        'script_url' => env('DD_DIALO_CHAT_SCRIPT_URL'),
        'site_key' => env('DD_DIALO_CHAT_SITE_KEY'),

        // Lignes CSP données par Dialo (« Lignes CSP »), hôtes séparés par des virgules.
        'csp' => [
            'script-src' => $csv(env('DD_DIALO_CSP_SCRIPT_SRC')),
            'connect-src' => $csv(env('DD_DIALO_CSP_CONNECT_SRC')),
            'frame-src' => $csv(env('DD_DIALO_CSP_FRAME_SRC')),
            'img-src' => $csv(env('DD_DIALO_CSP_IMG_SRC')),
        ],
    ],
];
