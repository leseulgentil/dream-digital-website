<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use App\Support\SiteChat;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin > Chat du site : installation du module « Chat du site » de Dialo
 * (script + cle du site + lignes CSP), a la place de l'ancien assistant IA local.
 */
class SiteChatController extends Controller
{
    private const CSP_DIRECTIVES = ['script-src', 'connect-src', 'frame-src', 'img-src'];

    public function edit(): View
    {
        return view('admin.site-chat.edit', [
            'provider' => SiteChat::provider(),
            'scriptUrl' => (string) SiteSettings::get('chat.dialo.script_url', config('dream-digital.chat.dialo.script_url', '')),
            'siteKey' => SiteChat::dialoSiteKey(),
            'csp' => collect(self::CSP_DIRECTIVES)->mapWithKeys(fn (string $directive) => [
                $directive => (string) (SiteSettings::get('chat.dialo.csp.' . $directive)
                    ?: implode(', ', (array) config('dream-digital.chat.dialo.csp.' . $directive, []))),
            ])->all(),
            'active' => SiteChat::dialoEnabled(),
            'effectiveCsp' => SiteChat::cspSources(),
            'directives' => self::CSP_DIRECTIVES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $host = 'regex:#^(https|wss)://[A-Za-z0-9.*-]+(:\d+)?$#';

        $validated = $request->validate([
            'provider' => ['required', Rule::in(SiteChat::PROVIDERS)],
            'script_url' => ['nullable', 'required_if:provider,dialo', 'url:https', 'max:500'],
            'site_key' => ['nullable', 'required_if:provider,dialo', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'csp' => ['nullable', 'array'],
            'csp.*' => ['nullable', 'string', 'max:1000'],
        ], [
            'script_url.url' => 'L’adresse du script doit commencer par https://.',
            'site_key.regex' => 'La clé du site ne contient que lettres, chiffres, tirets et soulignés.',
        ]);

        $csp = [];
        foreach (self::CSP_DIRECTIVES as $directive) {
            $hosts = SiteChat::hostList((string) ($validated['csp'][$directive] ?? ''));
            foreach ($hosts as $value) {
                if (! preg_match(substr($host, 6), $value)) {
                    return back()->withInput()->withErrors(["csp.$directive" => "Hôte refusé pour $directive : $value (attendu https://… ou wss://…, sans chemin)."]);
                }
            }
            $csp['chat.dialo.csp.' . $directive] = implode(', ', $hosts);
        }

        SiteSettings::set([
            'chat.provider' => $validated['provider'],
            'chat.dialo.script_url' => $validated['script_url'] ?? '',
            'chat.dialo.site_key' => $validated['site_key'] ?? '',
        ] + $csp);

        ActivityLogger::log('updated', 'Réglages du chat du site modifiés (' . $validated['provider'] . ')');

        return redirect()->route('admin.site-chat.edit')->with('status', SiteChat::dialoEnabled()
            ? 'Chat Dialo actif sur le site public.'
            : 'Chat désactivé sur le site public.');
    }
}
